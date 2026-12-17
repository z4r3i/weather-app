<?php
declare(strict_types=1);

namespace Weather;

/**
 * ابزارهای نمایش چندزبانه: اعداد، تاریخ، نام جهت باد و متن حالت‌های هوا.
 * برای فارسی از ارقام فارسی و تقویم جلالی استفاده می‌شود؛ برای انگلیسی/روسی از ارقام لاتین و تقویم میلادی.
 */

/** نام ماه‌ها: فارسی جلالی است، انگلیسی/روسی میلادی. */
const MONTHS = [
    'fa' => ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'],
    'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
    'ru' => ['января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'],
];

/** نام روزهای هفته؛ ایندکس ۰=یکشنبه تا ۶=شنبه (هم‌راستا با DateTime::format('w')). */
const WEEKDAYS = [
    'fa' => ['یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه', 'شنبه'],
    'en' => ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
    'ru' => ['Воскресенье', 'Понедельник', 'Вторник', 'Среда', 'Четверг', 'Пятница', 'Суббота'],
];

/**
 * کدهای WMO که Open-Meteo برمی‌گرداند → برچسب سه‌زبانه + نماد روز/شب.
 * @var array<int, array{label: array<string, string>, day: string, night: string}>
 */
const WEATHER_CODES = [
    0  => ['label' => ['fa' => 'آسمان صاف', 'en' => 'Clear sky', 'ru' => 'Ясно'], 'day' => '☀️', 'night' => '🌙'],
    1  => ['label' => ['fa' => 'عمدتاً صاف', 'en' => 'Mainly clear', 'ru' => 'Преимущественно ясно'], 'day' => '🌤️', 'night' => '🌙'],
    2  => ['label' => ['fa' => 'نیمه ابری', 'en' => 'Partly cloudy', 'ru' => 'Переменная облачность'], 'day' => '⛅', 'night' => '☁️'],
    3  => ['label' => ['fa' => 'ابری', 'en' => 'Overcast', 'ru' => 'Пасмурно'], 'day' => '☁️', 'night' => '☁️'],
    45 => ['label' => ['fa' => 'مه', 'en' => 'Fog', 'ru' => 'Туман'], 'day' => '🌫️', 'night' => '🌫️'],
    48 => ['label' => ['fa' => 'مه یخ‌زده', 'en' => 'Depositing rime fog', 'ru' => 'Изморозь'], 'day' => '🌫️', 'night' => '🌫️'],
    51 => ['label' => ['fa' => 'مه‌باران خفیف', 'en' => 'Light drizzle', 'ru' => 'Слабая морось'], 'day' => '🌦️', 'night' => '🌧️'],
    53 => ['label' => ['fa' => 'مه‌باران متوسط', 'en' => 'Moderate drizzle', 'ru' => 'Умеренная морось'], 'day' => '🌦️', 'night' => '🌧️'],
    55 => ['label' => ['fa' => 'مه‌باران شدید', 'en' => 'Dense drizzle', 'ru' => 'Сильная морось'], 'day' => '🌧️', 'night' => '🌧️'],
    56 => ['label' => ['fa' => 'مه‌باران یخ‌زده', 'en' => 'Light freezing drizzle', 'ru' => 'Слабая ледяная морось'], 'day' => '🌧️', 'night' => '🌧️'],
    57 => ['label' => ['fa' => 'مه‌باران یخ‌زده شدید', 'en' => 'Dense freezing drizzle', 'ru' => 'Сильная ледяная морось'], 'day' => '🌧️', 'night' => '🌧️'],
    61 => ['label' => ['fa' => 'باران خفیف', 'en' => 'Slight rain', 'ru' => 'Слабый дождь'], 'day' => '🌦️', 'night' => '🌧️'],
    63 => ['label' => ['fa' => 'باران متوسط', 'en' => 'Moderate rain', 'ru' => 'Умеренный дождь'], 'day' => '🌧️', 'night' => '🌧️'],
    65 => ['label' => ['fa' => 'باران شدید', 'en' => 'Heavy rain', 'ru' => 'Сильный дождь'], 'day' => '🌧️', 'night' => '🌧️'],
    66 => ['label' => ['fa' => 'باران یخ‌زده', 'en' => 'Light freezing rain', 'ru' => 'Слабый ледяной дождь'], 'day' => '🌧️', 'night' => '🌧️'],
    67 => ['label' => ['fa' => 'باران یخ‌زده شدید', 'en' => 'Heavy freezing rain', 'ru' => 'Сильный ледяной дождь'], 'day' => '🌧️', 'night' => '🌧️'],
    71 => ['label' => ['fa' => 'بارفان خفیف', 'en' => 'Slight snow', 'ru' => 'Слабый снег'], 'day' => '🌨️', 'night' => '🌨️'],
    73 => ['label' => ['fa' => 'بارفان متوسط', 'en' => 'Moderate snow', 'ru' => 'Умеренный снег'], 'day' => '🌨️', 'night' => '🌨️'],
    75 => ['label' => ['fa' => 'بارش برف شدید', 'en' => 'Heavy snow', 'ru' => 'Сильный снег'], 'day' => '❄️', 'night' => '❄️'],
    77 => ['label' => ['fa' => 'دانه‌های برف', 'en' => 'Snow grains', 'ru' => 'Снежные крупинки'], 'day' => '❄️', 'night' => '❄️'],
    80 => ['label' => ['fa' => 'رگبار خفیف', 'en' => 'Slight rain showers', 'ru' => 'Слабый ливень'], 'day' => '🌦️', 'night' => '🌧️'],
    81 => ['label' => ['fa' => 'رگبار متوسط', 'en' => 'Moderate rain showers', 'ru' => 'Умеренный ливень'], 'day' => '🌧️', 'night' => '🌧️'],
    82 => ['label' => ['fa' => 'رگبار شدید', 'en' => 'Violent rain showers', 'ru' => 'Сильный ливень'], 'day' => '🌧️', 'night' => '🌧️'],
    85 => ['label' => ['fa' => 'رگبار برف خفیف', 'en' => 'Slight snow showers', 'ru' => 'Слабый снежный ливень'], 'day' => '🌨️', 'night' => '🌨️'],
    86 => ['label' => ['fa' => 'رگبار برف شدید', 'en' => 'Heavy snow showers', 'ru' => 'Сильный снежный ливень'], 'day' => '❄️', 'night' => '❄️'],
    95 => ['label' => ['fa' => 'رعد و برق', 'en' => 'Thunderstorm', 'ru' => 'Гроза'], 'day' => '⛈️', 'night' => '⛈️'],
    96 => ['label' => ['fa' => 'رعد و برق با باران‌یخ خفیف', 'en' => 'Thunderstorm with slight hail', 'ru' => 'Гроза со слабым градом'], 'day' => '⛈️', 'night' => '⛈️'],
    99 => ['label' => ['fa' => 'رعد و برق با باران‌یخ شدید', 'en' => 'Thunderstorm with heavy hail', 'ru' => 'Гроза с сильным градом'], 'day' => '⛈️', 'night' => '⛈️'],
];

