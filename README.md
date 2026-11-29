# Portal Alumni HIMAFORKA

A web portal for HIMAFORKA alumni and students: a member directory with per-field privacy, events with RSVP, a job board, news, and **Ask Alumni**, where students ask and alumni answer, with `@username` mentions that send email. Admins review every registration and post in a Filament panel.

It runs on the association's existing **cPanel shared hosting** (PHP 8.3, MySQL, no SSH), so hosting stays free.

---

## Contents

- [Features](#features)
- [Tech stack](#tech-stack)
- [Quick start (Docker)](#quick-start-docker)
- [Make commands](#make-commands)
- [Running without Docker](#running-without-docker)
- [Project structure](#project-structure)
- [How things work](#how-things-work)
- [Deploying to cPanel (no SSH)](#deploying-to-cpanel-no-ssh)
- [Updating the live site](#updating-the-live-site)
- [Configuration reference](#configuration-reference)
- [Testing](#testing)
- [Security and privacy](#security-and-privacy)
- [Troubleshooting](#troubleshooting)

---

## Features

| Area | What members can do | What admins do |
|---|---|---|
| **Registration** | Sign up as *student* or *alumni* with graduation year, major and student ID (NIM). Verify email. | Approve or reject each registration. The member gets an email with the decision. |
| **Member directory** | Search alumni by name, company, position or city. Filter by graduation year, major, company, city, "open to mentoring". Each member picks which fields are public. | See and edit every profile. |
| **Events** | List upcoming or past events, RSVP or cancel, see places left. Alumni create events. | Approve alumni events. Admin events go live immediately. |
| **Job board** | Alumni post jobs with a deadline, filter by type, search. Students and alumni browse and apply. | Approve posts. Jobs disappear automatically after their deadline. Edited posts return to review. |
| **News** | Read news (public, no login needed). | Write news in a rich-text editor with a cover image. Schedule or keep as draft. |
| **Ask Alumni** | Students ask questions with topics. Alumni and students answer and reply. `@username` autocompletes, and mentioned members get an email (queued). | Approve questions. Hide or delete answers. |
| **Moderation** | Report any question, answer, job, event or member. | Review reports. "Take down" hides a comment, or rejects a post or member, and closes the reports. |
| **Notifications** | Bell in the header, plus a "Needs your attention" panel on the home page: mentions and review decisions. | Get an email and notification for each new registration. |

### Roles

| Role | Can |
|---|---|
| `student` | Ask questions, answer and reply, RSVP, browse the directory, events, jobs and news. |
| `alumni` | Everything except asking questions. Also: post jobs and events, appear in the directory. |
| `admin` | Everything, plus the admin panel at `/admin`. Admin posts skip review. |

New accounts stay `pending` until an admin approves them. Until then they only see a waiting page and their own profile.

---

## Tech stack

| Layer | Choice | Version |
|---|---|---|
| Language | PHP | 8.3 (pinned with `config.platform.php` in `composer.json`) |
| Framework | Laravel | 13 |
| Auth | Laravel Fortify (headless) + Blade views | 1.x |
| Interactivity | Livewire + Alpine.js (bundled) | 4 |
| Admin panel | Filament | 5 |
| Styling | Tailwind CSS via Vite | 4 |
| Database | MySQL / MariaDB with FULLTEXT search. SQLite for tests. | 8.0 locally |
| Sanitising | mews/purifier (HTMLPurifier) | 3.4 |
| Mail | Host SMTP. Brevo SMTP relay for bulk mail. | |

> **Note on versions.** The original spec named Livewire 3. Filament's newest release that supports Laravel 13 is v5, and Filament 5 requires Livewire 4, so the project uses Livewire 4. The APIs used here are the same as in Livewire 3.

---

## Quick start (Docker)

Requirements: **Docker Desktop** (with Compose v2) and **GNU make**. On Windows, use Git Bash, or install make with `winget install ezwinports.make`.

```bash
git clone https://github.com/hitzam/alumni-portal.git
cd alumni-portal
make setup
```

`make setup` builds the images, starts the stack, installs Composer and npm packages, builds the assets, and loads demo data.

| URL | What |
|---|---|
| http://localhost:8000 | The portal |
| http://localhost:8000/admin | Filament admin panel |
| http://localhost:8025 | Mailpit, which catches every email the app sends |

Demo accounts. All passwords are `password`.

| Email | Role |
|---|---|
| `admin@example.com` | admin |
| `alumni@example.com` | alumni (Rina Putri, `@rina.p`) |
| `student@example.com` | student (Dimas Saputra, `@dimas.s`) |

The Docker stack:

| Service | Purpose |
|---|---|
| `app` | PHP 8.3 + Apache serving `public/`, the same layout as the cPanel subdomain. The code is bind-mounted, so edits show immediately. |
| `scheduler` | Runs `php artisan schedule:work`, which drains the email queue every minute, like the cPanel cron job. |
| `db` | MySQL 8.0, so FULLTEXT search behaves as in production. Exposed on host port `3307`. |
| `mailpit` | Fake SMTP server with a web inbox. |
| `node` | Optional Vite dev server for hot reload (`make dev`). |

Ports can be changed with `APP_PORT`, `DB_PORT` and `MAILPIT_PORT` environment variables.

---

## Make commands

Run `make help` for the full list.

| Command | Does |
|---|---|
| `make setup` | First run: build, start, install, build assets, migrate and seed demo data |
| `make up` / `make down` / `make restart` | Start or stop the stack |
| `make logs` / `make ps` | Follow logs, list services |
| `make shell` / `make tinker` | Shell or Tinker inside the app container |
| `make install` | `composer install` |
| `make migrate` | Run migrations |
| `make fresh` | Drop everything, migrate, seed demo data |
| `make seed` | Seed demo data |
| `make admin` | Create or update the admin from `PORTAL_ADMIN_*` in `.env` |
| `make test` | Run the test suite |
| `make pint` | Format PHP code |
| `make assets` | Build front-end assets into `public/build` |
| `make dev` | Vite dev server with hot reload |
| `make queue` / `make schedule` | Run the queue or scheduler once by hand |
| `make db-shell` | MySQL shell |
| `make db-export` | Dump the local DB to `dist/database.sql` for phpMyAdmin |
| `make package` | Build `dist/alumni-portal.zip` for cPanel |
| `make clean` | Remove `dist/` and `public/build` |

---

## Running without Docker

You need PHP 8.3 with `pdo_sqlite` (or `pdo_mysql`), `intl`, `gd`, `zip`, `mbstring`, `fileinfo`, plus Composer and Node 20 or newer.

```bash
composer install
cp .env.docker .env          # then set DB_CONNECTION=sqlite and MAIL_MAILER=log
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install && npm run build
composer run dev             # serves on http://localhost:8000 with queue worker + Vite
```

SQLite has no FULLTEXT, so search falls back to `LIKE` and still works.

---

## Project structure

```
app/
  Actions/                 NotifyMentions, Fortify actions (registration, passwords)
  Enums/                   Role, ApprovalStatus, EmploymentType, ReportStatus
  Filament/
    Actions/ReviewActions  Approve / reject actions shared by all review queues
    Resources/             Users, Events, JobPostings, Questions, Comments, News, Reports
    Widgets/               Dashboard "Review queue" counters
  Http/
    Controllers/           Home, Members, Events, Jobs, Questions, News, Profile, Notifications
    Middleware/            EnsureUserIsApproved ("approved" alias)
  Livewire/                Directory, QuestionThread (answers + @mentions), RsvpButton, ReportButton
  Models/                  User, Event, JobPosting, News, Question, Comment, Report
    Concerns/              HasApprovalStatus, FullTextSearch
  Notifications/           MentionedInComment, NewRegistration, RegistrationReviewed, ContentReviewed
  Policies/                Who may create, view, comment on and delete what
  Support/Html.php         Sanitising, @mention parsing and linking
config/portal.php          Contact email, first-admin settings
database/
  migrations/              Schema, including FULLTEXT indexes (MySQL only)
  factories/, seeders/     Demo data (DatabaseSeeder), first admin (AdminSeeder)
docker/                    Dockerfile, php.ini, entrypoint, package.sh (deploy zip)
resources/
  css/app.css              Tailwind theme (HIMAFORKA maroon)
  js/app.js                Alpine "mentionBox" autocomplete
  views/                   Blade pages, components, Livewire views
routes/web.php             Public, signed-in and approved-member routes
routes/console.php         Scheduler: queue drain every minute
tests/Feature/             Registration, directory privacy, jobs, Ask Alumni, events, reports, admin
```

---

## How things work

### Approval workflow

Questions, job posts and events have a `status` of `pending`, `approved` or `rejected`, through the `HasApprovalStatus` trait. Registrations use the same three statuses on `users.status`.

- Only `approved` items are listed. Authors always see their own pending or rejected items, with the rejection reason.
- Admins approve or reject from the Filament tables, singly or in bulk (`ReviewActions`). The author gets an in-app notification. Registrations also get an email.
- Content created by an admin is approved immediately.

### Directory privacy

`users.privacy` is a JSON map of field to visibility. The defaults live in `User::PRIVACY_DEFAULTS`:

| Field | Default |
|---|---|
| email, phone | hidden |
| linkedin_url, company, position, city, bio | public |

Name, graduation year and major are always visible to signed-in members. Hidden fields are protected three ways:

1. **Display.** Views use `$user->visible('field', $viewer)`, which returns `null` unless the field is public, the viewer is the member, or the viewer is an admin.
2. **Search.** FULLTEXT runs on `users.search_text`, which is rebuilt on every save from public fields only. Searching for a hidden company finds nothing.
3. **Filters.** Company and city filters use `wherePublic()`, which also requires `privacy->field = true`. Their drop-down options list public values only.

### Search

`FullTextSearch::scopeSearch()` uses MySQL `MATCH … AGAINST` in boolean mode. Every word must match, and each word is a prefix match, so "nus dig" finds "Nusa Digital". Words shorter than 3 characters fall back to `LIKE`, and so does SQLite.

| Model | FULLTEXT columns |
|---|---|
| User | `search_text` |
| JobPosting | `title`, `company`, `description` |
| Question | `title`, `body` |

### @mentions

- **Autocomplete.** The `mentionBox` Alpine component in `resources/js/app.js` watches the answer box. After `@` plus at least one character, it calls `QuestionThread::searchMembers()`, which returns up to 6 approved members.
- **Sending.** `NotifyMentions` parses `@username` (3–30 letters, digits, `.`, `_`). It notifies each approved member once, never the author, with `MentionedInComment`. That notification is queued and goes out by email and in-app.
- **Mentions in questions** are sent when the question is approved, not before.
- **Display.** `Html::linkMentions()` turns mentions of real members into profile links.

### Emails and the queue without a worker

Shared hosting can't run a permanent `queue:work`. `routes/console.php` schedules:

```php
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=50')->everyMinute()->withoutOverlapping(5);
```

One cPanel cron job runs `schedule:run` every minute, so queued emails go out within about a minute.

### Sanitising

All member text is cleaned with HTMLPurifier **when saved**, in the model `saving` hooks:

| Profile | Used for | Allows |
|---|---|---|
| `user` | Questions, answers, job and event descriptions | `p br b strong i em u a ul ol li blockquote code pre`. Links get `rel="nofollow"` and open in a new tab. Only `http`, `https` and `mailto`. |
| `news` | Admin-written news | Adds headings, `hr` and images. |

Views print the stored HTML with `{!! !!}` only for these purified fields. Everything else uses `{{ }}`. URL inputs (apply link, LinkedIn) accept only `http` and `https`.

### Uploads

News cover images use the `uploads` disk, which writes to `public/uploads`. No `storage:link` symlink is needed, because cPanel has no SSH to create one.

---

## Deploying to cPanel (no SSH)

Follow these steps once for the first deployment. Example paths use cPanel user `himaforka` and subdomain `alumni.himaforka.org`. Replace both with your own.

### 1. Prepare the hosting

1. **MultiPHP Manager.** Set the domain to **PHP 8.3**.
2. **Select PHP Version → Extensions.** Enable `pdo_mysql`, `mbstring`, `intl`, `gd`, `zip`, `fileinfo`, `openssl`, `exif`.
3. **MySQL Databases.** Create a database such as `himaforka_alumni` and a **dedicated user** for it. Don't reuse the main site's user. Give that user *All privileges* on this database only.
4. **Email Accounts.** Create `no-reply@…` for outgoing mail and note its SMTP settings.
5. **Subdomains.** Create `alumni`. Set its **document root** to `alumni/public`, *not* the cPanel default inside `public_html`.

### 2. Build the package locally

```bash
make package        # builds assets, installs --no-dev, writes dist/alumni-portal.zip
```

The zip contains `vendor/` and `public/build/`. It doesn't contain `.env`, tests, `node_modules` or uploads.

### 3. Upload and extract

1. **File Manager.** Create `/home/himaforka/alumni`. This is outside `public_html`, so only `public/` is reachable on the web.
2. Upload `alumni-portal.zip` into it, then **Extract**.
3. Copy `.env.example` to `.env` and edit it:
   - `APP_URL=https://alumni.himaforka.org`
   - `APP_KEY`: generate locally with `php artisan key:generate --show` and paste the result.
   - The `DB_*` values from step 1.
   - The `MAIL_*` values from step 1.
   - `PORTAL_CONTACT_EMAIL`, `PORTAL_ADMIN_EMAIL`, `PORTAL_ADMIN_PASSWORD`.
4. Check that these folders are writable (permission `755`):
   - `storage/` and its subfolders
   - `bootstrap/cache/`
   - `public/uploads/`

### 4. Create the database tables

**Option A: phpMyAdmin import.**
1. Run `make fresh` locally, or `make migrate` on an empty DB.
2. Run `make db-export`.
3. In phpMyAdmin, select the database and import `dist/database.sql`.

This also imports demo data if you seeded. For a clean start, run `make down`, then `docker volume rm alumni-portal_db-data`, `make up`, `make migrate` and `make db-export`.

**Option B: a one-off cron job.**
1. In **Cron Jobs**, add a job that runs once:
   ```
   /usr/local/bin/php /home/himaforka/alumni/artisan migrate --force >> /home/himaforka/alumni/storage/logs/cron.log 2>&1
   ```
2. Check `storage/logs/cron.log`, then delete the job.

### 5. Create the first admin

Add a one-off cron job the same way:

```
/usr/local/bin/php /home/himaforka/alumni/artisan db:seed --class=AdminSeeder --force
```

It creates or updates the admin from `PORTAL_ADMIN_*`. Delete the job afterwards. Then remove `PORTAL_ADMIN_PASSWORD` from `.env` and change the password after your first login.

### 6. The permanent cron job

Add this job to run **every minute** (`* * * * *`):

```
/usr/local/bin/php /home/himaforka/alumni/artisan schedule:run >> /dev/null 2>&1
```

The scheduler drains the email queue and does daily cleanup. The PHP path can differ: cPanel shows the right one under *Cron Jobs* or *MultiPHP*. On some hosts it is `/opt/cpanel/ea-php83/root/usr/bin/php`.

### 7. HTTPS

**SSL/TLS Status → Run AutoSSL** for the subdomain. `.env` already sets `SESSION_SECURE_COOKIE=true`.

### 8. Check

- Open the site and register a test account. The admin should get a "New registration" email within a minute.
- Approve it in `/admin`.

---

## Updating the live site

1. Locally: pull the changes, then run `make test` and `make package`.
2. Upload the new zip and extract it over the old files. It never contains `.env`, `storage/` data or `public/uploads/`, so those are kept.
3. If the release includes migrations, run the one-off cron job `php …/artisan migrate --force`.
4. Optionally, clear caches with a one-off cron job: `php …/artisan optimize:clear`.

---

## Configuration reference

Environment variables beyond Laravel's defaults:

| Variable | Purpose |
|---|---|
| `APP_TIMEZONE` | Defaults to `Asia/Jakarta` |
| `PORTAL_CONTACT_EMAIL` | Shown in the footer |
| `PORTAL_ADMIN_NAME`, `PORTAL_ADMIN_EMAIL`, `PORTAL_ADMIN_PASSWORD` | Used by `AdminSeeder` |
| `QUEUE_CONNECTION=database` | Required. The scheduler drains it. |

Files:

| File | Use |
|---|---|
| `.env.example` | Production template for cPanel |
| `.env.docker` | Local Docker defaults, copied to `.env` on the container's first start |

**Bulk email.** Shared hosts often cap outgoing mail at 100–500 per hour. Mention emails are well within that. For mail to all alumni, point `MAIL_*` at Brevo's SMTP relay (free tier, 300 per day) or send in batches.

---

## Testing

```bash
make test          # in Docker
php artisan test   # on the host
```

Tests always use in-memory SQLite. `phpunit.xml` forces this even inside the Docker container, where `DB_CONNECTION=mysql` is set. They cover:

- **Registration:** pending status, the admin role can't be self-assigned, the waiting room, email verification.
- **Directory privacy:** hidden fields are not displayed, searchable or filterable.
- **Jobs:** approval, expiry, sanitising, `javascript:` links rejected, edits re-reviewed.
- **Ask Alumni:** question approval, queued mention emails, autocomplete, safe rendering, replies.
- **Events:** RSVP and capacity.
- **Reports:** reporting and take-down.
- **Admin panel:** access control, every page renders, approve and reject notify the author.

---

## Security and privacy

- HTTPS only in production, with secure and encrypted session cookies (`.env.example`).
- A dedicated MySQL user for the portal.
- Admin panel access requires `role = admin` **and** an approved account (`User::canAccessPanel`).
- Registration can't choose the `admin` role. Status and role are set only by admins.
- Login is rate-limited (5 per minute per email and IP), and so is posting answers (10 per minute).
- Report targets are whitelisted short keys (`question`, `comment`, `job`, `event`, `member`), never class names from the browser.
- Notification links redirect only within the site.

---

## Troubleshooting

| Symptom | Fix |
|---|---|
| `500` right after upload | Check `.env` exists with `APP_KEY` set, that `storage/` and `bootstrap/cache/` are writable, and read `storage/logs/laravel.log`. |
| Styles missing on the live site | `public/build` wasn't uploaded. Run `make package` again, which runs `npm run build`. |
| Emails never arrive | Check the `schedule:run` cron job and the PHP path, and look at the `jobs` and `failed_jobs` tables in phpMyAdmin. |
| Search finds nothing for short words | MySQL FULLTEXT ignores words under 3 letters. The app falls back to `LIKE` for those. |
| Docker: pages load slowly on Windows | Bind mounts from `C:\` are slow. Clone the repo inside WSL (`\\wsl$\…`) for faster dev. |
| Docker: `500 Internal Server Error … dockerDesktopLinuxEngine` | Docker Desktop's engine isn't ready. Run `docker desktop restart`. |
| Windows: `rollup` or a PHP extension is "blocked by Application Control policy" | Smart App Control blocked the first load. Run the command again. |

---

## License

MIT
