(function () {
  'use strict';
  if (!document.body.classList.contains('page-home')) return;

  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Home-only loading overlay — wait for first hero video on iOS so reveal matches playback
  (function setupHomeLoader() {
    var loader = document.getElementById('tlHomeLoader');
    if (!loader) return;

    var done = false;
    function finish() {
      if (done) return;
      done = true;
      loader.classList.add('is-done');
      loader.setAttribute('aria-busy', 'false');
      document.body.removeAttribute('data-tl-home-loading');
      window.setTimeout(function () {
        if (loader.parentNode) loader.parentNode.removeChild(loader);
      }, 500);
    }

    var firstVideo = document.querySelector('#tlHeroCarousel .carousel-item.active video.tl-hero-slide-video');
    var maxWait = reduceMotion ? 200 : (firstVideo ? 4500 : 2800);
    window.setTimeout(finish, maxWait);

    function finishSoon() {
      window.setTimeout(finish, reduceMotion ? 0 : 120);
    }

    if (firstVideo) {
      prepareHeroVideo(firstVideo);
      if (firstVideo.readyState >= 2 || (firstVideo.currentTime > 0 && !firstVideo.paused)) {
        finishSoon();
      } else {
        ['loadeddata', 'canplay', 'playing'].forEach(function (evt) {
          firstVideo.addEventListener(evt, finishSoon, { once: true });
        });
      }
      firstVideo.play().then(finishSoon).catch(function () { /* loader still ends on maxWait */ });
    } else if (document.readyState === 'complete') {
      finishSoon();
    } else {
      window.addEventListener('load', finishSoon, { once: true });
    }
  })();

  function hydrateBg(root) {
    if (!root) return;
    root.querySelectorAll('[data-tl-bg]').forEach(function (el) {
      var src = el.getAttribute('data-tl-bg');
      if (!src) return;
      el.style.backgroundImage = 'url("' + src + '")';
      el.removeAttribute('data-tl-bg');
    });
  }

  function prepareHeroVideo(video) {
    if (!video) return video;
    try {
      video.muted = true;
      video.defaultMuted = true;
      video.playsInline = true;
      video.setAttribute('muted', '');
      video.setAttribute('playsinline', '');
      video.setAttribute('webkit-playsinline', '');
    } catch (e) {}
    return video;
  }

  function ensureVideoSource(video) {
    if (!video) return null;
    prepareHeroVideo(video);
    var src = video.getAttribute('data-tl-video-src');
    if (!src) return video;
    // iOS prefers src on the video element itself
    if (!video.getAttribute('src') || video.getAttribute('src') !== src) {
      video.setAttribute('src', src);
      try { video.load(); } catch (e) {}
    }
    return video;
  }

  function playHeroVideo(video) {
    prepareHeroVideo(video);
    var p = video.play();
    if (p && typeof p.catch === 'function') {
      return p.catch(function () {
        // Retry once after a tick (common iOS race)
        return new Promise(function (resolve) {
          window.setTimeout(function () {
            prepareHeroVideo(video);
            var retry = video.play();
            if (retry && typeof retry.then === 'function') retry.then(resolve).catch(function () { resolve(); });
            else resolve();
          }, 120);
        });
      });
    }
    return Promise.resolve();
  }

  // Prefetch next hero stills after first paint
  window.setTimeout(function () {
    document.querySelectorAll('#tlHeroCarousel [data-tl-bg]').forEach(function (el, i) {
      if (i > 1) return;
      var src = el.getAttribute('data-tl-bg');
      if (!src) return;
      var img = new Image();
      img.decoding = 'async';
      img.src = src;
    });
  }, 600);

  // Scroll reveal
  var revealNodes = document.querySelectorAll('[data-reveal]');
  if (revealNodes.length && !reduceMotion && 'IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-inview');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.14, rootMargin: '0px 0px -40px 0px' });
    revealNodes.forEach(function (el) { io.observe(el); });
  } else {
    revealNodes.forEach(function (el) { el.classList.add('is-inview'); });
  }

  // Count-up metrics
  function animateCount(el, target, duration) {
    var start = 0;
    var startTs = null;
    function step(ts) {
      if (!startTs) startTs = ts;
      var p = Math.min((ts - startTs) / duration, 1);
      var eased = 1 - Math.pow(1 - p, 3);
      el.textContent = Math.floor(start + (target - start) * eased).toLocaleString();
      if (p < 1) requestAnimationFrame(step);
      else el.textContent = target.toLocaleString();
    }
    requestAnimationFrame(step);
  }

  var counters = document.querySelectorAll('[data-count]');
  if (counters.length && 'IntersectionObserver' in window) {
    var cio = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        var el = entry.target;
        var target = parseInt(el.getAttribute('data-count') || '0', 10);
        if (reduceMotion) el.textContent = target.toLocaleString();
        else animateCount(el, target, 1200);
        cio.unobserve(el);
      });
    }, { threshold: 0.5 });
    counters.forEach(function (el) { cio.observe(el); });
  }

  // Hero carousel: play a clip of each video, then swap to the next slide
  var hero = document.getElementById('tlHeroCarousel');
  if (hero && window.bootstrap && bootstrap.Carousel) {
    var clipSeconds = parseFloat(hero.getAttribute('data-tl-hero-clip') || '7') || 7;
    var carousel = bootstrap.Carousel.getOrCreateInstance(hero, {
      interval: hero.querySelector('[data-tl-slide-type="video"]') ? false : 6500,
      ride: false,
      pause: 'hover',
      wrap: true,
      touch: true
    });
    var advanceTimer = null;
    var timeHandler = null;
    var watchedVideo = null;

    function clearAdvance() {
      if (advanceTimer) {
        window.clearTimeout(advanceTimer);
        advanceTimer = null;
      }
    }

    function detachVideoWatch() {
      if (watchedVideo && timeHandler) {
        watchedVideo.removeEventListener('timeupdate', timeHandler);
      }
      timeHandler = null;
      watchedVideo = null;
    }

    function pauseAllHeroVideos(except) {
      detachVideoWatch();
      hero.querySelectorAll('video.tl-hero-slide-video').forEach(function (video) {
        if (except && video === except) return;
        try { video.pause(); } catch (e) {}
        try { video.currentTime = 0; } catch (e) {}
      });
    }

    function scheduleNext(delayMs) {
      clearAdvance();
      if (hero.querySelectorAll('.carousel-item').length < 2) return;
      advanceTimer = window.setTimeout(function () {
        carousel.next();
      }, Math.max(1200, delayMs));
    }

    function playActiveSlide() {
      var active = hero.querySelector('.carousel-item.active');
      if (!active) return;

      hydrateBg(active);
      clearAdvance();

      var video = active.querySelector('video.tl-hero-slide-video');
      pauseAllHeroVideos(video || null);

      active.querySelectorAll('.tl-hero-badge, .tl-hero-title, .tl-hero-subtitle, .tl-hero-copy .d-flex').forEach(function (node) {
        node.style.animation = 'none';
        void node.offsetWidth;
        node.style.animation = '';
      });

      if (!video) {
        scheduleNext(6500);
        return;
      }

      ensureVideoSource(video);
      detachVideoWatch();

      var started = false;
      var clipMs = clipSeconds * 1000;

      function beginClip() {
        if (started) return;
        started = true;
        // Avoid seeking before metadata on iOS — only reset when safe
        if (video.readyState >= 1) {
          try { video.currentTime = 0; } catch (e) {}
        }
        playHeroVideo(video).then(function () {
          /* playing or failed silently */
        });

        watchedVideo = video;
        timeHandler = function () {
          if (video.currentTime >= clipSeconds) {
            detachVideoWatch();
            clearAdvance();
            try { video.pause(); } catch (e) {}
            carousel.next();
          }
        };
        video.addEventListener('timeupdate', timeHandler);
        video.addEventListener('ended', function onEnded() {
          video.removeEventListener('ended', onEnded);
          detachVideoWatch();
          clearAdvance();
          carousel.next();
        }, { once: true });
        // Fallback if timeupdate is sparse
        scheduleNext(clipMs + 400);
      }

      if (video.readyState >= 2) {
        beginClip();
      } else {
        video.addEventListener('loadeddata', beginClip, { once: true });
        video.addEventListener('canplay', beginClip, { once: true });
        // iOS often needs an immediate play attempt to start buffering
        playHeroVideo(video).then(function () {
          if (video.readyState >= 2) beginClip();
        });
        // Safety if media never becomes ready
        scheduleNext(clipMs + 800);
      }
    }

    // Re-attempt active hero video after first user gesture (iOS policy)
    document.addEventListener('touchstart', function iosHeroUnlock() {
      var activeVideo = hero.querySelector('.carousel-item.active video.tl-hero-slide-video');
      if (activeVideo && activeVideo.paused) playHeroVideo(activeVideo);
    }, { once: true, passive: true });

    // Prefetch upcoming video sources so swaps feel instant
    window.setTimeout(function () {
      hero.querySelectorAll('video.tl-hero-slide-video').forEach(function (video, idx) {
        if (idx === 0) return;
        ensureVideoSource(video);
      });
    }, 400);

    hero.addEventListener('slide.bs.carousel', function (evt) {
      clearAdvance();
      pauseAllHeroVideos(null);
      hydrateBg(evt.relatedTarget);
      var nextVideo = evt.relatedTarget && evt.relatedTarget.querySelector('video.tl-hero-slide-video');
      if (nextVideo) ensureVideoSource(nextVideo);
    });

    hero.addEventListener('slid.bs.carousel', function () {
      playActiveSlide();
    });

    // Start first slide clip
    playActiveSlide();
  } else if (hero) {
    // Fallback without Bootstrap carousel API
    hero.addEventListener('slid.bs.carousel', function () {
      var active = hero.querySelector('.carousel-item.active');
      hydrateBg(active);
    });
  }

  // Destination card hover parallax (subtle)
  if (!reduceMotion) {
    document.querySelectorAll('.tl-dest-card').forEach(function (card) {
      var bg = card.querySelector('.tl-dest-bg');
      if (!bg) return;
      card.addEventListener('mousemove', function (e) {
        var r = card.getBoundingClientRect();
        var x = (e.clientX - r.left) / r.width - 0.5;
        var y = (e.clientY - r.top) / r.height - 0.5;
        bg.style.transform = 'scale(1.12) translate(' + (x * 8) + 'px,' + (y * 8) + 'px)';
      });
      card.addEventListener('mouseleave', function () {
        bg.style.transform = '';
      });
    });
  }
})();
