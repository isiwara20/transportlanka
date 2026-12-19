<?php
/**
 * Shared portal menu definitions.
 * Sets $portalType, $activeMenu, $portalNavGroups, $portalFlatItems, $portalLabel.
 */
declare(strict_types=1);

$portalType = $portalType ?? 'customer';
$activeMenu = $activeMenu ?? 'overview';
$u = current_user();

$portalMenus = [
    'admin' => [
        'Overview' => [
            ['id' => 'overview', 'label' => 'Control Centre', 'icon' => 'fa-gauge-high', 'url' => 'admin/dashboard.php', 'permission' => 'admin.dashboard'],
        ],
        'Accounts & KYC' => [
            ['id' => 'users', 'label' => 'Users & Roles', 'icon' => 'fa-users-gear', 'url' => 'admin/users/', 'permission' => 'users.manage'],
            ['id' => 'customers', 'label' => 'Customers & Loyalty', 'icon' => 'fa-user-check', 'url' => 'admin/customers/', 'permission' => 'admin.dashboard'],
            ['id' => 'suppliers', 'label' => 'Suppliers & KYC', 'icon' => 'fa-building-user', 'url' => 'admin/suppliers/', 'permission' => 'kyc.review'],
            ['id' => 'agencies', 'label' => 'Agencies & Corporate', 'icon' => 'fa-hotel', 'url' => 'admin/agencies/', 'permission' => 'admin.dashboard'],
            ['id' => 'drivers', 'label' => 'Drivers', 'icon' => 'fa-id-card', 'url' => 'admin/drivers/', 'permission' => 'admin.dashboard'],
        ],
        'Fleet & Pricing' => [
            ['id' => 'vehicles', 'label' => 'Fleet & Categories', 'icon' => 'fa-car', 'url' => 'admin/vehicles/', 'permission' => 'fleet.manage'],
            ['id' => 'pricing', 'label' => 'Pricing Engine', 'icon' => 'fa-calculator', 'url' => 'admin/pricing/', 'permission' => 'pricing.manage'],
        ],
        'Operations' => [
            ['id' => 'bookings', 'label' => 'Instant Bookings', 'icon' => 'fa-calendar-check', 'url' => 'admin/bookings/', 'permission' => 'bookings.manage'],
            ['id' => 'quotations', 'label' => 'Inquiries & Quotes', 'icon' => 'fa-file-invoice-dollar', 'url' => 'admin/quotations/', 'permission' => 'bookings.manage'],
            ['id' => 'marketplace', 'label' => 'Agency Marketplace', 'icon' => 'fa-handshake', 'url' => 'admin/marketplace/', 'permission' => 'marketplace.manage'],
            ['id' => 'routes', 'label' => 'Shared Routes & Seats', 'icon' => 'fa-bus', 'url' => 'admin/routes/', 'permission' => 'routes.manage'],
        ],
        'Finance & System' => [
            ['id' => 'finance', 'label' => 'Ledger & Payouts', 'icon' => 'fa-coins', 'url' => 'admin/finance/', 'permission' => 'finance.view'],
            ['id' => 'support', 'label' => 'Support & Disputes', 'icon' => 'fa-headset', 'url' => 'admin/support/', 'permission' => 'support.manage'],
            ['id' => 'reports', 'label' => 'Reports & Analytics', 'icon' => 'fa-chart-line', 'url' => 'admin/reports/', 'permission' => 'audit.view'],
            ['id' => 'banners', 'label' => 'Home Banners', 'icon' => 'fa-panorama', 'url' => 'admin/banners/', 'permission' => 'cms.manage'],
            ['id' => 'testimonials', 'label' => 'Reviews', 'icon' => 'fa-star', 'url' => 'admin/testimonials/?tab=homepage', 'permission' => 'cms.manage'],
            ['id' => 'settings', 'label' => 'CMS, i18n & Settings', 'icon' => 'fa-sliders', 'url' => 'admin/settings/', 'permission' => 'admin.dashboard'],
        ],
    ],
    'customer' => [
        'Customer Portal' => [
            ['id' => 'overview', 'label' => 'Dashboard', 'icon' => 'fa-gauge-high', 'url' => 'customer/dashboard.php'],
            ['id' => 'bookings', 'label' => 'My Bookings', 'icon' => 'fa-car-side', 'url' => 'customer/bookings/'],
            ['id' => 'quotations', 'label' => 'Inquiries & Quotes', 'icon' => 'fa-file-invoice', 'url' => 'customer/quotations/'],
            ['id' => 'tickets', 'label' => 'Shared Route Tickets', 'icon' => 'fa-qrcode', 'url' => 'customer/tickets/'],
            ['id' => 'payments', 'label' => 'Payments & Loyalty', 'icon' => 'fa-wallet', 'url' => 'customer/payments/'],
            ['id' => 'support', 'label' => 'Complaints & Support', 'icon' => 'fa-life-ring', 'url' => 'customer/support/'],
            ['id' => 'profile', 'label' => 'Profile & KYC Docs', 'icon' => 'fa-id-badge', 'url' => 'customer/profile/'],
        ],
    ],
    'supplier' => [
        'Supplier Portal' => [
            ['id' => 'overview', 'label' => 'Dashboard', 'icon' => 'fa-gauge-high', 'url' => 'supplier/dashboard.php'],
            ['id' => 'jobs', 'label' => 'Job Marketplace', 'icon' => 'fa-briefcase', 'url' => 'supplier/jobs/'],
            ['id' => 'vehicles', 'label' => 'Fleet & Calendar', 'icon' => 'fa-car', 'url' => 'supplier/vehicles/'],
            ['id' => 'routes', 'label' => 'Shared Routes', 'icon' => 'fa-route', 'url' => 'supplier/routes/'],
            ['id' => 'earnings', 'label' => 'Earnings & Payouts', 'icon' => 'fa-sack-dollar', 'url' => 'supplier/earnings/'],
            ['id' => 'profile', 'label' => 'KYC & Bank Profile', 'icon' => 'fa-building', 'url' => 'supplier/profile/'],
        ],
    ],
    'agency' => [
        'Agency / Hotel Portal' => [
            ['id' => 'overview', 'label' => 'Dashboard', 'icon' => 'fa-gauge-high', 'url' => 'agency/dashboard.php'],
            ['id' => 'submit', 'label' => 'Submit Hire Job', 'icon' => 'fa-plus-circle', 'url' => 'agency/submit-job.php'],
            ['id' => 'jobs', 'label' => 'My Hire Jobs', 'icon' => 'fa-list-check', 'url' => 'agency/jobs.php'],
            ['id' => 'commissions', 'label' => 'Commissions & Payouts', 'icon' => 'fa-coins', 'url' => 'agency/commissions.php'],
        ],
    ],
    'driver' => [
        'Driver Portal' => [
            ['id' => 'overview', 'label' => 'Today & Overview', 'icon' => 'fa-gauge-high', 'url' => 'driver/dashboard.php'],
            ['id' => 'trips', 'label' => 'Assigned Trips', 'icon' => 'fa-steering-wheel', 'url' => 'driver/trips/'],
            ['id' => 'manifest', 'label' => 'Manifest & QR Scan', 'icon' => 'fa-qrcode', 'url' => 'driver/manifest/'],
        ],
    ],
    'corporate' => [
        'Corporate Portal' => [
            ['id' => 'overview', 'label' => 'Overview', 'icon' => 'fa-gauge-high', 'url' => 'corporate/dashboard.php'],
            ['id' => 'employees', 'label' => 'Employees & Cost Centers', 'icon' => 'fa-users', 'url' => 'corporate/employees/'],
            ['id' => 'bookings', 'label' => 'Requests & Invoices', 'icon' => 'fa-file-contract', 'url' => 'corporate/bookings/'],
        ],
    ],
];

$portalNavGroups = $portalMenus[$portalType] ?? $portalMenus['customer'];
$portalFlatItems = [];
foreach ($portalNavGroups as $items) {
    foreach ($items as $item) {
        $portalFlatItems[] = $item;
    }
}

$portalLabels = [
    'admin' => 'Admin',
    'customer' => 'Customer',
    'supplier' => 'Supplier',
    'agency' => 'Agency',
    'driver' => 'Driver',
    'corporate' => 'Corporate',
];
$portalLabel = $portalLabels[$portalType] ?? ucfirst((string)$portalType);
