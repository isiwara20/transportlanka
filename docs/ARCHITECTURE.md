# TransportLanka.com — System Architecture & Database Design

**Tagline:** One Island. Every Journey.  
**Stack:** PHP 8.2+ (Modular MVC + Service Layer), MySQL / MariaDB (PDO), Bootstrap 5, jQuery, Chart.js, SweetAlert2  
**Timezone:** `Asia/Colombo` | **Default Currency:** `LKR`

---

## 1. Layered System Architecture

```
Browser (HTML5 / CSS3 / Bootstrap 5 / jQuery / Chart.js / SweetAlert2)
   │  (Multilingual UI: English / Sinhala / Tamil + Dark/Light Theme)
   ▼
Apache Web Server (.htaccess security rules + clean routing)
   │
   ▼
PHP 8.2 Application Entrypoints (Public Pages / Portals / REST APIs)
   │
   ▼
Authentication, Session Security, CSRF & RBAC Middleware
   │
   ▼
Domain Services (Business Logic Layer)
   ├── PricingService      (Self-drive, With-driver fuel/salary formulas, Markup/Margin)
   ├── BookingService      (Instant booking, overlap prevention, inventory holds, handovers)
   ├── QuotationService    (Inquiries, versioned quotes, expiry enforcement, conversion)
   ├── MarketplaceService  (Agency jobs, atomic FOR UPDATE claim, commission lock/unlock)
   ├── SharedRouteService  (Routes, stops, atomic seat holds, QR tickets, boarding)
   ├── FinanceService      (Double-entry ledger, payment intents, invoices, maker/checker payouts)
   ├── KycService          (Private storage, AI-assisted heuristic/OCR checks, review queue)
   └── NotificationService (In-app DB + EN/SI/TA templates + external channel hooks)
   │
   ▼
PHP PDO Layer (Prepared Statements, InnoDB Transactions, Row-Level Locking)
   │
   ▼
MySQL / MariaDB (`transportlanka`)
```

---

## 2. Database Entity Relationship Diagram (Core Modules)

```mermaid
erDiagram
    users ||--o{ user_roles : has
    roles ||--o{ user_roles : assigned
    users ||--o| customer_profiles : extends
    users ||--o| supplier_profiles : extends
    users ||--o| agency_profiles : extends
    users ||--o| driver_profiles : extends
    users ||--o| corporate_profiles : extends
    supplier_profiles ||--o{ vehicles : owns
    vehicle_categories ||--o{ vehicles : classifies
    vehicles ||--o{ availability_blocks : blocks
    vehicles ||--o{ bookings : reserved_in
    users ||--o{ bookings : places
    users ||--o{ inquiries : submits
    inquiries ||--o{ quote_versions : generates
    agency_profiles ||--o{ agency_jobs : publishes
    agency_jobs ||--o| job_claims : claimed_by
    supplier_profiles ||--o{ job_claims : claims
    supplier_profiles ||--o{ route_trips : operates
    route_trips ||--o{ route_stops : includes
    route_trips ||--o{ seat_inventory : contains
    route_trips ||--o{ passenger_bookings : books
    passenger_bookings ||--o{ tickets : issues
    payment_intents ||--o{ ledger_entries : posts
    ledger_accounts ||--o{ ledger_entries : records
```

---

## 3. External Integrations Requiring Credentials

All core workflows operate locally out-of-the-box with database persistence and deterministic simulation modes. For live production dispatch, configure credentials in `app/config/config.php` or `system_settings`:
1. **Payment Gateway (PayHere / Sri Lanka Gateway)**: `payhere_sandbox_mode=1` uses HMAC-SHA256 server-side signature verification against a sandbox test secret.
2. **SMS & WhatsApp Gateway (Notify.lk / Twilio / Meta Cloud API)**: Dispatches are logged to `notifications` with `dispatch_status = 'simulated_no_credentials'` until live API keys are configured.
3. **Google Maps Distance Matrix**: Distance inputs and Sri Lanka city presets work locally; live map embeds activate when an API key is provided.
4. **AI OCR Document Extraction**: `KycService` performs real file validation, quality/metadata checks, and structured extraction heuristics locally, assisting human KYC reviewers without bypassing human verification.