/** هشت جهت باد (۰=شمال)، سه‌زبانه. */
const COMPASS = [
    'fa' => ['شمال', 'شمال‌شرق', 'شرق', 'جنوب‌شرق', 'جنوب', 'جنوب‌غرب', 'غرب', 'شمال‌غرب'],
    'en' => ['North', 'Northeast', 'East', 'Southeast', 'South', 'Southwest', 'West', 'Northwest'],
    'ru' => ['Север', 'Северо-восток', 'Восток', 'Юго-восток', 'Юг', 'Юго-запад', 'Запад', 'Северо-запад'],
];

/** فازهای ماه (moon_phase در Open-Meteo: ۰ تا ۷)، سه‌زبانه. */
const MOON_PHASES = [
    'fa' => ['محاق', 'هلال رو به رشد', 'تربیع اول', 'محدب رو به رشد', 'بدر', 'محدب رو به کاهش', 'تربیع آخر', 'هلال رو به کاهش'],
    'en' => ['New moon', 'Waxing crescent', 'First quarter', 'Waxing gibbous', 'Full moon', 'Waning gibbous', 'Last quarter', 'Waning crescent'],
    'ru' => ['Новолуние', 'Растущий серп', 'Первая четверть', 'Растущая луна', 'Полнолуние', 'Убывающая луна', 'Последняя четверть', 'Убывающий серп'],
];

/** نمادهای فازهای ماه (مستقل از زبان)، ایندکس ۰..۷. */
const MOON_PHASE_ICONS = ['🌑', '🌒', '🌓', '🌔', '🌕', '🌖', '🌗', '🌘'];

/** نشانهٔ درصدِ زبانِ فعلی (فارسی ٪، بقیه %). */
function pct_sign(): string
{
    return lang() === 'fa' ? '٪' : '%';
}

/**
 * شهرهای مهم جهان: کلید انگلیسی → مختصات، کشور، منطقهٔ زمانی، نام و کشور سه‌زبانه و نام‌های جایگزین برای جست‌وجو.
 * @var array<string, array{aliases: list<string>, lat: float, lon: float, country_code: string, timezone: string, name: array<string, string>, country: array<string, string>}>
 */
