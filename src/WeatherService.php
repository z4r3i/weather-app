<?php
declare(strict_types=1);

namespace Weather;

/**
 * سرویس هوا: جست‌وجوی مکان و دریافت پیش‌بینی از Open-Meteo (بدون کلید API).
 * دما همیشه از API به سانتی‌گراد خوانده می‌شود و تبدیل فارسی/فارنهایت در لایهٔ نمایش انجام می‌شود.
 */
class WeatherService
{
    public const FORECAST_URL = 'https://api.open-meteo.com/v1/forecast';
    public const GEOCODING_URL = 'https://geocoding-api.open-meteo.com/v1/search';
    public const AIR_QUALITY_URL = 'https://air-quality-api.open-meteo.com/v1/air-quality';
    public const CACHE_TTL_SECONDS = 600;
    public const MAX_DAYS = 7;
    public const MAX_HOURS = 24;

    private HttpClient $http;
    private string $cacheDir;

    public function __construct(HttpClient $http, string $cacheDir)
    {
        $this->http = $http;
        $this->cacheDir = $cacheDir;
    }

    /**
     * جست‌وجوی مکان. ورودی نامعتبر WeatherException می‌اندازد.
     * @return list<array{name: string, admin1: ?string, country: ?string, country_code: ?string, latitude: float, longitude: float, timezone: ?string}>
     */
    public function search(string $query, int $count = 6): array
    {
        $safe = valid_query($query);
        if ($safe === null) {
            throw new WeatherException(t('err_invalid_city'));
        }
        $count = max(1, min(10, $count));

        $payload = $this->cached('geo|' . $safe . '|' . $count, function () use ($safe, $count): array {
            return $this->http->getJson(self::GEOCODING_URL, [
                'name' => $safe,
                'count' => $count,
                'language' => 'en',
                'format' => 'json',
            ]);
        });

        $results = $payload['results'] ?? [];
        if (!is_array($results)) {
            return [];
        }

        $places = [];
        foreach ($results as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = isset($row['name']) ? (string) $row['name'] : '';
            if ($name === '') {
                continue;
            }
            $places[] = [
                'name' => $name,
                'admin1' => isset($row['admin1']) ? (string) $row['admin1'] : null,
                'country' => isset($row['country']) ? (string) $row['country'] : null,
                'country_code' => isset($row['country_code']) ? (string) $row['country_code'] : null,
                'latitude' => (float) ($row['latitude'] ?? 0),
                'longitude' => (float) ($row['longitude'] ?? 0),
                'timezone' => isset($row['timezone']) ? (string) $row['timezone'] : null,
            ];
        }

        return $places;
    }

    /** اولین نتیجهٔ جست‌وجو، یا null اگر چیزی پیدا نشد. */
    public function placeByName(string $query): ?array
    {
        $places = $this->search($query, 5);

        return $places[0] ?? null;
    }

    /**
     * پیش‌بینی کامل: وضعیت کنونی + ساعتی + روزانه.
     * @return array{
     *     latitude: float, longitude: float, timezone: string, utc_offset_seconds: int,
     *     current: array<string, mixed>, hourly: list<array<string, mixed>>, daily: list<array<string, mixed>>
     * }
     */
    public function forecast(float $latitude, float $longitude, int $days = self::MAX_DAYS): array
    {
        $lat = valid_latitude($latitude);
        $lon = valid_longitude($longitude);
        if ($lat === null || $lon === null) {
            throw new WeatherException(t('err_invalid_coords'));
        }
        $days = max(1, min(self::MAX_DAYS, $days));

        $payload = $this->cached('fc|' . $lat . '|' . $lon . '|' . $days, function () use ($lat, $lon, $days): array {
            return $this->http->getJson(self::FORECAST_URL, [
                'latitude' => $lat,
                'longitude' => $lon,
                'current' => implode(',', [
                    'temperature_2m', 'relative_humidity_2m', 'apparent_temperature', 'is_day',
                    'precipitation', 'weather_code', 'wind_speed_10m', 'wind_direction_10m',
                    'wind_gusts_10m', 'pressure_msl', 'cloud_cover',
                ]),
                'hourly' => implode(',', [
                    'temperature_2m', 'weather_code', 'precipitation_probability',
                    'wind_speed_10m', 'relative_humidity_2m', 'uv_index',
                ]),
                'daily' => implode(',', [
                    'weather_code', 'temperature_2m_max', 'temperature_2m_min', 'precipitation_sum',
                    'precipitation_probability_max', 'wind_speed_10m_max', 'uv_index_max',
                    'sunrise', 'sunset', 'moonrise', 'moonset', 'moon_phase',
                ]),
                'timezone' => 'auto',
                'forecast_days' => $days,
            ]);
        });

        $this->assertUsable($payload);

        return [
            'latitude' => $lat,
            'longitude' => $lon,
            'timezone' => (string) ($payload['timezone'] ?? 'UTC'),
            'utc_offset_seconds' => (int) ($payload['utc_offset_seconds'] ?? 0),
            'current' => $this->normalizeCurrent($payload['current'] ?? []),
            'hourly' => $this->normalizeHourly($payload['hourly'] ?? []),
            'daily' => $this->normalizeDaily($payload['daily'] ?? []),
        ];
    }

