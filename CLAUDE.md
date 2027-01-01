# Obreros

Verified directory of workers (trabahadores): blue-collar, pink-collar and no-collar (freelance) jobs first; heavy sanitation (black-collar), office, tech and green work are coming soon, in Victorias City, Negros Occidental.
Workers, employers, Obreros staff, and each city's own LGU and barangay staff.
User and technical guide: https://claude.ai/artifact/RzjxXhCM45hTgsTTjyYk9d

The brand is **Obreros** (renamed from Obrero, December 2026). The web address, repository, `obrero.css`/`obrero.js` and `obrero:` commands keep the old name on purpose.

## Stack
- Laravel 13, PHP 8.3+, MySQL in production (SQLite locally and in tests).
- Blade views, one hand-written stylesheet (`public/css/obrero.css`; brand colors are white, sapphire blue `#0e2a7c` for actions and jade `#92b171` for verified and good, as a fill with dark text since it is too pale for text on white; bump `?v=` in the layout when it changes) and `public/js/obrero.js`. No Node build step, so it deploys to Hostinger shared hosting as-is.
- Hosted at https://obrero.genovist.com (Hostinger subdomain). The main genovist.com site must never be touched.

## Rules
- Accounts log in with a username (or their mobile number) and a password of 8+ characters; `App\Services\Passwords` holds the rules. The mobile number is optional, since not everyone has one; a relative's `contact_phone` can stand in for staff checks. Forgotten passwords: the one-time recovery code from sign-up (`/recover`), or staff give a temporary password after an ID check (`/admin/accounts`). With `SMS_CODES=true`, a number given at sign-up is confirmed by SMS code and staff with a number need a code on every login; `SMS_CODES=false` (live for now, no paid SMS) skips codes and numbers stay unconfirmed (`phone_verified_at` null), flagged to staff. Never SMS someone with no number (`Sms::send` skips null).
- Staff roles (`users.staff_role`): Obreros' own `super_admin`, `verifier`, `safety`; a city's own `city_admin`, `lgu` (whole city) and `barangay` (one barangay). A super admin adds a city (`/admin/cities`) and invites its city admin; the city admin invites the rest (`/admin/cities/{city}/team`). Invitations go to government emails only (`STAFF_EMAIL_DOMAINS`), work once for 7 days, and need real email on a live site (`MAIL_MAILER=smtp`).
- Whose papers a staff member may open or approve is decided only by `User::scopeReviewableBy` / `User::canReview($subject)`; never check a role by hand.
- Unapproved employers can't see workers or post jobs, and unapproved workers can look at jobs but not apply: route middleware `verified.profile`.
- Terms and privacy are accepted at sign-up and activation, recorded in the append-only `agreements` table with `config('legal.version')`. Changing that version asks everyone again (middleware `agreements`, needed on every signed-in route).
- The page after an account is made comes from `App\Services\Onboarding::next`.
- Face login is passkeys (`laravel/passkeys`, own routes in `Auth\FaceController`): the device checks the face, fingerprint or PIN and Obreros keeps only a public key, never face data. It is optional; username and password always work. Passkeys are tied to the `APP_URL` host. Rules for who may log in live in `App\Services\Login`; every way in must use `refusal()`. A staff reset or recovery code removes all of a person's passkeys.
- ID and paper photos go through `App\Services\PaperStore` only: encrypted on the private `papers` disk, streamed by `PaperController`, every non-owner view written to the append-only `access_logs`.
- A cleared paper shows who approved it (name, position, office). Workers see it on their papers, approved employers see it for the barangay clearance, never the photo.
- Terms (`/terms`, parts `#workers`, `#employers`, `#outside`, `#everyone`) and the privacy notice (`/privacy`, `#face`) must match what the code does: when a change stores new data or shows data to someone new, update the notice and bump `config/legal.php` `version`. The bar saying deals outside Obreros are not covered stays on every page. Never say Obreros guarantees or protects pay.
- Employers see a worker's first name and last initial; never the phone number unless the worker shares it.
- Workers never pay. Never add a fee aimed at workers, or lending ads.
- Every user-facing screen is English with Hiligaynon underneath (`<x-bi en="..." hil="..."/>`).
- All SMS go through `App\Services\Sms\Sms` so they're logged. Keep SMS to essentials.
- Kinds of work are `trades`, grouped by `Trade::CATEGORIES`; the list lives in `DatabaseSeeder`. Only `Trade::OPEN_CATEGORIES` (blue-collar, pink-collar and no-collar for now) can be chosen; the rest show "Coming soon" (that tag is English only, as the owner asked). Add a key there to open one. Show plain category names; "collar" colors appear only in `partials/job-groups` (homepage and About page). Trades that legally need a government license checked first (nurse, teacher, security guard) stay out until that check is enforced.
- The JSON API (`routes/api.php`, guide in `devsite/index.html`, a static page for devobreros.genovist.com in English only; keep it in step with the routes) follows the website's rules: what needs a login there needs a token here, behind the same middleware. App tokens come from `Api\TokenController` (never for staff); anything that resets or changes a password must also end app logins (`$user->endSessions()`, or `$user->tokens()->delete()` to keep the website session). `/public/*` is for other websites without a login: nothing there may identify a person, so no employer, title or details (free text). Put shared rules in middleware or models, not controllers. List output fields one by one in a resource; never return a whole model. Keep `/api/v1` responses backward compatible, since installed apps can't be updated at once.
- `jobs` is Laravel's queue table; job listings are `job_posts`.

## Commands
- `php artisan test`
- `php artisan migrate --seed` (barangays and trades), `php artisan db:seed --class=DemoSeeder` (local demo data, password "kape mangga 482913")
- `php artisan obrero:promote <username> --role=super_admin` (an account made on the website becomes staff), or `php artisan obrero:staff <username> --phone=09XXXXXXXXX --role=super_admin` (asks for a password)
