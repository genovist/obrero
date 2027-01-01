# Obreros

**Skills first. Diploma optional.** *Ang pangabuhi indi nagasukot sang diploma.*

Obreros is a verified directory of trabahadores in Victorias City, Negros Occidental. Workers join free, send their bio data, barangay clearance and a valid ID, and a person checks them by hand. Employers find verified workers nearby, message them, and post jobs.

Full user and technical guide: https://claude.ai/artifact/RzjxXhCM45hTgsTTjyYk9d

## What's in this first version

- **Sign-up and login by username and password:** the mobile number is optional (confirmed by SMS code when SMS is on), and people without a phone can add a relative's number for staff. A one-time recovery code is shown at sign-up for a forgotten password; if that's lost too, staff check the person's ID and give a temporary password, which must be changed at the next login. Consent to keep IDs is recorded. Staff with a number need an SMS code on every login when SMS is on.
- **Face login (optional):** after sign-up, or later from Me, a person can set up their phone and log in with its own face unlock (some phones use a fingerprint or PIN). Obreros keeps a public key, never a face photo or scan. It needs HTTPS and an `APP_URL` that matches the site's address; changing the address means setting phones up again.
- **Workers:** profile (kinds of work, years, daily rate, barangay), paper uploads (shrunk on the phone to under 300 KB), status of verification, job board, apply, available or hidden.
- **Employers:** household or business, papers, find verified workers (search and filters), message workers, post jobs, review applicants (shortlist, agreed, declined with a polite SMS), jobs close when every slot is filled.
- **Safety:** scam warning when a message asks a worker for a fee, private reports, worker-only number sharing, safety center, draft privacy policy and terms.
- **Staff:** verification queue, clear or return each paper with a reason (sent by SMS), approve or reject, reports with suspend and ban, and an append-only log of every ID view (super admin).
- **City and barangay staff:** a super admin adds a city and invites its city admin; the city admin invites LGU and barangay staff by government email. The emailed link activates the account. They approve workers and employers of their own city or barangay only, and their name, position and office are shown on the barangay clearances they approve.
- **Approval first:** employers can't see workers or post jobs, and workers can't apply, until approved.
- **Data:** Victorias City's 26 barangays and 42 kinds of work in 8 categories (the blue-collar, pink-collar and no-collar ones are open; the others show "Coming soon"), with license rules for electricians, drivers, caregivers and solar installers.

Not yet: job agreements and reviews, boosts and payments (PayMongo).

## JSON API

A JSON API lives under `/api/v1`. Other websites can list open jobs from `/public/jobs`, which holds no personal data. A future app can log workers and employers in to find jobs, apply, find workers, post jobs and decide on applicants.

The guide is one static page, [devsite/index.html](devsite/index.html), for devobreros.genovist.com. Point that subdomain's web root at the `devsite` folder of the live checkout; it needs no PHP or database.

## Run it locally

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan db:seed --class=DemoSeeder   # sample workers, an employer and a staff account (password "kape mangga 482913")
php artisan serve
```

SMS are written to `storage/logs/laravel.log` while `SMS_DRIVER=log`. Run the tests with `php artisan test`.

### Running without paid SMS

Set `SMS_CODES=false` (and keep `SMS_DRIVER=log`). Then:

- Sign-up skips the code step. The number is saved as **not confirmed**, and staff see a warning on the queue and the review page: call or text the number before approving.
- Staff log in with password only (still rate limited). Staff accounts are made on the server, never on the website.
- Other messages (paper returned, applicant declined) are only logged, so people see them in the app instead.

To switch SMS back on: set `SMS_DRIVER=semaphore`, `SEMAPHORE_API_KEY`, `SMS_CODES=true`, then `php artisan config:cache`. Accounts made without SMS stay marked as not confirmed.

Demo logins (password "kape mangga 482913"): worker `teodoro`, employer `edwin.lacson`, staff `demo.staff`, city admin `demo.city`, barangay staff `demo.barangay` (with SMS codes on, read the staff code from the log).

## Deploy to Hostinger (obrero.genovist.com)

1. In hPanel, add the subdomain **obrero.genovist.com** (free) and turn on SSL. Set its PHP version to 8.3 or newer.
2. Create a MySQL database and user for Obreros in hPanel.
3. Over SSH, clone this repository outside the web folder, for example `~/obrero`, then run `composer install --no-dev --optimize-autoloader`.
4. Point the subdomain's web root at `~/obrero/public` (or replace its `public_html` folder with a link to it).
5. Create `.env` on the server from `.env.example` with `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://obrero.genovist.com`, the MySQL details (`DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`), and `SMS_DRIVER=semaphore` with your Semaphore key. Run `php artisan key:generate`. Never commit `.env`.
6. Run `php artisan migrate --force --seed`, then `php artisan config:cache route:cache view:cache`.
7. Create your own account: sign up on the website with a username and password, then run `php artisan obrero:promote <username> --role=super_admin`. (`obrero:staff <username>` also works but asks for the password interactively.)
8. Add a cron job in hPanel: `* * * * * cd ~/obrero && php artisan schedule:run >> /dev/null 2>&1`.
9. To email invitations to LGU staff, create a mailbox in hPanel and set `MAIL_MAILER=smtp`, `MAIL_HOST=smtp.hostinger.com`, `MAIL_PORT=465`, `MAIL_SCHEME=smtps`, `MAIL_USERNAME`, `MAIL_PASSWORD` and `MAIL_FROM_ADDRESS` in `.env`, then run `php artisan config:cache`. Until then the site says email is not set up and sends nothing.

To update the site later: pull the new code, then run `composer install --no-dev --optimize-autoloader` before anything else (a missing package breaks every page), `php artisan migrate --force`, and the three cache commands from step 6.

**Back up `APP_KEY`.** Paper photos are encrypted with it; if it's lost, the photos can't be opened.
