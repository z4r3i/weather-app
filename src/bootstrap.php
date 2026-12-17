<?php
declare(strict_types=1);

/**
 * اگر composer autoload موجود باشد از آن استفاده می‌کند،
 * در غیر این صورت فایل‌ها را مستقیم load می‌کند تا برنامه بدون composer هم اجرا شود.
 * فایل‌های تابع‌محور (format.php و templates.php) همیشه require_once می‌شوند؛
 * require_once جلوی load دوبارِ format.php را می‌گیرد.
 */
$root = dirname(__DIR__);

/** پوشهٔ کش همیشه کنارِ پوشهٔ src است، پس چیدمانِ زیرِ دامنه هم درست کار می‌کند. */
$GLOBALS['APP_CACHE_DIR'] = $root . '/cache';

$with_composer = is_file($root . '/vendor/autoload.php');

if ($with_composer) {
    require_once $root . '/vendor/autoload.php';
}

require_once $root . '/src/i18n.php';
require_once $root . '/src/format.php';
require_once $root . '/src/templates.php';

if (!$with_composer) {
    require_once $root . '/src/WeatherException.php';
    require_once $root . '/src/HttpClient.php';
    require_once $root . '/src/WeatherService.php';
}
