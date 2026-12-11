<?php

declare(strict_types=1);

require_once __DIR__ . '/_common.php';

runApi(function (): void {
    $method = requireMethod(['GET', 'POST']);

    $app = require dirname(__DIR__, 2)
        . '/bootstrap.php';

    $paymentRepository = $app['paymentRepository'];
    $paymentService = $app['paymentService'];
    $contractService = $app['contractService'];

    // Retrieve payment history.
    if ($method === 'GET') {
        $contractId = requirePositiveId(
            $_GET['contract_id'] ?? null
        );

        // Verify contract ownership.
        $contractService->getSummary(
            $contractId,
            DEMO_USER_ID
        );

        $payments = $paymentRepository
            ->findByContractId($contractId);

        jsonResponse([
            'success' => true,
            'data' => $payments,
        ]);

        return;
    }

    // Handle payment operations.
    $data = readJsonBody();

    $action = $data['action'] ?? null;

    $contractId = requirePositiveId(
        $data['contract_id'] ?? null
    );

    $reference = $data['reference'] ?? null;

    if (
        !is_string($reference) ||
        !preg_match(
            '/\A[A-Za-z0-9_-]{1,100}\z/',
            $reference
        )
    ) {
        throw new ApiException(
            'Invalid payment reference.',
            400
        );
    }

    switch ($action) {
        case 'register':

            $amount = $data['amount'] ?? null;

            if (!is_string($amount)) {
                throw new ApiException(
                    'Payment amount must be a decimal string.',
                    400
                );
            }

            $paymentId = $paymentService->registerPayment(
                $contractId,
                DEMO_USER_ID,
                $reference,
                $amount
            );

            jsonResponse([
                'success' => true,
                'message' => 'Payment registered.',
                'data' => [
                    'id' => $paymentId,
                    'reference' => $reference,
                    'status' => 'pending',
                ],
            ], 201);

            break;

        case 'confirm':

            $paymentService->confirmPayment(
                $contractId,
                DEMO_USER_ID,
                $reference
            );

            jsonResponse([
                'success' => true,
                'message' => 'Payment confirmed.',
                'data' => [
                    'reference' => $reference,
                    'status' => 'paid',
                ],
            ]);

            break;

        default:

            throw new ApiException(
                'Unsupported payment action.',
                400
            );
    }
});