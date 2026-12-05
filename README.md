# CampusHub

[![CI](https://github.com/RamaTriana/CampusHub/actions/workflows/ci.yml/badge.svg)](https://github.com/RamaTriana/CampusHub/actions/workflows/ci.yml)

Campus organization and event management system: organizations publish events, students register, committee members record attendance and issue certificates, and administrators oversee everything with reports.

Built with **native PHP 8 (custom MVC, no framework)** and **MySQL 8**, as a way to learn how a web framework works underneath: routing, middleware, CSRF protection, sessions, and prepared statements are all implemented by hand.

## Who uses it

| Role | What they can do |
| --- | --- |
| **Admin** | Manage organizations, event categories, events and users; search and export participants; review documentation and certificates; reports with CSV export. |
| **Panitia** (committee) | See events assigned to them, list and export participants, record attendance, upload documentation, issue certificates. |
| **Mahasiswa** (student) | Register an account, browse and register for events, cancel a registration, see their schedule, download certificates. |

The core flow: **organization → event → registration → attendance → certificate**.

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

- **Routing**: `routes/web.php` maps 76 routes (GET/POST) to controller methods, each with its middleware list.
- **Security**: CSRF tokens on every POST, role-based access per route, session ID regeneration on login, `password_hash`, prepared statements, escaped output, `.htaccess` blocking internal folders, and script execution blocked in every upload folder.
- **Configuration**: credentials come from environment variables or a local `.env` file (never committed).
- **Database**: 8 tables, schema in [`database.sql`](database.sql).

## Run it

### With Docker (recommended)

```bash
cp .env.example .env              # then set SEED_ADMIN_EMAIL and SEED_ADMIN_PASSWORD
docker compose up -d --build
docker compose exec app php scripts/seed.php --demo
```

Open http://localhost:8080 and log in as `admin`, or as a demo user (`demo.panitia`, `demo.ayu`, …) with the demo password the seeder prints.

### With Laragon / XAMPP

1. Import `database.sql` into MySQL.
2. Copy `.env.example` to `.env` and fill in `DB_USER`, `DB_PASSWORD`, `SEED_ADMIN_EMAIL`, `SEED_ADMIN_PASSWORD`.
3. Point a virtual host (for example `campushub.test`) at the project root; `mod_rewrite` must be enabled.
4. Create the first admin: `php scripts/seed.php` (add `--demo` for sample data).

## Tests

```bash
php tests/run.php                              # local, needs the database from .env
docker compose exec app php tests/run.php      # inside Docker
```

184 checks covering routing, middleware, CSRF, validation, escaping, uploads, configuration, the seeder and role dashboards. The dashboard checks are integration tests and need MySQL; without it the runner says so and reports them as failed.

Every push and pull request runs [GitHub Actions](.github/workflows/ci.yml):

1. PHP syntax check, schema load into MySQL 8, seeder run twice (must not duplicate data).
2. The full test suite against MySQL.
3. Docker build, then an end-to-end login as the seeded admin through the real CSRF-protected form, and a check that internal paths (`database.sql`, `config/`, `scripts/`, `.env`) are not reachable.

## Project status and honest limitations

- Attendance is still recorded manually by the committee, one participant at a time ([#9](https://github.com/RamaTriana/CampusHub/issues/9) adds QR self check-in).
- Certificates are PDFs uploaded by the committee and cannot be verified publicly yet ([#10](https://github.com/RamaTriana/CampusHub/issues/10) adds generated, verifiable certificates).
- Older commits still contain a database password and some uploaded files from before the security clean-up. That password must not be used anywhere (rotate it).
- The UI is functional but not yet redesigned; a full redesign is planned after the features above.

## Roadmap

| Milestone | Scope | Status |
| --- | --- | --- |
| M1: Engineering foundations | Secrets in `.env`, uploads out of git, Docker, CI, seeder, tests, README, request-lifecycle doc | Almost done (#8 left) |
| M2: Complete the vision | QR self check-in, generated and verifiable certificates | Next |
| M3: Redesign | New design system for all roles; 3D landing page (Three.js) with a performance budget | Planned |

## License

No license yet: all rights reserved by the author.