const CITIES = [
    // شهرهای ایران
    'tehran' => ['aliases' => ['تهران', 'tehran'], 'lat' => 35.6884, 'lon' => 51.3848, 'country_code' => 'IR', 'timezone' => 'Asia/Tehran', 'name' => ['fa' => 'تهران', 'en' => 'Tehran', 'ru' => 'Тегеран'], 'country' => ['fa' => 'ایران', 'en' => 'Iran', 'ru' => 'Иран']],
    'mashhad' => ['aliases' => ['مشهد', 'mashhad'], 'lat' => 36.4731, 'lon' => 59.3428, 'country_code' => 'IR', 'timezone' => 'Asia/Tehran', 'name' => ['fa' => 'مشهد', 'en' => 'Mashhad', 'ru' => 'Мешхед'], 'country' => ['fa' => 'ایران', 'en' => 'Iran', 'ru' => 'Иран']],
    'isfahan' => ['aliases' => ['اصفهان', 'isfahan'], 'lat' => 32.6539, 'lon' => 51.6660, 'country_code' => 'IR', 'timezone' => 'Asia/Tehran', 'name' => ['fa' => 'اصفهان', 'en' => 'Isfahan', 'ru' => 'Исфахан'], 'country' => ['fa' => 'ایران', 'en' => 'Iran', 'ru' => 'Иран']],
    'shiraz' => ['aliases' => ['شیراز', 'shiraz'], 'lat' => 29.5956, 'lon' => 52.5836, 'country_code' => 'IR', 'timezone' => 'Asia/Tehran', 'name' => ['fa' => 'شیراز', 'en' => 'Shiraz', 'ru' => 'Шираз'], 'country' => ['fa' => 'ایران', 'en' => 'Iran', 'ru' => 'Иран']],
    'tabriz' => ['aliases' => ['تبریز', 'tabriz'], 'lat' => 38.0800, 'lon' => 46.2919, 'country_code' => 'IR', 'timezone' => 'Asia/Tehran', 'name' => ['fa' => 'تبریز', 'en' => 'Tabriz', 'ru' => 'Тебриз'], 'country' => ['fa' => 'ایران', 'en' => 'Iran', 'ru' => 'Иран']],
    'ahvaz' => ['aliases' => ['اهواز', 'ahvaz'], 'lat' => 31.3187, 'lon' => 48.6755, 'country_code' => 'IR', 'timezone' => 'Asia/Tehran', 'name' => ['fa' => 'اهواز', 'en' => 'Ahvaz', 'ru' => 'Ахваз'], 'country' => ['fa' => 'ایران', 'en' => 'Iran', 'ru' => 'Иран']],
    'kerman' => ['aliases' => ['کرمان', 'kerman'], 'lat' => 30.2832, 'lon' => 57.1899, 'country_code' => 'IR', 'timezone' => 'Asia/Tehran', 'name' => ['fa' => 'کرمان', 'en' => 'Kerman', 'ru' => 'Керман'], 'country' => ['fa' => 'ایران', 'en' => 'Iran', 'ru' => 'Иран']],
    'rasht' => ['aliases' => ['رشت', 'rasht'], 'lat' => 29.9467, 'lon' => 50.1019, 'country_code' => 'IR', 'timezone' => 'Asia/Tehran', 'name' => ['fa' => 'رشت', 'en' => 'Rasht', 'ru' => 'Рашт'], 'country' => ['fa' => 'ایران', 'en' => 'Iran', 'ru' => 'Иран']],
    'yazd' => ['aliases' => ['یزد', 'yazd'], 'lat' => 31.9251, 'lon' => 54.4145, 'country_code' => 'IR', 'timezone' => 'Asia/Tehran', 'name' => ['fa' => 'یزد', 'en' => 'Yazd', 'ru' => 'Язд'], 'country' => ['fa' => 'ایران', 'en' => 'Iran', 'ru' => 'Иран']],
    'qom' => ['aliases' => ['قم', 'qom'], 'lat' => 34.6401, 'lon' => 50.8764, 'country_code' => 'IR', 'timezone' => 'Asia/Tehran', 'name' => ['fa' => 'قم', 'en' => 'Qom', 'ru' => 'Кум'], 'country' => ['fa' => 'ایران', 'en' => 'Iran', 'ru' => 'Иран']],
    'bandarabbas' => ['aliases' => ['بندرعباس', 'bandar abbas', 'bandarabbas'], 'lat' => 27.1866, 'lon' => 56.2607, 'country_code' => 'IR', 'timezone' => 'Asia/Tehran', 'name' => ['fa' => 'بندرعباس', 'en' => 'Bandar Abbas', 'ru' => 'Бендер-Аббас'], 'country' => ['fa' => 'ایران', 'en' => 'Iran', 'ru' => 'Иран']],
    'zahedan' => ['aliases' => ['زاهدان', 'zahedan'], 'lat' => 29.4136, 'lon' => 60.6453, 'country_code' => 'IR', 'timezone' => 'Asia/Tehran', 'name' => ['fa' => 'زاهدان', 'en' => 'Zahedan', 'ru' => 'Захедан'], 'country' => ['fa' => 'ایران', 'en' => 'Iran', 'ru' => 'Иран']],
    'sanandaj' => ['aliases' => ['سنندج', 'sanandaj'], 'lat' => 35.1833, 'lon' => 46.9667, 'country_code' => 'IR', 'timezone' => 'Asia/Tehran', 'name' => ['fa' => 'سنندج', 'en' => 'Sanandaj', 'ru' => 'Санандадж'], 'country' => ['fa' => 'ایران', 'en' => 'Iran', 'ru' => 'Иран']],
    'kermanshah' => ['aliases' => ['کرمانشاه', 'kermanshah'], 'lat' => 34.3142, 'lon' => 47.0013, 'country_code' => 'IR', 'timezone' => 'Asia/Tehran', 'name' => ['fa' => 'کرمانشاه', 'en' => 'Kermanshah', 'ru' => 'Керманшах'], 'country' => ['fa' => 'ایران', 'en' => 'Iran', 'ru' => 'Иран']],
    'urmia' => ['aliases' => ['ارومیه', 'urmia'], 'lat' => 37.5510, 'lon' => 45.0725, 'country_code' => 'IR', 'timezone' => 'Asia/Tehran', 'name' => ['fa' => 'ارومیه', 'en' => 'Urmia', 'ru' => 'Урмия'], 'country' => ['fa' => 'ایران', 'en' => 'Iran', 'ru' => 'Иран']],
    'qeshm' => ['aliases' => ['کیش', 'qeshm', 'kish'], 'lat' => 26.5301, 'lon' => 52.9463, 'country_code' => 'IR', 'timezone' => 'Asia/Tehran', 'name' => ['fa' => 'کیش', 'en' => 'Qeshm', 'ru' => 'Кешм'], 'country' => ['fa' => 'ایران', 'en' => 'Iran', 'ru' => 'Иран']],
    'abadan' => ['aliases' => ['آبادان', 'ابادان', 'abadan'], 'lat' => 30.3421, 'lon' => 48.2882, 'country_code' => 'IR', 'timezone' => 'Asia/Tehran', 'name' => ['fa' => 'آبادان', 'en' => 'Abadan', 'ru' => 'Абадан'], 'country' => ['fa' => 'ایران', 'en' => 'Iran', 'ru' => 'Иран']],
    'neiriz' => ['aliases' => ['نیریز', 'نی‌ریز', 'neiriz'], 'lat' => 30.1751, 'lon' => 53.0749, 'country_code' => 'IR', 'timezone' => 'Asia/Tehran', 'name' => ['fa' => 'نیریز', 'en' => 'Neiriz', 'ru' => 'Нериз'], 'country' => ['fa' => 'ایران', 'en' => 'Iran', 'ru' => 'Иран']],
    'gorgan' => ['aliases' => ['گرگور', 'gorgan'], 'lat' => 37.3633, 'lon' => 44.3644, 'country_code' => 'IR', 'timezone' => 'Asia/Tehran', 'name' => ['fa' => 'گرگور', 'en' => 'Gorgan', 'ru' => 'Горган'], 'country' => ['fa' => 'ایران', 'en' => 'Iran', 'ru' => 'Иран']],

    // شهرهای مهم جهان
    'london' => ['aliases' => ['لندن', 'london'], 'lat' => 51.5074, 'lon' => -0.1278, 'country_code' => 'GB', 'timezone' => 'Europe/London', 'name' => ['fa' => 'لندن', 'en' => 'London', 'ru' => 'Лондон'], 'country' => ['fa' => 'بریتانیا', 'en' => 'United Kingdom', 'ru' => 'Великобритания']],
    'paris' => ['aliases' => ['پاریس', 'paris'], 'lat' => 48.8566, 'lon' => 2.3522, 'country_code' => 'FR', 'timezone' => 'Europe/Paris', 'name' => ['fa' => 'پاریس', 'en' => 'Paris', 'ru' => 'Париж'], 'country' => ['fa' => 'فرانسه', 'en' => 'France', 'ru' => 'Франция']],
    'newyork' => ['aliases' => ['نیویورک', 'new york', 'newyork'], 'lat' => 40.7128, 'lon' => -74.0060, 'country_code' => 'US', 'timezone' => 'America/New_York', 'name' => ['fa' => 'نیویورک', 'en' => 'New York', 'ru' => 'Нью-Йорк'], 'country' => ['fa' => 'آمریکا', 'en' => 'United States', 'ru' => 'США']],
    'tokyo' => ['aliases' => ['توکیو', 'tokyo'], 'lat' => 35.6762, 'lon' => 139.6503, 'country_code' => 'JP', 'timezone' => 'Asia/Tokyo', 'name' => ['fa' => 'توکیو', 'en' => 'Tokyo', 'ru' => 'Токио'], 'country' => ['fa' => 'ژاپن', 'en' => 'Japan', 'ru' => 'Япония']],
    'dubai' => ['aliases' => ['دوبی', 'دبی', 'dubai'], 'lat' => 25.2048, 'lon' => 55.2708, 'country_code' => 'AE', 'timezone' => 'Asia/Dubai', 'name' => ['fa' => 'دوبی', 'en' => 'Dubai', 'ru' => 'Дубай'], 'country' => ['fa' => 'امارات', 'en' => 'United Arab Emirates', 'ru' => 'ОАЭ']],
    'istanbul' => ['aliases' => ['استانبول', 'istanbul'], 'lat' => 41.0082, 'lon' => 28.9784, 'country_code' => 'TR', 'timezone' => 'Europe/Istanbul', 'name' => ['fa' => 'استانبول', 'en' => 'Istanbul', 'ru' => 'Стамбул'], 'country' => ['fa' => 'ترکیه', 'en' => 'Turkey', 'ru' => 'Турция']],
    'moscow' => ['aliases' => ['مسکو', 'moscow', 'москва'], 'lat' => 55.7558, 'lon' => 37.6173, 'country_code' => 'RU', 'timezone' => 'Europe/Moscow', 'name' => ['fa' => 'مسکو', 'en' => 'Moscow', 'ru' => 'Москва'], 'country' => ['fa' => 'روسیه', 'en' => 'Russia', 'ru' => 'Россия']],
    'stpetersburg' => ['aliases' => ['سن‌پترزبورگ', 'سانکت پترزبورگ', 'saint petersburg', 'stpetersburg', 'санкт-петербург'], 'lat' => 59.9386, 'lon' => 30.3141, 'country_code' => 'RU', 'timezone' => 'Europe/Moscow', 'name' => ['fa' => 'سن‌پترزبورگ', 'en' => 'Saint Petersburg', 'ru' => 'Санкт-Петербург'], 'country' => ['fa' => 'روسیه', 'en' => 'Russia', 'ru' => 'Россия']],
    'novosibirsk' => ['aliases' => ['نوسیبیرسک', 'novosibirsk', 'новосибирск'], 'lat' => 55.0084, 'lon' => 82.9357, 'country_code' => 'RU', 'timezone' => 'Asia/Novosibirsk', 'name' => ['fa' => 'نوسیبیرسک', 'en' => 'Novosibirsk', 'ru' => 'Новосибирск'], 'country' => ['fa' => 'روسیه', 'en' => 'Russia', 'ru' => 'Россия']],
    'yekaterinburg' => ['aliases' => ['یکاترینبورگ', 'yekaterinburg', 'екатеринбург'], 'lat' => 56.8389, 'lon' => 60.6057, 'country_code' => 'RU', 'timezone' => 'Asia/Yekaterinburg', 'name' => ['fa' => 'یکاترینبورگ', 'en' => 'Yekaterinburg', 'ru' => 'Екатеринбург'], 'country' => ['fa' => 'روسیه', 'en' => 'Russia', 'ru' => 'Россия']],
    'kazan' => ['aliases' => ['قازان', 'kazan', 'казань'], 'lat' => 55.7963, 'lon' => 49.1088, 'country_code' => 'RU', 'timezone' => 'Europe/Moscow', 'name' => ['fa' => 'قازان', 'en' => 'Kazan', 'ru' => 'Казань'], 'country' => ['fa' => 'روسیه', 'en' => 'Russia', 'ru' => 'Россия']],
    'sochi' => ['aliases' => ['سوچی', 'sochi', 'сочи'], 'lat' => 43.6028, 'lon' => 39.7342, 'country_code' => 'RU', 'timezone' => 'Europe/Moscow', 'name' => ['fa' => 'سوچی', 'en' => 'Sochi', 'ru' => 'Сочи'], 'country' => ['fa' => 'روسیه', 'en' => 'Russia', 'ru' => 'Россия']],
    'vladivostok' => ['aliases' => ['وادی‌وستوک', 'vladivostok', 'владивосток'], 'lat' => 43.1155, 'lon' => 131.8855, 'country_code' => 'RU', 'timezone' => 'Asia/Vladivostok', 'name' => ['fa' => 'وادی‌وستوک', 'en' => 'Vladivostok', 'ru' => 'Владивосток'], 'country' => ['fa' => 'روسیه', 'en' => 'Russia', 'ru' => 'Россия']],
    'berlin' => ['aliases' => ['برلین', 'berlin'], 'lat' => 52.5200, 'lon' => 13.4050, 'country_code' => 'DE', 'timezone' => 'Europe/Berlin', 'name' => ['fa' => 'برلین', 'en' => 'Berlin', 'ru' => 'Берлин'], 'country' => ['fa' => 'آلمان', 'en' => 'Germany', 'ru' => 'Германия']],
    'rome' => ['aliases' => ['رم', 'rome'], 'lat' => 41.9028, 'lon' => 12.4964, 'country_code' => 'IT', 'timezone' => 'Europe/Rome', 'name' => ['fa' => 'رم', 'en' => 'Rome', 'ru' => 'Рим'], 'country' => ['fa' => 'ایتالیا', 'en' => 'Italy', 'ru' => 'Италия']],
    'madrid' => ['aliases' => ['مادرید', 'madrid'], 'lat' => 40.4168, 'lon' => -3.7038, 'country_code' => 'ES', 'timezone' => 'Europe/Madrid', 'name' => ['fa' => 'مادرید', 'en' => 'Madrid', 'ru' => 'Мадрид'], 'country' => ['fa' => 'اسپانیا', 'en' => 'Spain', 'ru' => 'Испания']],
    'amsterdam' => ['aliases' => ['آمستردام', 'amsterdam'], 'lat' => 52.3676, 'lon' => 4.9041, 'country_code' => 'NL', 'timezone' => 'Europe/Amsterdam', 'name' => ['fa' => 'آمستردام', 'en' => 'Amsterdam', 'ru' => 'Амстердам'], 'country' => ['fa' => 'هلند', 'en' => 'Netherlands', 'ru' => 'Нидерланды']],
    'vienna' => ['aliases' => ['وین', 'vienna'], 'lat' => 48.2082, 'lon' => 16.3738, 'country_code' => 'AT', 'timezone' => 'Europe/Vienna', 'name' => ['fa' => 'وین', 'en' => 'Vienna', 'ru' => 'Вена'], 'country' => ['fa' => 'اتریش', 'en' => 'Austria', 'ru' => 'Австрия']],
    'beijing' => ['aliases' => ['پکن', 'beijing'], 'lat' => 39.9042, 'lon' => 116.4074, 'country_code' => 'CN', 'timezone' => 'Asia/Shanghai', 'name' => ['fa' => 'پکن', 'en' => 'Beijing', 'ru' => 'Пекин'], 'country' => ['fa' => 'چین', 'en' => 'China', 'ru' => 'Китай']],
    'shanghai' => ['aliases' => ['شانگهای', 'shanghai'], 'lat' => 31.2304, 'lon' => 121.4737, 'country_code' => 'CN', 'timezone' => 'Asia/Shanghai', 'name' => ['fa' => 'شانگهای', 'en' => 'Shanghai', 'ru' => 'Шанхай'], 'country' => ['fa' => 'چین', 'en' => 'China', 'ru' => 'Китай']],
    'seoul' => ['aliases' => ['سئول', 'seoul'], 'lat' => 37.5665, 'lon' => 126.9780, 'country_code' => 'KR', 'timezone' => 'Asia/Seoul', 'name' => ['fa' => 'سئول', 'en' => 'Seoul', 'ru' => 'Сеул'], 'country' => ['fa' => 'کره جنوبی', 'en' => 'South Korea', 'ru' => 'Южная Корея']],
    'singapore' => ['aliases' => ['سنگاپور', 'singapore'], 'lat' => 1.3521, 'lon' => 103.8198, 'country_code' => 'SG', 'timezone' => 'Asia/Singapore', 'name' => ['fa' => 'سنگاپور', 'en' => 'Singapore', 'ru' => 'Сингапур'], 'country' => ['fa' => 'سنگاپور', 'en' => 'Singapore', 'ru' => 'Сингапур']],
    'bangkok' => ['aliases' => ['بانکوک', 'bangkok'], 'lat' => 13.7563, 'lon' => 100.5018, 'country_code' => 'TH', 'timezone' => 'Asia/Bangkok', 'name' => ['fa' => 'بانکوک', 'en' => 'Bangkok', 'ru' => 'Бангкок'], 'country' => ['fa' => 'تایلند', 'en' => 'Thailand', 'ru' => 'Таиланд']],
    'newdelhi' => ['aliases' => ['دهلی', 'new delhi', 'newdelhi', 'delhi'], 'lat' => 28.6139, 'lon' => 77.2090, 'country_code' => 'IN', 'timezone' => 'Asia/Kolkata', 'name' => ['fa' => 'دهلی', 'en' => 'New Delhi', 'ru' => 'Нью-Дели'], 'country' => ['fa' => 'هند', 'en' => 'India', 'ru' => 'Индия']],
    'sydney' => ['aliases' => ['سیدنی', 'sydney'], 'lat' => -33.8688, 'lon' => 151.2093, 'country_code' => 'AU', 'timezone' => 'Australia/Sydney', 'name' => ['fa' => 'سیدنی', 'en' => 'Sydney', 'ru' => 'Сидней'], 'country' => ['fa' => 'استرالیا', 'en' => 'Australia', 'ru' => 'Австралия']],
    'toronto' => ['aliases' => ['تورنتو', 'toronto'], 'lat' => 43.6532, 'lon' => -79.3832, 'country_code' => 'CA', 'timezone' => 'America/Toronto', 'name' => ['fa' => 'تورنتو', 'en' => 'Toronto', 'ru' => 'Торонто'], 'country' => ['fa' => 'کانادا', 'en' => 'Canada', 'ru' => 'Канада']],
    'dublin' => ['aliases' => ['دوبلین', 'dublin'], 'lat' => 53.3498, 'lon' => -6.2603, 'country_code' => 'IE', 'timezone' => 'Europe/Dublin', 'name' => ['fa' => 'دوبلین', 'en' => 'Dublin', 'ru' => 'Дублин'], 'country' => ['fa' => 'ایرلند', 'en' => 'Ireland', 'ru' => 'Ирландия']],
    'chicago' => ['aliases' => ['شیکاگو', 'chicago'], 'lat' => 41.8781, 'lon' => -87.6298, 'country_code' => 'US', 'timezone' => 'America/Chicago', 'name' => ['fa' => 'شیکاگو', 'en' => 'Chicago', 'ru' => 'Чикаго'], 'country' => ['fa' => 'آمریکا', 'en' => 'United States', 'ru' => 'США']],
    'cairo' => ['aliases' => ['قاهره', 'cairo'], 'lat' => 30.0444, 'lon' => 31.2357, 'country_code' => 'EG', 'timezone' => 'Africa/Cairo', 'name' => ['fa' => 'قاهره', 'en' => 'Cairo', 'ru' => 'Каир'], 'country' => ['fa' => 'مصر', 'en' => 'Egypt', 'ru' => 'Египет']],
];

