# TransportLanka.com — Testing & Verification Summary

## 1. Automated Verification Results

### A. PHP 8.2 Syntax Lint (`php -l`)
- Verified **96 PHP files** across `app/`, `includes/`, `api/`, public pages, and all 6 portals (`admin/`, `customer/`, `supplier/`, `agency/`, `driver/`, `corporate/`).
- Result: **96/96 passed, 0 syntax errors**.

### B. MySQL Database Import (`database/transportlanka.sql`)
- Imported into MySQL (`127.0.0.1:3306`, schema `transportlanka`, `utf8mb4_unicode_ci`) via PDO.
- Result: All tables, foreign keys, unique constraints, indexes, and Sri Lankan seed data imported cleanly.

### C. Core Business Models & Security Integration Tests (`17/17 Passed`)
1. **Authentication**: `password_verify()` verified against seeded bcrypt user hash.
2. **Pricing Engine**: `PricingService::calculateRental()` verified server-side duration calculation, with-driver fuel cost formula (`Distance / Fuel Efficiency * Fuel Price`), and `LANKA10` promo discount.
3. **Model 1 — Instant Booking**: Verified atomic booking creation, overlapping booking rejection (`BookingService::isVehicleAvailable()`), invalid gateway HMAC rejection, valid HMAC payment settlement, and balanced double-entry general ledger (`SUM(debit) == SUM(credit)`).
4. **Model 2 — Inquiry & Quotation**: Verified inquiry submission, version superseding (old quote version blocked from acceptance), and conversion of current valid quote to booking.
5. **Model 3 — Agency Hire Marketplace**: Verified atomic `FOR UPDATE` job claim, double-claim rejection, private customer contact lock before payment, and automatic contact unlock after verified LKR 6,750 commission payment.
6. **Model 4 — Shared-Route Seat Booking**: Verified seat reservation (`2 x LKR 330 = LKR 660`), double-seat hold rejection, QR ticket generation, first boarding scan approval, and duplicate boarding scan rejection.
