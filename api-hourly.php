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
header('Cache-Control: public, max-age=300');

function respond(array $body, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$rawHours = $_GET['hours'] ?? null;
$hours = max(1, min(
    WeatherService::MAX_HOURS,
    is_numeric($rawHours) ? (int) $rawHours : WeatherService::MAX_HOURS
));
$latitude = \Weather\valid_latitude($_GET['lat'] ?? null);
$longitude = \Weather\valid_longitude($_GET['lon'] ?? null);
$query = \Weather\valid_query($_GET['q'] ?? '');

$service = new WeatherService(new HttpClient(), $GLOBALS['APP_CACHE_DIR']);

if ($latitude === null || $longitude === null) {
    if ($query === null) {
        respond(['status' => 'bad_request', 'error' => \Weather\t('err_need_latlon_q_hourly')], 400);
    }

    $city = \Weather\find_city($query);
    if ($city !== null) {
        $latitude = $city['lat'];
        $longitude = $city['lon'];
    } else {
        try {
            $found = $service->placeByName($query);
        } catch (WeatherException $exception) {
            respond(['status' => 'bad_request', 'error' => $exception->getMessage()], 400);
        }
        if ($found === null) {
            respond(['status' => 'not_found', 'error' => \Weather\t('err_place_not_found'), 'query' => $query], 404);
        }
        $latitude = $found['latitude'];
        $longitude = $found['longitude'];
    }
}

try {
    $hourly = $service->hourly($latitude, $longitude, $hours);
} catch (WeatherException $exception) {
    respond(['status' => 'upstream_error', 'error' => $exception->getMessage()], 502);
}

respond([
    'status' => 'ok',
    'latitude' => $hourly['latitude'],
    'longitude' => $hourly['longitude'],
    'timezone' => $hourly['timezone'],
    'hours' => $hours,
    'hourly' => $hourly['hourly'],
]);
