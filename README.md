# Daily Tracker

Internal web app built with Laravel 13 for an applications support team to log daily checks, record status updates with remarks, and hand over pending items between shifts.

![Daily board](docs/screenshots/daily-board.png)

## Features

- Activity catalogue: team members can add recurring checks with a title, description, category, and priority. Team leads can archive activities.
- Daily board (`/?date=YYYY-MM-DD`): shows every active check for a given day, its latest status (`done` or `pending`), remarks, in-day update history, and a chronological timeline. Items are ordered with pending first, then not updated, then done (and by priority within each group).
- Shift handover: surfaces any activity whose most recent update before the selected day was left `pending`, so unfinished items carry forward until marked done.
- Updater tracking: every status update requires a remark and records the timestamp, IP address, user agent, and a copy of the updater's details (name, staff ID, email, phone, department, and job title).
- Reporting and CSV export: filter updates across custom date ranges (up to 366 days) by activity, team member, status, or remark text, with daily summaries, per-activity breakdowns, and streamed CSV downloads.
- Access control: users sign in with either their email address or staff ID. There is no self-registration; team leads manage user accounts and can deactivate users when needed.

## Implementation notes

- `activity_updates` is append-only (enforced on the model). Changing an activity's status inserts a new row rather than overwriting the previous one, keeping the full history for each day.
- Updater bio fields are copied onto each update row so historical logs stay accurate if someone changes roles or leaves.
- Only today's board accepts new updates; previous dates are view-only.
- Carryover detection lives in `App\Services\DailyBoard::outstandingBefore`. Core logic sits in `app/Services` (`DailyBoard`, `ActivityReport`, `ActivityUpdateRecorder`), with Form Requests for validation, `ActivityPolicy` and an `admin` middleware for authorization, and PHP enums for statuses and priorities.
- Dates are stored as `Y-m-d` strings (default timezone `Africa/Accra`, configurable via `APP_TIMEZONE`) so queries behave consistently across SQLite, MySQL, and PostgreSQL.
- Keyboard shortcuts `[` and `]` step backward and forward by day on the board.

## Local setup

Requires PHP 8.3+, Composer, and Node 20+.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite # or configure DB_* in .env for MySQL/PostgreSQL
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

The seeder creates sample team accounts and two weeks of activity history. Open `http://localhost:8000` and sign in with one of the seeded accounts (password: `password`):

| Role | Email | Staff ID |
|---|---|---|
| Team lead (admin) | admin@dailytracker.test | NPT-0001 |
| Support engineer | kwame@dailytracker.test | NPT-0002 |

Run the test suite:

```bash
php artisan test
```

## Deployment

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan db:seed --force # optional, for sample data
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, and your `DB_*` credentials in `.env`. Point the web server document root to `public/` and ensure `storage/` and `bootstrap/cache/` are writable.

## Screenshots

| Sign in | Reports | Activity history |
|---|---|---|
| ![](docs/screenshots/login.png) | ![](docs/screenshots/reports.png) | ![](docs/screenshots/activity-history.png) |
