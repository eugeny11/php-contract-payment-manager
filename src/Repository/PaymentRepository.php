<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;
use LogicException;

final class PaymentRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function findByReference(
        string $reference,
        bool $forUpdate = false
    ): ?array {
        $sql = '
            SELECT *
            FROM payments
            WHERE reference = :reference
        ';

        if ($forUpdate) {
            if (!$this->pdo->inTransaction()) {
                throw new LogicException(
                    'Row locking requires an active transaction.'
                );
            }

            $sql .= ' FOR UPDATE';
        }

        $statement = $this->pdo->prepare($sql);

        $statement->bindValue(
            ':reference',
            $reference,
            PDO::PARAM_STR
        );

        $statement->execute();

        $payment = $statement->fetch();

        return $payment !== false
            ? $payment
            : null;
    }

    public function findByContractId(
        int $contractId
    ): array {
        $sql = '
            SELECT
                id,
                reference,
                amount,
                status,
                paid_at,
                created_at
            FROM payments
            WHERE contract_id = :contract_id
            ORDER BY created_at DESC, id DESC
        ';

        $statement = $this->pdo->prepare($sql);

        $statement->bindValue(
            ':contract_id',
            $contractId,
            PDO::PARAM_INT
        );

        $statement->execute();

        return $statement->fetchAll();
    }

    public function createPending(
        int $contractId,
        string $reference,
        string $amount
    ): int {
        $sql = "
            INSERT INTO payments (
                contract_id,
                reference,
                amount,
                status
            )
            VALUES (
                :contract_id,
                :reference,
                :amount,
                'pending'
            )
        ";

        $statement = $this->pdo->prepare($sql);

        $statement->bindValue(
            ':contract_id',
            $contractId,
            PDO::PARAM_INT
        );

        $statement->bindValue(
            ':reference',
            $reference,
            PDO::PARAM_STR
        );

        $statement->bindValue(
            ':amount',
            $amount,
            PDO::PARAM_STR
        );

        $statement->execute();

        return (int) $this->pdo->lastInsertId();
    }

    public function markPaid(int $paymentId): bool
    {
        return $this->updatePendingStatus(
            $paymentId,
            'paid'
        );
    }

    public function markFailed(int $paymentId): bool
    {
        return $this->updatePendingStatus(
            $paymentId,
            'failed'
        );
    }

    public function markCancelled(int $paymentId): bool
    {
        return $this->updatePendingStatus(
            $paymentId,
            'cancelled'
        );
    }

    private function updatePendingStatus(
        int $paymentId,
        string $status
    ): bool {
        $paidAt = $status === 'paid'
            ? 'CURRENT_TIMESTAMP'
            : 'NULL';

        $sql = "
            UPDATE payments
            SET
                status = :status,
                paid_at = $paidAt
            WHERE id = :id
                AND status = 'pending'
        ";

        $statement = $this->pdo->prepare($sql);

        $statement->bindValue(
            ':status',
            $status,
            PDO::PARAM_STR
        );

        $statement->bindValue(
            ':id',
            $paymentId,
            PDO::PARAM_INT
        );

        $statement->execute();

        return $statement->rowCount() === 1;
    }
}