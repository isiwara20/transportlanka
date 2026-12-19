(function ($) {
  'use strict';

  // Theme Toggle (Light / Deep Navy Dark Mode)
  const root = document.documentElement;
  const savedTheme = localStorage.getItem('tl_theme') || 'light';
  root.setAttribute('data-theme', savedTheme);
  if (savedTheme === 'dark') {
    $('.tl-theme-toggle i').removeClass('fa-moon').addClass('fa-sun');
  }

  $(document).on('click', '.tl-theme-toggle', function () {
    const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    root.setAttribute('data-theme', next);
    localStorage.setItem('tl_theme', next);
    $('.tl-theme-toggle i')
      .removeClass('fa-moon fa-sun')
      .addClass(next === 'dark' ? 'fa-sun' : 'fa-moon');
  });

  // Mobile portal sidebar drawer
  function tlSetPortalMenu(open) {
    const $side = $('#tlSidebar');
    const $backdrop = $('#tlSidebarBackdrop');
    const $toggle = $('#tlSidebarToggle');
    if (!$side.length) return;
    open = !!open;
    $side.toggleClass('show-mobile', open);
    if (open) {
      $backdrop.removeAttr('hidden');
    } else {
      $backdrop.attr('hidden', 'hidden');
    }
    $('body').toggleClass('tl-portal-menu-open', open);
    $toggle.attr('aria-expanded', open ? 'true' : 'false');
  }
  $(document).on('click', '#tlSidebarToggle, #tlSidebarOpenBtn', function (e) {
    e.preventDefault();
    e.stopPropagation();
    tlSetPortalMenu(!$('.tl-sidebar').hasClass('show-mobile'));
  });
  $(document).on('click', '#tlSidebarClose', function (e) {
    e.preventDefault();
    e.stopPropagation();
    tlSetPortalMenu(false);
  });
  $(document).on('click', '#tlSidebarBackdrop', function (e) {
    e.preventDefault();
    e.stopPropagation();
    tlSetPortalMenu(false);
  });
  $(document).on('keydown', function (e) {
    if (e.key === 'Escape') tlSetPortalMenu(false);
  });
  $(window).on('resize', function () {
    if (window.innerWidth >= 992) tlSetPortalMenu(false);
  });

  // Keep portal side-menu scroll position (don't jump to top when a lower item is selected)
  (function () {
    const nav = document.querySelector('.tl-sidebar-nav');
    if (!nav) return;
    const key = 'tl_sidebar_scroll';

    function saveScroll() {
      try { sessionStorage.setItem(key, String(nav.scrollTop)); } catch (e) { /* ignore */ }
    }

    function restoreScroll() {
      const saved = sessionStorage.getItem(key);
      if (saved === null) return;
      const y = parseInt(saved, 10);
      if (isNaN(y)) return;
      nav.scrollTop = y;
    }

    restoreScroll();
    requestAnimationFrame(restoreScroll);
    setTimeout(restoreScroll, 0);
    setTimeout(restoreScroll, 50);

    nav.addEventListener('scroll', saveScroll, { passive: true });
    $(document).on('mousedown', '.tl-sidebar-link', function (e) {
      try { this.focus({ preventScroll: true }); } catch (err) { /* ignore */ }
      saveScroll();
    });
    $(document).on('click', '.tl-sidebar-link', function () {
      saveScroll();
    });
  })();

  // Transparent header on scroll
  const header = document.querySelector('.tl-header');
  if (header) {
    const syncHeaderScroll = function () {
      header.classList.toggle('is-scrolled', window.scrollY > 12);
    };
    syncHeaderScroll();
    window.addEventListener('scroll', syncHeaderScroll, { passive: true });
  }

  // Global AJAX CSRF Setup
  const csrfToken = $('meta[name="csrf-token"]').attr('content') || '';
  $.ajaxSetup({
    headers: { 'X-CSRF-TOKEN': csrfToken }
  });

  // Permission-gated portal links → overlay instead of raw 403
  $(document).on('click', 'a[data-tl-denied]', function (e) {
    e.preventDefault();
    const msg = this.getAttribute('data-tl-denied') || 'You do not have permission for this section.';
    if (typeof window.tlPopup === 'function') {
      window.tlPopup('error', msg, { title: 'Access denied' });
    } else {
      Swal.fire({ icon: 'error', title: 'Access denied', text: msg, customClass: { popup: 'tl-swal-popup' } });
    }
  });

  // Confirm logout with overlay
  $(document).on('click', 'a[data-tl-logout], a.tl-logout-btn', function (e) {
    const href = this.getAttribute('href');
    if (!href || $(this).data('logoutConfirmed')) return true;
    e.preventDefault();
    Swal.fire({
      title: 'Sign out?',
      text: 'You will need to sign in again to access your portal.',
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'Yes, sign out',
      cancelButtonText: 'Stay signed in',
      confirmButtonColor: '#DC2626',
      cancelButtonColor: '#64748B',
      customClass: { popup: 'tl-swal-popup' }
    }).then(function (result) {
      if (result.isConfirmed) {
        window.location.href = href;
      }
    });
  });

  // Confirm destructive actions with SweetAlert2
  $(document).on('submit', 'form[data-confirm]', function (e) {
    const form = this;
    if ($(form).data('confirmed')) return true;
    e.preventDefault();
    const msg = $(form).data('confirm') || 'Are you sure you want to proceed?';
    Swal.fire({
      title: 'Confirm Action',
      text: msg,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#102C43',
      cancelButtonColor: '#64748B',
      confirmButtonText: 'Yes, Proceed'
    }).then((res) => {
      if (res.isConfirmed) {
        $(form).data('confirmed', true);
        form.submit();
      }
    });
  });

  function tlNormalizeIcon(type) {
    const t = String(type || 'info').toLowerCase();
    if (t === 'danger' || t === 'error' || t === 'failed' || t === 'fail') return 'error';
    if (t === 'success' || t === 'ok') return 'success';
    if (t === 'warning' || t === 'warn') return 'warning';
    if (t === 'question') return 'question';
    return 'info';
  }

  function tlFlashTitle(icon) {
    if (icon === 'success') return 'Success';
    if (icon === 'error') return 'Something went wrong';
    if (icon === 'warning') return 'Please note';
    return 'Notice';
  }

  // Bottom-right toast (AJAX / lightweight notices)
  window.tlToast = function (type, msg) {
    const icon = tlNormalizeIcon(type);
    Swal.fire({
      toast: true,
      position: 'bottom-end',
      icon: icon,
      title: msg,
      showConfirmButton: false,
      timer: 4200,
      timerProgressBar: true,
      customClass: { popup: 'tl-swal-toast' }
    });
  };

  // Centered popup for booking / form flash results
  window.tlPopup = function (type, msg, opts) {
    const icon = tlNormalizeIcon(type);
    const options = opts || {};
    return Swal.fire({
      icon: icon,
      title: options.title || tlFlashTitle(icon),
      text: msg,
      confirmButtonText: options.confirmText || 'OK',
      confirmButtonColor: icon === 'success' ? '#35B7A9' : (icon === 'error' ? '#DC2626' : '#102C43'),
      customClass: { popup: 'tl-swal-popup' }
    });
  };

  // Auto-show session flash after redirects (bookings, reviews, admin actions, etc.)
  if (window.TL_FLASH && window.TL_FLASH.message) {
    window.tlPopup(window.TL_FLASH.type, window.TL_FLASH.message);
  }

  // Network / HTTP errors from AJAX (skip aborted requests)
  $(document).ajaxError(function (_e, xhr) {
    if (xhr.status === 0 || xhr.statusText === 'abort') return;
    let msg = 'Request failed. Please try again.';
    try {
      const data = xhr.responseJSON || JSON.parse(xhr.responseText || '{}');
      if (data && data.message) msg = data.message;
    } catch (_err) { /* keep default */ }
    if (xhr.status >= 400) {
      window.tlToast('error', msg);
    }
  });
})(jQuery);
