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
    exit('src folder not found / پوشهٔ src پیدا نشد؛ آن را داخل همین پوشه یا یک پوشهٔ بالاتر قرار دهید.');
}
require $bootstrap;

use Weather\HttpClient;
use Weather\Templates as T;
use Weather\WeatherException;
use Weather\WeatherService;

// زبان رابط: ?lang= ← کوکی ← پیش‌فرض فارسی. اگر از ?lang= آمد، در کوکی ذخیره می‌شود تا ناوبری بعدی حفظ شود.
$lang = \Weather\lang();
if (isset($_GET['lang']) && is_string($_GET['lang']) && in_array($_GET['lang'], \Weather\LANGS, true)) {
    setcookie('aw-lang', $_GET['lang'], ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
}
$dir = $lang === 'fa' ? 'rtl' : 'ltr';

/** پیوندی که مکان فعلی (q یا lat/lon) و units / days را حفظ می‌کند. */
function route_link(string $query, string $units, int $days, array $extra = []): string
{
    $params = $query === ''
        ? ['units' => $units, 'days' => $days]
        : ['q' => $query, 'units' => $units, 'days' => $days];

    return 'index.php?' . http_build_query(array_merge($params, $extra));
}

$units = \Weather\valid_units($_GET['units'] ?? 'c');
$days = \Weather\valid_days($_GET['days'] ?? 7);
$metric = \Weather\valid_metric($_GET['metric'] ?? 'temp');
$query = \Weather\valid_query($_GET['q'] ?? '');
$latitude = \Weather\valid_latitude($_GET['lat'] ?? null);
$longitude = \Weather\valid_longitude($_GET['lon'] ?? null);

$service = new WeatherService(new HttpClient(), $GLOBALS['APP_CACHE_DIR']);

$place = null;
$placeCoords = null;
$notice = null;
$forecast = null;
$aqi = null;

if ($latitude !== null && $longitude !== null) {
    $placeCoords = ['latitude' => $latitude, 'longitude' => $longitude];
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
            $found = $service->placeByName($query);
            if ($found === null) {
                $notice = \Weather\t('city_not_found', ['query' => $query]);
            } else {
                $place = $found;
            }
        } catch (WeatherException $exception) {
            $notice = $exception->getMessage();
        }
    }
} else {
    $place = \Weather\city_to_place(\Weather\CITIES['tehran']);
}

if ($place !== null) {
    $placeCoords = ['latitude' => $place['latitude'], 'longitude' => $place['longitude']];
    try {
        $forecast = $service->forecast($place['latitude'], $place['longitude'], $days);
    } catch (WeatherException $exception) {
        $notice = $exception->getMessage();
    }
    // کیفیت هوا اختیاری است؛ خرابی‌اش هرگز پیش‌بینی را خراب نمی‌کند.
    try {
        $aqi = $service->airQuality($place['latitude'], $place['longitude']);
    } catch (WeatherException) {
        $aqi = null;
    }
}

$hours = $forecast === null ? [] : WeatherService::upcomingHours($forecast, 24);
$today = $forecast === null || ($forecast['daily'] ?? []) === []
    ? []
    : $forecast['daily'][0];

$bgKind = 'none';
if ($forecast !== null) {
    $bgKind = \Weather\weather_bg((int) $forecast['current']['code'], (bool) $forecast['current']['is_day']);
}

$usesCoords = $latitude !== null && $longitude !== null;
$navQuery = $usesCoords ? '' : (string) $query;
$navExtra = $usesCoords ? ['lat' => $latitude, 'lon' => $longitude] : [];

$apiQuery = $placeCoords === null ? '' : http_build_query([
    'lat' => $placeCoords['latitude'],
    'lon' => $placeCoords['longitude'],
    'units' => $units,
    'days' => $days,
]);

