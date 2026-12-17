<?php
declare(strict_types=1);

// src را داخل همین پوشه یا یک پوشهٔ بالاتر پیدا می‌کند (چیدمان محلی و cPanel هر دو کار می‌کنند).
$bootstrap = __DIR__ . '/src/bootstrap.php';
if (!is_file($bootstrap)) {
    $bootstrap = __DIR__ . '/../src/bootstrap.php';
}
if (!is_file($bootstrap)) {
    header('Content-Type: text/plain; charset=utf-8');
    http_response_code(500);
    exit('پوشهٔ src پیدا نشد؛ آن را داخل همین پوشه یا یک پوشهٔ بالاتر قرار دهید.');
}
require $bootstrap;

use Weather\HttpClient;
use Weather\WeatherException;
use Weather\WeatherService;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=600');

function respond(array $body, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$query = \Weather\valid_query($_GET['q'] ?? '');
if ($query === null) {
    respond(['status' => 'bad_request', 'error' => \Weather\t('err_need_q')], 400);
}

$rawCount = $_GET['count'] ?? null;
$count = max(1, min(10, is_numeric($rawCount) ? (int) $rawCount : 6));

$service = new WeatherService(new HttpClient(), $GLOBALS['APP_CACHE_DIR']);

try {
    $places = $service->search($query, $count);
} catch (WeatherException $exception) {
    respond(['status' => 'upstream_error', 'error' => $exception->getMessage()], 502);
}

if ($places === []) {
    respond(['status' => 'empty', 'error' => \Weather\t('err_no_place'), 'query' => $query, 'results' => []], 200);
}

respond(['status' => 'ok', 'query' => $query, 'results' => $places]);
