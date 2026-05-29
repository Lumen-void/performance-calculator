# Performance Calculator

A standalone PHP + HTML + CSS + Vanilla JS web app that lets owners assign tasks, employees submit time/attachments, and calculates performance payouts. Owners can also upload a Task Tracker CSV/XLSX for ad‑hoc calculations.

## Requirements
- PHP 7.4+
- Composer (for PhpSpreadsheet)

## Setup
1. Install dependencies:
   ```bash
   composer install
   ```
2. Ensure `uploads/` and `data/` are writable (e.g. `chmod 775 uploads data` or adjust ownership).

## Run Locally
From the project folder:
```bash
php -S localhost:8000
```
Then open `http://localhost:8000` in your browser.

## Shared Hosting
- Upload the entire project folder, including `vendor/` after running Composer.
- Make sure `uploads/` and `data/` are writable by the web server.

## How to Use
1. Log in with the owner or employee account (employees see the Task Portal view).
2. Owner assigns tasks with priority, due date, tags, subtasks, and attachments.
3. Employees update checklist items, submit actual time, notes, and files (any format).
4. Owner reviews submissions and marks tasks as completed with a quality score.
5. Owner can load performance KPIs, export CSV, or upload a Task Tracker file for one‑off calculations.
6. Comments + @mentions can be added by owners or employees on each task.

## Reminders (Email)
- Configure settings in the **Notification Settings** section.
- Add email for each employee in **User Management**.
- Run reminders via cron:
  ```bash
  php reminders.php
  ```
  Or via web:
  `reminders.php?token=<cron_token>` (token is stored in `data/notifications.json`).

## Default Owner Login
- Username: `owner`
- Password: `owner123`

Change this after first login in the User Management section.

## Notes
- The app auto-detects the Task Tracker header row by finding both “Task ID” and “Assigned To” within the first 50 rows.
- Only completed tasks contribute to performance averages and eligibility calculations.