/**
 * گروهِ زبانی/ملیتی هر شهر: 'fa'=ایران، 'ru'=روسیه، 'en'=انگلیسی‌زبان‌ها، 'world'=سایر.
 * فهرست شهرها بر اساس زبانِ فعلی مرتب می‌شود تا شهرهای هم‌زبان در صدر بیایند.
 * @var array<string, string>
 */
const CITY_GROUPS = [
    // ایران → fa
    'tehran' => 'fa', 'mashhad' => 'fa', 'isfahan' => 'fa', 'shiraz' => 'fa', 'tabriz' => 'fa',
    'ahvaz' => 'fa', 'kerman' => 'fa', 'rasht' => 'fa', 'yazd' => 'fa', 'qom' => 'fa',
    'bandarabbas' => 'fa', 'zahedan' => 'fa', 'sanandaj' => 'fa', 'kermanshah' => 'fa',
    'urmia' => 'fa', 'qeshm' => 'fa', 'abadan' => 'fa', 'neiriz' => 'fa', 'gorgan' => 'fa',
    // روسیه → ru
    'moscow' => 'ru', 'stpetersburg' => 'ru', 'novosibirsk' => 'ru', 'yekaterinburg' => 'ru',
    'kazan' => 'ru', 'sochi' => 'ru', 'vladivostok' => 'ru',
    // انگلیسی‌زبان‌ها → en
    'london' => 'en', 'newyork' => 'en', 'sydney' => 'en', 'toronto' => 'en', 'dublin' => 'en', 'chicago' => 'en',
    // سایر شهرهای مهم → world
    'paris' => 'world', 'tokyo' => 'world', 'dubai' => 'world', 'istanbul' => 'world',
    'berlin' => 'world', 'rome' => 'world', 'madrid' => 'world', 'amsterdam' => 'world',
    'vienna' => 'world', 'beijing' => 'world', 'shanghai' => 'world', 'seoul' => 'world',
    'singapore' => 'world', 'bangkok' => 'world', 'newdelhi' => 'world', 'cairo' => 'world',
];

