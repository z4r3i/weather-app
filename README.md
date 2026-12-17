<div align="center">

# آب‌وهوا · Weather · Погода

**فارسی · English · Русский** — a trilingual weather app powered by [Open-Meteo](https://open-meteo.com), no API key required.

[![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)](https://www.php.net)
[![Data](https://img.shields.io/badge/data-Open--Meteo-2C8BB8)](https://open-meteo.com)
[![PWA](https://img.shields.io/badge/PWA-ready-5A0FC8)](#tech-stack)

</div>

---

## 🌍 Languages · زبان‌ها · Языки

The app ships in three languages with a switcher in the header. The chosen language is kept via `?lang=` and an `aw-lang` cookie.

| Language | Calendar | Digits | Direction |
|----------|----------|--------|-----------|
| فارسی (`fa`) | Jalali | Persian | RTL |
| English (`en`) | Gregorian | Latin | LTR |
| Русский (`ru`) | Gregorian | Latin | LTR |

---

## English

### Features
- Current weather, a 24-hour hourly chart, and a 7-day daily forecast.
- Air quality (US AQI) with PM2.5, PM10, and ozone.
- Sun/moon path arc, moon phase, and illumination.
- Weather alerts (storm, snow, wind, rain, heat, cold, UV).
- 48 city shortcuts — 19 Iranian, 7 Russian, 6 English-speaking, and 16 major world cities — each with its own country and timezone. The list is ordered by the current language, so your language's cities appear first.
- City search with live suggestions (Open-Meteo geocoding).
- “My location” via the Geolocation API.
- Light/dark theme, share button, and offline PWA support (service worker).
- °C / °F units.

### Running locally
Requires PHP 8.3+ — no database, no API key.

```bash
php -S localhost:8000
```

Then open `http://localhost:8000/index.php`.

### API
- `api.php?q=<city>` or `api.php?lat=<lat>&lon=<lon>` — full forecast (JSON).
- `api-hourly.php?lat=<lat>&lon=<lon>&hours=24` — hourly data (JSON).
- `api-suggest.php?q=<query>` — place suggestions (JSON).

---

## فارسی

### امکانات
- وضعیت کنونی، نمودار ۲۴ ساعت آینده و پیش‌بینی ۷ روز.
- کیفیت هوا (شاخص آمریکا) با PM2.5 و PM10 و اوزون.
- کمان مسیر خورشید/ماه، فاز ماه و روشنایی.
- هشدارهای هوا (توفان، برف، باد، باران، گرما، سرما، UV).
- ۴۸ میان‌بر شهر — ۱۹ شهر ایران، ۷ شهر روسیه، ۶ شهر انگلیسی‌زبان و ۱۶ شهر مهم جهان — هرکدام با کشور و منطقهٔ زمانی خودش. فهرست بر اساس زبانِ فعلی مرتب می‌شود، پس شهرهای زبان شما در صدر قرار می‌گیرند.
- جست‌وجوی شهر با پیشنهاد زنده (geocoding Open-Meteo).
- «موقعیت من» با Geolocation API.
- تم روشن/تاریک، دکمهٔ هم‌رسانی و پشتیبانی آفلاین (PWA).
- واحد °C و °F.

### اجرا محلی
نیاز به PHP 8.3+ — بدون دیتابیس، بدون کلید API.

```bash
php -S localhost:8000
```

سپس `http://localhost:8000/index.php` را باز کنید.

---

## Русский

### Возможности
- Текущая погода, почасовой график на 24 часа и дневной прогноз на 7 дней.
- Качество воздуха (US AQI) с PM2.5, PM10 и озоном.
- Дуга пути солнца/луны, фаза и освещённость луны.
- Погодные предупреждения (гроза, снег, ветер, дождь, жара, холод, УФ).
- 48 городов — 19 иранских, 7 российских, 6 англоязычных и 16 крупных мировых — каждый со своей страной и часовым поясом. Список сортируется по текущему языку, поэтому города вашего языка идут первыми.
- Поиск города с живыми подсказками (геокодирование Open-Meteo).
- «Моё местоположение» через Geolocation API.
- Светлая/тёмная тема, кнопка «Поделиться» и офлайн-режим (PWA).
- Единицы °C и °F.

### Локальный запуск
Требуется PHP 8.3+ — без базы данных, без ключа API.

```bash
php -S localhost:8000
```

Затем откройте `http://localhost:8000/index.php`.

---

## Tech stack · تکنولوژی · Технологии
- **Backend:** PHP 8.3+ (no framework, no database)
- **Data:** [Open-Meteo](https://open-meteo.com) — forecast, geocoding, air quality
- **Frontend:** vanilla JS, CSS (logical properties, RTL-safe), SVG charts
- **PWA:** service worker + dynamic web manifest (`manifest.php`)

## Credits · امتنان · Авторы

Made by **Amir Mahdi Zarei**

ساخته شده توسط Amir Mahdi Zarei · Создано Amir Mahdi Zarei