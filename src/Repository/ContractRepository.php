<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;
use LogicException;

final class ContractRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function findById(
        int $contractId,
        bool $forUpdate = false
    ): ?array {
        $sql = '
            SELECT *
            FROM contracts
            WHERE id = :id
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
            ':id',
            $contractId,
            PDO::PARAM_INT
        );

        $statement->execute();

        $contract = $statement->fetch();

        return $contract !== false
            ? $contract
            : null;
    }

    public function findByUserId(int $userId): array
    {
        $sql = '
            SELECT
                id,
                contract_number,
                title,
                total_amount,
                currency,
                status,
                created_at
            FROM contracts
            WHERE user_id = :user_id
            ORDER BY created_at DESC, id DESC
        ';

        $statement = $this->pdo->prepare($sql);

        $statement->bindValue(
            ':user_id',
            $userId,
            PDO::PARAM_INT
        );

        $statement->execute();

        return $statement->fetchAll();
    }

    public function getPaidAmount(int $contractId): string
    {
        $sql = "
            SELECT COALESCE(SUM(amount), 0.00)
            FROM payments
            WHERE contract_id = :contract_id
                AND status = 'paid'
        ";

        $statement = $this->pdo->prepare($sql);

        $statement->bindValue(
            ':contract_id',
            $contractId,
            PDO::PARAM_INT
        );

        $statement->execute();

        return (string) $statement->fetchColumn();
    }

    public function markCompleted(int $contractId): bool
    {
        $sql = "
            UPDATE contracts
            SET status = 'completed'
            WHERE id = :id
                AND status = 'active'
        ";

        $statement = $this->pdo->prepare($sql);

        $statement->bindValue(
            ':id',
            $contractId,
            PDO::PARAM_INT
        );

        $statement->execute();

        return $statement->rowCount() === 1;
    }
}