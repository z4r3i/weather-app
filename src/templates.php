<?php
declare(strict_types=1);

namespace Weather\Templates;

use function Weather\fmt_date;
use function Weather\fmt_date_short;
use function Weather\fmt_time;
use function Weather\hourly_metric_label;
use function Weather\moon_phase_name;
use function Weather\num;
use function Weather\pct_sign;
use function Weather\temp;
use function Weather\t;
use function Weather\weather_code;
use function Weather\wind_direction;
use const Weather\MOON_PHASE_ICONS;

/** escape برای هر متن که از بیرون می‌آید. */
function esc(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

/** کارت وضعیت کنونی. */
function current_card(array $place, array $current, string $units): string
{
    $meta = weather_code((int) $current['code'], (bool) $current['is_day']);
    $name = esc((string) ($place['name'] ?? '—'));
    $region = trim((string) ($place['admin1'] ?? '') . ' ' . (string) ($place['country'] ?? ''));

    $html = '<section class="current" aria-labelledby="current-heading">';
    $html .= '<span class="current__watermark" aria-hidden="true">' . $meta['icon'] . '</span>';
    $html .= '<h2 id="current-heading" class="current__place">' . $name . '</h2>';
    if ($region !== '') {
        $html .= '<p class="current__region">' . esc($region) . '</p>';
    }
    $html .= '<div class="current__main">';
    $html .= '<div class="current__icon" aria-hidden="true">' . $meta['icon'] . '</div>';
    $html .= '<div class="current__temp">' . temp((float) $current['temperature'], $units) . '</div>';
    $html .= '<div class="current__label">' . esc($meta['label']) . '</div>';
    $html .= '</div>';
    $html .= '<p class="current__updated">' . t('updated') . ': ' . fmt_time((string) $current['time'])
        . ' (' . fmt_date_short((string) $current['time']) . ')</p>';
    $html .= '</section>';

    return $html;
}

/** جدول جزئیات (دما، رطوبت، باد، فشار و…). */
function details_grid(array $current, array $today, string $units = 'c'): string
{
    $rows = [
        [t('feels_like'), temp((float) $current['feels_like'], $units)],
        [t('humidity'), num((int) $current['humidity']) . pct_sign()],
        [t('wind'), num((float) $current['wind_speed'], 1) . ' km/h ' . wind_direction((float) $current['wind_direction'])],
        [t('wind_gusts'), num((float) $current['wind_gusts'], 1) . ' km/h'],
        [t('pressure'), num((float) $current['pressure'], 0) . ' hPa'],
        [t('cloud_cover'), num((int) $current['cloud_cover']) . pct_sign()],
        [t('precipitation'), num((float) $current['precipitation'], 1) . ' mm'],
        [t('uv_index'), num((float) ($today['uv_max'] ?? 0), 1)],
    ];

    if (($today['sunrise'] ?? '') !== '') {
        $rows[] = [t('sunrise'), fmt_time((string) $today['sunrise'])];
    }
    if (($today['sunset'] ?? '') !== '') {
        $rows[] = [t('sunset'), fmt_time((string) $today['sunset'])];
    }

    $html = '<section class="details" aria-labelledby="details-heading">';
    $html .= '<h2 id="details-heading">' . t('details') . '</h2>';
    $html .= '<dl class="details__grid">';
    foreach ($rows as [$label, $value]) {
        $html .= '<div class="details__item"><dt>' . esc($label) . '</dt><dd>' . esc($value) . '</dd></div>';
    }
    $html .= '</dl>';
    $html .= '</section>';

    return $html;
}

/** نوار ساعت‌های آینده. */
function hourly_chart(array $hours, string $units): string
{
    if ($hours === []) {
        return '<section class="hourly" aria-labelledby="hourly-heading">'
            . '<h2 id="hourly-heading">' . t('next_24h') . '</h2>'
            . '<p class="empty">' . t('no_hourly_data') . '</p></section>';
    }

    $maxTemp = max(array_map(fn(array $h): float => (float) $h['temperature'], $hours));
    $minTemp = min(array_map(fn(array $h): float => (float) $h['temperature'], $hours));
    $span = max(1.0, $maxTemp - $minTemp);

    $html = '<section class="hourly" aria-labelledby="hourly-heading">';
    $html .= '<h2 id="hourly-heading">' . t('next_24h') . '</h2>';
    $html .= '<ul class="hourly__list">';
    foreach ($hours as $hour) {
        $meta = weather_code((int) $hour['code'], true);
        $ratio = ((float) $hour['temperature'] - $minTemp) / $span;
        $html .= '<li class="hourly__item">'
            . '<span class="hourly__time">' . fmt_time((string) $hour['time']) . '</span>'
            . '<span class="hourly__icon" aria-hidden="true">' . $meta['icon'] . '</span>'
            . '<span class="hourly__temp">' . temp((float) $hour['temperature'], $units) . '</span>'
            . '<span class="hourly__bar" style="--bar:' . max(6, round($ratio * 100)) . '%"></span>'
            . '<span class="hourly__rain">' . t('rain_chance', ['p' => num((int) $hour['precipitation_probability'])]) . '</span>'
            . '<span class="visually-hidden">' . esc($meta['label']) . '</span>'
            . '</li>';
    }
    $html .= '</ul>';
    $html .= '</section>';

    return $html;
}

/** جدول پیش‌بینی روزانه با تاریخِ زبانِ فعلی. */
function daily_table(array $days, string $units): string
{
    if ($days === []) {
        return '<section class="daily" aria-labelledby="daily-heading">'
            . '<h2 id="daily-heading">' . t('daily_forecast') . '</h2>'
            . '<p class="empty">' . t('no_daily_data') . '</p></section>';
    }

    $weekMin = min(array_map(fn(array $d): float => (float) $d['temp_min'], $days));
    $weekMax = max(array_map(fn(array $d): float => (float) $d['temp_max'], $days));
    $weekSpan = max(1.0, $weekMax - $weekMin);

    $html = '<section class="daily" aria-labelledby="daily-heading">';
    $html .= '<h2 id="daily-heading">' . t('daily_forecast') . '</h2>';
    $html .= '<div class="table-scroll"><table class="daily__table">';
    $html .= '<caption class="visually-hidden">' . t('forecast_n_days', ['n' => num(count($days))]) . '</caption>';
    $html .= '<thead><tr>'
        . '<th scope="col">' . t('col_day') . '</th><th scope="col">' . t('col_condition') . '</th>'
        . '<th scope="col">' . t('col_min') . '</th><th scope="col">' . t('col_max') . '</th>'
        . '<th scope="col">' . t('col_temp_range') . '</th>'
        . '<th scope="col">' . t('col_rain_chance') . '</th><th scope="col">' . t('col_precip_mm') . '</th>'
        . '<th scope="col">' . t('col_wind_kmh') . '</th><th scope="col">' . t('col_uv') . '</th>'
        . '</tr></thead><tbody>';

    foreach ($days as $day) {
        $meta = weather_code((int) $day['code'], true);
        $start = round(((float) $day['temp_min'] - $weekMin) / $weekSpan * 100, 1);
        $width = round(max(4.0, ((float) $day['temp_max'] - (float) $day['temp_min']) / $weekSpan * 100), 1);
        $bar = '<span class="range" aria-hidden="true"><span class="range__fill" style="--start:'
            . $start . '%;--width:' . $width . '%"></span></span>';
        $html .= '<tr>'
            . '<th scope="row">' . fmt_date((string) $day['date']) . '</th>'
            . '<td><span aria-hidden="true">' . $meta['icon'] . '</span> ' . esc($meta['label']) . '</td>'
            . '<td class="is-min">' . temp((float) $day['temp_min'], $units) . '</td>'
            . '<td class="is-max">' . temp((float) $day['temp_max'], $units) . '</td>'
            . '<td>' . $bar . '</td>'
            . '<td>' . num((int) $day['precipitation_probability']) . pct_sign() . '</td>'
            . '<td>' . num((float) $day['precipitation'], 1) . '</td>'
            . '<td>' . num((float) $day['wind_max'], 1) . '</td>'
            . '<td>' . num((float) $day['uv_max'], 1) . '</td>'
            . '</tr>';
    }

    $html .= '</tbody></table></div></section>';

    return $html;
}

/** نمودار SVG معیارهای ساعتی؛ راست‌به‌چپ مثل کارت‌ها، با tooltip بومی. */
function hourly_curve(array $hours, string $units, string $metric): string
{
    $title = hourly_metric_label($metric);
    if (count($hours) < 2) {
        return '<section class="curve" aria-labelledby="curve-heading">'
            . '<h2 id="curve-heading">' . t('hourly_chart') . '</h2>'
            . '<p class="empty">' . t('not_enough_hourly') . '</p></section>';
    }

    $extract = function (array $h) use ($metric, $units): array {
        switch ($metric) {
            case 'wind':
                $v = (float) $h['wind_speed'];
                return [$v, num($v, 1) . ' km/h'];
            case 'humidity':
                $v = (float) $h['humidity'];
                return [$v, num($v) . pct_sign()];
            case 'rain':
                $v = (float) $h['precipitation_probability'];
                return [$v, num($v) . pct_sign()];
            case 'uv':
                $v = (float) $h['uv_index'];
                return [$v, num($v, 1)];
            default:
                $v = $units === 'f' ? (float) $h['temperature'] * 9 / 5 + 32 : (float) $h['temperature'];
                return [$v, temp((float) $h['temperature'], $units)];
        }
    };

    $points = [];
    foreach ($hours as $i => $h) {
        [$value, $label] = $extract($h);
        $points[] = ['i' => $i, 'v' => $value, 'label' => $label, 'time' => fmt_time((string) $h['time'])];
    }

    $values = array_column($points, 'v');
    $min = min($values);
    $max = max($values);
    $pad = max(0.5, ($max - $min) * 0.12);
    $lo = $min - $pad;
    $hi = $max + $pad;

    $W = 720;
    $H = 240;
    $padR = 56; // برچسب محور مقدار، سمت راست (RTL)
    $padL = 10;
    $top = 26;
    $baseY = $H - 36;
    $plotW = $W - $padR - $padL;

    // ساعت اول در سمت راست؛ برای n نقطه فاصله = plotW/(n-1)
    $x = fn(int $i): float => round($W - $padR - $i * ($plotW / (count($points) - 1)), 1);
    $y = fn(float $v): float => round($top + (1 - ($v - $lo) / max(0.001, $hi - $lo)) * ($baseY - $top), 1);

    $minIdx = array_search($min, $values, true);
    $maxIdx = array_search($max, $values, true);

    $line = '';
    $area = 'M ' . $x(0) . ' ' . $y($points[0]['v']);
    foreach ($points as $p) {
        $line .= ($line === '' ? 'M ' : ' L ') . $x($p['i']) . ' ' . $y($p['v']);
        $area .= ' L ' . $x($p['i']) . ' ' . $y($p['v']);
    }
    $area .= ' L ' . $x(count($points) - 1) . ' ' . $baseY . ' L ' . $x(0) . ' ' . $baseY . ' Z';

    $html = '<section class="curve" aria-labelledby="curve-heading">';
    $html .= '<h2 id="curve-heading">' . esc(t('chart_24h', ['metric' => $title])) . '</h2>';
    $html .= '<div class="curve__scroll"><svg viewBox="0 0 ' . $W . ' ' . $H . '" role="img"'
        . ' aria-label="' . esc(t('chart_aria', ['metric' => $title])) . '">'
        . '<defs><linearGradient id="area-grad" x1="0" y1="0" x2="0" y2="1">'
        . '<stop offset="0" stop-color="var(--accent)" stop-opacity="0.35"/>'
        . '<stop offset="1" stop-color="var(--accent)" stop-opacity="0"/>'
        . '</linearGradient></defs>';

    foreach ([$min, ($min + $max) / 2, $max] as $gv) {
        $gy = $y($gv);
        $html .= '<line x1="' . $padL . '" y1="' . $gy . '" x2="' . ($W - $padR + 4) . '" y2="' . $gy . '" class="curve__grid"/>';
        $html .= '<text x="' . ($W - $padR + 10) . '" y="' . ($gy + 4) . '" class="curve__label">'
            . esc(num($gv, $metric === 'temp' || $metric === 'uv' || $metric === 'wind' ? 1 : 0)) . '</text>';
    }

    $html .= '<path d="' . $area . '" class="curve__area"/>';
    $html .= '<path d="' . $line . '" class="curve__line"/>';

    foreach ($points as $p) {
        $px = $x($p['i']);
        $py = $y($p['v']);
        $now = $p['i'] === 0 ? ' curve__dot--now' : '';
        $html .= '<circle cx="' . $px . '" cy="' . $py . '" r="4.5" class="curve__dot' . $now . '">'
            . '<title>' . esc($p['time'] . ' · ' . $p['label']) . '</title></circle>';
        if ($p['i'] === $minIdx || $p['i'] === $maxIdx) {
            $above = $p['i'] === $maxIdx;
            $html .= '<text x="' . $px . '" y="' . ($above ? $py - 12 : $py + 20) . '" class="curve__peak">'
                . esc($p['label']) . '</text>';
        }
        if ($p['i'] % 3 === 0) {
            $html .= '<text x="' . $px . '" y="' . ($baseY + 22) . '" class="curve__label curve__label--time">'
                . esc($p['time']) . '</text>';
        }
    }

    $html .= '</svg></div></section>';

    return $html;
}

/** کارت کیفیت هوا (AQI) با رنگ‌بندی شاخص آمریکا. */
function aqi_card(array $aqi): string
{
    $us = (int) $aqi['us'];
    if ($us <= 50) {
        [$level, $cls] = [t('aqi_good'), 'good'];
    } elseif ($us <= 100) {
        [$level, $cls] = [t('aqi_moderate'), 'moderate'];
    } elseif ($us <= 150) {
        [$level, $cls] = [t('aqi_sensitive'), 'sensitive'];
    } elseif ($us <= 200) {
        [$level, $cls] = [t('aqi_unhealthy'), 'unhealthy'];
    } elseif ($us <= 300) {
        [$level, $cls] = [t('aqi_very_unhealthy'), 'very-unhealthy'];
    } else {
        [$level, $cls] = [t('aqi_hazardous'), 'hazardous'];
    }

    $html = '<section class="aqi aqi--' . $cls . '" aria-labelledby="aqi-heading">';
    $html .= '<h2 id="aqi-heading">' . t('air_quality') . '</h2>';
    $html .= '<div class="aqi__main"><span class="aqi__num">' . num($us) . '</span>'
        . '<span class="aqi__level">' . esc($level) . ' (US AQI)</span></div>';
    $html .= '<dl class="aqi__grid">'
        . '<div><dt>PM2.5</dt><dd>' . num((float) $aqi['pm25'], 1) . ' µg/m³</dd></div>'
        . '<div><dt>PM10</dt><dd>' . num((float) $aqi['pm10'], 1) . ' µg/m³</dd></div>'
        . '<div><dt>' . t('ozone') . '</dt><dd>' . num((float) $aqi['o3'], 0) . ' µg/m³</dd></div>'
        . '</dl></section>';

    return $html;
}

/** هشدارهای باد/بارش/دما/UV بر آستانه‌های ساده، با رنگ‌بندی. */
function alerts(array $current, array $today): string
{
    $items = [];
    $code = (int) $current['code'];

    if ($code >= 95) {
        $items[] = ['storm', '⛈️', t('alert_storm')];
    }
    if (in_array($code, [71, 73, 75, 77, 85, 86], true)) {
        $items[] = ['snow', '❄️', t('alert_snow')];
    }
    $gusts = (float) $current['wind_gusts'];
    if ($gusts >= 50) {
        $items[] = ['wind', '💨', t('alert_wind', ['g' => num($gusts, 0)])];
    }
    $rainChance = (int) ($today['precipitation_probability'] ?? 0);
    $rainMm = (float) ($today['precipitation'] ?? 0);
    if ($rainChance >= 60 || $rainMm >= 5) {
        $items[] = ['rain', '🌧️', t('alert_rain', ['p' => num($rainChance), 'mm' => num($rainMm, 1)])];
    }
    $tempMax = (float) ($today['temp_max'] ?? 0);
    $tempMin = (float) ($today['temp_min'] ?? 0);
    if ($tempMax >= 40) {
        $items[] = ['heat', '🔥', t('alert_heat', ['t' => num($tempMax, 1)])];
    } elseif ($tempMin <= -5) {
        $items[] = ['cold', '🧊', t('alert_cold', ['t' => num($tempMin, 1)])];
    }
    $uv = (float) ($today['uv_max'] ?? 0);
    if ($uv >= 9) {
        $items[] = ['uv', '🕶️', t('alert_uv', ['uv' => num($uv, 1)])];
    }

    if ($items === []) {
        return '';
    }

    $html = '<section class="alerts" aria-label="' . esc(t('weather_alerts')) . '" role="status">';
    foreach ($items as [$kind, $icon, $text]) {
        $html .= '<p class="alert alert--' . $kind . '"><span aria-hidden="true">' . $icon . '</span> '
            . esc($text) . '</p>';
    }
    $html .= '</section>';

    return $html;
}

/** کمان مسیر آسمان: خورشید در روز، ماه در شب (SVG). */
function sun_arc(array $days, array $current): string
{
    $today = $days[0] ?? [];
    $sunrise = (string) ($today['sunrise'] ?? '');
    $sunset = (string) ($today['sunset'] ?? '');
    if (strlen($sunrise) < 16 || strlen($sunset) < 16) {
        return '';
    }

    $toMinutes = function (string $iso): int {
        return (int) substr($iso, 11, 2) * 60 + (int) substr($iso, 14, 2);
    };

    $sunriseMin = $toMinutes($sunrise);
    $sunsetMin = $toMinutes($sunset);
    $nowMin = $toMinutes((string) ($current['time'] ?? '00:00'));
    $span = max(1, $sunsetMin - $sunriseMin);
    $progress = ($nowMin - $sunriseMin) / $span;
    $isDay = $progress >= 0 && $progress <= 1;

    $arc = 'M 20 95 Q 160 -35 300 95';
    $html = '<section class="sunarc' . ($isDay ? '' : ' sunarc--moon') . '" aria-labelledby="sunarc-heading">';
    $html .= '<h2 id="sunarc-heading">' . ($isDay ? t('sun_path') : t('moon_path')) . '</h2>';
    $html .= '<div class="sunarc__wrap">';
    $html .= '<svg viewBox="0 0 320 110" role="img" aria-label="'
        . esc($isDay ? t('sun_path_aria') : t('moon_path_aria')) . '">';
    $html .= '<line x1="10" y1="95" x2="310" y2="95" class="sunarc__horizon"/>';
    $html .= '<path d="' . $arc . '" pathLength="100" class="sunarc__track"/>';

    // منحنی درجهٔ دوم P0=(20,95) P1=(160,-35) P2=(300,95)
    $point = static function (float $t): array {
        $a = (1 - $t) * (1 - $t);
        $b = 2 * (1 - $t) * $t;
        $c = $t * $t;
        return [$a * 20 + $b * 160 + $c * 300, $a * 95 + $b * -35 + $c * 95];
    };

    if ($isDay) {
        $t = min(1.0, max(0.0, $progress));
        $html .= '<path d="' . $arc . '" pathLength="100" class="sunarc__done" style="stroke-dasharray:'
            . round($t * 100, 1) . ' 100"/>';
        [$x, $y] = $point($t);
        $html .= '<circle cx="' . round($x, 1) . '" cy="' . round($y, 1) . '" r="9" class="sunarc__sun"/>';
    } else {
        $moon = moon_window($days, $nowMin);
        if ($moon === null) {
            $html .= '<circle cx="160" cy="104" r="7" class="sunarc__moon"/>';
        } else {
            $t = $moon['progress'];
            $html .= '<path d="' . $arc . '" pathLength="100" class="sunarc__done" style="stroke-dasharray:'
                . round($t * 100, 1) . ' 100"/>';
            [$x, $y] = $point($t);
            $html .= '<circle cx="' . round($x, 1) . '" cy="' . round($y, 1) . '" r="8" class="sunarc__moon"/>';
        }
    }

    $html .= '<circle cx="20" cy="95" r="3.5" class="sunarc__mark"/><circle cx="300" cy="95" r="3.5" class="sunarc__mark"/>';
    $html .= '</svg>';

    if ($isDay) {
        $status = t('sun_progress', ['p' => num((int) round(min(1.0, max(0.0, $progress)) * 100))]);
        $legend = '🌅 ' . t('sunrise') . ' ' . fmt_time($sunrise) . ' · 🌇 ' . t('sunset') . ' ' . fmt_time($sunset);
    } else {
        $moon = moon_window($days, $nowMin);
        if ($moon === null) {
            $status = t('moon_below');
            $legend = '';
        } else {
            $phaseIndex = (int) $moon['phase'] % 8;
            $status = t('moon_progress', ['p' => num((int) round($moon['progress'] * 100))]);
            $legend = MOON_PHASE_ICONS[$phaseIndex] . ' ' . esc(moon_phase_name((int) $moon['phase']))
                . ' · ' . t('illumination', ['p' => num((int) $moon['illumination'])])
                . ' · 🌙 ' . t('moonrise_label') . ' ' . fmt_time($moon['rise'])
                . ' · ' . t('moonset_label') . ' ' . fmt_time($moon['set']);
        }
    }

    $html .= '<p class="sunarc__legend">' . $legend
        . ($legend === '' ? '' : ' · ')
        . '<span class="sunarc__status">' . esc($status) . '</span></p>';
    $html .= '</div></section>';

    return $html;
}

/** پنجرهٔ طلوع تا غروب ماه که «اکنون» داخل آن است (شب‌های متصل به نیمهٔ قبل از نیمروز). */
function moon_window(array $days, int $nowMin): ?array
{
    foreach ($days as $day) {
        $rise = (string) ($day['moonrise'] ?? '');
        $set = (string) ($day['moonset'] ?? '');
        if (strlen($rise) < 16 || strlen($set) < 16) {
            continue;
        }

        $riseMin = (int) substr($rise, 11, 2) * 60 + (int) substr($rise, 14, 2);
        $setMin = (int) substr($set, 11, 2) * 60 + (int) substr($set, 14, 2);

        if ($setMin > $riseMin) {
            $inside = $nowMin >= $riseMin && $nowMin <= $setMin;
            $elapsed = $nowMin - $riseMin;
            $span = $setMin - $riseMin;
        } else {
            // از نیمهٔ شب می‌گذرد: طلوع امشب، غروب فردا صبح
            $inside = $nowMin >= $riseMin || $nowMin <= $setMin;
            $elapsed = ($nowMin - $riseMin + 1440) % 1440;
            $span = ($setMin - $riseMin + 1440) % 1440;
        }

        if ($inside && $span > 0) {
            $phase = (int) ($day['moon_phase'] ?? 0);
            return [
                'progress' => min(1.0, max(0.0, $elapsed / $span)),
                'rise' => $rise,
                'set' => $set,
                'phase' => $phase,
                'illumination' => \Weather\moon_illumination($phase),
            ];
        }
    }

    return null;
}

/** پیام بارگذاری/خطای قابل‌خواندن برای صفحهٔ اصلی و اسکرین‌readerها. */
function notice(string $message, string $level = 'error'): string
{
    $class = $level === 'ok' ? 'notice notice--ok' : 'notice notice--error';
    $role = $level === 'ok' ? 'status' : 'alert';

    return '<p class="' . $class . '" role="' . $role . '">' . esc($message) . '</p>';
}