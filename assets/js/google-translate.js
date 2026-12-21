(function () {
  'use strict';

  var SUPPORTED = {
    'en': 'en',
    'si': 'si',
    'ta': 'ta',
    'hi': 'hi',
    'zh-cn': 'zh-CN',
    'de': 'de',
    'ru': 'ru',
    'fr': 'fr',
    'ar': 'ar',
    'ja': 'ja'
  };

  function normalizeLang(lang) {
    var key = String(lang || 'en').toLowerCase();
    return SUPPORTED[key] || 'en';
  }

  function cookieExtras() {
    var secure = location.protocol === 'https:' ? '; Secure' : '';
    return secure + '; SameSite=Lax';
  }

  function readCookie(name) {
    var match = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/([.$?*|{}()[\]\\/+^])/g, '\\$1') + '=([^;]*)'));
    return match ? decodeURIComponent(match[1]) : '';
  }

  function writeCookie(name, value, days) {
    var expires = '';
    if (typeof days === 'number') {
      var date = new Date();
      date.setTime(date.getTime() + days * 24 * 60 * 60 * 1000);
      expires = '; expires=' + date.toUTCString();
    }
    // googtrans must keep literal slashes — encodeURIComponent breaks GT restore-to-English
    var raw = name === 'googtrans' ? String(value) : encodeURIComponent(value);
    var base = name + '=' + raw + expires + '; path=/' + cookieExtras();
    document.cookie = base;
    try {
      var host = location.hostname;
      if (host && host.indexOf('.') !== -1 && !/^\d+\.\d+\.\d+\.\d+$/.test(host)) {
        document.cookie = name + '=' + raw + expires + '; path=/; domain=.' + host + cookieExtras();
      }
    } catch (e) {}
  }

  function clearCookieName(name) {
    var expired = '; expires=Thu, 01 Jan 1970 00:00:00 GMT';
    var extras = cookieExtras();
    var host = location.hostname || '';
    var paths = ['/', location.pathname || '/'];
    var domains = ['', host ? '; domain=' + host : '', ''];

    if (host && host.indexOf('.') !== -1 && !/^\d+\.\d+\.\d+\.\d+$/.test(host)) {
      domains.push('; domain=.' + host);
      var parts = host.split('.');
      if (parts.length > 2) {
        domains.push('; domain=.' + parts.slice(-2).join('.'));
      }
    }

    paths.forEach(function (path) {
      domains.forEach(function (domainPart) {
        document.cookie = name + '=' + expired + '; path=' + path + domainPart + extras;
        // Also clear without SameSite/Secure for older cookie shapes
        document.cookie = name + '=' + expired + '; path=' + path + domainPart;
      });
    });
  }

  function clearGoogTrans() {
    clearCookieName('googtrans');
    clearCookieName('googtrans'.toUpperCase());
  }

  function stripTranslateDom() {
    try {
      document.documentElement.classList.remove('translated-ltr', 'translated-rtl');
      if (document.body) {
        document.body.classList.remove('translated-ltr', 'translated-rtl');
        document.body.style.top = '';
        document.body.style.position = '';
      }
      var banner = document.querySelector('.goog-te-banner-frame');
      if (banner && banner.parentNode) banner.parentNode.removeChild(banner);
      var skip = document.querySelector('body > .skiptranslate');
      if (skip && skip.parentNode) skip.parentNode.removeChild(skip);
    } catch (e) {}
  }

  function preferredLang() {
    var fromBody = (document.body && document.body.getAttribute('data-tl-lang')) || '';
    var fromCookie = readCookie('tl_lang');
    return normalizeLang(fromBody || fromCookie || 'en');
  }

  function setGoogleLang(lang) {
    lang = normalizeLang(lang);
    writeCookie('tl_lang', lang, 365);
    if (lang === 'en') {
      clearGoogTrans();
      stripTranslateDom();
    } else {
      writeCookie('googtrans', '/en/' + lang, 365);
    }
  }

  function syncSelectWidget(lang) {
    var select = document.querySelector('.goog-te-combo');
    if (!select) return false;

    if (lang === 'en') {
      // Prefer explicit English if present; empty = "original" in most GT builds
      var enOpt = Array.prototype.find.call(select.options || [], function (o) {
        return o.value === 'en' || /^english$/i.test((o.textContent || '').trim());
      });
      var next = enOpt ? enOpt.value : '';
      if (select.value !== next) {
        select.value = next;
        select.dispatchEvent(new Event('change', { bubbles: true }));
      }
      // Second pass: empty original (needed when GT leaves residual SI/TA)
      window.setTimeout(function () {
        if (!select) return;
        if (select.value && select.value !== 'en') {
          select.value = '';
          select.dispatchEvent(new Event('change', { bubbles: true }));
        }
      }, 50);
      return true;
    }

    if (select.value === lang) return true;
    select.value = lang;
    select.dispatchEvent(new Event('change', { bubbles: true }));
    return true;
  }

  function navigateWithLang(lang) {
    try {
      var url = new URL(window.location.href);
      url.searchParams.set('lang', lang);
      // Bust bfcache / stale translated DOM on mobile
      url.searchParams.set('_tl', String(Date.now()));
      window.location.replace(url.toString());
    } catch (e) {
      window.location.href = window.location.pathname + '?lang=' + encodeURIComponent(lang) + '&_tl=' + Date.now();
    }
  }

  window.tlSetLanguage = function (lang) {
    lang = normalizeLang(lang);
    setGoogleLang(lang);
    if (lang === 'en') {
      // Extra clear pass — mobile Safari often keeps a domain googtrans otherwise
      clearGoogTrans();
      stripTranslateDom();
    }
    navigateWithLang(lang);
  };

  window.googleTranslateElementInit = function () {
    if (!window.google || !google.translate) return;
    var lang = preferredLang();
    // Never boot GT on English — leftover cookies would re-translate the page
    if (lang === 'en') {
      clearGoogTrans();
      stripTranslateDom();
      return;
    }

    new google.translate.TranslateElement({
      pageLanguage: 'en',
      includedLanguages: 'en,si,ta,hi,zh-CN,de,ru,fr,ar,ja',
      autoDisplay: false,
      multilanguagePage: false
    }, 'google_translate_element');

    var tries = 0;
    var timer = setInterval(function () {
      tries += 1;
      if (syncSelectWidget(lang) || tries > 40) {
        clearInterval(timer);
      }
    }, 200);
  };

  document.addEventListener('click', function (e) {
    var link = e.target.closest('[data-tl-lang-switch]');
    if (!link) return;
    e.preventDefault();
    e.stopPropagation();
    var lang = link.getAttribute('data-tl-lang-switch') || 'en';
    window.tlSetLanguage(lang);
  }, true);

  // Sync cookies before GT can read them
  var bootLang = preferredLang();
  setGoogleLang(bootLang);
  if (bootLang === 'en') {
    clearGoogTrans();
  }
})();