/**
 * فهرست شهرها با ترتیبِ زبان‌محور: شهرهای هم‌زبان/هم‌ملیت با زبانِ فعلی در صدر،
 * سپس بقیه به همان ترتیبِ تعریف.
 * @return array<string, array>
 */
function cities_for_lang(string $lang): array
{
    $primary = [];
    $rest = [];
    foreach (CITIES as $key => $city) {
        if ((CITY_GROUPS[$key] ?? 'world') === $lang) {
            $primary[$key] = $city;
        } else {
            $rest[$key] = $city;
        }
    }

    return $primary + $rest;
}

/** رقم‌ها را به رقم‌های فارسی تبدیل می‌کند (فقط برای فارسی؛ بقیه لاتین می‌مانند). */
function digits(string $text): string
{
    if (lang() !== 'fa') {
        return $text;
    }
    // strtr با دو رشته، نویسه‌ها را بایت‌به‌بایت جابه‌جا می‌کند و رقم‌های چندبایتیِ فارسی را خراب می‌کند؛
    // شکل آرایه‌ای هر رقم را به‌صورت زیررشتهٔ کامل جایگزین می‌کند.
    static $map = [
        '0' => '۰',
        '1' => '۱',
        '2' => '۲',
        '3' => '۳',
        '4' => '۴',
        '5' => '۵',
        '6' => '۶',
        '7' => '۷',
        '8' => '۸',
        '9' => '۹',
    ];

    return strtr($text, $map);
}

