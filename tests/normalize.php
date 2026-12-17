<?php
declare(strict_types=1);
require __DIR__ . '/../src/history.php';
$currencies = require __DIR__ . '/../src/currencies.php';

function check(bool $ok, string $message): void
{
    if (!$ok) throw new RuntimeException($message);
}

$stamp = (new DateTimeImmutable('now', new DateTimeZone(TEHRAN)))->format('Y-m-d H:i:s');
$free = normalizeMarket('free', ['current' => [
    $currencies['USD'][2] => ['p' => '890,000', 'l' => '880,000', 'h' => '895,000', 'dp' => 0.5, 'dt' => 'low', 'ts' => $stamp],
    $currencies['EUR'][2] => ['p' => 985000, 'ts' => $stamp],
    $currencies['JPY'][2] => ['p' => 580000, 'ts' => $stamp],
]], $currencies);
check($free !== null && $free['base'] === 'IRT', 'Expected free market in toman');
check($free['rates']['USD']['price'] === 89000.0 && $free['rates']['USD']['change'] === -0.5, 'USD unit or change sign is wrong');
check($free['rates']['JPY']['price'] === 580.0, 'JPY per-unit conversion is wrong');
check(normalizeMarket('free', ['current' => []], $currencies) === null, 'Empty rates should not be accepted');

$global = normalizeMarket('global', ['result' => 'success', 'base_code' => 'USD', 'time_last_update_unix' => time(), 'rates' => ['USD' => 1, 'EUR' => 0.8]], $currencies);
check($global !== null && $global['rates']['EUR']['price'] === 1.25, 'Global quote must be dollars per unit');

$rows = ['data' => [
    [0, 0, 0, '580,000', 0, 0, '2026/11/02', '1405/08/11'],
    [0, 0, 0, '581,000', 0, 0, '2026/11/01', '1405/08/10'],
    [0, 0, 0, '582,000', 0, 0, '2026/11/31', '1405/09/10'],
    [0, 0, 0, '582,000', 0, 0, '2026/10/31', '1405/08/09'],
]];
$chart = normalizeHistory('free', 'JPY', $currencies['JPY'][3], $rows, '2026-11-01', '2026-12-01');
check($chart === [['date' => '2026-11-01', 'price' => 581.0], ['date' => '2026-11-02', 'price' => 580.0]], 'TGJU close/date parsing, sorting, or filtering is wrong');
$worldRows = [['date' => '2026-11-02', 'base' => 'EUR', 'quote' => 'USD', 'rate' => 1.25], ['date' => '2026-11-03', 'base' => 'USD', 'quote' => 'EUR', 'rate' => 0.8]];
check(normalizeHistory('global', 'EUR', 1, $worldRows, '2026-11-01', '2026-12-01') === [['date' => '2026-11-02', 'price' => 1.25]], 'Global chart should reject the inverse quote');
check(normalizeHistory('global', 'USD', 1, $worldRows, '2026-11-01', '2026-12-01') === [['date' => '2026-11-02', 'price' => 1.0]], 'USD/USD identity chart is wrong');

echo "Normalization tests passed.\n";
