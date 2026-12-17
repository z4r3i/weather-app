<?php
declare(strict_types=1);

namespace Weather;

/**
 * زبانهٔ سه‌زبانهٔ برنامه (فارسی/انگلیسی/روسی).
 * تشخیص زبان: پارامتر ?lang= ← کوکی aw-lang ← پیش‌فرض فارسی.
 */

const LANGS = ['fa', 'en', 'ru'];
const DEFAULT_LANG = 'fa';

/** تشخیص زبان رابط از روی ?lang= یا کوکی. */
function detect_lang(): string
{
    $fromQuery = $_GET['lang'] ?? '';
    if (is_string($fromQuery) && in_array($fromQuery, LANGS, true)) {
        return $fromQuery;
    }
    $fromCookie = $_COOKIE['aw-lang'] ?? '';
    if (is_string($fromCookie) && in_array($fromCookie, LANGS, true)) {
        return $fromCookie;
    }
    return DEFAULT_LANG;
}

/** زبان فعلی درخواست (یک‌بار تشخیص داده و کش می‌شود). */
function lang(): string
{
    static $current = null;
    if ($current === null) {
        $current = detect_lang();
    }
    return $current;
}

/**
 * ترجمهٔ یک کلید. اگر کلید در زبان فعلی نبود، به فارسی برمی‌گردد و اگر آن هم نبود، خودِ کلید.
 * @param array<string, string|int|float> $replacements جای‌گذارهایی مثل {query}
 */
function t(string $key, array $replacements = []): string
{
    $lang = lang();
    $strings = I18N[$lang] ?? I18N[DEFAULT_LANG];
    $text = $strings[$key] ?? I18N[DEFAULT_LANG][$key] ?? $key;

    if ($replacements !== []) {
        $search = [];
        $replace = [];
        foreach ($replacements as $name => $value) {
            $search[] = '{' . $name . '}';
            $replace[] = (string) $value;
        }
        $text = str_replace($search, $replace, $text);
    }

    return $text;
}

/**
 * واژه‌نامهٔ سه‌زبانه. کلیدها مسطح‌اند و جای‌گذار با {name} نوشته می‌شود.
 * @var array<string, array<string, string>>
 */
