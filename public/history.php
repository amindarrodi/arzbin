<?php
declare(strict_types=1);
require __DIR__ . '/../src/history.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
$currencies = require __DIR__ . '/../src/currencies.php';
$market = $_GET['market'] ?? 'free';
$code = $_GET['code'] ?? null;
if (!is_string($market) || !isset(MARKET_TTL[$market]) || !is_string($code) || !isset($currencies[$code])) {
    http_response_code(400);
    echo '{"error":"invalid_market_or_currency"}';
    exit;
}
$snapshot = historySnapshot($market, $code, $currencies[$code]);
if ($snapshot === null) {
    http_response_code(503);
    echo '{"error":"history_source_unavailable"}';
    exit;
}
$snapshot['asOf'] = (new DateTimeImmutable('today', new DateTimeZone(TEHRAN)))->format('Y-m-d');
echo json_encode($snapshot, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
