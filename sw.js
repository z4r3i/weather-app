/* Service worker آب‌وهوا: shell آفلاین + آخرین صفحه/دادهٔ دیده‌شده. */
const VERSION = "aw-v5";
const SHELL = [
  "./",
  "assets/icon.svg",
  "manifest.webmanifest",
];

/* پیام آفلاین سه‌زبانه؛ زبان از پارامتر ?lang= درخواست خوانده می‌شود (پیش‌فرض فارسی). */
const OFFLINE_MESSAGES = {
  fa: "آفلاین هستید.",
  en: "You are offline.",
  ru: "Вы офлайн.",
};

function offlineMessage(url) {
  const lang = url.searchParams.get("lang");
  return OFFLINE_MESSAGES[lang] || OFFLINE_MESSAGES.fa;
}

self.addEventListener("install", function (event) {
  event.waitUntil(
    caches.open(VERSION)
      .then(function (cache) { return cache.addAll(SHELL); })
      .then(function () { return self.skipWaiting(); })
  );
});

self.addEventListener("activate", function (event) {
  event.waitUntil(
    caches.keys()
      .then(function (keys) {
        return Promise.all(keys.filter(function (k) { return k !== VERSION; }).map(caches.delete));
      })
      .then(function () { return self.clients.claim(); })
  );
});

function isCacheable(response) {
  return response && response.ok && response.type === "basic";
}

self.addEventListener("fetch", function (event) {
  const request = event.request;
  if (request.method !== "GET") {
    return;
  }

  const url = new URL(request.url);
  if (url.origin !== self.location.origin) {
    return;
  }

  const isPage = request.mode === "navigate";
  const isApi = /\/api(-hourly|-suggest)?\.php$/.test(url.pathname);

  if (isPage || isApi) {
    // شبکه اول؛ در آفلاین یا خطا از آخرین نسخهٔ کش‌شده استفاده می‌شود.
    event.respondWith(
      fetch(request)
        .then(function (response) {
          if (isCacheable(response)) {
            const copy = response.clone();
            caches.open(VERSION).then(function (cache) { cache.put(request, copy); });
          }
          return response;
        })
        .catch(function () {
          return caches.match(request.url).then(function (cached) {
            if (cached) {
              return cached;
            }
            if (isPage) {
              return caches.match("./");
            }
            return new Response(JSON.stringify({ status: "offline", error: offlineMessage(url) }), {
              status: 503,
              headers: { "Content-Type": "application/json; charset=utf-8" },
            });
          });
        })
    );
    return;
  }

  // فایل‌های ثابت: کش اول؛ تطبیق دقیق با URL (بدون fallback بی‌کوئری).
  event.respondWith(
    caches.match(request.url).then(function (cached) {
      if (cached) {
        return cached;
      }
      return fetch(request).then(function (response) {
        if (isCacheable(response)) {
          const copy = response.clone();
          caches.open(VERSION).then(function (cache) { cache.put(request, copy); });
        }
        return response;
      });
    })
  );
});
