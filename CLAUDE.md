# Obrero

Verified directory of workers (trabahadores): blue-collar and pink-collar jobs first; office, tech, green and freelance work are coming soon, in Victorias City, Negros Occidental.
Workers, employers and Obrero staff; barangay desks and the City PESO come later.
User and technical guide: https://claude.ai/artifact/RzjxXhCM45hTgsTTjyYk9d

## Stack
- Laravel 13, PHP 8.3+, MySQL in production (SQLite locally and in tests).
- Blade views, one hand-written stylesheet (`public/css/obrero.css`) and `public/js/obrero.js`. No Node build step, so it deploys to Hostinger shared hosting as-is.
- Hosted at https://obrero.genovist.com (Hostinger subdomain). The main genovist.com site must never be touched.

## Rules
- The mobile number is the account: SMS code at sign-up, then a 6-digit PIN. Staff need an SMS code on every login. `SMS_CODES=false` (live for now, no paid SMS) skips the codes; numbers are then kept unconfirmed (`phone_verified_at` null) and flagged to staff. Forgotten PINs: staff give a temporary PIN after an ID check (`/admin/accounts`).
- ID and paper photos go through `App\Services\PaperStore` only: encrypted on the private `papers` disk, streamed by `PaperController`, every non-owner view written to the append-only `access_logs`.
- Employers see a worker's first name and last initial; never the phone number unless the worker shares it.
- Workers never pay. Never add a fee aimed at workers, or lending ads.
- Every user-facing screen is English with Hiligaynon underneath (`<x-bi en="..." hil="..."/>`).
- All SMS go through `App\Services\Sms\Sms` so they're logged. Keep SMS to essentials.
- Kinds of work are `trades`, grouped by `Trade::CATEGORIES`; the list lives in `DatabaseSeeder`. Only `Trade::OPEN_CATEGORIES` (blue-collar and pink-collar for now) can be chosen; the rest show "Coming soon". Add a key there to open one. Show plain category names; "collar" colors appear only in `partials/job-groups` (homepage and About page). Trades that legally need a government license checked first (nurse, teacher, security guard) stay out until that check is enforced.
- `jobs` is Laravel's queue table; job listings are `job_posts`.

## Commands
- `php artisan test`
- `php artisan migrate --seed` (barangays and trades), `php artisan db:seed --class=DemoSeeder` (local demo data, PIN 482913)
- `php artisan obrero:promote 09XXXXXXXXX --role=super_admin` (an account made on the website becomes staff), or `php artisan obrero:staff 09XXXXXXXXX --role=super_admin` (asks for a PIN)
