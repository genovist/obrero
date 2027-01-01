# Obreros JSON API

For a future mobile app. It reads the same database as the website and follows the same privacy rules.

Base address: `https://obrero.genovist.com/api/v1`. Every response is JSON.

| Address | Who | What |
|---|---|---|
| `GET /categories` | Anyone | Job categories and the kinds of work in each. `open: false` means "Coming soon". |
| `GET /barangays` | Anyone | Barangays, for pickers and filters. |
| `POST /login` | Anyone with an account | Gives this phone a token. |
| `POST /logout` | Logged in | Ends this phone's token. Answers 204 with no body. |
| `GET /me` | Logged in | The person's own account. |
| `GET /jobs` | Workers | Open jobs, 20 per page, priority employers first. |
| `GET /jobs/{id}` | Workers | One job. A closed job opens only for workers who applied to it. |

Filters for `/jobs`: `trade` (a kind of work's `id`, or a category `key` such as `build`), `barangay` (an `id`) and `page`.

## Access

Log in with the same username (or mobile number) and password as on the website. `device` is a name for the phone.

```
POST /login
{"login": "teodoro", "password": "...", "device": "Teodoro's phone"}
```

```json
{
  "data": {
    "token": "1|abc...",
    "expires_at": "2027-04-01T02:00:00.000000Z",
    "user": {"id": 2, "username": "teodoro", "role": "worker", "name": "Teodoro Espinosa", "verification": "verified"}
  }
}
```

Keep the token in the phone's secure storage and send it with every request:

```
Authorization: Bearer <token>
Accept: application/json
```

- A token lasts 90 days. It stops working sooner if the person changes or recovers their password, staff reset it, or the phone logs out. On a 401, show the login screen.
- `verification` is `null` (no profile yet), `draft`, `pending`, `needs_fix`, `verified` or `rejected`.
- Staff can't log in to the app. Staff work stays on the website.
- Five tries per account in 15 minutes, counted together with the website.
- Sign-up, papers, a forgotten password and face login are on the website only for now.

## Example job

```json
{
  "data": {
    "id": 2,
    "title": "Roof framing, 2-storey house",
    "details": "Six days, materials provided by owner.",
    "status": "open",
    "daily_rate": 700,
    "workers_needed": 2,
    "priority": false,
    "trade": {"id": 1, "name": "Carpenter", "name_hil": "Panday", "category": "build", "license_rule": "none"},
    "barangay": {"id": 12, "name": "Barangay XI", "alias": "Gawahon", "municipality": "Victorias City"},
    "employer": {"name": "Hda. Esperanza"},
    "my_application": null,
    "posted_at": "2027-01-01T02:00:00.000000Z"
  }
}
```

- `daily_rate` is in pesos. Times are UTC.
- `license_rule`: `none`, `warn` (without a license, apply as a helper) or `block` (license required).
- `my_application` is `null`, or the worker's own `stage` (`new`, `shortlisted`, `agreed`, `declined`) and `created_at`.
- Lists also carry `links` and `meta` for paging.
- An employer's phone number, full name (for households) and account details are never sent.

## Errors

Errors look like `{"message": "..."}`.

| Code | Meaning |
|---|---|
| 401 | No token, or a wrong one. |
| 403 | Wrong kind of account, suspended, or must choose a new password first. |
| 404 | Not found, or not open to this worker. |
| 422 | Something sent is not valid, such as a wrong password or filter. `errors` names it. |
| 429 | Too many requests (120 a minute per account, 300 per address when logged out), or too many login tries. |
