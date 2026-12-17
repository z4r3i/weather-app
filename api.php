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

/** پاسخ JSON و پایان request. */
function respond(array $body, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$units = \Weather\valid_units($_GET['units'] ?? 'c');
$days = \Weather\valid_days($_GET['days'] ?? 7);
$query = \Weather\valid_query($_GET['q'] ?? '');
$latitude = \Weather\valid_latitude($_GET['lat'] ?? null);
$longitude = \Weather\valid_longitude($_GET['lon'] ?? null);

$service = new WeatherService(new HttpClient(), $GLOBALS['APP_CACHE_DIR']);

$place = null;

if ($latitude !== null && $longitude !== null) {
    $place = [
        'name' => \Weather\t('custom_location'),
        'admin1' => null,
        'country' => null,
        'country_code' => null,
        'latitude' => $latitude,
        'longitude' => $longitude,
        'timezone' => null,
    ];
} elseif ($query !== null) {
    $city = \Weather\find_city($query);
    if ($city !== null) {
        $place = \Weather\city_to_place($city);
    } else {
        try {
            $place = $service->placeByName($query);
        } catch (WeatherException $exception) {
            respond(['status' => 'bad_request', 'error' => $exception->getMessage()], 400);
        }
        if ($place === null) {
            respond(['status' => 'not_found', 'error' => \Weather\t('err_place_not_found'), 'query' => $query], 404);
        }
    }
} else {
    respond(['status' => 'bad_request', 'error' => \Weather\t('err_need_latlon_q')], 400);
}

try {
    $forecast = $service->forecast($place['latitude'], $place['longitude'], $days);
} catch (WeatherException $exception) {
    respond(['status' => 'upstream_error', 'error' => $exception->getMessage()], 502);
}

respond([
    'status' => 'ok',
    'place' => $place,
    'units' => $units,
    'days' => $days,
    'timezone' => $forecast['timezone'],
    'utc_offset_seconds' => $forecast['utc_offset_seconds'],
    'current' => $forecast['current'],
    'hourly' => WeatherService::upcomingHours($forecast, 24),
    'daily' => $forecast['daily'],
]);
