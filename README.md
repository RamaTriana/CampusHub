# CampusHub

[![CI](https://github.com/RamaTriana/CampusHub/actions/workflows/ci.yml/badge.svg)](https://github.com/RamaTriana/CampusHub/actions/workflows/ci.yml)

Campus organization and event management system: organizations publish events, students register, committee members record attendance and issue certificates, and administrators oversee everything with reports.

Built with **native PHP 8 (custom MVC, no framework)** and **MySQL 8**, as a way to learn how a web framework works underneath: routing, middleware, CSRF protection, sessions, and prepared statements are all implemented by hand.

## Who uses it

| Role | What they can do |
| --- | --- |
| **Admin** | Manage organizations, event categories, events and users; search and export participants; review documentation and certificates; reports with CSV export. |
| **Panitia** (committee) | See events assigned to them, list and export participants, open a self check-in session or record attendance manually, upload documentation, issue certificates to every present participant in one click. |
| **Mahasiswa** (student) | Register an account, browse and register for events, check in with the code shown at the venue, see their schedule, download certificates. |
| **Anyone** | Check whether a certificate is genuine at `/verify` using the code printed on it. |

The core flow: **organization → event → registration → check-in → certificate → public verification**.

- **Self check-in:** the committee opens a session and gets a 6-character code (no 0/O/1/I) valid for 15 minutes; registered students enter it and are marked present. Wrong codes are rate limited (5 per 10 minutes).
- **Certificates:** generated as PDF by CampusHub itself (no PDF library), each with a unique code such as `K7M2-QX9P-ZT4H`. The public verification page shows name, event and status, but never NIM or e-mail.

## Features by role

| Role | What they can do |
| --- | --- |
| Admin | Proposal desk (approve or return panitia proposals, 14-day venue sheet with clash detection), SKKM rule matrix per category and level, command-centre dashboard (KPIs, 6-month event trend, attendance rate, most wanted events, organisation activity), users and account status, organisations and logos, categories, all events (Draft / Publish / Selesai / Dibatalkan), participants, documentation, certificates, reports and CSV export |
| Panitia | Write event proposals (venue, date, level, funding from campus, rundown), track them through Diajukan → Disetujui → Berlangsung → Selesai, earn SKKM as panitia, upload the organisation's own certificate artwork, dashboard of assigned events, approve or reject registrations (quota re-checked), attendance, self check-in sessions with a 6-letter code **and a QR code**, documentation upload, one-click verifiable PDF certificates, participant export |
| Mahasiswa | Search hero and category chips, event list and detail, registration and cancellation, organisation directory with each organisation's events and photo gallery, attendance history, check-in by code or QR scan, schedule, certificates with public verification |

## Architecture

```
Browser ─▶ .htaccess ─▶ public/index.php ─▶ app/bootstrap.php ─▶ Router
                                                                   │
                         middleware: auth · role · guest · csrf ◀──┤
                                                                   ▼
                                     Controller ─▶ Model (mysqli prepared statements) ─▶ MySQL
                                         │
                                         ▼
                                     View (escaped output) ─▶ Response
```

- **Routing**: `routes/web.php` maps 80 routes (GET/POST) to controller methods, each with its middleware list.
- **Security**: CSRF tokens on every POST, role-based access per route, prepared statements only, escaped output, a strict Content-Security-Policy (no inline scripts), `nosniff`/`DENY` framing headers, session ID rotation on login and a 2-hour idle timeout, login throttling (5 failures per account and IP in 15 minutes) with a constant-time check against username guessing, `.htaccess` blocking internal folders, and script execution blocked in every upload folder.
- **Check-in**: panitia open a 15-minute session that shows a QR and a 6-letter code (full-screen mode for a projector, live countdown). Students scan it inside CampusHub (camera via BarcodeDetector or the vendored jsQR, Apache-2.0) or with any phone camera, or type the code. Panitia can still mark Hadir/Tidak manually. The in-app camera needs HTTPS (in Laragon: Menu → Apache → SSL → Enabled, then open https://campushub.test).
- **Front end**: no build step. The landing page is a Three.js r170 scene (vendored in `public/assets/vendor/three`, MIT) loaded as a native ES module; the Plus Jakarta Sans (OFL) is self-hosted; the "bento ceria" theme uses pastel tiles, ink indigo #1e1b4b and iris #4b3be8. Nothing is fetched from Google or a JS CDN, so it runs offline on Laragon.

### Folder structure

```
app/
  Controllers/   one class per area (Admin*, Committee, Student, Auth, Home, Verification…)
  Core/          Router, Request/Response, Session, CSRF, View, SecurityHeaders, LoginThrottle
  Http/Middleware/  auth · role · guest · csrf
  Models/        database access (prepared statements) + PDF writer
  Validation/
  Views/
    layouts/     shared head, scripts and the admin / committee / student shells
    home/ auth/ admin/ committee/ student/ dashboard/ verify/
config/          env loader, config constants, database connection
public/          front controller (index.php) and every asset: css/ js/ fonts/ images/ vendor/
assets/uploads/  user uploads (git-ignored, script execution blocked)
routes/web.php   all routes and their middleware
scripts/         seeder
tests/           run.php (functional + integration), security.php, e2e/smoke.sh
docs/sql/        reference queries and migrations
```
- **Configuration**: credentials come from environment variables or a local `.env` file (never committed).
- **Database**: 8 tables, schema in [`database.sql`](database.sql).

## Run it

### In the browser with GitHub Codespaces (HTTPS, phone camera works)

Code → Codespaces → Create codespace. The database, an admin account and the PNB showcase are set up automatically; accounts are printed in the terminal. Details: [docs/codespaces.md](docs/codespaces.md).

### With Docker (recommended)

```bash
cp .env.example .env              # then set SEED_ADMIN_EMAIL and SEED_ADMIN_PASSWORD
docker compose up -d --build
docker compose exec app php scripts/seed.php --demo
```

Open http://localhost:8080 and log in as `admin`, or as a demo user (`demo.panitia`, `demo.ayu`, …) with the demo password the seeder prints.

### With Laragon / XAMPP

1. Import `database.sql` into MySQL. Upgrading an older database? Run the files in `docs/sql/migrations/` in order (001 check-in, 002 certificate codes, 003 cancelled events).
2. Copy `.env.example` to `.env` and fill in `DB_USER`, `DB_PASSWORD`, `SEED_ADMIN_EMAIL`, `SEED_ADMIN_PASSWORD`.
3. Point a virtual host (for example `campushub.test`) at the project root; `mod_rewrite` must be enabled.
4. Create the first admin: `php scripts/seed.php` (add `--demo` for sample data).
5. Existing database? Run `php scripts/migrate.php` (applies only what is missing).
6. Want a full showcase? `php scripts/seed-showcase.php` loads PNB organisations with logos, 8 venues, SKKM rules, 12 events with posters, proposals waiting for review, registrations, attendance, PDF certificates and documentation photos. Accounts: `panitia.hmjti`, `panitia.pnbit`, `panitia.pingpong`, `panitia.ptc`, `panitia.bem`, `panitia.foto`, `mhs01` … `mhs28` (password = `SEED_DEMO_PASSWORD`).

## Tests

```bash
php tests/security.php                         # 26 security checks, no database needed
php tests/run.php                              # local, needs the database from .env
docker compose exec app php tests/run.php      # inside Docker
```

`tests/security.php` proves from the code and the live route table that: `mysqli::query()` only ever gets constant SQL and no SQL string interpolates variables; models never read request input directly; every POST route has CSRF protection and rejects a wrong token; every private page redirects guests to the login and refuses other roles; every `<?=` in a view is escaped or a known-safe value; there are no inline scripts or event handlers (so the CSP can forbid them); security headers, session flags, login throttling, path traversal, upload folders, `.htaccess` and secrets handling are in place.

`tests/run.php` has 202 checks covering routing, middleware, CSRF, validation, escaping, uploads, configuration, the seeder, check-in, certificate PDFs and role dashboards. The dashboard checks are integration tests and need MySQL; without it the runner says so and reports them as failed.

Every push and pull request runs [GitHub Actions](.github/workflows/ci.yml):

1. PHP syntax check, schema load into MySQL 8, seeder run twice (must not duplicate data).
2. The full test suite against MySQL.
3. Docker build, then an end-to-end login as the seeded admin through the real CSRF-protected form, the [smoke test](tests/e2e/smoke.sh) (landing page and its local assets, CSP and framing headers, SQL-injection probes, login throttling, check-in, certificate issue, public verification, PDF download as the student), and a check that internal paths (`database.sql`, `config/`, `scripts/`, `.env`) are not reachable.

## Project status and honest limitations

- Check-in codes are shown as text; displaying them as a QR code needs a QR library and is not done yet.
- Certificates uploaded manually before verification existed have no verification code.
- Generated certificates use a fixed CampusHub layout; per-event templates are not supported yet.
- Older commits still contain a database password and some uploaded files from before the security clean-up. That password must not be used anywhere (rotate it).
- The 3D campus is a stylised, procedural diorama based on photos of PNB (cream buildings with red Balinese roofs, Saraswati on the swan, the letter sign), not a measured model of the real campus.
- The landing page needs WebGL; without it (or if the script fails) a static SVG illustration is shown instead.
- Font Awesome is still loaded from cdnjs on a few admin pages; replacing those icons with inline SVG would remove the last external request.

## Roadmap

| Milestone | Scope | Status |
| --- | --- | --- |
| M1: Engineering foundations | Secrets in `.env`, uploads out of git, Docker, CI, seeder, tests, README, request-lifecycle doc | Almost done (#8 left) |
| M2: Complete the vision | Self check-in, generated and verifiable certificates | Done |
| M3: Redesign | One identity for landing, login and all roles; 3D landing page (Three.js) rendered on demand; security hardening | Done |

## License

No license yet: all rights reserved by the author.
