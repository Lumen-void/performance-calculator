# Performance Calculator — Task & Payout Analytics

**PHP web application · Spreadsheet-to-web automation · Local development**

[Browse the source](https://github.com/Lumen-void/performance-calculator) · [Explore the project portfolio](https://github.com/Lumen-void/projects)

## Overview

A standalone web application for turning manual task tracking into a structured workflow. Owners assign work, employees submit progress and supporting files, and the owner reviews completed work to calculate performance and payout analytics.

The same tool supports one-off calculations from Task Tracker CSV/XLSX files.

## Case study: moving spreadsheet-based tracking into a task portal

**Problem.** Manually tracking assignments, time, reviews and payout calculations across spreadsheets makes it difficult to know which tasks are awaiting completion and which records qualify for calculation.

**Approach.** The portal separates owner and employee workflows. Owners assign work, employees update their own progress and submit supporting files, and owners review completed submissions. The performance screen reads the resulting status, actual time, quality and weightage fields. A separate CSV/XLSX import route supports ad-hoc calculation from existing spreadsheets.

**Implementation decisions.** A PHP application with server-rendered views and vanilla JavaScript keeps the local setup lightweight. JSON-backed task, project, audit and user stores avoid a separate database requirement for a local prototype. Password hashing and a CLI-generated first owner avoid a shared initial password. Protected routes and authenticated download handlers keep account and attachment records out of the direct local server URLs.

**What the application demonstrates.** A workflow from assignment to review to KPI and payout calculations, two distinct user roles, spreadsheet parsing and export, and a runnable local prototype. These are implemented capabilities, not measured business results; no time-saving percentage, live payroll accuracy or adoption figure is claimed.

**Limitations.** JSON-based persistence is suited to small local use; a shared production service needs reviewed database concurrency, access control, mail configuration, session security, secure hosting and backups. Use only synthetic or properly authorized records in demonstrations.

## Key workflows

| Workflow | What the application supports |
| --- | --- |
| Task assignment | Priority, due dates, tags, subtasks and attachments |
| Employee portal | Checklists, actual time, notes and file submissions |
| Review | Completion status, owner feedback and quality scores |
| Performance | KPI tracking, payout calculations and CSV export |
| Spreadsheet import | CSV/XLSX import for ad-hoc calculation |
| Collaboration | Task comments, mentions and optional email reminders |

## Tech stack

- PHP 7.4+ (use a currently supported PHP version for deployment)
- HTML, CSS and vanilla JavaScript
- Composer and PhpSpreadsheet
- Local JSON runtime data and upload storage

## Run locally

Requirements: compatible PHP and Composer. Install dependencies in a trusted local checkout:

```bash
git clone https://github.com/Lumen-void/performance-calculator.git
cd performance-calculator
composer install
mkdir -p data uploads
php scripts/create-owner.php portfolio-owner
php -S 127.0.0.1:8000 router.php
```

Run the owner setup command **once**, for a new checkout with no `data/users.json`. It generates a unique random password, prints it once and writes only its hash to the account store. Keep the password in a password manager; never share terminal output containing it. The command refuses to overwrite any existing account store, even damaged data.

Open [http://127.0.0.1:8000](http://127.0.0.1:8000) and sign in with the generated credentials. The account owner can then add employee accounts and task data. Ensure the application has local write access to the data and uploads directories. Use the provided router for loopback testing: PHP’s built-in server does not honor the Apache `.htaccess` restrictions.

If upgrading from an older checkout, keep existing account data. The previous release had a publicly documented seed credential; review and reset any account that still uses it via the authenticated Users page in a trusted private local environment before making the portal available to other users. Removing it from the current code does not revoke that password or erase Git history. Do not delete existing account files as a migration method.

To run the isolated bootstrap and HTTP login smoke tests (Bash, curl and PHP CLI required):

```bash
bash tests/auth-smoke.sh
```

The test creates synthetic records in a temporary workspace, signs into the dashboard through the real HTTP entry point, and checks that account storage and uploads cannot be fetched directly.

### Typical workflow

1. The owner creates a task and assigns it to an employee.
2. The employee records progress, notes, time and attachments.
3. The owner reviews the submission and marks the task complete with a quality score.
4. Performance and eligibility calculations include completed tasks only.
5. Use the CSV/XLSX import for separate spreadsheet-based calculations.

The importer identifies the header row by looking for Task ID and Assigned To within the first 50 rows.

### Optional reminders

Configure notification settings and recipient emails through the local application. Review and test mail configuration before enabling a scheduled job. The documented CLI entry point is:

```bash
php reminders.php
```

## Repository guide

| File/module | Purpose |
| --- | --- |
| `index.php`, `login.php`, `auth.php` | Application entry and authentication |
| `assign.php`, `tasks.php`, `tasks_lib.php` | Task management |
| `performance.php`, `performance_data.php`, `process.php` | Calculations and performance views |
| `projects.php`, `users.php` | Project and user administration |
| `export.php`, `upload.php`, `download.php` | Import/export and file workflows |

| `scripts/create-owner.php`, `router.php` | First-run owner provisioning and protected local HTTP entry |
| `tests/auth-smoke.sh` | Isolated bootstrap and login regression checks |

## Deployment and privacy

This repository has **no verified public running demo**. GitHub Pages cannot execute PHP. The local development server is intended for loopback testing only.

Before shared or public hosting, review authentication and legacy credentials, restrict access to runtime data/uploads with the production server configuration, configure production mail safely, and use a supported PHP environment. The local router is not a production server configuration. Do not commit runtime JSON, real spreadsheet records, employee files or credentials.

---

[Developer profile](https://github.com/deepshadeX)
