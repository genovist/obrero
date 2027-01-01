# Obreros JSON API

For a future mobile app. It reads the same database as the website and follows the same privacy rules.

Base address: `https://obrero.genovist.com/api/v1`. Every response is JSON.

| Address | Who | What |
|---|---|---|
| `GET /categories` | Anyone | Job categories and the kinds of work in each. `open: false` means "Coming soon". |
| `GET /barangays` | Anyone | Barangays, for pickers and filters. |
| `GET /jobs` | Workers | Open jobs, 20 per page, priority employers first. |
| `GET /jobs/{id}` | Workers | One job. A closed job opens only for workers who applied to it. |

Filters for `/jobs`: `trade` (a kind of work's `id`, or a category `key` such as `build`), `barangay` (an `id`) and `page`.

## Access

The website shows jobs only to logged-in workers, so the job addresses need a token:

```
Authorization: Bearer <token>
```

**There is no app login yet.** It will be added after the shared login rules (`App\Services\Login`) are merged, so that the app can't skip a check the website makes. For local testing, make a token in `php artisan tinker`:

```php
App\Models\User::where('username', 'teodoro')->first()->createToken('test')->plainTextToken;
```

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
| 403 | Not a worker, suspended, must choose a new password first, or must accept the current terms and privacy notice on the website first. |
| 404 | Not found, or not open to this worker. |
| 422 | A filter is not valid. `errors` names it. |
| 429 | Too many requests (120 a minute per account, 300 per address when logged out). |