const I18N = [
    'fa' => [
        // سرصفحه و جست‌وجو
        'app_name' => 'آب‌وهوا',
        'tagline' => 'داده از Open-Meteo',
        'manifest_desc' => 'پیش‌بینی آب‌وهوا با دادهٔ Open-Meteo، بدون کلید API',
        'search_label' => 'نام شهر',
        'search_placeholder' => 'نام شهر (فارسی یا انگلیسی)',
        'search_button' => 'جست‌وجو',
        'my_location' => 'موقعیت من',
        'my_location_title' => 'نمایش آب‌وهوای محل فعلی من',
        'suggest_help' => 'پیشنهاد شهرها هنگام تایپ نمایش داده می‌شود.',
        'temp_unit' => 'واحد دما',
        'share' => 'هم‌رسانی',
        'theme_toggle_title' => 'تغییر تم روشن/تاریک',
        'theme' => 'تم',
        'world_cities' => 'شهرهای مهم جهان',
        'city_list' => 'شهرها',
        'language' => 'زبان',

        // متای پیش‌بینی و حالت خالی
        'timezone_label' => 'منطقهٔ زمانی',
        'forecast_days' => 'روز پیش‌بینی',
        'server_cache' => 'کش سرور',
        'minutes' => 'دقیقه',
        'empty_state' => 'هنوز داده‌ای نمایش داده نشده؛ یک شهر را جست‌وجو کنید.',
        'custom_location' => 'مکان دلخواه',
        'city_not_found' => 'شهری با نام «{query}» پیدا نشد؛ نام انگلیسی بنویسید یا یکی از شهرهای فهرست را انتخاب کنید.',

        // فوتر
        'json_forecast' => 'پیش‌بینی JSON',
        'json_hourly' => 'ساعتی JSON',
        'json_place' => 'جست‌وجوی مکان',
        'credit' => 'ساخته شده توسط Amir Mahdi Zarei',

        // کارت کنونی و جزئیات
        'updated' => 'به‌روزرسانی',
        'details' => 'جزئیات',
        'feels_like' => 'احساس دما',
        'humidity' => 'رطوبت',
        'wind' => 'باد',
        'wind_gusts' => 'حداکثر باد',
        'pressure' => 'فشار هوا',
        'cloud_cover' => 'پوشش ابر',
        'precipitation' => 'بارش',
        'uv_index' => 'اشعه UV',
        'sunrise' => 'طلوع',
        'sunset' => 'غروب',

        // نمودار ساعتی
        'next_24h' => '۲۴ ساعت آینده',
        'no_hourly_data' => 'دادهٔ ساعتی در دسترس نیست.',
        'rain_chance' => 'باران {p}٪',
        'hourly_chart' => 'نمودار ساعتی',
        'not_enough_hourly' => 'دادهٔ ساعتی برای نمودار کافی نیست.',
        'chart_24h' => 'نمودار ۲۴ ساعت آینده — {metric}',
        'chart_aria' => 'نمودار {metric} بیست‌وچهار ساعت آینده',
        'metricbar_label' => 'معیار نمودار ساعتی',

        // جدول روزانه
        'daily_forecast' => 'پیش‌بینی روزانه',
        'no_daily_data' => 'دادهٔ روزانه در دسترس نیست.',
        'forecast_n_days' => 'پیش‌بینی {n} روز آینده',
        'col_day' => 'روز',
        'col_condition' => 'حالت',
        'col_min' => 'کمینه',
        'col_max' => 'بیشینه',
        'col_temp_range' => 'دامنه دما',
        'col_rain_chance' => 'احتمال باران',
        'col_precip_mm' => 'بارش (mm)',
        'col_wind_kmh' => 'باد (km/h)',
        'col_uv' => 'UV',

        // کیفیت هوا
        'air_quality' => 'کیفیت هوا',
        'aqi_good' => 'پاک',
        'aqi_moderate' => 'سالم',
        'aqi_sensitive' => 'ناسالم برای گروه‌های حساس',
        'aqi_unhealthy' => 'ناسالم',
        'aqi_very_unhealthy' => 'بسیار ناسالم',
        'aqi_hazardous' => 'خطرناک',
        'ozone' => 'اوزون',

        // هشدارها
        'weather_alerts' => 'هشدارهای هوا',
        'alert_storm' => 'رعد و برق فعال است؛ از فضای باز پرهیز کنید.',
        'alert_snow' => 'بارش برف؛ احتمال لغزندگی جاده‌ها.',
        'alert_wind' => 'وزش باد شدید تا {g} km/h.',
        'alert_rain' => 'بارش قابل‌توجه امروز: {p}٪ احتمال، {mm} mm.',
        'alert_heat' => 'هوای گرم؛ بیشینه {t} درجه — آب کافی همراه داشته باشید.',
        'alert_cold' => 'سخت‌گیری شبانه؛ کمینه {t} درجه.',
        'alert_uv' => 'اشعه UV بسیار شدید ({uv})؛ ضدآفتاب لازم است.',

        // کمان آسمان
        'sun_path' => 'مسیر خورشید',
        'moon_path' => 'مسیر ماه',
        'sun_path_aria' => 'نقشهٔ مسیر خورشید بین طلوع و غروب',
        'moon_path_aria' => 'نقشهٔ مسیر ماه بین طلوع و غروب ماه',
        'sun_progress' => 'خورشید در {p}٪ مسیر روز',
        'moon_below' => 'ماه زیر افق نیست',
        'moon_progress' => 'ماه در {p}٪ مسیر',
        'illumination' => 'روشنایی {p}٪',
        'moonrise_label' => 'طلوع ماه',
        'moonset_label' => 'غروب ماه',

        // معیارهای نمودار ساعتی
        'metric_temp' => 'دما',
        'metric_wind' => 'باد',
        'metric_humidity' => 'رطوبت',
        'metric_rain' => 'احتمال باران',
        'metric_uv' => 'اشعه UV',
        'unknown' => 'ناشناس',

        // خطاهای API
        'err_src_missing' => 'پوشهٔ src پیدا نشد؛ آن را داخل همین پوشه یا یک پوشهٔ بالاتر قرار دهید.',
        'err_invalid_city' => 'نام شهر نامعتبر است.',
        'err_invalid_coords' => 'مختصات نامعتبر است.',
        'err_service' => 'سرویس هوا: {reason}',
        'err_service_reason' => 'پاسخ خطای سرویس هوا',
        'err_no_data' => 'سرویس هوا دادهٔ قابل‌استفاده نداد.',
        'err_place_not_found' => 'مکانی با این نام پیدا نشد.',
        'err_need_latlon_q' => 'پارامتر lat و lon یا q لازم است.',
        'err_need_latlon_q_hourly' => 'پارامتر lat و lon (عدد) یا q لازم است.',
        'err_need_q' => 'پارامتر q (۱ تا ۶۰ نویسه) لازم است.',
        'err_no_place' => 'مکانی پیدا نشد.',

        // سمت کلاینت (app.js)
        'copied' => '✓ کپی شد',
        'copy_failed' => '✗ کپی نشد',
        'locating' => 'در حال یافتن موقعیت…',
        'geo_failed' => 'دسترسی به موقعیت ممکن نشد؛ نام شهر را وارد کنید.',
        'suggest_none' => 'مکانی با این نام پیدا نشد.',
        'searching' => 'در حال جست‌وجو…',
        'request_failed' => 'پاسخ ناموفق: {status}',
        'search_failed' => 'جست‌وجو ناموفق بود: {message}',
        'unknown_error' => 'خطای ناشناخته',
        'region_sep' => '، ',

        // آفلاین (sw.js)
        'offline' => 'آفلاین هستید.',

        // سوییچر زبان
        'lang_fa' => 'فارسی',
        'lang_en' => 'English',
        'lang_ru' => 'Русский',
    ],

    'en' => [
        'app_name' => 'Weather',
        'tagline' => 'Data from Open-Meteo',
        'manifest_desc' => 'Weather forecast powered by Open-Meteo data, no API key required',
        'search_label' => 'City name',
        'search_placeholder' => 'City name (English or Persian)',
        'search_button' => 'Search',
        'my_location' => 'My location',
        'my_location_title' => 'Show weather for my current location',
        'suggest_help' => 'City suggestions appear as you type.',
        'temp_unit' => 'Temperature unit',
        'share' => 'Share',
        'theme_toggle_title' => 'Toggle light/dark theme',
        'theme' => 'Theme',
        'world_cities' => 'Major world cities',
        'city_list' => 'Cities',
        'language' => 'Language',

        'timezone_label' => 'Timezone',
        'forecast_days' => 'forecast days',
        'server_cache' => 'Server cache',
        'minutes' => 'min',
        'empty_state' => 'No data shown yet; search for a city.',
        'custom_location' => 'Custom location',
        'city_not_found' => 'No city named "{query}" found; type the English name or pick a city from the list.',

        'json_forecast' => 'JSON forecast',
        'json_hourly' => 'Hourly JSON',
        'json_place' => 'Place search',
        'credit' => 'Made by Amir Mahdi Zarei',

        'updated' => 'Updated',
        'details' => 'Details',
        'feels_like' => 'Feels like',
        'humidity' => 'Humidity',
        'wind' => 'Wind',
        'wind_gusts' => 'Gusts',
        'pressure' => 'Pressure',
        'cloud_cover' => 'Cloud cover',
        'precipitation' => 'Precipitation',
        'uv_index' => 'UV index',
        'sunrise' => 'Sunrise',
        'sunset' => 'Sunset',

        'next_24h' => 'Next 24 hours',
        'no_hourly_data' => 'No hourly data available.',
        'rain_chance' => 'Rain {p}%',
        'hourly_chart' => 'Hourly chart',
        'not_enough_hourly' => 'Not enough hourly data for the chart.',
        'chart_24h' => 'Next 24 hours chart — {metric}',
        'chart_aria' => '{metric} chart for the next 24 hours',
        'metricbar_label' => 'Hourly chart metric',

        'daily_forecast' => 'Daily forecast',
        'no_daily_data' => 'No daily data available.',
        'forecast_n_days' => '{n}-day forecast',
        'col_day' => 'Day',
        'col_condition' => 'Condition',
        'col_min' => 'Min',
        'col_max' => 'Max',
        'col_temp_range' => 'Temp range',
        'col_rain_chance' => 'Rain chance',
        'col_precip_mm' => 'Precip (mm)',
        'col_wind_kmh' => 'Wind (km/h)',
        'col_uv' => 'UV',

        'air_quality' => 'Air quality',
        'aqi_good' => 'Good',
        'aqi_moderate' => 'Moderate',
        'aqi_sensitive' => 'Unhealthy for sensitive groups',
        'aqi_unhealthy' => 'Unhealthy',
        'aqi_very_unhealthy' => 'Very unhealthy',
        'aqi_hazardous' => 'Hazardous',
        'ozone' => 'Ozone',

        'weather_alerts' => 'Weather alerts',
        'alert_storm' => 'Thunderstorm active; avoid open areas.',
        'alert_snow' => 'Snowfall; roads may be slippery.',
        'alert_wind' => 'Strong winds up to {g} km/h.',
        'alert_rain' => 'Significant rain today: {p}% chance, {mm} mm.',
        'alert_heat' => 'Hot weather; high {t}° — stay hydrated.',
        'alert_cold' => 'Severe cold; low {t}°.',
        'alert_uv' => 'Very high UV ({uv}); sunscreen needed.',

        'sun_path' => 'Sun path',
        'moon_path' => 'Moon path',
        'sun_path_aria' => 'Sun path map between sunrise and sunset',
        'moon_path_aria' => 'Moon path map between moonrise and moonset',
        'sun_progress' => 'Sun {p}% through the day',
        'moon_below' => 'Moon is below the horizon',
        'moon_progress' => 'Moon {p}% through its path',
        'illumination' => 'Illumination {p}%',
        'moonrise_label' => 'Moonrise',
        'moonset_label' => 'Moonset',

        'metric_temp' => 'Temperature',
        'metric_wind' => 'Wind',
        'metric_humidity' => 'Humidity',
        'metric_rain' => 'Rain chance',
        'metric_uv' => 'UV index',
        'unknown' => 'Unknown',

        'err_src_missing' => 'src folder not found; place it inside this folder or one level up.',
        'err_invalid_city' => 'Invalid city name.',
        'err_invalid_coords' => 'Invalid coordinates.',
        'err_service' => 'Weather service: {reason}',
        'err_service_reason' => 'Weather service error response',
        'err_no_data' => 'Weather service returned no usable data.',
        'err_place_not_found' => 'No place found with this name.',
        'err_need_latlon_q' => 'The lat and lon parameters or q are required.',
        'err_need_latlon_q_hourly' => 'The lat and lon (numeric) parameters or q are required.',
        'err_need_q' => 'The q parameter (1–60 characters) is required.',
        'err_no_place' => 'No place found.',

        'copied' => '✓ Copied',
        'copy_failed' => '✗ Copy failed',
        'locating' => 'Locating…',
        'geo_failed' => 'Location access failed; enter a city name.',
        'suggest_none' => 'No place found with this name.',
        'searching' => 'Searching…',
        'request_failed' => 'Failed response: {status}',
        'search_failed' => 'Search failed: {message}',
        'unknown_error' => 'Unknown error',
        'region_sep' => ', ',

        'offline' => 'You are offline.',

        'lang_fa' => 'فارسی',
        'lang_en' => 'English',
        'lang_ru' => 'Русский',
    ],

    'ru' => [
        'app_name' => 'Погода',
        'tagline' => 'Данные Open-Meteo',
        'manifest_desc' => 'Прогноз погоды на данных Open-Meteo, без ключа API',
        'search_label' => 'Название города',
        'search_placeholder' => 'Название города (на английском или фарси)',
        'search_button' => 'Поиск',
        'my_location' => 'Моё местоположение',
        'my_location_title' => 'Показать погоду для моего текущего местоположения',
        'suggest_help' => 'Подсказки городов появляются при вводе.',
        'temp_unit' => 'Единица температуры',
        'share' => 'Поделиться',
        'theme_toggle_title' => 'Переключить светлую/тёмную тему',
        'theme' => 'Тема',
        'world_cities' => 'Крупные города мира',
        'city_list' => 'Города',
        'language' => 'Язык',

        'timezone_label' => 'Часовой пояс',
        'forecast_days' => 'дней прогноза',
        'server_cache' => 'Кэш сервера',
        'minutes' => 'мин',
        'empty_state' => 'Данных пока нет; найдите город.',
        'custom_location' => 'Произвольное место',
        'city_not_found' => 'Город «{query}» не найден; введите название на английском или выберите город из списка.',

        'json_forecast' => 'JSON-прогноз',
        'json_hourly' => 'JSON-почасовой',
        'json_place' => 'Поиск места',
        'credit' => 'Создано Amir Mahdi Zarei',

        'updated' => 'Обновлено',
        'details' => 'Подробно',
        'feels_like' => 'Ощущается как',
        'humidity' => 'Влажность',
        'wind' => 'Ветер',
        'wind_gusts' => 'Порывы',
        'pressure' => 'Давление',
        'cloud_cover' => 'Облачность',
        'precipitation' => 'Осадки',
        'uv_index' => 'УФ-индекс',
        'sunrise' => 'Восход',
        'sunset' => 'Закат',

        'next_24h' => 'Следующие 24 часа',
        'no_hourly_data' => 'Почасовых данных нет.',
        'rain_chance' => 'Дождь {p}%',
        'hourly_chart' => 'Почасовой график',
        'not_enough_hourly' => 'Недостаточно почасовых данных для графика.',
        'chart_24h' => 'График на 24 часа — {metric}',
        'chart_aria' => 'График {metric} на следующие 24 часа',
        'metricbar_label' => 'Метрика почасового графика',

        'daily_forecast' => 'Дневной прогноз',
        'no_daily_data' => 'Дневных данных нет.',
        'forecast_n_days' => 'Прогноз на {n} дней',
        'col_day' => 'День',
        'col_condition' => 'Состояние',
        'col_min' => 'Мин',
        'col_max' => 'Макс',
        'col_temp_range' => 'Диапазон t°',
        'col_rain_chance' => 'Вероятность дождя',
        'col_precip_mm' => 'Осадки (мм)',
        'col_wind_kmh' => 'Ветер (км/ч)',
        'col_uv' => 'УФ',

        'air_quality' => 'Качество воздуха',
        'aqi_good' => 'Хорошо',
        'aqi_moderate' => 'Умеренно',
        'aqi_sensitive' => 'Вредно для чувствительных групп',
        'aqi_unhealthy' => 'Вредно',
        'aqi_very_unhealthy' => 'Очень вредно',
        'aqi_hazardous' => 'Опасно',
        'ozone' => 'Озон',

        'weather_alerts' => 'Предупреждения о погоде',
        'alert_storm' => 'Гроза активна; избегайте открытых мест.',
        'alert_snow' => 'Снегопад; дороги могут быть скользкими.',
        'alert_wind' => 'Сильный ветер до {g} км/ч.',
        'alert_rain' => 'Значительный дождь сегодня: {p}% вероятность, {mm} мм.',
        'alert_heat' => 'Жарко; макс. {t}° — пейте больше воды.',
        'alert_cold' => 'Сильный мороз; мин. {t}°.',
        'alert_uv' => 'Очень высокий УФ ({uv}); нужна защита от солнца.',

        'sun_path' => 'Путь солнца',
        'moon_path' => 'Путь луны',
        'sun_path_aria' => 'Карта пути солнца между восходом и закатом',
        'moon_path_aria' => 'Карта пути луны между восходом и закатом луны',
        'sun_progress' => 'Солнце прошло {p}% дня',
        'moon_below' => 'Луна ниже горизонта',
        'moon_progress' => 'Луна прошла {p}% пути',
        'illumination' => 'Освещённость {p}%',
        'moonrise_label' => 'Восход луны',
        'moonset_label' => 'Закат луны',

        'metric_temp' => 'Температура',
        'metric_wind' => 'Ветер',
        'metric_humidity' => 'Влажность',
        'metric_rain' => 'Вероятность дождя',
        'metric_uv' => 'УФ-индекс',
        'unknown' => 'Неизвестно',

        'err_src_missing' => 'Папка src не найдена; поместите её в эту папку или на уровень выше.',
        'err_invalid_city' => 'Неверное название города.',
        'err_invalid_coords' => 'Неверные координаты.',
        'err_service' => 'Сервис погоды: {reason}',
        'err_service_reason' => 'Ответ об ошибке сервиса погоды',
        'err_no_data' => 'Сервис погоды не вернул данных.',
        'err_place_not_found' => 'Место с таким названием не найдено.',
        'err_need_latlon_q' => 'Требуются параметры lat и lon или q.',
        'err_need_latlon_q_hourly' => 'Требуются параметры lat и lon (числовые) или q.',
        'err_need_q' => 'Треббуется параметр q (1–60 символов).',
        'err_no_place' => 'Место не найдено.',

        'copied' => '✓ Скопировано',
        'copy_failed' => '✗ Не скопировано',
        'locating' => 'Определяем местоположение…',
        'geo_failed' => 'Не удалось получить местоположение; введите название города.',
        'suggest_none' => 'Место с таким названием не найдено.',
        'searching' => 'Ищем…',
        'request_failed' => 'Сбой ответа: {status}',
        'search_failed' => 'Ошибка поиска: {message}',
        'unknown_error' => 'Неизвестная ошибка',
        'region_sep' => ', ',

        'offline' => 'Вы офлайн.',

        'lang_fa' => 'فارسی',
        'lang_en' => 'English',
        'lang_ru' => 'Русский',
    ],
];