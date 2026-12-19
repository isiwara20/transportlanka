(function () {
  'use strict';

  var cfg = window.TL_CHAT || {};
  var base = cfg.base || '';

  function qs(sel, root) { return (root || document).querySelector(sel); }

  /* ---------- Scroll to top ---------- */
  var topBtn = qs('#tlScrollTop');
  if (topBtn) {
    var onScroll = function () {
      if (window.scrollY > 380) topBtn.removeAttribute('hidden');
      else topBtn.setAttribute('hidden', '');
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    topBtn.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  /* ---------- Chatbot ---------- */
  var panel = qs('#tlChatPanel');
  var body = qs('#tlChatBody');
  var form = qs('#tlChatForm');
  var input = qs('#tlChatInput');
  var quick = qs('#tlChatQuick');
  var toggle = qs('#tlChatToggle');
  var closeBtn = qs('#tlChatClose');
  if (!panel || !body || !form || !input || !toggle) return;

  var quickPrompts = [
    'Self-drive booking',
    'Airport transfer',
    'Shared routes',
    'Become a supplier',
    'Talk to support'
  ];

  var knowledge = [
    {
      keys: ['self', 'drive', 'rent', 'car hire', 'vehicle'],
      answer: 'For self-drive, open Self-Drive, pick dates and city, then choose an approved vehicle. Pricing is shown in LKR before you pay.'
    },
    {
      keys: ['airport', 'bia', 'transfer', 'pickup', 'flight'],
      answer: 'Airport transfers cover BIA meet & greet with fixed LKR quotes. Use Airport Transfers or search “Airport Transfer” on the homepage.'
    },
    {
      keys: ['shared', 'seat', 'shuttle', 'bus', 'route', 'ticket'],
      answer: 'Shared routes let you book exact seats on intercity trips. Check Shared Routes, pick origin/destination, then reserve seats and get a QR ticket.'
    },
    {
      keys: ['chauffeur', 'driver', 'with driver', 'tour'],
      answer: 'Need a chauffeur? Use With Driver for day hires and island tours with verified drivers and fuel-aware quotes.'
    },
    {
      keys: ['supplier', 'fleet', 'list vehicle', 'partner'],
      answer: 'Fleet owners can join via Become a Supplier, complete KYC, then list vehicles from the supplier portal after admin approval.'
    },
    {
      keys: ['agency', 'hotel', 'hire job', 'commission'],
      answer: 'Hotels and agencies can post guest hires through Agency Registration. Guest contacts unlock after commission settlement.'
    },
    {
      keys: ['price', 'cost', 'rate', 'lkr', 'fare', 'payment'],
      answer: 'All public quotes show itemized LKR amounts. You can pay online or by bank transfer where enabled; receipts appear in your portal.'
    },
    {
      keys: ['cancel', 'refund', 'deposit'],
      answer: 'Cancellations and refunds follow the booking terms. Open the booking in your customer portal or contact support with your booking reference.'
    },
    {
      keys: ['login', 'register', 'account', 'otp', 'password'],
      answer: 'Create an account from Register, verify the email OTP, then sign in. Use Forgot password if you need a reset code.'
    },
    {
      keys: ['support', 'help', 'human', 'agent', 'contact', 'phone', 'whatsapp', 'talk'],
      answer: 'You can reach us on WhatsApp, call ' + (cfg.phone || '+94 775 61 68 69') + ', or email ' + (cfg.email || 'support@transportlanka.com') + '.'
    },
    {
      keys: ['hello', 'hi', 'hey', 'good morning', 'good evening'],
      answer: 'Ayubowan! I’m Lanka Assist. Ask about self-drive, airport transfers, shared seats, supplier signup, or support.'
    }
  ];

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function addBubble(role, text, asHtml) {
    var row = document.createElement('div');
    row.className = 'tl-chat-row is-' + role;
    var bubble = document.createElement('div');
    bubble.className = 'tl-chat-bubble';
    if (asHtml) bubble.innerHTML = text;
    else bubble.textContent = text;
    row.appendChild(bubble);
    body.appendChild(row);
    body.scrollTop = body.scrollHeight;
  }

  function replyFor(message) {
    var q = String(message || '').toLowerCase().trim();
    if (!q) return 'Please type a short question.';

    if (/whatsapp|wa\b/.test(q) && cfg.whatsapp) {
      return {
        html: 'Sure — tap below to continue on WhatsApp with our team.<br><a class="tl-chat-cta" href="' + escapeHtml(cfg.whatsapp) + '" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-whatsapp"></i> WhatsApp us</a>'
      };
    }

    var best = null;
    var bestScore = 0;
    knowledge.forEach(function (item) {
      var score = 0;
      item.keys.forEach(function (k) {
        if (q.indexOf(k) !== -1) score += k.length > 4 ? 2 : 1;
      });
      if (score > bestScore) {
        bestScore = score;
        best = item;
      }
    });

    if (best && bestScore > 0) {
      var ans = best.answer;
      if (/support|whatsapp|talk|human|agent/.test(q) && cfg.whatsapp) {
        return {
          html: escapeHtml(ans) + '<br><a class="tl-chat-cta" href="' + escapeHtml(cfg.whatsapp) + '" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-whatsapp"></i> Continue on WhatsApp</a>'
            + ' · <a href="' + escapeHtml(base + '/support.php') + '">Support page</a>'
        };
      }
      if (/self.?drive|rent/.test(q)) {
        return { html: escapeHtml(ans) + '<br><a class="tl-chat-cta" href="' + escapeHtml(base + '/self-drive.php') + '">Browse self-drive</a>' };
      }
      if (/airport|bia|transfer/.test(q)) {
        return { html: escapeHtml(ans) + '<br><a class="tl-chat-cta" href="' + escapeHtml(base + '/airport-transfers.php') + '">Airport transfers</a>' };
      }
      if (/shared|seat|shuttle|route/.test(q)) {
        return { html: escapeHtml(ans) + '<br><a class="tl-chat-cta" href="' + escapeHtml(base + '/shared-routes.php') + '">View shared routes</a>' };
      }
      if (/supplier|fleet/.test(q)) {
        return { html: escapeHtml(ans) + '<br><a class="tl-chat-cta" href="' + escapeHtml(base + '/become-supplier.php') + '">Become a supplier</a>' };
      }
      return ans;
    }

    return {
      html: 'I can help with self-drive, airport transfers, shared seats, supplier signup, and support. Try a quick button below, or chat on WhatsApp.'
        + (cfg.whatsapp ? '<br><a class="tl-chat-cta" href="' + escapeHtml(cfg.whatsapp) + '" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>' : '')
    };
  }

  function botRespond(message) {
    addBubble('user', message);
    var typing = document.createElement('div');
    typing.className = 'tl-chat-row is-bot';
    typing.innerHTML = '<div class="tl-chat-bubble is-typing"><span></span><span></span><span></span></div>';
    body.appendChild(typing);
    body.scrollTop = body.scrollHeight;

    window.setTimeout(function () {
      if (typing.parentNode) typing.parentNode.removeChild(typing);
      var res = replyFor(message);
      if (typeof res === 'string') addBubble('bot', res);
      else addBubble('bot', res.html, true);
    }, 450 + Math.min(700, message.length * 12));
  }

  function openChat() {
    panel.hidden = false;
    toggle.setAttribute('aria-expanded', 'true');
    toggle.classList.add('is-open');
    if (!body.dataset.booted) {
      body.dataset.booted = '1';
      addBubble('bot', 'Ayubowan! I’m Lanka Assist for TransportLanka. Ask about bookings, routes, or suppliers — or jump to WhatsApp anytime.');
      quick.innerHTML = '';
      quickPrompts.forEach(function (label) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'tl-chat-chip';
        btn.textContent = label;
        btn.addEventListener('click', function () { botRespond(label); });
        quick.appendChild(btn);
      });
    }
    window.setTimeout(function () { input.focus(); }, 50);
  }

  function closeChat() {
    panel.hidden = true;
    toggle.setAttribute('aria-expanded', 'false');
    toggle.classList.remove('is-open');
  }

  toggle.addEventListener('click', function () {
    if (panel.hidden) openChat();
    else closeChat();
  });
  if (closeBtn) closeBtn.addEventListener('click', closeChat);

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var msg = (input.value || '').trim();
    if (!msg) return;
    input.value = '';
    botRespond(msg);
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !panel.hidden) closeChat();
  });
})();
