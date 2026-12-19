(function ($) {
  'use strict';

  var base = (window.TL_BASE || '').replace(/\/$/, '');
  var endpoint = base + '/api/locations.php';
  var activeBox = null;
  var debounceTimers = {};

  function ensureBox($input) {
    var id = $input.data('tlSuggestId');
    if (!id) {
      id = 'tlsug-' + Math.random().toString(36).slice(2, 9);
      $input.data('tlSuggestId', id);
    }
    var $box = $('#' + id);
    if (!$box.length) {
      $box = $('<ul class="tl-suggest-list" id="' + id + '" role="listbox" hidden></ul>');
      var $wrap = $input.closest('.tl-suggest-wrap');
      if (!$wrap.length) {
        $input.wrap('<div class="tl-suggest-wrap position-relative"></div>');
        $wrap = $input.parent();
      }
      $wrap.append($box);
    }
    return $box;
  }

  function hideBox($box) {
    if ($box && $box.length) {
      $box.attr('hidden', true).empty();
    }
    if (activeBox && activeBox[0] === ($box && $box[0])) {
      activeBox = null;
    }
  }

  function render($input, items) {
    var $box = ensureBox($input);
    $box.empty();
    if (!items.length) {
      hideBox($box);
      return;
    }
    items.forEach(function (item, idx) {
      var label = item.label || item;
      var type = item.type || 'city';
      var $li = $('<li role="option" tabindex="-1"></li>');
      $li.attr('data-value', label);
      $li.html(
        '<i class="fa-solid fa-location-dot"></i>' +
        '<span class="tl-suggest-label"></span>' +
        '<span class="tl-suggest-meta"></span>'
      );
      $li.find('.tl-suggest-label').text(label);
      $li.find('.tl-suggest-meta').text(type === 'fleet' ? 'Fleet hub' : 'Sri Lanka');
      if (idx === 0) $li.addClass('is-active');
      $box.append($li);
    });
    $box.removeAttr('hidden');
    activeBox = $box;
  }

  function fetchSuggestions($input, q) {
    var key = $input.data('tlSuggestId') || $input.attr('name') || 'x';
    clearTimeout(debounceTimers[key]);
    debounceTimers[key] = setTimeout(function () {
      $.getJSON(endpoint, { q: q, limit: 10 })
        .done(function (res) {
          if (document.activeElement !== $input[0]) return;
          render($input, (res && res.results) || []);
        })
        .fail(function () {
          hideBox(ensureBox($input));
        });
    }, 180);
  }

  function pick($input, value) {
    $input.val(value).trigger('change');
    hideBox(ensureBox($input));
    $input.trigger('tl:suggest-picked', [value]);
  }

  $(document).on('input focus', 'input[data-tl-suggest]', function () {
    var $input = $(this);
    var q = String($input.val() || '').trim();
    fetchSuggestions($input, q);
  });

  $(document).on('keydown', 'input[data-tl-suggest]', function (e) {
    var $input = $(this);
    var $box = ensureBox($input);
    if ($box.attr('hidden')) return;
    var $items = $box.children('li');
    if (!$items.length) return;
    var $active = $items.filter('.is-active');
    var idx = $items.index($active);

    if (e.key === 'ArrowDown') {
      e.preventDefault();
      $items.removeClass('is-active');
      idx = Math.min(idx + 1, $items.length - 1);
      $items.eq(idx).addClass('is-active')[0].scrollIntoView({ block: 'nearest' });
    } else if (e.key === 'ArrowUp') {
      e.preventDefault();
      $items.removeClass('is-active');
      idx = Math.max(idx - 1, 0);
      $items.eq(idx).addClass('is-active')[0].scrollIntoView({ block: 'nearest' });
    } else if (e.key === 'Enter') {
      if ($active.length) {
        e.preventDefault();
        pick($input, $active.data('value'));
      }
    } else if (e.key === 'Escape') {
      hideBox($box);
    }
  });

  $(document).on('mousedown', '.tl-suggest-list li', function (e) {
    e.preventDefault();
    var $input = $(this).closest('.tl-suggest-wrap').find('input[data-tl-suggest]');
    pick($input, $(this).data('value'));
  });

  $(document).on('blur', 'input[data-tl-suggest]', function () {
    var $input = $(this);
    setTimeout(function () {
      hideBox(ensureBox($input));
    }, 140);
  });

  $(document).on('click', function (e) {
    if (!$(e.target).closest('.tl-suggest-wrap').length && activeBox) {
      hideBox(activeBox);
    }
  });
})(jQuery);
