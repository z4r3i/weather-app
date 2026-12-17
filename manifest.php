<?php
declare(strict_types=1);

/**
 * مانیفست PWA پویا: نام، توضیح، زبان و جهت متناسب با زبانِ فعلی چاپ می‌شود.
 * زبان از ?lang= یا کوکی aw-lang خوانده می‌شود (پیش‌فرض فارسی).
 */
require __DIR__ . '/src/i18n.php';

$lang = \Weather\lang();
$dir = $lang === 'fa' ? 'rtl' : 'ltr';

header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: public, max-age=3600');

echo json_encode([
    'name' => \Weather\t('app_name'),
    'short_name' => \Weather\t('app_name'),
    'description' => \Weather\t('manifest_desc'),
    'lang' => $lang,
    'dir' => $dir,
    'start_url' => 'index.php',
    'scope' => './',
    'display' => 'standalone',
    'background_color' => '#0b1220',
    'theme_color' => '#0b1220',
    'icons' => [
        ['src' => 'assets/icon.svg', 'sizes' => 'any', 'type' => 'image/svg+xml', 'purpose' => 'any'],
        ['src' => 'assets/icon-maskable.svg', 'sizes' => 'any', 'type' => 'image/svg+xml', 'purpose' => 'maskable'],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);