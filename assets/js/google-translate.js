(function () {
  'use strict';

  var SUPPORTED = { en: true, si: true, ta: true };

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
    var secure = location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = name + '=' + encodeURIComponent(value) + expires + '; path=/' + secure + '; SameSite=Lax';
    // Also set host/domain variants Google Translate sometimes expects
    try {
      var host = location.hostname;
      if (host && host.indexOf('.') !== -1) {
        document.cookie = name + '=' + encodeURIComponent(value) + expires + '; path=/; domain=.' + host + secure + '; SameSite=Lax';
      }
    } catch (e) {}
  }

  function clearGoogTrans() {
    var host = location.hostname;
    var expired = 'expires=Thu, 01 Jan 1970 00:00:00 GMT';
    document.cookie = 'googtrans=; path=/; ' + expired;
    document.cookie = 'googtrans=; path=/; domain=' + host + '; ' + expired;
    document.cookie = 'googtrans=; path=/; domain=.' + host + '; ' + expired;
  }

  function preferredLang() {
    var fromBody = (document.body && document.body.getAttribute('data-tl-lang')) || '';
    var fromCookie = readCookie('tl_lang');
    var lang = (fromBody || fromCookie || 'en').toLowerCase();
    return SUPPORTED[lang] ? lang : 'en';
  }

  function setGoogleLang(lang) {
    lang = (lang || 'en').toLowerCase();
    if (!SUPPORTED[lang]) lang = 'en';
    writeCookie('tl_lang', lang, 365);
    if (lang === 'en') {
      clearGoogTrans();
    } else {
      writeCookie('googtrans', '/en/' + lang, 365);
    }
  }

  function syncSelectWidget(lang) {
    var select = document.querySelector('.goog-te-combo');
    if (!select) return false;
    var value = lang === 'en' ? '' : lang;
    if (select.value === value) return true;
    select.value = value;
    select.dispatchEvent(new Event('change'));
    return true;
  }

  window.tlSetLanguage = function (lang) {
    setGoogleLang(lang);
    // Soft-navigate with lang query so PHP session stays in sync
    try {
      var url = new URL(window.location.href);
      url.searchParams.set('lang', lang);
      window.location.href = url.toString();
    } catch (e) {
      window.location.href = window.location.pathname + '?lang=' + encodeURIComponent(lang);
    }
  };

  window.googleTranslateElementInit = function () {
    if (!window.google || !google.translate) return;
    new google.translate.TranslateElement({
      pageLanguage: 'en',
      includedLanguages: 'en,si,ta',
      autoDisplay: false,
      multilanguagePage: false
    }, 'google_translate_element');

    var lang = preferredLang();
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
    var lang = link.getAttribute('data-tl-lang-switch') || 'en';
    window.tlSetLanguage(lang);
  });

  // Ensure cookie matches preferred language before GT script reads it
  setGoogleLang(preferredLang());
})();
