# TransportLanka.com — One Island. Every Journey.

A complete, modular PHP 8.2+ & MySQL transportation marketplace and fleet management platform built for the Sri Lankan market.

---

## 1. Local XAMPP Installation

1. Ensure **Apache** and **MySQL** are running in the XAMPP Control Panel.
2. Place the project folder at `D:\Chandila\XAMP\htdocs\transportlanka\` (already configured).
3. Import the database:
   - Open `http://localhost/phpmyadmin/`
   - Click **Import** and choose `database/transportlanka.sql` (creates database `transportlanka` with all 50+ normalized tables and realistic Sri Lankan seed data).
4. Configure database credentials if non-default in `app/config/config.php` (defaults to host `127.0.0.1`, port `3306`, db `transportlanka`, user `root`, empty password).
5. Open in browser:
   - Public Website: `http://localhost/transportlanka/`
   - Sign In: `http://localhost/transportlanka/login.php`

---

## 2. Seeded Test Accounts (Password: `Transport@2026`)

| Role | Email | Portal URL |
|---|---|---|
| Super Admin | `admin@transportlanka.com` | `/admin/dashboard.php` |
| Finance Officer | `finance@transportlanka.com` | `/admin/finance/` |
| Operations Manager | `ops@transportlanka.com` | `/admin/dashboard.php` |
| Customer | `customer@transportlanka.com` | `/customer/dashboard.php` |
| Vehicle Supplier | `supplier@transportlanka.com` | `/supplier/dashboard.php` |
| Travel Agency / Hotel | `agency@transportlanka.com` | `/agency/dashboard.php` |
| Driver | `driver@transportlanka.com` | `/driver/dashboard.php` |
| Corporate Organization | `corporate@transportlanka.com` | `/corporate/dashboard.php` |

---

## 3. External Integrations (Credentials Required for Live Production)

All workflows run out-of-the-box locally using database persistence and deterministic simulation modes. Configure live credentials in `app/config/config.php` before production go-live:
- **PayHere Payment Gateway**: Currently `PAYHERE_SANDBOX = true` with HMAC-SHA256 server-side signature verification.
- **SMS / WhatsApp Gateways**: Currently `SMS_API_KEY = ''` and `WHATSAPP_API_TOKEN = ''` (dispatches are logged to `notifications` with `dispatch_status = 'simulated_no_credentials'`).
- **Google Maps**: Set `GOOGLE_MAPS_API_KEY` for live embedded maps and automated distance lookups.
- **AI OCR**: Uses local heuristic validation (`KycService::analyzeDocumentHeuristics`) to assist human KYC reviewers without auto-approving documents.