// واژه‌های سمت کلاینت (app.js) به زبانِ فعلی.
$clientI18n = [
    'lang' => $lang,
    'copied' => \Weather\t('copied'),
    'copy_failed' => \Weather\t('copy_failed'),
    'locating' => \Weather\t('locating'),
    'geo_failed' => \Weather\t('geo_failed'),
    'suggest_none' => \Weather\t('suggest_none'),
    'searching' => \Weather\t('searching'),
    'request_failed' => \Weather\t('request_failed'),
    'search_failed' => \Weather\t('search_failed'),
    'unknown_error' => \Weather\t('unknown_error'),
    'region_sep' => \Weather\t('region_sep'),
];
?>
<!doctype html>
<html lang="<?= T\esc($lang) ?>" dir="<?= T\esc($dir) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b1220" media="(prefers-color-scheme: dark)">
    <meta name="theme-color" content="#eef3f9" media="(prefers-color-scheme: light)">
    <link rel="manifest" href="manifest.php?lang=<?= T\esc($lang) ?>">
    <link rel="icon" href="assets/icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="assets/icon.svg">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title><?= T\esc(\Weather\t('app_name')) ?><?= $place !== null ? ' — ' . T\esc((string) $place['name']) : '' ?></title>
    <meta name="description" content="<?= T\esc(\Weather\t('tagline')) ?>">
    <script>
    // تم را قبل از رندر CSS مشخص می‌کند تا پرش روشن/تاریک (FOUC) نداشته باشیم.
    try {
      var saved = localStorage.getItem('aw-theme');
      var light = saved === 'light' || (!saved && matchMedia('(prefers-color-scheme: light)').matches);
      if (light) document.documentElement.dataset.theme = 'light';
    } catch (e) {}
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Gulzar&family=Vazirmatn:wght@300..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css?v=10">
</head>
<body data-weather="<?= T\esc($bgKind) ?>">
<div class="sky sky--<?= T\esc($bgKind) ?>" aria-hidden="true"></div>
<header class="site-header">
    <h1 class="site-title"><?= T\esc(\Weather\t('app_name')) ?></h1>
    <p class="site-tagline"><?= T\esc(\Weather\t('tagline')) ?></p>

    <form class="search" method="get" action="index.php" role="search">
        <label class="visually-hidden" for="q"><?= T\esc(\Weather\t('search_label')) ?></label>
        <input id="q" name="q" type="text" autocomplete="off" aria-describedby="suggest-help"
               placeholder="<?= T\esc(\Weather\t('search_placeholder')) ?>"
               value="<?= $query !== null ? T\esc($query) : '' ?>">
        <button type="submit"><?= T\esc(\Weather\t('search_button')) ?></button>
        <button type="button" id="geo" class="btn btn--ghost" title="<?= T\esc(\Weather\t('my_location_title')) ?>">
            <span aria-hidden="true">📍</span> <?= T\esc(\Weather\t('my_location')) ?>
        </button>
        <input type="hidden" name="units" value="<?= T\esc($units) ?>">
        <input type="hidden" name="days" value="<?= $days ?>">
        <input type="hidden" name="lang" value="<?= T\esc($lang) ?>">
        <p id="suggest-help" class="visually-hidden"><?= T\esc(\Weather\t('suggest_help')) ?></p>
        <ul id="suggest" class="suggest" aria-live="polite"></ul>
    </form>

    <div class="controls">
        <span class="seg" role="group" aria-label="<?= T\esc(\Weather\t('temp_unit')) ?>">
            <a class="seg__btn<?= $units === 'c' ? ' seg__btn--active' : '' ?>" href="<?= T\esc(route_link($navQuery, 'c', $days, $navExtra)) ?>">°C</a>
            <a class="seg__btn<?= $units === 'f' ? ' seg__btn--active' : '' ?>" href="<?= T\esc(route_link($navQuery, 'f', $days, $navExtra)) ?>">°F</a>
        </span>
        <span class="seg" role="group" aria-label="<?= T\esc(\Weather\t('language')) ?>">
            <?php foreach (\Weather\LANGS as $code): ?>
                <a class="seg__btn<?= $lang === $code ? ' seg__btn--active' : '' ?>"
                   href="<?= T\esc(route_link($navQuery, $units, $days, array_merge($navExtra, ['lang' => $code]))) ?>"><?= T\esc(\Weather\t('lang_' . $code)) ?></a>
            <?php endforeach; ?>
        </span>
        <span class="controls__actions">
            <?php if ($placeCoords !== null): ?>
                <button type="button" id="share-btn" class="chip chip--sm"
                        data-url="<?= T\esc(route_link($navQuery, $units, $days, array_merge($navExtra, ['metric' => $metric]))) ?>">
                    <span aria-hidden="true">🔗</span> <?= T\esc(\Weather\t('share')) ?>
                </button>
            <?php endif; ?>
            <button type="button" id="theme-toggle" class="chip chip--sm" aria-pressed="false" title="<?= T\esc(\Weather\t('theme_toggle_title')) ?>">
                <span class="theme-toggle__icon" aria-hidden="true">🌗</span> <?= T\esc(\Weather\t('theme')) ?>
            </button>
        </span>
    </div>

    <nav class="quick quick--scroll" aria-label="<?= T\esc(\Weather\t('city_list')) ?>">
        <?php foreach (\Weather\cities_for_lang($lang) as $city): ?>
            <a class="chip chip--sm" href="index.php?<?= T\esc(http_build_query(['q' => $city['name']['en'], 'units' => $units, 'days' => $days])) ?>">
                <?= T\esc(\Weather\city_name($city)) ?>
            </a>
        <?php endforeach; ?>
    </nav>
