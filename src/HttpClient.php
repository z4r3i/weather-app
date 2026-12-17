<?php
declare(strict_types=1);

namespace Weather;

/**
 * کلاینت سادهٔ HTTP با cURL که JSON را decode می‌کند.
 * بدون کلید API: فقط Open-Meteo.
 */
class HttpClient
{
    public const TIMEOUT_SECONDS = 6;

    private int $timeout;

    public function __construct(int $timeout = self::TIMEOUT_SECONDS)
    {
        $this->timeout = max(1, min(30, $timeout));
    }

    /**
     * @param array<string, scalar|null> $params
     * @return array<string, mixed>
     */
    public function getJson(string $url, array $params = []): array
    {
        $target = $url . '?' . http_build_query($params);

        $body = function_exists('curl_init') ? $this->curlGet($target) : $this->streamGet($target);

        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            throw new WeatherException('پاسخ سرویس هوا JSON معتبر نیست.');
        }

        return $decoded;
    }

    private function curlGet(string $target): string
    {
        $handle = curl_init($target);
        if ($handle === false) {
            throw new WeatherException('کلاینت HTTP قابل‌ساخت نیست.');
        }

        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => $this->timeout,
            CURLOPT_USERAGENT => 'weather-app/1.0 (PHP)',
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $body = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $error = curl_error($handle);

        if ($body === false) {
            throw new WeatherException('اتصال به سرویس هوا برقرار نشد: ' . ($error !== '' ? $error : 'خطای ناشناخته'));
        }
        if ($status < 200 || $status >= 300) {
            throw new WeatherException('سرویس هوا پاسخ ' . $status . ' داد.');
        }

        return (string) $body;
    }

    /** جایگزین بدون cURL برای هاست‌هایی که افزونه curl را ندارند. */
    private function streamGet(string $target): string
    {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => $this->timeout,
                'follow_location' => 1,
                'max_redirects' => 4,
                'user_agent' => 'weather-app/1.0 (PHP)',
                'header' => "Accept: application/json\r\n",
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $body = @file_get_contents($target, false, $context);
        if ($body === false) {
            throw new WeatherException('اتصال به سرویس هوا برقرار نشد.');
        }

        foreach ($http_response_header ?? [] as $header) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $header, $matches)) {
                $status = (int) $matches[1];
                if ($status < 200 || $status >= 300) {
                    throw new WeatherException('سرویس هوا پاسخ ' . $status . ' داد.');
                }
            }
        }

        return $body;
    }
}
