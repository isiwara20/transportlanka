<?php
declare(strict_types=1);

/**
 * Default public contact + social settings seeded for the live site.
 *
 * @return array<string, array{0:string,1:string}>
 */
function site_contact_setting_defaults(): array
{
    return [
        'support_hotline' => ['+94 775 61 68 69', 'contact'],
        'support_email' => ['support@transportlanka.com', 'contact'],
        'social_facebook' => ['https://www.facebook.com/chandilagroups/', 'social'],
        'social_instagram' => ['', 'social'],
        'social_whatsapp' => ['https://wa.me/94775616869', 'social'],
        'social_tiktok' => ['', 'social'],
    ];
}

function ensure_site_contact_settings(): void
{
    try {
        ensure_settings(site_contact_setting_defaults());
        // Keep hotline in sync with the requested public number if still on the old demo value.
        $current = get_setting('support_hotline', '');
        if ($current === '' || $current === '+94 11 234 5678') {
            set_setting('support_hotline', '+94 775 61 68 69', 'contact');
        }
    } catch (Throwable $e) {
        // Settings table may be unavailable during early install.
    }
}
