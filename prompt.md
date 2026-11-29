# Alumni Portal — Project Spec

A simple web portal for the alumni of a college association, hosted on the association's existing shared hosting to keep costs at zero.

## Hosting constraints

- cPanel shared hosting
- PHP 8.3 (switch via cPanel "MultiPHP Manager")
- MySQL / MariaDB
- No SSH access (File Manager, phpMyAdmin, Cron Jobs only)
- Deployed on a subdomain, e.g. `alumni.<association-domain>`

## Tech stack

| Layer | Choice | Notes |
|---|---|---|
| Framework | Laravel 13 | Requires PHP 8.3. Auth, email verification, notifications, queues. |
| Interactivity | Livewire 4 + Alpine.js | Comments, @mention autocomplete, filters — no separate JS app. (Spec said Livewire 3; Filament 5 requires Livewire 4.) |
| Admin panel | Filament 5 (latest version compatible with Laravel 13) | Content review/approval, user management, news publishing. |
| Auth | Laravel Fortify | Registration, login, email verification, password reset; Blade views. |
| Styling | Tailwind CSS | Compiled locally; only built assets are uploaded. |
| Database | MySQL | FULLTEXT indexes for search (directory, jobs, questions). |
| Sanitising | mews/purifier | Clean user-submitted HTML to prevent XSS. |
| Email | Host SMTP (Brevo free tier as fallback for bulk mail) | |

Pin the server PHP version in `composer.json` so locally resolved packages match the server:

```json
"config": {
    "platform": { "php": "8.3" }
}
```

## Roles

- `student` — active student; can ask questions in Ask Alumni, view directory/events/jobs/news.
- `alumni` — can answer questions, comment, post jobs and events, appear in the directory.
- `admin` — reviews and moderates all content, approves registrations, publishes news.

New registrations require admin approval (to verify the person is really an alumnus or a student).

## Features

### Member directory
- Alumni profile: name, graduation year, major, company, position, city, bio, contact info.
- Per-field privacy controls (member chooses what is visible).
- Filters: graduation year, major, company, city. Full-text search.

### Events
- List and detail pages.
- RSVP.
- Created by admins or alumni (alumni-created events need admin approval).

### Job board
- Alumni post jobs.
- Admin approves before publishing.
- Jobs auto-expire after a deadline.

### News
- Written and published by admins in Filament.

### Ask Alumni
- Students post questions seeking guidance from alumni.
- Alumni (and students) reply and comment.
- `@username` mentions with autocomplete.
- Mentioned users receive an email notification (queued).

### Admin review
- Posts, jobs, and events have a status: `pending`, `approved`, `rejected`.
- Users can report content; reports appear in the admin queue.
- Admin approves/rejects member registrations.

## Deployment without SSH

1. Locally run `composer install --no-dev` and build front-end assets (`npm run build`).
2. Zip the project including `vendor/` and `public/build/`; upload via cPanel File Manager and extract.
3. Keep the app outside `public_html`; point the subdomain's document root to the app's `public/` folder.
4. Database: build the schema locally, export it, import via phpMyAdmin. Later migrations run via a one-off cron job: `php artisan migrate --force`.
5. cPanel cron job every minute: `php /home/<user>/alumni/artisan schedule:run`. The scheduler runs `queue:work --stop-when-empty` so mention emails send without a long-running worker.
6. Enable HTTPS with the host's free Let's Encrypt / AutoSSL certificate.

## Risks and notes

- **Email limits:** shared hosts often cap outgoing mail at 100–500/hour. Mention notifications are fine; bulk mail to all alumni must be batched or sent via Brevo.
- **Privacy:** the directory holds personal data. Use HTTPS, per-field visibility, and a dedicated MySQL user for the portal, separate from the main site's.

## Design

Approved mockup (2026-11-29): maroon theme (primary `#A61B29`, hover `#8A1522`, banner/sidebar `#7A1220`, text `#1C1917`), HIMAFORKA logo (`public/images/himaforka-logo.png`), Inter + Space Grotesk, 56px logo / 22px title header, max width 1320px. UI language: English.

## Build decisions (2026-11-29)

- **Questions** need admin approval (status `pending` → `approved`); answers and replies publish instantly but can be reported, hidden or deleted.
- **Mentions** inside a question are emailed when the question is approved; mentions in answers/replies are emailed right away (queued).
- **Directory** lists approved alumni only. Name, graduation year and major are always visible to members; email, phone, LinkedIn, company, position, city and bio each have a public/hidden switch. Hidden fields are excluded from display, search (`users.search_text`) and filters.
- **Search**: MySQL FULLTEXT in boolean prefix mode; `LIKE` fallback for short words and SQLite.
- **Jobs** table is `job_postings` (Laravel's queue already uses `jobs`). Expired jobs are filtered by `deadline`; editing an approved job sends it back to review.
- **Admin-created** events, jobs and questions skip review.
- **Uploads** go to `public/uploads` (no `storage:link` symlink needed without SSH).
- **Notifications**: email (queued) + in-app bell for mentions; in-app for review decisions; email for registration approve/reject; admins get an email per new registration.
- **Reports** use whitelisted type keys; admin "Take down" hides a comment or rejects the post/member and closes all open reports on it.

## Repository deliverables

- Laravel app (this repo), git remote `https://github.com/hitzam/alumni-portal.git`.
- Docker dev stack (`docker-compose.yml`: app, scheduler, MySQL 8, Mailpit, optional Vite).
- `Makefile` (`make help`), including `make package` → `dist/alumni-portal.zip` for cPanel.
- `README.md` with setup, architecture and the full no-SSH deployment guide.
- Feature tests (`make test`).
