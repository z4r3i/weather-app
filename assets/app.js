/**
 * رفتارهای سمت کلاینت:
 * 1) پیشنهاد شهرها هنگام تایپ (api-suggest.php).
 * 2) دکمه «موقعیت من» با Geolocation API.
 * 3) سوییچ تم روشن/تاریک با ذخیره در localStorage.
 * 4) ثبت service worker برای حالت آفلاین (PWA).
 * 5) دکمهٔ هم‌رسانی (Web Share API یا کپی لینک).
 * رشته‌های رابط از window.AW_I18N (توسط index.php به زبانِ فعلی تزریق می‌شود).
 */
(function () {
  "use strict";

  const I18N = window.AW_I18N || {};
  const tr = function (key, fallback) {
    return I18N[key] !== undefined ? I18N[key] : fallback;
  };

  /* ---------- هم‌رسانی ---------- */

  const shareBtn = document.getElementById("share-btn");
  if (shareBtn) {
    shareBtn.addEventListener("click", function () {
      const url = new URL(shareBtn.dataset.url, window.location.href).href;
      const title = document.title;

      if (navigator.share) {
        navigator.share({ title: title, text: title, url: url }).catch(function () {});
        return;
      }

      const done = function (ok) {
        const old = shareBtn.textContent;
        shareBtn.textContent = ok ? tr("copied", "✓ کپی شد") : tr("copy_failed", "✗ کپی نشد");
        shareBtn.classList.toggle("is-copied", ok);
        setTimeout(function () {
          shareBtn.textContent = old;
          shareBtn.classList.remove("is-copied");
        }, 1600);
      };

      const legacyCopy = function () {
        const ta = document.createElement("textarea");
        ta.value = url;
        ta.style.cssText = "position:fixed;opacity:0";
        document.body.appendChild(ta);
        ta.select();
        let ok = false;
        try { ok = document.execCommand("copy"); } catch (e) {}
        ta.remove();
        return ok;
      };

      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(function () { done(true); }, function () { done(legacyCopy()); });
      } else {
        done(legacyCopy());
      }
    });
  }

  /* ---------- شمارش دما هنگام بارگذاری ---------- */

  const tempEl = document.querySelector(".current__temp");
  if (tempEl && !window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
    const useFa = I18N.lang === "fa";
    const FA = "۰۱۲۳۴۵۶۷۸۹";
    const match = tempEl.textContent.trim().match(/^([۰-۹0-9.,\-]+)(.*)$/);
    if (match) {
      const toLatin = (s) => s.replace(/[۰-۹]/g, (d) => String(FA.indexOf(d)));
      const numeric = toLatin(match[1]).replace(/,/g, "");
      const target = parseFloat(numeric);
      if (isFinite(target)) {
        const dot = numeric.indexOf(".");
        const decimals = dot === -1 ? 0 : numeric.length - dot - 1;
        const suffix = match[2];
        const start = performance.now();
        const duration = 850;
        const tick = function (now) {
          const p = Math.min(1, (now - start) / duration);
          const eased = 1 - Math.pow(1 - p, 3);
          const value = (target * eased).toFixed(decimals);
          tempEl.textContent = (useFa ? value.replace(/\d/g, (d) => FA[+d]) : value) + suffix;
          if (p < 1) {
            window.requestAnimationFrame(tick);
          }
        };
        window.requestAnimationFrame(tick);
      }
    }
  }

  /* ---------- تم روشن/تاریک ---------- */

  const themeBtn = document.getElementById("theme-toggle");
  if (themeBtn) {
    const syncPressed = function () {
      themeBtn.setAttribute("aria-pressed", document.documentElement.dataset.theme === "light" ? "true" : "false");
    };
    syncPressed();
    themeBtn.addEventListener("click", function () {
      const light = document.documentElement.dataset.theme === "light";
      if (light) {
        delete document.documentElement.dataset.theme;
      } else {
        document.documentElement.dataset.theme = "light";
      }
      try {
        localStorage.setItem("aw-theme", light ? "dark" : "light");
      } catch (e) {}
      syncPressed();
    });
  }

  /* ---------- service worker ---------- */

  if ("serviceWorker" in navigator && location.protocol.indexOf("http") === 0) {
    window.addEventListener("load", function () {
      navigator.serviceWorker.register("sw.js").catch(function () {});
    });
  }

  /* ---------- موقعیت من ---------- */

  const geoBtn = document.getElementById("geo");
  if (geoBtn) {
    if (!navigator.geolocation) {
      geoBtn.hidden = true;
    } else {
      geoBtn.addEventListener("click", function () {
        geoBtn.disabled = true;
        geoBtn.textContent = tr("locating", "در حال یافتن موقعیت…");
        navigator.geolocation.getCurrentPosition(
          function (position) {
            const params = new URLSearchParams(window.location.search);
            params.delete("q");
            params.set("lat", position.coords.latitude.toFixed(4));
            params.set("lon", position.coords.longitude.toFixed(4));
            window.location.href = "index.php?" + params.toString();
          },
          function () {
            geoBtn.disabled = false;
            geoBtn.innerHTML = '<span aria-hidden="true">📍</span> ' + tr("my_location", "موقعیت من");
            alert(tr("geo_failed", "دسترسی به موقعیت ممکن نشد؛ نام شهر را وارد کنید."));
          },
          { timeout: 10000, maximumAge: 600000 }
        );
      });
    }
  }

  /* ---------- پیشنهاد شهرها ---------- */

  const input = document.getElementById("q");
  const list = document.getElementById("suggest");
  if (!input || !list) {
    return;
  }

  const DEBOUNCE_MS = 250;
  const MIN_CHARS = 2;
  let timer = null;
  let controller = null;
  let activeIndex = -1;
  let items = [];

  function clear() {
    list.innerHTML = "";
    items = [];
    activeIndex = -1;
  }

  function hint(text) {
    list.innerHTML = "";
    const li = document.createElement("li");
    li.className = "hint";
    li.textContent = text;
    list.appendChild(li);
  }

  function render(results) {
    list.innerHTML = "";
    items = results;
    activeIndex = -1;

    if (results.length === 0) {
      hint(tr("suggest_none", "مکانی با این نام پیدا نشد."));
      return;
    }

    results.forEach(function (place) {
      const li = document.createElement("li");
      li.dataset.lat = String(place.latitude);
      li.dataset.lon = String(place.longitude);
      li.dataset.name = place.name;
      const region = [place.admin1, place.country].filter(Boolean).join(tr("region_sep", "، "));
      li.textContent = place.name + (region ? " — " + region : "");
      li.addEventListener("click", function () {
        go(place.name);
      });
      list.appendChild(li);
    });
  }

  function go(name) {
    const params = new URLSearchParams(window.location.search);
    params.delete("lat");
    params.delete("lon");
    params.set("q", name);
    window.location.href = "index.php?" + params.toString();
  }

  function search(query) {
    if (controller) {
      controller.abort();
    }
    controller = new AbortController();
    hint(tr("searching", "در حال جست‌وجو…"));

    const params = new URLSearchParams({ q: query, count: "6" });
    if (I18N.lang) {
      params.set("lang", I18N.lang);
    }
    fetch("api-suggest.php?" + params.toString(), { signal: controller.signal })
      .then(function (response) {
        if (!response.ok) {
          return response.json().then(function (body) {
            throw new Error(body.error || tr("request_failed", "پاسخ ناموفق: ") + response.status);
          });
        }
        return response.json();
      })
      .then(function (body) {
        render(body.results || []);
      })
      .catch(function (error) {
        if (error && error.name === "AbortError") {
          return;
        }
        clear();
        hint(tr("search_failed", "جست‌وجو ناموفق بود: ") + (error && error.message ? error.message : tr("unknown_error", "خطای ناشناخته")));
      });
  }

  input.addEventListener("input", function () {
    const query = input.value.trim();
    if (timer) {
      clearTimeout(timer);
    }
    if (query.length < MIN_CHARS) {
      clear();
      return;
    }
    timer = setTimeout(function () {
      search(query);
    }, DEBOUNCE_MS);
  });

  input.addEventListener("keydown", function (event) {
    if (event.key === "ArrowDown" || event.key === "ArrowUp") {
      if (items.length === 0) {
        return;
      }
      event.preventDefault();
      activeIndex = event.key === "ArrowDown"
        ? Math.min(activeIndex + 1, items.length - 1)
        : Math.max(activeIndex - 1, 0);
      Array.from(list.children).forEach(function (li, index) {
        li.classList.toggle("is-active", index === activeIndex);
      });
    } else if (event.key === "Enter" && activeIndex >= 0 && items[activeIndex]) {
      event.preventDefault();
      go(items[activeIndex].name);
    }
  });

  document.addEventListener("click", function (event) {
    if (!list.contains(event.target) && event.target !== input) {
      clear();
    }
  });
})();