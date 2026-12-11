<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Money;
use App\Repository\ContractRepository;
use App\Repository\PaymentRepository;
use PDO;
use Throwable;
use LogicException;
use DomainException;
use InvalidArgumentException;

final class PaymentService
{
    private readonly ContractRepository $contracts;
    private readonly PaymentRepository $payments;

    public function __construct(
        private readonly PDO $pdo
    ) {
        $this->contracts = new ContractRepository($pdo);
        $this->payments = new PaymentRepository($pdo);
    }

    public function registerPayment(
        int $contractId,
        int $userId,
        string $reference,
        string $amount
    ): int {
        $amountMinor = Money::toMinorUnits($amount);

        if ($amountMinor <= 0) {
            throw new InvalidArgumentException(
                'Payment amount must be positive.'
            );
        }

        if (!preg_match(
            '/\A[A-Za-z0-9_-]{1,100}\z/',
            $reference
        )) {
            throw new InvalidArgumentException(
                'Invalid payment reference.'
            );
        }

        return $this->transactional(
            function () use (
                $contractId,
                $userId,
                $reference,
                $amountMinor
            ): int {
                $contract = $this->lockContract(
                    $contractId,
                    $userId
                );

                $this->ensureActive($contract);

                $outstanding = $this->getOutstanding(
                    $contract
                );

                if ($amountMinor > $outstanding) {
                    throw new DomainException(
                        'Payment exceeds outstanding balance.'
                    );
                }

                return $this->payments->createPending(
                    $contractId,
                    $reference,
                    Money::toDecimal($amountMinor)
                );
            }
        );
    }

    public function confirmPayment(
        int $contractId,
        int $userId,
        string $reference
    ): void {
        $this->transactional(
            function () use (
                $contractId,
                $userId,
                $reference
            ): void {
                // Always lock the contract first.
                $contract = $this->lockContract(
                    $contractId,
                    $userId
                );

                // Then lock the payment record.
                $payment = $this->payments
                    ->findByReference($reference, true);

                if (
                    $payment === null ||
                    (int) $payment['contract_id']
                        !== $contractId
                ) {
                    throw new DomainException(
                        'Payment not found.'
                    );
                }

                // Idempotent confirmation.
                if ($payment['status'] === 'paid') {
                    return;
                }

                if ($payment['status'] !== 'pending') {
                    throw new DomainException(
                        'Only pending payments can be confirmed.'
                    );
                }

                $this->ensureActive($contract);

                $amount = Money::toMinorUnits(
                    (string) $payment['amount']
                );

                $outstanding = $this->getOutstanding(
                    $contract
                );

                if (
                    $amount <= 0 ||
                    $amount > $outstanding
                ) {
                    throw new DomainException(
                        'Invalid payment or overpayment detected.'
                    );
                }

                $updated = $this->payments->markPaid(
                    (int) $payment['id']
                );

                if (!$updated) {
                    throw new DomainException(
                        'Payment status could not be updated.'
                    );
                }

                // Automatically complete a fully paid contract.
                if ($amount === $outstanding) {
                    $completed = $this->contracts
                        ->markCompleted($contractId);

                    if (!$completed) {
                        throw new DomainException(
                            'Contract could not be completed.'
                        );
                    }
                }
            }
        );
    }

    private function lockContract(
        int $contractId,
        int $userId
    ): array {
        $contract = $this->contracts->findById(
            $contractId,
            true
        );

        if (
            $contract === null ||
            (int) $contract['user_id'] !== $userId
        ) {
            throw new DomainException(
                'Contract not found.'
            );
        }

        return $contract;
    }

    private function ensureActive(array $contract): void
    {
        if ($contract['status'] !== 'active') {
            throw new DomainException(
                'Contract is not active.'
            );
        }
    }

    private function getOutstanding(array $contract): int
    {
        $total = Money::toMinorUnits(
            (string) $contract['total_amount']
        );

        $paid = Money::toMinorUnits(
            $this->contracts->getPaidAmount(
                (int) $contract['id']
            )
        );

        if ($total <= 0 || $paid > $total) {
            throw new DomainException(
                'Contract payment balance is inconsistent.'
            );
        }

        return $total - $paid;
    }

    private function transactional(
        callable $operation
    ): mixed {
        if ($this->pdo->inTransaction()) {
            throw new LogicException(
                'Nested transactions are not supported.'
            );
        }

        $this->pdo->beginTransaction();

        try {
            $result = $operation();

            $this->pdo->commit();

            return $result;

        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }
}