</header>

<main class="content">
    <?php if ($notice !== null): ?>
        <?= T\notice($notice) ?>
    <?php endif; ?>

    <?php if ($forecast !== null && $place !== null): ?>
        <?= T\alerts($forecast['current'], $today) ?>
        <div class="top-grid">
            <?= T\current_card($place, $forecast['current'], $units) ?>
            <?php if ($aqi !== null): ?>
                <?= T\aqi_card($aqi) ?>
            <?php endif; ?>
            <?= T\details_grid($forecast['current'], $today, $units) ?>
        </div>
        <?= T\sun_arc($forecast['daily'], $forecast['current']) ?>
        <nav class="metricbar" aria-label="<?= T\esc(\Weather\t('metricbar_label')) ?>">
            <?php foreach (\Weather\HOURLY_METRIC_KEYS as $key): ?>
                <a class="chip<?= $metric === $key ? ' chip--active' : '' ?>"
                   href="<?= T\esc(route_link($navQuery, $units, $days, array_merge($navExtra, ['metric' => $key]))) ?>">
                    <?= T\esc(\Weather\hourly_metric_label($key)) ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <?= T\hourly_curve($hours, $units, $metric) ?>
        <?= T\hourly_chart($hours, $units) ?>
        <?= T\daily_table($forecast['daily'], $units) ?>
        <p class="meta">
            <?= T\esc(\Weather\t('timezone_label')) ?>: <?= T\esc((string) $forecast['timezone']) ?> ·
            <?= \Weather\num($days) ?> <?= T\esc(\Weather\t('forecast_days')) ?> ·
            <?= T\esc(\Weather\t('server_cache')) ?>: <?= \Weather\num(WeatherService::CACHE_TTL_SECONDS / 60) ?> <?= T\esc(\Weather\t('minutes')) ?>
        </p>
    <?php elseif ($notice === null): ?>
        <p class="empty"><?= T\esc(\Weather\t('empty_state')) ?></p>
    <?php endif; ?>
</main>

<footer class="site-footer">
    <p>
        <a href="api.php?<?= T\esc($apiQuery !== '' ? $apiQuery : 'q=tehran') ?>"><?= T\esc(\Weather\t('json_forecast')) ?></a> ·
        <a href="api-hourly.php?<?= T\esc($apiQuery !== '' ? $apiQuery : 'lat=35.6884&amp;lon=51.3848') ?>"><?= T\esc(\Weather\t('json_hourly')) ?></a> ·
        <a href="api-suggest.php?q=tehran"><?= T\esc(\Weather\t('json_place')) ?></a>
    </p>
    <p class="site-credit"><?= T\esc(\Weather\t('credit')) ?></p>
</footer>

<script>window.AW_I18N = <?= json_encode($clientI18n, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="assets/app.js?v=9"></script>
</body>
</html>