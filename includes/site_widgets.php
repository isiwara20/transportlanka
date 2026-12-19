<?php
/**
 * Global floating widgets: chatbot, WhatsApp, scroll-to-top.
 * Skip on print / when explicitly disabled.
 */
declare(strict_types=1);

if (!empty($hideSiteWidgets)) {
    return;
}

$waUrl = trim(get_setting('social_whatsapp', ''));
if ($waUrl === '') {
    $waUrl = 'https://wa.me/' . site_phone_digits();
}
if (!str_contains($waUrl, 'text=')) {
    $waUrl .= (str_contains($waUrl, '?') ? '&' : '?') . 'text=' . rawurlencode('Hi TransportLanka, I need help with a booking.');
}
$supportPhone = site_phone_display();
$supportEmail = get_setting('support_email', 'support@transportlanka.com');
?>
<div class="tl-float-widgets no-print" id="tlFloatWidgets" aria-live="polite">
    <button type="button" class="tl-float-btn tl-float-top" id="tlScrollTop" hidden title="Back to top" aria-label="Back to top">
        <i class="fa-solid fa-arrow-up" aria-hidden="true"></i>
    </button>

    <a class="tl-float-btn tl-float-wa" id="tlWhatsAppFloat"
       href="<?= e($waUrl) ?>" target="_blank" rel="noopener noreferrer"
       title="Chat on WhatsApp" aria-label="Chat on WhatsApp">
        <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
    </a>

    <button type="button" class="tl-float-btn tl-float-chat" id="tlChatToggle" title="Open chat assistant" aria-label="Open chat assistant" aria-expanded="false" aria-controls="tlChatPanel">
        <i class="fa-solid fa-comments" aria-hidden="true"></i>
    </button>
</div>

<div class="tl-chat-panel no-print" id="tlChatPanel" hidden role="dialog" aria-label="TransportLanka chat assistant" aria-modal="false">
    <div class="tl-chat-head">
        <div class="tl-chat-head-brand">
            <span class="tl-chat-avatar" aria-hidden="true"><i class="fa-solid fa-robot"></i></span>
            <div>
                <strong>Lanka Assist</strong>
                <small>Online · Booking help</small>
            </div>
        </div>
        <button type="button" class="tl-chat-close" id="tlChatClose" aria-label="Close chat">
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </button>
    </div>
    <div class="tl-chat-body" id="tlChatBody"></div>
    <div class="tl-chat-quick" id="tlChatQuick" aria-label="Quick questions"></div>
    <form class="tl-chat-form" id="tlChatForm" autocomplete="off">
        <input type="text" id="tlChatInput" class="tl-chat-input" maxlength="400" placeholder="Ask about bookings, routes, suppliers…" required aria-label="Message">
        <button type="submit" class="tl-chat-send" aria-label="Send message"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i></button>
    </form>
</div>

<script>
window.TL_CHAT = <?= json_encode([
    'phone' => $supportPhone,
    'email' => $supportEmail,
    'whatsapp' => $waUrl,
    'base' => rtrim(BASE_URL, '/'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