    /** کیفیت هوا؛ شاخص‌های اروپایی/آمریکایی + آلاینده‌های اصلی. */
    public function airQuality(float $latitude, float $longitude): array
    {
        $lat = valid_latitude($latitude);
        $lon = valid_longitude($longitude);
        if ($lat === null || $lon === null) {
            throw new WeatherException(t('err_invalid_coords'));
        }

        $payload = $this->cached('aq|' . $lat . '|' . $lon, function () use ($lat, $lon): array {
            return $this->http->getJson(self::AIR_QUALITY_URL, [
                'latitude' => $lat,
                'longitude' => $lon,
                'current' => 'us_aqi,european_aqi,pm2_5,pm10,ozone',
                'timezone' => 'auto',
            ]);
        });

        $current = is_array($payload['current'] ?? null) ? $payload['current'] : [];

        return [
            'us' => (int) ($current['us_aqi'] ?? 0),
            'eu' => (int) ($current['european_aqi'] ?? 0),
            'pm25' => (float) ($current['pm2_5'] ?? 0),
            'pm10' => (float) ($current['pm10'] ?? 0),
            'o3' => (float) ($current['ozone'] ?? 0),
        ];
    }

    /** ساعت‌های آینده از ساعت کنونی (حداکثر ۲۴ ساعت). */
    public static function upcomingHours(array $forecast, int $hours = self::MAX_HOURS): array
    {
        $hours = max(1, min(self::MAX_HOURS, $hours));
        $now = (string) ($forecast['current']['time'] ?? '');
        $hourly = $forecast['hourly'];

        $start = 0;
        foreach ($hourly as $index => $hour) {
            if ((string) ($hour['time'] ?? '') >= $now) {
                $start = $index;
                break;
            }
        }

        return array_slice($hourly, $start, $hours);
    }

    /**
     * فقط دادهٔ ساعتیِ ۲۴ ساعت آینده (برای endpoint JSON).
     * @return array{latitude: float, longitude: float, timezone: string, hourly: list<array<string, mixed>>}
     */
    public function hourly(float $latitude, float $longitude, int $hours = self::MAX_HOURS): array
    {
        $lat = valid_latitude($latitude);
        $lon = valid_longitude($longitude);
        if ($lat === null || $lon === null) {
            throw new WeatherException(t('err_invalid_coords'));
        }
        $hours = max(1, min(self::MAX_HOURS, $hours));

        $payload = $this->cached('hr|' . $lat . '|' . $lon . '|' . $hours, function () use ($lat, $lon, $hours): array {
            return $this->http->getJson(self::FORECAST_URL, [
                'latitude' => $lat,
                'longitude' => $lon,
                'current' => 'temperature_2m,weather_code,is_day',
                'hourly' => implode(',', [
                    'temperature_2m', 'weather_code', 'precipitation_probability',
                    'wind_speed_10m', 'relative_humidity_2m', 'uv_index',
                ]),
                'forecast_hours' => $hours,
                'timezone' => 'auto',
            ]);
        });

        $this->assertUsable($payload);

        return [
            'latitude' => $lat,
            'longitude' => $lon,
            'timezone' => (string) ($payload['timezone'] ?? 'UTC'),
            'hourly' => self::upcomingHours([
                'current' => $this->normalizeCurrent($payload['current'] ?? []),
                'hourly' => $this->normalizeHourly($payload['hourly'] ?? []),
            ]),
        ];
    }

    private function assertUsable(array $payload): void
    {
        if (($payload['error'] ?? false) === true) {
            $reason = isset($payload['reason']) ? (string) $payload['reason'] : t('err_service_reason');
            throw new WeatherException(t('err_service', ['reason' => $reason]));
        }
        if (!isset($payload['current']) && !isset($payload['hourly'])) {
            throw new WeatherException(t('err_no_data'));
        }
    }