/** عدد با جداکننده هزارگان و رقمِ زبانِ فعلی. */
function num(float|int $value, int $decimals = 0): string
{
    return digits(number_format((float) $value, $decimals, '.', ','));
}

/** دمای هوا با واحد انتخابی و واحد نمایش. */
function temp(float $celsius, string $units): string
{
    if ($units === 'f') {
        return num($celsius * 9 / 5 + 32, 1) . '°F';
    }
    return num($celsius, 1) . '°C';
}

/** متن و نماد یک کد WMO (سه‌زبانه). */
function weather_code(int $code, bool $isDay = true): array
{
    $entry = WEATHER_CODES[$code] ?? null;
    if ($entry === null) {
        return ['label' => t('unknown'), 'icon' => '🌡️'];
    }
    $lang = lang();
    return [
        'label' => $entry['label'][$lang] ?? $entry['label']['fa'],
        'icon' => $isDay ? $entry['day'] : $entry['night'],
    ];
}

/** ردهٔ حالت هوا برای پس‌زمینهٔ پویا (نقشهٔ کدهای WMO). */
function weather_bg(int $code, bool $isDay): string
{
    if ($code >= 95) {
        return 'thunder';
    }
    if (in_array($code, [45, 48], true)) {
        return 'fog';
    }
    if (in_array($code, [71, 73, 75, 77, 85, 86], true)) {
        return 'snow';
    }
    if (($code >= 51 && $code <= 67) || ($code >= 80 && $code <= 82)) {
        return 'rain';
    }
    if ($code <= 1) {
        return $isDay ? 'clear-day' : 'clear-night';
    }
    return 'cloud';
}

