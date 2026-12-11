<?php

declare(strict_types=1);

use App\Infrastructure\Database;
use App\Repository\ContractRepository;
use App\Repository\PaymentRepository;
use App\Service\ContractService;
use App\Service\PaymentService;

require_once __DIR__ . '/vendor/autoload.php';

// Load database configuration.
$config = require __DIR__ . '/config/database.php';

// Initialize database connection.
$database = new Database($config);
$pdo = $database->getConnection();

// Initialize repositories.
$contractRepository = new ContractRepository($pdo);
$paymentRepository = new PaymentRepository($pdo);

// Initialize business services.
$contractService = new ContractService(
    $contractRepository
);

$paymentService = new PaymentService($pdo);

// Expose application dependencies.
return [
    'pdo' => $pdo,
    'contractRepository' => $contractRepository,
    'paymentRepository' => $paymentRepository,
    'contractService' => $contractService,
    'paymentService' => $paymentService,
];