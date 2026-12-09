# UFMS — University Facilitation Management System

PHP 8 + MySQL 8 web app (no framework, no Composer). Runs on XAMPP at `http://localhost/ufms/`.

## Install

1. Copy the project to `C:\xampp\htdocs\ufms` (or your XAMPP `htdocs/ufms` path).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Copy `config/config.example.php` to `config/config.php`.
4. If MySQL is not on port `3306`, set `db_port` in `config/config.php` (for example `3307`).
5. Open [http://localhost/ufms/setup.php?reset=1](http://localhost/ufms/setup.php?reset=1) once to create the database, seed data, and demo accounts.
6. Sign in at [http://localhost/ufms/login.php](http://localhost/ufms/login.php).

## Demo accounts

Password for every account: `Ufms@2026`

| Email | Role |
| --- | --- |
| `student@ufms.test` | student |
| `exam.operator@ufms.test` | office_operator (Examination Branch) |
| `exam.incharge@ufms.test` | office_incharge (Examination Branch) |
| `it.operator@ufms.test` | office_operator (IT Services) |
| `it.incharge@ufms.test` | office_incharge (IT Services) |
| `chairperson@ufms.test` | chairperson |
| `registrar@ufms.test` | registrar |
| `admin@ufms.test` | super_admin |
| `management@ufms.test` | management |

## Folder map

| Path | Purpose |
| --- | --- |
| `config/` | App config and PDO connection |
| `database/` | SQL schema and seed scripts |
| `includes/` | Auth, layout, shared helpers |
| `student/` | Student dashboard, submit, queries, track |
| `office/` | Office staff dashboard and tickets |
| `admin/` | Super-admin and leadership pages |
| `api/` | Reserved for JSON/API endpoints |
| `cron/` | Reserved for scheduled jobs |
| `assets/css` | Theme and styles |
| `assets/js` | Front-end scripts |
| `assets/img` | Images |
| `assets/mock` | Sample JSON for later UI work |
| `uploads/` | Ticket attachments (pdf/jpg/png) |
| `docs/` | Project documentation |
| `auth/` | Reserved for auth-related pages |
| `setup.php` | Local installer (localhost only) |
| `login.php` / `logout.php` / `index.php` | Entry and session |

## Branch rules

- Long-lived branches: `main`, `develop`
- Task branches: `database/...`, `backend/...`, `frontend/...`
- Open pull requests into `develop`
- The coordinator merges into `main`

## Not built yet

- SLA engine with working days (Saturday and Sunday off, plus `holidays`)
- Reminder and escalation job
- Office actions: respond, change status, reassign
- Student confirm or reopen with rating
- Live notifications
- Management dashboard with charts
- Tables `office_escalation_levels`, `escalations`, `feedback`, and `notifications`