/** روشنایی تقریبی ماه (٪) از شمارهٔ فاز ۰..۷. */
function moon_illumination(int $phase): int
{
    $angle = ($phase % 8) / 8 * 2 * M_PI;
    return (int) round((1 - cos($angle)) / 2 * 100);
}

/** جهت باد (درجه) → نام هشت‌جهتیِ زبانِ فعلی. */
function wind_direction(float $degrees): string
{
    $deg = fmod($degrees, 360.0);
    if ($deg < 0) {
        $deg += 360.0;
    }
    $index = (int) floor(($deg + 22.5) / 45) % 8;
    return COMPASS[lang()][$index];
}

/** نام فاز ماهِ زبانِ فعلی از شمارهٔ فاز ۰..۷. */
function moon_phase_name(int $phase): string
{
    $names = MOON_PHASES[lang()];
    return $names[$phase % 8];
}

/** «۰۶:۴۵» را به «۶:۴۵» (یا 6:45) می‌گرداند؛ ساعت محلی همان مکان. */
function fmt_time(string $isoLocal): string
{
    $clock = substr($isoLocal, 11, 5);
    if (!preg_match('/^\d{2}:\d{2}$/', $clock)) {
        return digits($clock);
    }
    [$hour, $minute] = explode(':', $clock);
    return digits((string) (int) $hour . ':' . $minute);
}

/** روز هفته از تاریخ ISO (YYYY-MM-DD یا datetime محلی). */
function weekday(string $isoLocal): string
{
    $date = substr($isoLocal, 0, 10);
    try {
        $day = (new \DateTimeImmutable($date))->format('w');
    } catch (\Exception) {
        return '';
    }
    return WEEKDAYS[lang()][(int) $day];
}

/** تاریخِ یک تاریخ ISO محلی با روز هفته؛ فارسی جلالی، انگلیسی/روسی میلادی. */
function fmt_date(string $isoLocal): string
{
    $parts = explode('-', substr($isoLocal, 0, 10));
    if (count($parts) !== 3) {
        return '';
    }

    $gy = (int) $parts[0];
    $gm = (int) $parts[1];
    $gd = (int) $parts[2];

    if (lang() === 'fa') {
        $jalali = jalali_from_gregorian($gy, $gm, $gd);
        return weekday($isoLocal) . ' ' . digits(
            $jalali['jd'] . ' ' . MONTHS['fa'][$jalali['jm'] - 1] . ' ' . $jalali['jy']
        );
    }

    return weekday($isoLocal) . ' ' . digits($gd . ' ' . MONTHS[lang()][$gm - 1] . ' ' . $gy);
}

/** فقط تاریخ بدون روز هفته (مثلاً «۸ آبان ۱۴۰۵» یا «16 December 2026»). */
function fmt_date_short(string $isoLocal): string
{
    $date = fmt_date($isoLocal);
    $space = mb_strpos($date, ' ');
    return $space === false ? $date : mb_substr($date, $space + 1);
}

function jalali_is_leap(int $jy): bool
{
    return jalali_calendar($jy)['leap'] === 0;
}

function jalali_month_length(int $jy, int $jm): int
{
    if ($jm <= 6) {
        return 31;
    }
    if ($jm <= 11) {
        return 30;
    }
    return jalali_is_leap($jy) ? 30 : 29;
}

/**
 * الگوریتم تقویم جلالی (نقل از jalaali-js، که چرخهٔ ۳۳‌سالهٔ تقویم ایران را پیاده می‌کند).
 * @return array{leap: int, gy: int, march: int}
 */
function jalali_calendar(int $jy): array
{
    $breaks = [
        -61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210,
        1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178,
    ];

    $leapJ = -14;
    $jp = $breaks[0];
    $jump = 0;

    for ($i = 1, $bl = count($breaks); $i < $bl; $i++) {
        $jm = $breaks[$i];
        $jump = $jm - $jp;
        if ($jy < $jm) {
            break;
        }
        $leapJ += intdiv($jump, 33) * 8 + intdiv($jump % 33, 4);
        $jp = $jm;
    }

    $n = $jy - $jp;
    $leapJ += intdiv($n, 33) * 8 + intdiv($n % 33 + 3, 4);
    if ($jump % 33 === 4 && $jump - $n === 4) {
        $leapJ += 1;
    }

    $gy = $jy + 621;
    $leapG = intdiv($gy, 4) - intdiv((intdiv($gy, 100) + 1) * 3, 4) - 150;
    $march = 20 + $leapJ - $leapG;

    if ($jump - $n < 6) {
        $n = $n - $jump + intdiv($jump + 4, 33) * 33;
    }
    $leap = ((($n + 1) % 33) - 1) % 4;
    if ($leap === -1) {
        $leap = 4;
    }

    return ['leap' => $leap, 'gy' => $gy, 'march' => $march];
}

/** میلادی → عدد روز جولیان (ظهر آن روز). */
function gregorian_to_jdn(int $gy, int $gm, int $gd): int
{
    $d = intdiv(($gy + intdiv($gm - 8, 6) + 100100) * 1461, 4)
        + intdiv(153 * (($gm + 9) % 12) + 2, 5)
        + $gd - 34840408;

    return $d - intdiv(intdiv($gy + 100100 + intdiv($gm - 8, 6), 100) * 3, 4) + 752;
}