    private function normalizeCurrent(mixed $current): array
    {
        if (!is_array($current)) {
            $current = [];
        }

        return [
            'time' => (string) ($current['time'] ?? ''),
            'is_day' => (bool) ($current['is_day'] ?? true),
            'temperature' => (float) ($current['temperature_2m'] ?? 0),
            'feels_like' => (float) ($current['apparent_temperature'] ?? 0),
            'humidity' => (int) ($current['relative_humidity_2m'] ?? 0),
            'precipitation' => (float) ($current['precipitation'] ?? 0),
            'code' => (int) ($current['weather_code'] ?? 0),
            'wind_speed' => (float) ($current['wind_speed_10m'] ?? 0),
            'wind_direction' => (float) ($current['wind_direction_10m'] ?? 0),
            'wind_gusts' => (float) ($current['wind_gusts_10m'] ?? 0),
            'pressure' => (float) ($current['pressure_msl'] ?? 0),
            'cloud_cover' => (int) ($current['cloud_cover'] ?? 0),
        ];
    }

    private function normalizeHourly(mixed $hourly): array
    {
        if (!is_array($hourly)) {
            return [];
        }

        $rows = [];
        $times = $hourly['time'] ?? [];
        if (!is_array($times)) {
            return [];
        }

        foreach ($times as $index => $time) {
            $rows[] = [
                'time' => (string) $time,
                'temperature' => (float) ($hourly['temperature_2m'][$index] ?? 0),
                'code' => (int) ($hourly['weather_code'][$index] ?? 0),
                'precipitation_probability' => (int) ($hourly['precipitation_probability'][$index] ?? 0),
                'wind_speed' => (float) ($hourly['wind_speed_10m'][$index] ?? 0),
                'humidity' => (int) ($hourly['relative_humidity_2m'][$index] ?? 0),
                'uv_index' => (float) ($hourly['uv_index'][$index] ?? 0),
            ];
        }

        return $rows;
    }

    private function normalizeDaily(mixed $daily): array
    {
        if (!is_array($daily)) {
            return [];
        }

        $rows = [];
        $times = $daily['time'] ?? [];
        if (!is_array($times)) {
            return [];
        }

        foreach ($times as $index => $time) {
            $rows[] = [
                'date' => (string) $time,
                'code' => (int) ($daily['weather_code'][$index] ?? 0),
                'temp_max' => (float) ($daily['temperature_2m_max'][$index] ?? 0),
                'temp_min' => (float) ($daily['temperature_2m_min'][$index] ?? 0),
                'precipitation' => (float) ($daily['precipitation_sum'][$index] ?? 0),
                'precipitation_probability' => (int) ($daily['precipitation_probability_max'][$index] ?? 0),
                'wind_max' => (float) ($daily['wind_speed_10m_max'][$index] ?? 0),
                'uv_max' => (float) ($daily['uv_index_max'][$index] ?? 0),
                'sunrise' => (string) ($daily['sunrise'][$index] ?? ''),
                'sunset' => (string) ($daily['sunset'][$index] ?? ''),
                'moonrise' => (string) ($daily['moonrise'][$index] ?? ''),
                'moonset' => (string) ($daily['moonset'][$index] ?? ''),
                'moon_phase' => (int) ($daily['moon_phase'][$index] ?? 0),
            ];
        }

        return $rows;
    }

    /** کشِ سادهٔ فایل‌محور با TTL؛ خرابی کش هرگز درخواست را شکست نمی‌دهد. */
    private function cached(string $key, callable $fetch): array
    {
        $path = $this->cachePath($key);

        if (is_file($path)) {
            $raw = @file_get_contents($path);
            if ($raw !== false) {
                $stored = json_decode($raw, true);
                if (is_array($stored) && (int) ($stored['expires'] ?? 0) > time() && isset($stored['data'])) {
                    return (array) $stored['data'];
                }
            }
        }

        $data = $fetch();

        @file_put_contents(
            $path,
            json_encode(['expires' => time() + self::CACHE_TTL_SECONDS, 'data' => $data], JSON_UNESCAPED_UNICODE)
        );

        return $data;
    }

    private function cachePath(string $key): string
    {
        if (!is_dir($this->cacheDir)) {
            @mkdir($this->cacheDir, 0775, true);
        }

        return rtrim($this->cacheDir, '/\\') . DIRECTORY_SEPARATOR . 'cache-' . md5($key) . '.json';
    }
}
