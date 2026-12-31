# Public Setting Lists API — Frontend Guide

Four read-only endpoints for filling dropdowns on the public website (author registration, manuscript submission and similar forms):

| # | Dropdown | Endpoint | Name field |
|---|----------|----------|------------|
| 1 | Article type | `GET /api/{school_username}/web/articletype` | `article_type_name` |
| 2 | Supplementary file type | `GET /api/{school_username}/web/supplementaryfile` | `file_name` |
| 3 | Author contribution | `GET /api/{school_username}/web/contribution` | `contribution_name` |
| 4 | University | `GET /api/{school_username}/web/university` | `university_name` |

All four work the same way. Only the name field differs.

---

## Basics

| Item | Value |
|------|-------|
| Base URL | `https://{domain}/api` |
| Method | `GET` only |
| Login | Not needed |
| Auth | `X-API-KEY: {api_key}` header (get the key from the backend team) |
| Path value | `{school_username}`: the journal's username, e.g. `demo-journal` |
| Response type | JSON |

### Required headers

```http
X-API-KEY: {api_key}
Accept: application/json
```

### Query parameters (all optional)

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `search` | string | — | Partial match on the name field, e.g. `search=dhaka` |
| `viewById` | integer | — | Return only the row with this `id` |
| `sortField` | string | `serial` | `id`, `serial`, or the endpoint's name field. Anything else means `serial` |
| `sortDirection` | string | `asc` | `asc` or `desc`. Anything else means `asc` |
| `page` | integer | `1` | Page number |
| `perPage` | integer | `100` | Rows per page, 1–100. Values above 100 become 100 |

### What you get back

- Only **active** items of that journal. Disabled items never appear.
- Each item has exactly three fields: `id`, the name field, and `serial` (display order, can be `null`).
- Default order is `serial` ascending, then `id`, which is the order the admin set. Use it as-is for dropdowns.
- An unknown `school_username` gives an empty list (`200`), not an error.

> **Shell tip:** wrap the key in **single quotes** in curl. If the key has `$` or `!`, double quotes will break it.

---

## 1. Article types

`GET /api/{school_username}/web/articletype`

### Request

```bash
curl -X GET 'https://{domain}/api/demo-journal/web/articletype' \
  -H 'X-API-KEY: {api_key}' \
  -H 'Accept: application/json'
```

### Response `200`

```json
{
  "data": [
    { "id": 1, "article_type_name": "Original Article", "serial": 1 },
    { "id": 2, "article_type_name": "Review Article", "serial": 2 },
    { "id": 5, "article_type_name": "Case Report", "serial": 3 }
  ],
  "total": 3,
  "current_page": 1,
  "last_page": 1,
  "per_page": 100
}
```

---

## 2. Supplementary file types

`GET /api/{school_username}/web/supplementaryfile`

### Request

```bash
curl -X GET 'https://{domain}/api/demo-journal/web/supplementaryfile' \
  -H 'X-API-KEY: {api_key}' \
  -H 'Accept: application/json'
```

### Response `200`

```json
{
  "data": [
    { "id": 1, "file_name": "Cover Letter", "serial": 1 },
    { "id": 2, "file_name": "Figure", "serial": 2 },
    { "id": 3, "file_name": "Table", "serial": null }
  ],
  "total": 3,
  "current_page": 1,
  "last_page": 1,
  "per_page": 100
}
```

---

## 3. Author contributions

`GET /api/{school_username}/web/contribution`

### Request (with search)

```bash
curl -X GET 'https://{domain}/api/demo-journal/web/contribution?search=data' \
  -H 'X-API-KEY: {api_key}' \
  -H 'Accept: application/json'
```

### Response `200`

```json
{
  "data": [
    { "id": 3, "contribution_name": "Data Collection", "serial": 1 },
    { "id": 7, "contribution_name": "Data Curation", "serial": 4 }
  ],
  "total": 2,
  "current_page": 1,
  "last_page": 1,
  "per_page": 100
}
```

---

## 4. Universities

`GET /api/{school_username}/web/university`

This list can be long. Use `search` for a type-ahead field, or page through it.

### Request (search + pagination)

```bash
curl -X GET 'https://{domain}/api/demo-journal/web/university?search=university&perPage=2&page=1' \
  -H 'X-API-KEY: {api_key}' \
  -H 'Accept: application/json'
```

### Response `200`

```json
{
  "data": [
    { "id": 10, "university_name": "University of Dhaka", "serial": 1 },
    { "id": 11, "university_name": "Jahangirnagar University", "serial": 2 }
  ],
  "total": 25,
  "current_page": 1,
  "last_page": 13,
  "per_page": 2
}
```

### Request (one item by id)

```bash
curl -X GET 'https://{domain}/api/demo-journal/web/university?viewById=10' \
  -H 'X-API-KEY: {api_key}' \
  -H 'Accept: application/json'
```

```json
{
  "data": [
    { "id": 10, "university_name": "University of Dhaka", "serial": 1 }
  ],
  "total": 1,
  "current_page": 1,
  "last_page": 1,
  "per_page": 100
}
```

`data` is still an array. It is empty if the id does not exist or the item is inactive.

---

## Response fields

| Field | Type | Description |
|-------|------|-------------|
| `data` | array | Items on this page |
| `data[].id` | integer | Item id. Send this to the backend when the user picks an option |
| `data[].<name field>` | string | Label to show in the dropdown |
| `data[].serial` | integer \| null | Display order set by the admin |
| `total` | integer | Total matching items across all pages |
| `current_page` | integer | Current page |
| `last_page` | integer | Last page number (`1` when the list is empty) |
| `per_page` | integer | Page size used |

---

## Errors

### `401` — missing or wrong API key

```bash
curl -X GET 'https://{domain}/api/demo-journal/web/articletype' \
  -H 'Accept: application/json'
```

```json
{
  "message": "Unauthorized. Invalid API key."
}
```

### Empty result — `200`

Returned for an unknown `school_username`, a `search` with no match, or a `page` past the end:

```json
{
  "data": [],
  "total": 0,
  "current_page": 1,
  "last_page": 1,
  "per_page": 100
}
```

---

## JavaScript example

```js
const API_BASE = 'https://{domain}/api';
const API_KEY = import.meta.env.VITE_API_KEY; // keep the key in env config

async function getSettingList(schoolUsername, type, params = {}) {
  // type: 'articletype' | 'supplementaryfile' | 'contribution' | 'university'
  const query = new URLSearchParams(params).toString();
  const res = await fetch(
    `${API_BASE}/${schoolUsername}/web/${type}${query ? `?${query}` : ''}`,
    { headers: { 'X-API-KEY': API_KEY, Accept: 'application/json' } }
  );
  if (!res.ok) throw new Error((await res.json()).message || `HTTP ${res.status}`);
  return res.json();
}

// Dropdown options
const { data } = await getSettingList('demo-journal', 'articletype');
const options = data.map((t) => ({ value: t.id, label: t.article_type_name }));

// University type-ahead
const unis = await getSettingList('demo-journal', 'university', { search: 'dhaka', perPage: 20 });
```

### TypeScript types

```ts
interface SettingListResponse<T> {
  data: T[];
  total: number;
  current_page: number;
  last_page: number;
  per_page: number;
}

interface ArticleType       { id: number; article_type_name: string; serial: number | null }
interface SupplementaryFile { id: number; file_name: string;         serial: number | null }
interface Contribution      { id: number; contribution_name: string; serial: number | null }
interface University        { id: number; university_name: string;   serial: number | null }
```