/** عدد روز جولیان → میلادی. */
function jdn_to_gregorian(int $jdn): array
{
    $j = 4 * $jdn + 139361631;
    $j += intdiv(intdiv(4 * $jdn + 183187720, 146097) * 3, 4) * 4 - 3908;
    $i = intdiv($j % 1461, 4) * 5 + 308;

    return [
        'gd' => intdiv($i % 153, 5) + 1,
        'gm' => (intdiv($i, 153) % 12) + 1,
        'gy' => intdiv($j, 1461) - 100100 + intdiv(8 - ((intdiv($i, 153) % 12) + 1), 6),
    ];
}

/** عدد روز جولیان → جلالی. */
function jdn_to_jalali(int $jdn): array
{
    $gregorian = jdn_to_gregorian($jdn);
    $jy = $gregorian['gy'] - 621;
    $calendar = jalali_calendar($jy);
    $firstDay = gregorian_to_jdn($gregorian['gy'], 3, $calendar['march']);

    $k = $jdn - $firstDay;
    if ($k >= 0) {
        if ($k <= 185) {
            return ['jy' => $jy, 'jm' => 1 + intdiv($k, 31), 'jd' => $k % 31 + 1];
        }
        $k -= 186;
    } else {
        $jy -= 1;
        $k += 179;
        if ($calendar['leap'] === 1) {
            $k += 1;
        }
    }

    return ['jy' => $jy, 'jm' => 7 + intdiv($k, 30), 'jd' => $k % 30 + 1];
}

/** جلالی → عدد روز جولیان. */
function jalali_to_jdn(int $jy, int $jm, int $jd): int
{
    $calendar = jalali_calendar($jy);
    return gregorian_to_jdn($calendar['gy'], 3, $calendar['march'])
        + ($jm - 1) * 31 - intdiv($jm, 7) * ($jm - 7) + $jd - 1;
}

/** میلادی → جلالی. */
function jalali_from_gregorian(int $gy, int $gm, int $gd): array
{
    return jdn_to_jalali(gregorian_to_jdn($gy, $gm, $gd));
}

/** جلالی → میلادی. */
function gregorian_from_jalali(int $jy, int $jm, int $jd): array
{
    return jdn_to_gregorian(jalali_to_jdn($jy, $jm, $jd));
}

/**
 * اعتبارسنجی ورودی‌های کاربر. هر کدام null یعنی «نامعتبر».
 */
function valid_query(mixed $raw): ?string
{
    if (!is_string($raw)) {
        return null;
    }
    $query = trim($raw);
    if ($query === '' || mb_strlen($query) > 60) {
        return null;
    }
    if (preg_match('/[\x00-\x1f\x7f]/', $query) === 1) {
        return null;
    }
    return $query;
}

function valid_latitude(mixed $raw): ?float
{
    if (!is_numeric($raw)) {
        return null;
    }
    $value = (float) $raw;
    return ($value >= -90.0 && $value <= 90.0) ? $value : null;
}

function valid_longitude(mixed $raw): ?float
{
    if (!is_numeric($raw)) {
        return null;
    }
    $value = (float) $raw;
    return ($value >= -180.0 && $value <= 180.0) ? $value : null;
}

function valid_units(mixed $raw): string
{
    return is_string($raw) && strtolower($raw) === 'f' ? 'f' : 'c';
}

function valid_days(mixed $raw): int
{
    return max(1, min(7, (int) (is_numeric($raw) ? (float) $raw : 7)));
}

/** کلیدهای معیارهای نمودار ساعتی. */
const HOURLY_METRIC_KEYS = ['temp', 'wind', 'humidity', 'rain', 'uv'];

/** برچسبِ یک معیار ساعتی در زبانِ فعلی. */
function hourly_metric_label(string $key): string
{
    return t('metric_' . $key);
}

function valid_metric(mixed $raw): string
{
    return is_string($raw) && in_array($raw, HOURLY_METRIC_KEYS, true) ? $raw : 'temp';
}

/** نام شهر را برای مقایسه با نام‌های جایگزین شهرها نرمال می‌کند. */
function normalize_city(string $name): string
{
    $name = mb_strtolower(trim($name));
    $name = str_replace(['ي', 'ك', 'ئ', "\u{200c}", ' ', '-', '_'], ['ی', 'ک', 'ی', '', '', '', ''], $name);
    return str_replace('آ', 'ا', $name);
}

/** یافتن رکورد شهر از روی نامِ نرمال‌شدهٔ ورودی؛ null اگر پیدا نشد. */
function find_city(string $query): ?array
{
    $normalized = normalize_city($query);
    if ($normalized === '') {
        return null;
    }
    foreach (CITIES as $city) {
        foreach ($city['aliases'] as $alias) {
            if (normalize_city($alias) === $normalized) {
                return $city;
            }
        }
    }
    return null;
}

/** نامِ شهر در زبانِ فعلی. */
function city_name(array $city): string
{
    return $city['name'][lang()] ?? $city['name']['fa'];
}

/** نامِ کشورِ شهر در زبانِ فعلی. */
function city_country(array $city): string
{
    return $city['country'][lang()] ?? $city['country']['fa'];
}

/** تبدیل رکورد شهر به آرایهٔ «مکان» هم‌شکل با خروجی geocoding. */
function city_to_place(array $city): array
{
    return [
        'name' => city_name($city),
        'admin1' => null,
        'country' => city_country($city),
        'country_code' => $city['country_code'],
        'latitude' => $city['lat'],
        'longitude' => $city['lon'],
        'timezone' => $city['timezone'],
    ];
}