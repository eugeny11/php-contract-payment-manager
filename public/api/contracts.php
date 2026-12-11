<?php

declare(strict_types=1);

require_once __DIR__ . '/_common.php';

runApi(function (): void {
    requireMethod(['GET']);

    $app = require dirname(__DIR__, 2)
        . '/bootstrap.php';

    $contractRepository = $app['contractRepository'];
    $contractService = $app['contractService'];

    // Return a detailed contract summary.
    if (array_key_exists('contract_id', $_GET)) {
        $contractId = requirePositiveId(
            $_GET['contract_id']
        );

        $summary = $contractService->getSummary(
            $contractId,
            DEMO_USER_ID
        );

        jsonResponse([
            'success' => true,
            'data' => $summary,
        ]);

        return;
    }

    // Return all contracts belonging to the demo customer.
    $contracts = $contractRepository->findByUserId(
        DEMO_USER_ID
    );

    jsonResponse([
        'success' => true,
        'data' => $contracts,
    ]);
});