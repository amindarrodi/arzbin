<?php
declare(strict_types=1);
require_once __DIR__ . '/rates.php';

function normalizeHistory(string $market, string $code, int $lot, array $raw, string $start, string $end): array
{
    $points = [];
    $rows = $market === 'free' ? ($raw['data'] ?? []) : $raw;
    if (!is_array($rows)) return [];
    foreach ($rows as $row) {
        if (!is_array($row)) continue;
        if ($market === 'free') {
            // TGJU provides the Gregorian date in column 6 (YYYY/MM/DD).
            // Column 7 can be Jalali even when lang=en, so do not use it.
            $date = is_string($row[6] ?? null) ? str_replace('/', '-', $row[6]) : null;
            $value = parsePositive($row[3] ?? null); // Daily close, in rial per quoted lot.
            $value = $value === null ? null : $value / (10 * $lot);
        } else {
            $date = $row['date'] ?? null;
            $identity = $code === 'USD';
            if (($row['base'] ?? '') !== ($identity ? 'EUR' : $code) || ($row['quote'] ?? '') !== 'USD') continue;
            $value = parsePositive($row['rate'] ?? null);
            if ($identity && $value !== null) $value = 1.0;
        }
        if (!is_string($date) || $date < $start || $date > $end || $value === null || $value <= 0) continue;
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date) continue;
        $points[$date] = ['date' => $date, 'price' => $value];
    }
    ksort($points);
    return array_values($points);
}

function historySnapshot(string $market, string $code, array $currency): ?array
{
    [, , $key, $lot] = $currency;
    $today = new DateTimeImmutable('today', new DateTimeZone(TEHRAN));
    $start = $today->modify('-89 days')->format('Y-m-d');
    $end = $today->format('Y-m-d');
    $source = $market === 'free' ? 'https://www.tgju.org/profile/' . $key . '/history' : 'https://frankfurter.dev/';
    $url = $market === 'free'
        ? 'https://api.tgju.org/v1/market/indicator/summary-table-data/' . $key . '?lang=en&order_col=timestamp&order_dir=desc&length=100&start=0&draw=1'
        : 'https://api.frankfurter.dev/v2/rates?' . http_build_query(['base' => $code === 'USD' ? 'EUR' : $code, 'quotes' => 'USD', 'from' => $start, 'to' => $end]);
    return cachedSnapshot('history-' . $market . '-' . $code, 3600, static function () use ($market, $code, $lot, $url, $source, $start, $end): ?array {
        $raw = requestJson($url);
        $points = $raw === null ? [] : normalizeHistory($market, $code, $lot, $raw, $start, $end);
        if (!$points) return null;
        return ['market' => $market, 'code' => $code, 'base' => $market === 'free' ? 'IRT' : 'USD',
            'points' => $points, 'source' => $source, 'updatedAt' => strtotime(end($points)['date'] . ' 00:00:00 UTC')];
    });
}
