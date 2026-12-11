<?php

declare(strict_types=1);

/**
 * Demonstration of the complete payment workflow.
 *
 * Requirements:
 * - PHP 8.2+
 * - Composer autoloading
 * - MySQL database initialized with schema.sql and seed.sql
 *
 * Run against a disposable demo database only.
 */

$app = require __DIR__ . '/../bootstrap.php';

$contractService = $app['contractService'];
$paymentService = $app['paymentService'];

$contractId = 1;
$userId = 1;

try {
    // 1. Retrieve the initial contract summary.

    echo "Initial contract summary:\n";

    print_r(
        $contractService->getSummary(
            $contractId,
            $userId
        )
    );

    // 2. Register a new pending payment.

    $reference = 'DEMO-' . bin2hex(random_bytes(8));

    $paymentId = $paymentService->registerPayment(
        $contractId,
        $userId,
        $reference,
        '500.00'
    );

    echo "\nPayment registered: {$paymentId}\n";

    // 3. Confirm the payment.

    $paymentService->confirmPayment(
        $contractId,
        $userId,
        $reference
    );

    echo "\nPayment confirmed.\n";

    // 4. Retrieve the updated financial summary.

    echo "\nUpdated contract summary:\n";

    print_r(
        $contractService->getSummary(
            $contractId,
            $userId
        )
    );

    // 5. Repeat confirmation to demonstrate idempotency.

    $paymentService->confirmPayment(
        $contractId,
        $userId,
        $reference
    );

    echo "\nRepeated confirmation completed safely.\n";

} catch (Throwable $exception) {
    fwrite(
        STDERR,
        "Workflow failed: {$exception->getMessage()}\n"
    );

    exit(1);
}