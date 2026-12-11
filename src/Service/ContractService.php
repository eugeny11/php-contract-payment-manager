<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Money;
use App\Repository\ContractRepository;
use DomainException;

final class ContractService
{
    public function __construct(
        private readonly ContractRepository $contracts
    ) {
    }

    public function getSummary(
        int $contractId,
        int $userId
    ): array {
        $contract = $this->contracts->findById($contractId);

        if (
            $contract === null ||
            (int) $contract['user_id'] !== $userId
        ) {
            throw new DomainException(
                'Contract not found.'
            );
        }

        $total = Money::toMinorUnits(
            (string) $contract['total_amount']
        );

        $paid = Money::toMinorUnits(
            $this->contracts->getPaidAmount($contractId)
        );

        if ($total <= 0) {
            throw new DomainException(
                'Invalid contract amount.'
            );
        }

        if ($paid > $total) {
            throw new DomainException(
                'Contract payment balance is inconsistent.'
            );
        }

        $isPayable = in_array(
            $contract['status'],
            ['active', 'completed'],
            true
        );

        $outstanding = $total - $paid;

        // Calculate percentage in hundredths
        // without floating-point arithmetic.
        $progress = intdiv(
            $paid * 10000 + intdiv($total, 2),
            $total
        );

        return [
            'id' => (int) $contract['id'],
            'contract_number' => $contract['contract_number'],
            'title' => $contract['title'],
            'status' => $contract['status'],
            'currency' => $contract['currency'],

            'total_amount' => Money::toDecimal($total),
            'paid_amount' => Money::toDecimal($paid),

            'outstanding_amount' => $isPayable
                ? Money::toDecimal($outstanding)
                : null,

            'payment_progress' => $isPayable
                ? sprintf(
                    '%d.%02d',
                    intdiv($progress, 100),
                    $progress % 100
                )
                : null,

            'is_fully_paid' => $isPayable
                && $outstanding === 0,
        ];
    }
}