<?php
declare(strict_types=1);

require __DIR__ . '/../src/rates.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

$market = $_GET['market'] ?? 'free';
if (!is_string($market) || !isset(MARKET_TTL[$market])) {
    http_response_code(400);
    echo '{"error":"invalid_market"}';
    exit;
}
$currencies = require __DIR__ . '/../src/currencies.php';
$snapshot = marketSnapshot($market, $currencies);
if (!$snapshot) {
    http_response_code(503);
    echo '{"error":"source_unavailable"}';
    exit;
}
echo json_encode($snapshot, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
