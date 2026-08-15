<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/BillCalculator.php';

$rawUnits = $_POST['units'] ?? $_GET['units'] ?? null;

if ($rawUnits === null || $rawUnits === '' || !is_numeric($rawUnits)) {
    http_response_code(400);
    echo json_encode([
        'ok'    => false,
        'error' => 'Please provide a valid, non-negative number of units.',
    ]);
    exit;
}

$units = (float) $rawUnits;

if ($units < 0) {
    http_response_code(400);
    echo json_encode([
        'ok'    => false,
        'error' => 'Units cannot be negative.',
    ]);
    exit;
}

if ($units > 999999) {
    http_response_code(400);
    echo json_encode([
        'ok'    => false,
        'error' => 'Units value is too large.',
    ]);
    exit;
}

$result = BillCalculator::calculate($units);

echo json_encode([
    'ok'   => true,
    'data' => $result,
]);
