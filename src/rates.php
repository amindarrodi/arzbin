<?php
declare(strict_types=1);

const MARKET_TTL = ['free' => 55, 'global' => 3600];
const TEHRAN = 'Asia/Tehran';
const SOURCE_LINKS = ['free' => 'https://www.tgju.org/currency', 'global' => 'https://www.exchangerate-api.com'];

function requestJson(string $url): ?array
{
    if (function_exists('curl_init')) {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 8,
            CURLOPT_HTTPHEADER => ['Accept: application/json'], CURLOPT_USERAGENT => 'Arzbin/1.0',
        ]);
        $body = curl_exec($curl);
        $ok = curl_getinfo($curl, CURLINFO_RESPONSE_CODE) === 200;
        curl_close($curl);
        if (!$ok) return null;
    } else {
        $context = stream_context_create(['http' => [
            'timeout' => 6, 'follow_location' => 0, 'header' => "Accept: application/json\r\nUser-Agent: Arzbin/1.0\r\n",
        ]]);
        $body = @file_get_contents($url, false, $context, 0, 2_000_000);
    }
    $data = is_string($body) ? json_decode($body, true) : null;
    return is_array($data) ? $data : null;
}

function parsePositive(mixed $value): ?float
{
    if (is_string($value)) $value = str_replace(',', '', trim($value));
    if (!is_numeric($value)) return null;
    $value = (float) $value;
    return is_finite($value) && $value > 0 ? $value : null;
}

function tehranTimestamp(mixed $date): ?int
{
    if (!is_string($date)) return null;
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $date, new DateTimeZone(TEHRAN));
    if (!$parsed || $parsed->format('Y-m-d H:i:s') !== $date) return null;
    $ts = $parsed->getTimestamp();
    return $ts > 0 && $ts <= time() + 600 ? $ts : null;
}

function normalizeMarket(string $market, array $data, array $currencies): ?array
{
    $rates = [];
    if ($market === 'free') {
        foreach ($currencies as $code => [, , $key, $lot]) {
            $item = $data['current'][$key] ?? null;
            if (!is_array($item)) continue;
            $price = parsePositive($item['p'] ?? null);
            $ts = tehranTimestamp($item['ts'] ?? null);
            if ($price === null || $ts === null) continue;
            $low = parsePositive($item['l'] ?? null);
            $high = parsePositive($item['h'] ?? null);
            $dp = $item['dp'] ?? null;
            $dir = $item['dt'] ?? '';
            $change = is_numeric($dp) && is_finite((float) $dp)
                ? (in_array($dir, ['low', 'high'], true) ? abs((float) $dp) * ($dir === 'low' ? -1 : 1) : (float) $dp)
                : null;
            $rates[$code] = ['price' => $price / (10 * $lot), 'low' => $low === null ? null : $low / (10 * $lot),
                'high' => $high === null ? null : $high / (10 * $lot), 'change' => $change, 'timestamp' => $ts];
        }
    } else {
        $ts = $data['time_last_update_unix'] ?? null;
        if (($data['result'] ?? '') !== 'success' || ($data['base_code'] ?? '') !== 'USD' || !is_int($ts) || $ts <= 0 || $ts > time() + 600) return null;
        foreach ($currencies as $code => $_) {
            $perDollar = parsePositive($data['rates'][$code] ?? null);
            if ($perDollar === null) continue;
            $price = 1 / $perDollar;
            if (!is_finite($price)) continue;
            $rates[$code] = ['price' => $price, 'low' => null, 'high' => null, 'change' => null, 'timestamp' => $ts];
        }
    }
    if (!isset($rates['USD'], $rates['EUR'])) return null;
    return ['market' => $market, 'base' => $market === 'free' ? 'IRT' : 'USD', 'rates' => $rates,
        'updatedAt' => max(array_column($rates, 'timestamp')), 'source' => SOURCE_LINKS[$market]];
}

function marketSnapshot(string $market, array $currencies): ?array
{
    $urls = $market === 'free'
        ? ['https://call.tgju.org/ajax.json', 'https://call5.tgju.org/ajax.json']
        : ['https://open.er-api.com/v6/latest/USD'];
    return cachedSnapshot('rates-' . $market, MARKET_TTL[$market], static function () use ($urls, $market, $currencies): ?array {
        foreach ($urls as $url) {
            $raw = requestJson($url);
            $snapshot = $raw === null ? null : normalizeMarket($market, $raw, $currencies);
            if ($snapshot !== null) return $snapshot;
        }
        return null;
    });
}

/** Reuse the last successful response if the upstream is temporarily unavailable. */
function cachedSnapshot(string $key, int $ttl, callable $load): ?array
{
    $dir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . '/arzbin-' . hash('sha256', __DIR__);
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    $path = $dir . '/' . $key . '.json';
    $lock = @fopen($dir . '/' . $key . '.lock', 'c');
    if ($lock && !flock($lock, LOCK_EX)) { fclose($lock); $lock = false; }
    try {
        $cached = is_file($path) ? json_decode((string) @file_get_contents($path), true) : null;
        $last = $cached['snapshot'] ?? null;
        $wasUnavailable = (bool) ($cached['failed'] ?? false);
        if ($cached && time() - ($cached['checkedAt'] ?? 0) < ($wasUnavailable ? 45 : $ttl)) {
            return is_array($last) ? $last + ['cached' => $wasUnavailable] : null;
        }
        $fresh = $load();
        // Never replace a newer snapshot if the upstream edge returns older data.
        $failed = !$fresh || ($last && $fresh['updatedAt'] < $last['updatedAt']);
        $snapshot = $failed ? $last : $fresh;
        if ($lock) {
            @file_put_contents($path, json_encode(['checkedAt' => time(), 'failed' => $failed, 'snapshot' => $snapshot], JSON_THROW_ON_ERROR), LOCK_EX);
        }
        return is_array($snapshot) ? $snapshot + ['cached' => $failed] : null;
    } finally {
        if ($lock) {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
