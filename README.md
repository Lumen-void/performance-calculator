# Performance Calculator — Task & Payout Analytics

**PHP web application · Spreadsheet-to-web automation · Local development**

[Browse the source](https://github.com/Lumen-void/performance-calculator) · [Explore the project portfolio](https://github.com/Lumen-void/projects)

## Overview

A standalone web application for turning manual task tracking into a structured workflow. Owners assign work, employees submit progress and supporting files, and the owner reviews completed work to calculate performance and payout analytics.

The same tool supports one-off calculations from Task Tracker CSV/XLSX files.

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
php -S 127.0.0.1:8000
```

Open [http://127.0.0.1:8000](http://127.0.0.1:8000). Ensure the application has local write access to the data and uploads directories. Review the development account bootstrap and rotate any seed credentials before exposing the application to a network.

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

## Deployment and privacy

This repository has **no verified public running demo**. GitHub Pages cannot execute PHP. The local development server is intended for loopback testing only.

Before shared or public hosting, review authentication and default development accounts, restrict access to runtime data/uploads, configure production mail safely, and use a supported PHP environment. Do not commit runtime JSON, real spreadsheet records, employee files or credentials.

---

[Developer profile](https://github.com/deepshadeX)
