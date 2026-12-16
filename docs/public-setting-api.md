# Public Setting Lists API (API key)

Four read-only endpoints that return a journal's active setting lists. Use them to fill dropdowns on the public website: author registration, submission forms and similar.

They do **not** need a login. They need the `X-API-KEY` header instead.

Source of truth: `App\Http\Controllers\SchoolPanel\WebsiteContent\WebApiController` (all four call the private `activeSettingList` helper).

## Endpoints

| Method | URL | Returns | Name field |
|--------|-----|---------|------------|
| `GET` | `/api/{school_username}/web/articletype` | Article types | `article_type_name` |
| `GET` | `/api/{school_username}/web/supplementaryfile` | Supplementary file types | `file_name` |
| `GET` | `/api/{school_username}/web/contribution` | Author contribution roles | `contribution_name` |
| `GET` | `/api/{school_username}/web/university` | Universities | `university_name` |

| Item | Value |
|------|-------|
| Auth | `X-API-KEY` header (no Bearer token) |
| Middleware | `ApiKeyMiddleware` |
| Key source | `.env` → `API_ACCESS_KEY`, read via `config('services.api_access_key')` |

### Example

```http
GET /api/demo-journal/web/articletype?perPage=100
X-API-KEY: {api_key}
Accept: application/json
```

```bash
curl -H 'X-API-KEY: {api_key}' -H 'Accept: application/json' \
  'https://{domain}/api/demo-journal/web/contribution?search=data'
```

Use **single quotes** around the key in a shell. The key contains `$` and `!`, which bash changes inside double quotes.

---

## Request (query parameters)

All parameters are optional.

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `search` | string | none | Partial match on the name field |
| `viewById` | integer | none | Return only the row with this `id` |
| `sortField` | string | `serial` | One of `id`, `serial`, or the name field. Any other value falls back to `serial` |
| `sortDirection` | string | `asc` | `asc` or `desc`. Any other value means `asc` |
| `page` | integer | `1` | Page number |
| `perPage` | integer | `100` | Page size, clamped to 1–100 |

Rows with the same sort value are then ordered by `id`, in the same direction.

---

## Behaviour

1. Only rows of the given `school_username` are returned.
2. Only **active** rows are returned (`status = 1`). Inactive rows are hidden, and there is no `status` filter.
3. Only `id`, the name field and `serial` are returned. Internal columns (`school_username`, `status`, `created_by`, `updated_by`, timestamps) are not sent.
4. An unknown `school_username` returns an empty list, not an error.

---

## Response

### Success: `200`

Example for `/web/contribution?perPage=2`:

```json
{
  "data": [
    { "id": 2, "contribution_name": "Analysis", "serial": 1 },
    { "id": 3, "contribution_name": "Data Collection", "serial": 1 }
  ],
  "total": 3,
  "current_page": 1,
  "last_page": 2,
  "per_page": 2
}
```

The other three endpoints have the same shape. Only the name field changes:

| Endpoint | `data[]` item |
|----------|---------------|
| `/web/articletype` | `{ "id", "article_type_name", "serial" }` |
| `/web/supplementaryfile` | `{ "id", "file_name", "serial" }` |
| `/web/contribution` | `{ "id", "contribution_name", "serial" }` |
| `/web/university` | `{ "id", "university_name", "serial" }` |

`serial` can be `null`.

### Missing or wrong API key: `401`

```json
{
  "message": "Unauthorized. Invalid API key."
}
```

---

## Admin endpoints (not changed)

The logged-in admin panel still uses the older endpoints. Those return all rows, including inactive ones, plus every column:

| Method | URL | Auth |
|--------|-----|------|
| `GET` | `/api/{school_username}/articletype` | `auth:sanctum` |
| `GET` | `/api/{school_username}/supplementaryfile` | `auth:sanctum` |
| `GET` | `/api/{school_username}/contribution` | `auth:sanctum` |
| `GET` | `/api/{school_username}/university` | `auth:sanctum` |

---

## Route definition

```php
// routes/website_content.php
Route::middleware('ApiKeyMiddleware')->group(function () {
    // ...
    Route::get('/{school_username}/web/articletype', [WebApiController::class, 'articletype']);
    Route::get('/{school_username}/web/supplementaryfile', [WebApiController::class, 'supplementaryfile']);
    Route::get('/{school_username}/web/contribution', [WebApiController::class, 'contribution']);
    Route::get('/{school_username}/web/university', [WebApiController::class, 'university']);
});
```
