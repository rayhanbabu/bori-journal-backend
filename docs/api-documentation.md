# Bori Journal API — Full Reference

This document lists every API route of the backend, with a curl command, the request fields and the responses.

- [1. Basics](#1-basics)
- [2. Route index](#2-route-index)
- [3. Staff authentication](#3-staff-authentication)
- [4. Author authentication (JWT)](#4-author-authentication-jwt)
- [5. Public website API (API key)](#5-public-website-api-api-key)
- [6. Author registration and author admin](#6-author-registration-and-author-admin)
- [7. Reviewer application](#7-reviewer-application)
- [8. Author submission workflow](#8-author-submission-workflow)
- [9. Reviewer workflow](#9-reviewer-workflow)
- [10. Editor workflow](#10-editor-workflow)
- [11. Journal settings (CRUD)](#11-journal-settings-crud)
- [12. Contact us](#12-contact-us)
- [13. Employee permissions](#13-employee-permissions)
- [14. Employees](#14-employees)
- [15. Website content (journal)](#15-website-content-journal)
- [16. Website content (manager site)](#16-website-content-manager-site)
- [17. Managers](#17-managers)
- [18. Agents and school assignment](#18-agents-and-school-assignment)
- [19. Schools (journals)](#19-schools-journals)

---

## 1. Basics

### Base URL

```
https://{domain}/api
```

All curl examples use these shell variables. Set them once:

```bash
BASE='https://{domain}/api'
SCHOOL='demo-journal'          # the journal's username ({school_username})
TOKEN='{staff_token}'          # from POST /login
AUTHOR_TOKEN='{access_token}'  # from POST /{school_username}/author/login
API_KEY='{api_key}'            # ask the backend team
```

Use **single quotes** around the key and tokens. Values with `$` or `!` break inside double quotes.

### Three kinds of authentication

| Kind | Who | Header | How to get it |
|------|-----|--------|---------------|
| **API key** | Public website (no login) | `X-API-KEY: {api_key}` | Given by the backend team |
| **Staff token** (Sanctum) | Super admin, manager, agent, school (journal admin), employee | `Authorization: Bearer {staff_token}` | `POST /login` → `token` |
| **Author token** (JWT) | Authors and reviewers | `Authorization: Bearer {access_token}` | `POST /{school_username}/author/login` → `data.access_token` |

Every request should also send `Accept: application/json`.

### Staff roles

Staff routes are also checked by role. The **Access** column in each section names who may call the route:

| Role | Meaning |
|------|---------|
| Supperadmin | Super admin. Can do everything |
| Manager | Platform manager. Some areas need a flag on the account (`school_edit_access`, `school_setting_access`, `agent_access`, `invoice_access`, `web_access`) |
| Agent | Sales agent. Works only on schools assigned to them |
| School | The journal's own admin account (`username` = `{school_username}`) |
| Employee | Journal staff. Needs a permission (`Setting`, `WebsiteContent`, `Payroll`, `PermissionManagement`, `ContactUsForm`) |

### Request body

- Send `POST` bodies as **`multipart/form-data`** (curl `-F`) when the route takes a file. Otherwise form data or JSON both work.
- **Updates use `POST`**, not `PUT`/`PATCH`: `POST /.../{name}-update/{id}`.
- Deletes use `DELETE`.
- Booleans (`status`) are sent as `1` or `0`.

### List endpoints (common query parameters)

Most `GET` list routes accept:

| Parameter | Description |
|-----------|-------------|
| `search` | Text search (fields differ by route) |
| `viewById` | Return only the row with this `id` |
| `status` | Filter by status (`1` active, `0` inactive), where the table has one |
| `sortField` | Column to sort by |
| `sortDirection` | `asc` or `desc` |
| `page` | Page number, default `1` |
| `perPage` | Page size. Default is usually `10`, max `100` |

On admin lists, `sortField` must be a real column of the table. An unknown column returns `500`.

### List response (common shape)

```json
{
  "data": [ { "id": 1, "...": "..." } ],
  "total": 25,
  "current_page": 1,
  "last_page": 3,
  "per_page": 10
}
```

### Common error responses

| Status | When | Body |
|--------|------|------|
| `401` | No or bad staff token | `{ "message": "Unauthenticated." }` |
| `401` | Bad API key | `{ "message": "Unauthorized. Invalid API key." }` |
| `401` | Author token problem | `{ "status": "error", "message": "Access token has expired" }` (see [4](#4-author-authentication-jwt)) |
| `403` | Role not allowed | `{ "status": "error", "message": "Forbidden: You are not authorized to perform this action." }` |
| `404` | Row not found | `{ "status": "error", "message": "... not found" }` |
| `422` | Validation failed | see below |
| `500` | Server error | `{ "message": "Failed to ...", "error": "..." }` |

Validation error (`422`):

```json
{
  "message": "Validation failed",
  "errors": {
    "email": ["The email field is required."],
    "password": ["The password field is required."]
  }
}
```

---

## 2. Route index

`{s}` = `{school_username}`. Auth: **Key** = API key, **Staff** = staff token, **Author** = author token.

| Method | URL | Auth | Section |
|--------|-----|------|---------|
| POST | `/login` | — | [3.1](#31-login-email) |
| POST | `/login-v1` | — | [3.2](#32-login-phone-v1) |
| POST | `/{s}/login-v2` | — | [3.3](#33-login-for-one-journal-v2) |
| POST | `/master-login` | — | [3.4](#34-master-login) |
| POST | `/forget-password` | — | [3.5](#35-forgot-password) |
| POST | `/reset-password/{forget_reset_code}` | — | [3.6](#36-reset-password) |
| POST | `/verify-session` | — | [3.7](#37-verify-google-sso-session) |
| POST | `/logout` | Staff | [3.8](#38-logout) |
| GET | `/user` | Staff | [3.9](#39-current-user) |
| GET | `/employee/permission-access` | Staff | [3.10](#310-my-permissions) |
| GET | `/{s}/school-profile` | Staff | [3.11](#311-school-profile) |
| POST | `/{s}/school-counter-update` | Staff | [3.12](#312-update-school-contact-info) |
| POST | `/password-change` | Staff | [3.13](#313-change-password) |
| POST | `/master-password-update` | Staff | [3.14](#314-update-master-password) |
| POST | `/{s}/author/login` | — | [4.1](#41-author-login) |
| POST | `/{s}/author/refresh` | — | [4.2](#42-refresh-token) |
| GET | `/{s}/author/profile` | Author | [4.3](#43-author-profile) |
| POST | `/{s}/author/logout` | Author | [4.4](#44-logout-this-device) |
| POST | `/{s}/author/logout-all` | Author | [4.5](#45-logout-all-devices) |
| GET | `/{s}/web/school-info` | Key | [5.1](#51-journal-info) |
| GET | `/{s}/web/page-category` | Key | [5.2](#52-page-categories) |
| GET | `/{s}/web/page` | Key | [5.3](#53-pages) |
| GET | `/{s}/web/employee` | Key | [5.4](#54-employees-editorial-board) |
| GET | `/{s}/web/employee-designation` | Key | [5.5](#55-designations) |
| GET | `/{s}/web/volume` | Key | [5.6](#56-dropdown-lists) |
| GET | `/{s}/web/issue` | Key | [5.6](#56-dropdown-lists) |
| GET | `/{s}/web/articletype` | Key | [5.6](#56-dropdown-lists) |
| GET | `/{s}/web/supplementaryfile` | Key | [5.6](#56-dropdown-lists) |
| GET | `/{s}/web/contribution` | Key | [5.6](#56-dropdown-lists) |
| GET | `/{s}/web/university` | Key | [5.6](#56-dropdown-lists) |
| GET | `/{s}/web/archive` | Key | [5.7](#57-published-articles-archive) |
| GET | `/manager/web/page-category` | Key | [16.1](#161-public-routes) |
| GET | `/manager/web/page` | Key | [16.1](#161-public-routes) |
| POST | `/{s}/author-register` | Key | [6.1](#61-register-author) |
| GET | `/{s}/author` | Staff | [6.2](#62-list-authors) |
| POST | `/{s}/author-update/{id}` | Staff | [6.3](#63-update-author) |
| DELETE | `/{s}/author-delete/{id}` | Staff | [6.4](#64-delete-author) |
| GET | `/{s}/author/reviewer` | Author | [7.1](#71-my-reviewer-application) |
| POST | `/{s}/author/reviewer-apply` | Author | [7.2](#72-apply-as-reviewer) |
| POST | `/{s}/author/reviewer-update` | Author | [7.3](#73-update-my-application) |
| DELETE | `/{s}/author/reviewer-delete` | Author | [7.4](#74-delete-my-application) |
| GET | `/{s}/reviewer` | Staff | [7.5](#75-list-reviewer-applications-admin) |
| POST | `/{s}/reviewer-verify/{id}` | Staff | [7.6](#76-verify-reviewer-admin) |
| DELETE | `/{s}/reviewer-delete/{id}` | Staff | [7.7](#77-delete-reviewer-application-admin) |
| GET | `/{s}/author/submission-list` | Author | [8.1](#81-my-submissions) |
| GET | `/{s}/author/submission-detail/{id}` | Author | [8.2](#82-submission-detail) |
| POST | `/{s}/author/submission-article-add` | Author | [8.3](#83-start-a-submission-step-1) |
| POST | `/{s}/author/submission-article-add/{id}` | Author | [8.4](#84-change-article-type) |
| POST | `/{s}/author/submission-title/{id}` | Author | [8.5](#85-title-abstract-keywords-step-2) |
| POST | `/{s}/author/submission-author/{id}` | Author | [8.6](#86-add-co-author-step-3) |
| POST | `/{s}/author/submission-file/{id}` | Author | [8.7](#87-upload-file-step-4) |
| POST | `/{s}/author/submission-status/{id}` | Author | [8.8](#88-final-submit-step-5) |
| GET | `/{s}/author/submission-file-download/{id}` | Author | [8.9](#89-download-own-file) |
| POST | `/{s}/author/author-response` | Author | [8.10](#810-respond-to-a-review-comment) |
| POST | `/{s}/author/final-submit/{id}` | Author | [8.11](#811-submit-all-responses) |
| GET | `/{s}/reviewer/submission-list` | Author (reviewer) | [9.1](#91-my-review-assignments) |
| GET | `/{s}/reviewer/submission-detail/{id}` | Author (reviewer) | [9.2](#92-assignment-detail) |
| POST | `/{s}/reviewer/review_start` | Author (reviewer) | [9.3](#93-start-review) |
| POST | `/{s}/reviewer/reviewer-comment` | Author (reviewer) | [9.4](#94-comment-on-a-question) |
| POST | `/{s}/reviewer/final-submit/{id}` | Author (reviewer) | [9.5](#95-submit-review) |
| GET | `/{s}/editor/submission-list` | Staff | [10.1](#101-all-submissions) |
| GET | `/{s}/editor/submission-detail/{id}` | Staff | [10.2](#102-submission-detail) |
| GET | `/{s}/editor/reviewer-list` | Staff | [10.3](#103-reviewer-list) |
| POST | `/{s}/editor/reviewer-assign` | Staff | [10.4](#104-assign-reviewer) |
| POST | `/{s}/editor/reviewer-remove` | Staff | [10.4](#104-assign-reviewer) |
| POST | `/{s}/editor/reviewer-comment` | Staff | [10.5](#105-edit-reviewer-comment) |
| POST | `/{s}/editor/final-submit1/{id}` | Staff | [10.6](#106-forward-review-to-author) |
| POST | `/{s}/editor/author-response` | Staff | [10.7](#107-edit-author-response) |
| POST | `/{s}/editor/final-submit2/{id}` | Staff | [10.8](#108-final-decision) |
| POST | `/{s}/editor/submission-status/{id}` | Staff | [10.10](#1010-accept-or-reject-submission) |
| GET | `/{s}/editor/submission-file-download/{id}` | Staff | [10.9](#109-download-file) |
| GET | `/{s}/submission-file-download/{id}` | Staff | [10.9](#109-download-file) |
| GET / POST / DELETE | `/{s}/{module}`, `-add`, `-update/{id}`, `-delete/{id}` | Staff | [11](#11-journal-settings-crud) |
| POST | `/{s}/contactus-add` | — | [12.1](#121-send-contact-form-public) |
| GET | `/{s}/contactus` | Staff | [12.2](#122-list-update-delete) |
| POST | `/{s}/contactus-update/{id}` | Staff | [12.2](#122-list-update-delete) |
| DELETE | `/{s}/contactus-delete/{id}` | Staff | [12.2](#122-list-update-delete) |
| GET | `/{s}/permission_role` | Staff | [13.1](#131-permission-roles) |
| GET | `/{s}/permission` | Staff | [13.2](#132-list-permissions) |
| POST | `/{s}/permission-add` | Staff | [13.3](#133-add-update-delete) |
| POST | `/{s}/permission-update/{id}` | Staff | [13.3](#133-add-update-delete) |
| DELETE | `/{s}/permission-delete/{id}` | Staff | [13.3](#133-add-update-delete) |
| GET | `/{s}/employee` | Staff | [14.1](#141-list-employees) |
| POST | `/{s}/employee-add` | Staff | [14.2](#142-add-employee) |
| POST | `/{s}/employee-update/{id}` | Staff | [14.3](#143-update-employee) |
| DELETE | `/{s}/employee-delete/{id}` | Staff | [14.4](#144-delete-employee) |
| POST | `/{s}/employee-profile-update` | Staff | [14.5](#145-update-own-profile) |
| GET | `/{s}/pagecategory` | Staff | [15.1](#151-page-categories) |
| POST | `/{s}/pagecategory-add` | Staff | [15.1](#151-page-categories) |
| POST | `/{s}/pagecategory-update/{id}` | Staff | [15.1](#151-page-categories) |
| DELETE | `/{s}/pagecategory-delete/{id}` | Staff | [15.1](#151-page-categories) |
| GET | `/{s}/page` | Staff | [15.2](#152-pages) |
| POST | `/{s}/page-add` | Staff | [15.2](#152-pages) |
| POST | `/{s}/page-update/{id}` | Staff | [15.2](#152-pages) |
| DELETE | `/{s}/page-delete/{id}` | Staff | [15.2](#152-pages) |
| GET / POST / DELETE | `/pagecategory`, `/page` (+ add/update/delete) | Staff | [16.2](#162-admin-routes) |
| GET | `/manager` | Staff | [17](#17-managers) |
| POST | `/manager_add` | Staff | [17](#17-managers) |
| GET | `/manager_view/{id}` | Staff | [17](#17-managers) |
| POST | `/manager_update/{id}` | Staff | [17](#17-managers) |
| DELETE | `/manager_delete/{id}` | Staff | [17](#17-managers) |
| POST | `/manager_status` | Staff | [17](#17-managers) |
| GET | `/agent` | Staff | [18.1](#181-agents) |
| POST | `/add_agent` | Staff | [18.1](#181-agents) |
| GET | `/agent_view/{id}` | Staff | [18.1](#181-agents) |
| POST | `/agent_update/{id}` | Staff | [18.1](#181-agents) |
| DELETE | `/agent_delete/{id}` | Staff | [18.1](#181-agents) |
| POST | `/agent_status` | Staff | [18.1](#181-agents) |
| GET | `/schoolassign` | Staff | [18.2](#182-school-assignment) |
| POST | `/schoolassign-add` | Staff | [18.2](#182-school-assignment) |
| POST | `/schoolassign-update/{id}` | Staff | [18.2](#182-school-assignment) |
| DELETE | `/schoolassign-delete/{id}` | Staff | [18.2](#182-school-assignment) |
| GET | `/schooladmin` | Staff | [19.1](#191-list-schools) |
| POST | `/schooladmin-add` | Staff | [19.2](#192-add-school) |
| POST | `/schooladmin-update/{id}` | Staff | [19.3](#193-update-school) |
| DELETE | `/schooladmin-delete/{id}` | Staff | [19.4](#194-delete-and-status) |
| POST | `/schooladmin-status` | Staff | [19.4](#194-delete-and-status) |
| GET | `/invoice-information` | Staff | [19.5](#195-invoice-and-commission) |
| GET | `/commission-information` | Staff | [19.5](#195-invoice-and-commission) |

---

## 3. Staff authentication

### 3.1 Login (email)

`POST /login` — no auth

| Field | Type | Rules |
|-------|------|-------|
| `email` | string | required, email |
| `password` | string | required |

```bash
curl -X POST "$BASE/login" \
  -H 'Accept: application/json' \
  -F 'email=admin@example.com' \
  -F 'password=secret123'
```

**200**

```json
{
  "message": "Login successful",
  "token": "12|aBcDeFgHiJkLmNoPqRsTuVwXyZ",
  "data": {
    "id": 5,
    "name": "Demo Journal",
    "email": "admin@example.com",
    "phone": "01700000000",
    "username": "demo-journal",
    "profile_picture": null,
    "status": 1,
    "user_role": { "id": 5, "user_id": 5, "role_type": "School" },
    "agent": null,
    "school": { "id": 2, "school_username": "demo-journal", "english_name": "Demo Journal" },
    "employee": null,
    "permissions": []
  }
}
```

Save `token` and send it as `Authorization: Bearer {token}`. `data.user_role.role_type` tells you which panel to show.

**Errors**

| Status | Body |
|--------|------|
| `422` | `{ "status": "error", "message": "Invalid credentials", "errors": { "email": ["Invalid credentials"] } }` |
| `422` | `{ "status": "error", "message": "Account is inactive. Please contact support." }` |
| `429` | `{ "status": "error", "message": "Too many login attempts. Please try again later." }` |

### 3.2 Login (phone, v1)

`POST /login-v1` — no auth

| Field | Type | Rules |
|-------|------|-------|
| `phone` | string | required |
| `login_type` | string | required: `Student` or `All` |
| `student_id` | string | required when `login_type=Student` |
| `password` | string | required when `login_type=All` |
| `user_type` | string | optional |

```bash
curl -X POST "$BASE/login-v1" \
  -H 'Accept: application/json' \
  -F 'phone=01700000000' \
  -F 'login_type=All' \
  -F 'password=secret123'
```

**200**: same as [3.1](#31-login-email).
**400**: `{ "status": "error", "message": "Phone number or password is incorrect" }`

### 3.3 Login for one journal (v2)

`POST /{school_username}/login-v2` — no auth. Same body as [3.1](#31-login-email), but the user must belong to this journal.

```bash
curl -X POST "$BASE/$SCHOOL/login-v2" \
  -H 'Accept: application/json' \
  -F 'email=editor@example.com' \
  -F 'password=secret123'
```

**200**: same as [3.1](#31-login-email).
**422**: `{ "status": "error", "message": "Invalid credentials for the specified school" }`

### 3.4 Master login

`POST /master-login` — no auth. Log in to an employee account with the master password.

| Field | Type | Rules |
|-------|------|-------|
| `phone` | string | required |
| `password` | string | master password |

```bash
curl -X POST "$BASE/master-login" \
  -H 'Accept: application/json' \
  -F 'phone=01700000000' \
  -F 'password=master123'
```

**200**: same as [3.1](#31-login-email).

| Status | Body |
|--------|------|
| `400` | `{ "status": "error", "message": "Phone number or master password is incorrect" }` |
| `400` | `{ "status": "error", "message": "Master password expired. Please change the master password." }` |
| `400` | `{ "status": "error", "message": "Master login is only allowed for Employee and Student" }` |

### 3.5 Forgot password

`POST /forget-password` — no auth. Emails a reset link.

```bash
curl -X POST "$BASE/forget-password" \
  -H 'Accept: application/json' \
  -F 'email=admin@example.com'
```

**200**

```json
{
  "status": "success",
  "message": "Password reset link sent to your email",
  "domain_name": "https://journal.example.com"
}
```

**400**: `{ "status": "error", "message": "User not found" }`

### 3.6 Reset password

`POST /reset-password/{forget_reset_code}` — no auth. `{forget_reset_code}` comes from the emailed link.

| Field | Rules |
|-------|-------|
| `password` | required, min 6, must match `password_confirmation` |
| `password_confirmation` | required, min 6 |

```bash
curl -X POST "$BASE/reset-password/AbC123xYz" \
  -H 'Accept: application/json' \
  -F 'password=newpass123' \
  -F 'password_confirmation=newpass123'
```

**200**: `{ "status": "success", "message": "Password reset successfully", "forget_reset_code": "..." }`
**400**: `{ "status": "error", "message": "Invalid token" }` or `"Reset token expired"`

### 3.7 Verify Google SSO session

`POST /verify-session` — no auth. Swaps the one-time `sso_token` from the Google login redirect for a normal staff token.

```bash
curl -X POST "$BASE/verify-session" \
  -H 'Accept: application/json' \
  -F 'sso_token={sso_token}'
```

**200**: same as [3.1](#31-login-email).
**401**: `{ "error": "Invalid or expired token" }`

### 3.8 Logout

`POST /logout` — Staff

```bash
curl -X POST "$BASE/logout" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN"
```

**200**: `{ "message": "Logged out successfully" }`

### 3.9 Current user

`GET /user` — Staff

```bash
curl "$BASE/user" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN"
```

**200**: `{ "status": "success", "data": { ...same user object as login... } }`

### 3.10 My permissions

`GET /employee/permission-access` — Staff. The logged-in employee's own permissions.

| Query | Description |
|-------|-------------|
| `permission_role` | optional, e.g. `Setting` |

```bash
curl "$BASE/employee/permission-access?permission_role=Setting" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN"
```

**200**

```json
{
  "data": [
    {
      "id": 3,
      "employee_user_id": 12,
      "permission_role": "Setting",
      "permission_type": "All",
      "employee_user": { "id": 12, "name": "Jane Editor", "email": "jane@example.com", "phone": "01711111111", "username": "jane", "profile_picture": null, "status": 1 }
    }
  ]
}
```

### 3.11 School profile

`GET /{school_username}/school-profile` — Staff

```bash
curl "$BASE/$SCHOOL/school-profile" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN"
```

**200**: `{ "status": "success", "data": { ...school row..., "user": { "id", "name", "email", "phone", "username", "profile_picture", "alternative_phone", "secondary_email" } } }`
**404**: `{ "status": "error", "message": "School not found" }`

### 3.12 Update school contact info

`POST /{school_username}/school-counter-update` — Staff. Access: Supperadmin, Manager (`school_setting_access`), assigned Agent, School, Employee with `Setting` permission.

| Field | Rules |
|-------|-------|
| `full_address` | optional, max 255 |
| `alternative_phone` | optional, max 255 |
| `secondary_email` | optional, email |

```bash
curl -X POST "$BASE/$SCHOOL/school-counter-update" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -F 'full_address=12 Road, Dhaka' \
  -F 'alternative_phone=01800000000' \
  -F 'secondary_email=info@example.com'
```

**200**: `{ "message": "Data updated successfully" }`

### 3.13 Change password

`POST /password-change` — Staff

| Field | Rules |
|-------|-------|
| `old_password` | required, min 6 |
| `password` | required, min 6, confirmed |
| `password_confirmation` | required |

```bash
curl -X POST "$BASE/password-change" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -F 'old_password=secret123' \
  -F 'password=newpass123' \
  -F 'password_confirmation=newpass123'
```

**200**: `{ "status": "success", "message": "Password changed successfully" }`
**400**: `{ "status": "error", "message": "Old password does not match" }`

### 3.14 Update master password

`POST /master-password-update` — Staff, Supperadmin only

| Field | Rules |
|-------|-------|
| `master_password` | required, min 6, confirmed |
| `master_password_confirmation` | required |

```bash
curl -X POST "$BASE/master-password-update" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -F 'master_password=master123' \
  -F 'master_password_confirmation=master123'
```

**200**: `{ "status": "success", "message": "Master password updated successfully" }`

---

## 4. Author authentication (JWT)

Authors (and reviewers, who are authors with reviewer access) use short-lived access tokens plus a refresh token.

| Token | Default lifetime | Use |
|-------|------------------|-----|
| `access_token` | 15 minutes | `Authorization: Bearer {access_token}` on every author/reviewer route |
| `refresh_token` | 14 days | Send to `/author/refresh` to get a new pair |

When a route returns `401` with `"Access token has expired"`, call refresh, then retry. Each refresh returns a **new** refresh token. Use the new one next time; the old one stops working.

Author token `401` messages: `Access token is missing`, `Access token has expired`, `Invalid access token`, `Token does not belong to this school`, `Account is inactive or does not exist`, `Access token has been revoked`, `Session has been logged out`.

### 4.1 Author login

`POST /{school_username}/author/login` — no auth. Limit: 10 requests per minute.

| Field | Rules |
|-------|-------|
| `email` | required, email |
| `password` | required |

```bash
curl -X POST "$BASE/$SCHOOL/author/login" \
  -H 'Accept: application/json' \
  -F 'email=author@example.com' \
  -F 'password=secret123'
```

**200**

```json
{
  "message": "Login successful",
  "data": {
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "refresh_token": "f3a9c1...e7",
    "token_type": "Bearer",
    "expires_in": 900,
    "access_token_expires_at": "2026-12-21T10:15:00+06:00",
    "refresh_token_expires_at": "2027-01-04T10:00:00+06:00",
    "author": {
      "id": 7,
      "school_username": "demo-journal",
      "title": "Dr.",
      "name": "John Author",
      "email": "author@example.com",
      "phone": "01722222222",
      "country": "Bangladesh",
      "reviewer_access": "No",
      "status": 1
    }
  }
}
```

| Status | Body |
|--------|------|
| `401` | `{ "status": "error", "message": "Invalid email or password" }` |
| `403` | `{ "status": "error", "message": "Your account is inactive" }` |

### 4.2 Refresh token

`POST /{school_username}/author/refresh` — no auth. Limit: 30 requests per minute.

```bash
curl -X POST "$BASE/$SCHOOL/author/refresh" \
  -H 'Accept: application/json' \
  -F 'refresh_token=f3a9c1...e7'
```

**200**: `{ "message": "Token refreshed successfully", "data": { ...same as login data... } }`

| Status | Message |
|--------|---------|
| `401` | `Invalid refresh token`, `Refresh token has expired`, `Refresh token has been revoked` |
| `403` | `Your account is inactive` |

When refresh fails, send the user to the login page.

### 4.3 Author profile

`GET /{school_username}/author/profile` — Author

```bash
curl "$BASE/$SCHOOL/author/profile" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $AUTHOR_TOKEN"
```

**200**: `{ "status": "success", "data": { ...author object as in login... } }`

### 4.4 Logout (this device)

`POST /{school_username}/author/logout` — Author

```bash
curl -X POST "$BASE/$SCHOOL/author/logout" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $AUTHOR_TOKEN"
```

**200**: `{ "message": "Logged out successfully" }`

### 4.5 Logout (all devices)

`POST /{school_username}/author/logout-all` — Author

```bash
curl -X POST "$BASE/$SCHOOL/author/logout-all" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $AUTHOR_TOKEN"
```

**200**: `{ "message": "Logged out from all devices", "revoked_sessions": 3 }`

---

## 5. Public website API (API key)

All routes here need `X-API-KEY` and no login. A wrong key returns `401 { "message": "Unauthorized. Invalid API key." }`.

### 5.1 Journal info

`GET /{school_username}/web/school-info`

```bash
curl "$BASE/$SCHOOL/web/school-info" \
  -H 'Accept: application/json' \
  -H "X-API-KEY: $API_KEY"
```

**200**

```json
{
  "data": {
    "school_username": "demo-journal",
    "bangla_name": "ডেমো জার্নাল",
    "english_name": "Demo Journal",
    "full_address": "12 Road, Dhaka",
    "short_address": "Dhaka",
    "user_id": 5,
    "eiin": "100200",
    "bangla_address": null,
    "office_time": "9am - 5pm",
    "map_link": null,
    "counter_name1": "Articles", "counter1": "120",
    "counter_name2": null, "counter2": null,
    "counter_name3": null, "counter3": null,
    "counter_name4": null, "counter4": null,
    "user": {
      "id": 5, "name": "Demo Journal", "email": "admin@example.com", "phone": "01700000000",
      "profile_picture": null, "alternative_phone": null, "secondary_email": null
    }
  }
}
```

`data` is `null` for an unknown journal.

### 5.2 Page categories

`GET /{school_username}/web/page-category`

| Query | Description |
|-------|-------------|
| `ShowByCategorygroup` | `1` = root categories only, each with `children` and `pages`. Otherwise every category with its `parent` |
| `viewById`, `personal_status`, `status`, `search` | filters |
| `sortField` (default `id`), `sortDirection`, `page`, `perPage` (default 10) | |

```bash
curl "$BASE/$SCHOOL/web/page-category?ShowByCategorygroup=1&perPage=50" \
  -H 'Accept: application/json' \
  -H "X-API-KEY: $API_KEY"
```

**200**

```json
{
  "data": [
    {
      "id": 1,
      "school_username": "demo-journal",
      "page_category_name": "About",
      "page_category_name_bn": null,
      "parent_id": null,
      "status": 1,
      "serial": 1,
      "image": null,
      "children": [ { "id": 4, "page_category_name": "Editorial Board", "parent_id": 1 } ],
      "pages": [ { "id": 10, "title": "Aims and Scope", "page_category_id": 1 } ]
    }
  ],
  "total": 1, "per_page": 50, "current_page": 1, "last_page": 1
}
```

### 5.3 Pages

`GET /{school_username}/web/page`

| Query | Description |
|-------|-------------|
| `page_category_id` | pages of one category |
| `viewById` | one page |
| `search` | title, name, phone |
| `status` | `1` / `0` |
| `sortField` (default `id`), `sortDirection`, `page`, `perPage` (default 30) | |

```bash
curl "$BASE/$SCHOOL/web/page?page_category_id=1&status=1" \
  -H 'Accept: application/json' \
  -H "X-API-KEY: $API_KEY"
```

**200**

```json
{
  "data": [
    {
      "id": 10,
      "page_category_id": 1,
      "title": "Aims and Scope",
      "title_bn": null,
      "date": "2026-01-01",
      "content": "<p>...</p>",
      "image": null,
      "link": null,
      "status": 1,
      "serial": 1,
      "page_category": { "id": 1, "page_category_name": "About" }
    }
  ],
  "total": 1, "per_page": 30, "current_page": 1, "last_page": 1
}
```

### 5.4 Employees (editorial board)

`GET /{school_username}/web/employee`

| Query | Description |
|-------|-------------|
| `designation_id` | one designation |
| `viewById` | one employee |
| `search` | name, title, country, user name/email/phone |
| `status` | user status |
| `sortField`: `id`, `name`, `title`, `designation_id`, `created_at` (default `id`) | |
| `sortDirection`, `page`, `perPage` (default 10, max 100) | |

```bash
curl "$BASE/$SCHOOL/web/employee?designation_id=2" \
  -H 'Accept: application/json' \
  -H "X-API-KEY: $API_KEY"
```

**200**

```json
{
  "data": [
    {
      "id": 4,
      "user_id": 12,
      "school_username": "demo-journal",
      "title": "Prof.",
      "name": "Jane Editor",
      "country": "Bangladesh",
      "designation_id": 2,
      "user": { "id": 12, "name": "Jane Editor", "email": "jane@example.com", "phone": "01711111111", "username": "jane", "profile_picture": null, "status": 1 },
      "designation": { "id": 2, "designation_name": "Editor-in-Chief", "designation_bangla_name": null, "designation_status": 1 }
    }
  ],
  "total": 1, "per_page": 10, "current_page": 1, "last_page": 1
}
```

### 5.5 Designations

`GET /{school_username}/web/employee-designation`

Query: `search`, `status`, `viewById`, `sortField` (default `id`), `sortDirection`, `page`, `perPage` (default 20).

```bash
curl "$BASE/$SCHOOL/web/employee-designation" \
  -H 'Accept: application/json' \
  -H "X-API-KEY: $API_KEY"
```

**200**: list of `{ "id", "designation_name", "designation_bangla_name", "designation_status", ... }` in the [common list shape](#list-response-common-shape).

### 5.6 Dropdown lists

Six read-only lists. Each returns only **active** rows with three fields: `id`, a name field and `serial`.

| URL | Name field | Default `perPage` |
|-----|-----------|-------------------|
| `/{s}/web/volume` | `volume_name` | 20 |
| `/{s}/web/issue` | `issue_name` | 20 |
| `/{s}/web/articletype` | `article_type_name` | 100 |
| `/{s}/web/supplementaryfile` | `file_name` | 100 |
| `/{s}/web/contribution` | `contribution_name` | 100 |
| `/{s}/web/university` | `university_name` | 100 |

Query: `search` (on the name field), `viewById`, `sortField` (`id`, `serial` or the name field; default `serial`), `sortDirection`, `page`, `perPage` (max 100).

```bash
curl "$BASE/$SCHOOL/web/articletype" \
  -H 'Accept: application/json' \
  -H "X-API-KEY: $API_KEY"
```

**200**

```json
{
  "data": [
    { "id": 1, "article_type_name": "Original Article", "serial": 1 },
    { "id": 2, "article_type_name": "Review Article", "serial": 2 }
  ],
  "total": 2, "current_page": 1, "last_page": 1, "per_page": 100
}
```

### 5.7 Published articles (archive)

`GET /{school_username}/web/archive` — only `publish_status = Published`.

| Query | Description |
|-------|-------------|
| `search` | title, keywords, author name |
| `volume_id`, `issue_id`, `viewById` | filters |
| `sortField`: `id`, `title`, `page_number`, `publish_date` | default: newest `publish_date` first |
| `sortDirection`, `page`, `perPage` (default 10, max 100) | |

```bash
curl "$BASE/$SCHOOL/web/archive?volume_id=1&issue_id=2" \
  -H 'Accept: application/json' \
  -H "X-API-KEY: $API_KEY"
```

**200**

```json
{
  "data": [
    {
      "id": 3,
      "school_username": "demo-journal",
      "volume_id": 1,
      "issue_id": 2,
      "submission_id": 15,
      "title": "A Study of Something",
      "abstract": "...",
      "keywords": "science; technology",
      "submission_file": "archive_17345678901234.pdf",
      "page_number": "1-12",
      "publish_date": "2026-11-01",
      "submission_file_url": "https://{domain}/uploads/archives/demo-journal/archive_17345678901234.pdf",
      "volume": { "id": 1, "volume_name": "Volume 1" },
      "issue": { "id": 2, "issue_name": "Issue 2" },
      "archiveauthors": [
        {
          "id": 8, "archive_id": 3, "serial": 1, "name": "John Author", "institution": "University of Dhaka",
          "contribution_id": 3, "contribution": { "id": 3, "contribution_name": "Data Collection" }
        }
      ]
    }
  ],
  "total": 1, "current_page": 1, "last_page": 1, "per_page": 10
}
```

Use `submission_file_url` for the PDF link. Author emails are not sent.

---

## 6. Author registration and author admin

### 6.1 Register author

`POST /{school_username}/author-register` — API key

| Field | Rules |
|-------|-------|
| `title` | optional, max 255 (e.g. `Dr.`) |
| `name` | required, max 255 |
| `email` | required, email, unique in this journal |
| `phone` | optional, max 20, unique in this journal |
| `password` | required, min 6 |
| `country` | optional |

```bash
curl -X POST "$BASE/$SCHOOL/author-register" \
  -H 'Accept: application/json' \
  -H "X-API-KEY: $API_KEY" \
  -F 'title=Dr.' \
  -F 'name=John Author' \
  -F 'email=author@example.com' \
  -F 'phone=01722222222' \
  -F 'password=secret123' \
  -F 'country=Bangladesh'
```

**200**: `{ "message": "Author registered successfully" }`
**422**: `{ "message": "Validation failed", "errors": { "email": ["The email has already been taken."] } }`

### 6.2 List authors

`GET /{school_username}/author` — Staff, Supperadmin

Query: `search`, `country`, `viewById`, `sortField`, `sortDirection`, `page`, `perPage` (default 10).

```bash
curl "$BASE/$SCHOOL/author?search=john" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN"
```

**200**: [common list](#list-response-common-shape) of author objects (as in [4.1](#41-author-login)).

### 6.3 Update author

`POST /{school_username}/author-update/{id}` — Staff, Supperadmin

| Field | Rules |
|-------|-------|
| `name` | required |
| `email` | required, unique |
| `title`, `phone`, `country` | optional |
| `password` | optional, min 6 (leave empty to keep) |
| `reviewer_access` | optional: `Yes` / `No` |

```bash
curl -X POST "$BASE/$SCHOOL/author-update/7" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -F 'name=John Author' \
  -F 'email=author@example.com' \
  -F 'reviewer_access=Yes'
```

**200**: `{ "message": "Data updated successfully" }`

### 6.4 Delete author

`DELETE /{school_username}/author-delete/{id}` — Staff, Supperadmin

```bash
curl -X DELETE "$BASE/$SCHOOL/author-delete/7" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN"
```

**200**: `{ "message": "Data deleted successfully" }`

---

## 7. Reviewer application

An author applies to become a reviewer. An admin verifies the application. An author can review only when the account has `reviewer_access = Yes` **and** the application is verified.

### 7.1 My reviewer application

`GET /{school_username}/author/reviewer` — Author

```bash
curl "$BASE/$SCHOOL/author/reviewer" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $AUTHOR_TOKEN"
```

**200**

```json
{
  "status": "success",
  "data": {
    "id": 2,
    "author_id": 7,
    "articletype_id": 1,
    "verify_status": 0,
    "bikash_number": "01722222222",
    "nagad_number": null,
    "rocket_number": null,
    "bank_name": null,
    "account_name": null,
    "account_no": null,
    "branch_name": null,
    "routing_number": null
  }
}
```

**404**: `{ "status": "error", "message": "You have not applied as a reviewer" }`

### 7.2 Apply as reviewer

`POST /{school_username}/author/reviewer-apply` — Author

| Field | Rules |
|-------|-------|
| `articletype_id` | required, an active article type of this journal |
| `bikash_number`, `nagad_number`, `rocket_number` | optional, max 20 |
| `bank_name`, `account_name`, `branch_name` | optional, max 255 |
| `account_no`, `routing_number` | optional, max 50 |

```bash
curl -X POST "$BASE/$SCHOOL/author/reviewer-apply" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $AUTHOR_TOKEN" \
  -F 'articletype_id=1' \
  -F 'bikash_number=01722222222'
```

**200**: `{ "message": "Reviewer application submitted successfully" }`
**422**: `{ "status": "error", "message": "You have already applied as a reviewer" }`

### 7.3 Update my application

`POST /{school_username}/author/reviewer-update` — Author. Same fields as [7.2](#72-apply-as-reviewer).

```bash
curl -X POST "$BASE/$SCHOOL/author/reviewer-update" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $AUTHOR_TOKEN" \
  -F 'articletype_id=2' \
  -F 'bank_name=City Bank'
```

**200**: `{ "status": "success", "message": "Data updated successfully" }`
**403**: `{ "status": "error", "message": "Your reviewer application is verified and can no longer be edited" }`

### 7.4 Delete my application

`DELETE /{school_username}/author/reviewer-delete` — Author

```bash
curl -X DELETE "$BASE/$SCHOOL/author/reviewer-delete" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $AUTHOR_TOKEN"
```

**200**: `{ "status": "success", "message": "Data deleted successfully" }`
**403**: `{ "status": "error", "message": "Your reviewer application is verified and can no longer be deleted" }`

### 7.5 List reviewer applications (admin)

`GET /{school_username}/reviewer` — Staff, Supperadmin

Query: `search`, `sortField`, `sortDirection`, `page`, `perPage` (default 10).

```bash
curl "$BASE/$SCHOOL/reviewer" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN"
```

**200**: [common list](#list-response-common-shape) of applications.

### 7.6 Verify reviewer (admin)

`POST /{school_username}/reviewer-verify/{id}` — Staff, Supperadmin

| Field | Rules |
|-------|-------|
| `verify_status` | required: `1` verify, `0` remove verification |

```bash
curl -X POST "$BASE/$SCHOOL/reviewer-verify/2" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -F 'verify_status=1'
```

**200**: `{ "message": "Reviewer verified successfully" }` (or `"Reviewer verification removed"`)
**404**: `{ "status": "error", "message": "Reviewer not found" }`

### 7.7 Delete reviewer application (admin)

`DELETE /{school_username}/reviewer-delete/{id}` — Staff, Supperadmin

```bash
curl -X DELETE "$BASE/$SCHOOL/reviewer-delete/2" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN"
```

**200**: `{ "message": "Data deleted successfully" }`
**403**: `{ "status": "error", "message": "Verified reviewer cannot be deleted. Remove verification first." }`

---

## 8. Author submission workflow

### Flow

```
1. submission-article-add      → creates a Draft, returns its id
2. submission-title/{id}       → title, abstract, keywords
3. submission-author/{id}      → add co-authors (repeat)
4. submission-file/{id}        → upload Manuscript (required), Cover, Supplementary
5. submission-status/{id}      → final submit (status becomes Submitted)
   ... editor assigns reviewers, reviewer reviews, editor forwards the review ...
6. author-response             → answer each forwarded comment
7. submission-file/{id}        → upload the revised manuscript (Manuscript1 / Manuscript2)
8. final-submit/{id}           → submit all responses for that review
```

Steps 1–4 work only while the submission is a `Draft`. Errors in this section use `{ "status": "error", "message": "..." }`.

### 8.1 My submissions

`GET /{school_username}/author/submission-list` — Author

Query: `search`, `articletype_id`, `viewById`, `sortField`, `sortDirection`, `page`, `perPage` (default 10).

```bash
curl "$BASE/$SCHOOL/author/submission-list" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $AUTHOR_TOKEN"
```

**200**

```json
{
  "data": [
    {
      "id": 15,
      "articletype_id": 1,
      "volume_id": 1,
      "issue_id": 2,
      "title": "A Study of Something",
      "abstract": "...",
      "keywords": "science; technology",
      "submission_status": "Draft",
      "created_at": "2026-12-01T10:00:00.000000Z",
      "articletype": { "id": 1, "article_type_name": "Original Article" },
      "volume": { "id": 1, "volume_name": "Volume 1" },
      "issue": { "id": 2, "issue_name": "Issue 2" },
      "files_count": 1,
      "files": [
        { "id": 30, "submission_id": 15, "file_category": "Manuscript", "file_name": "ms_1734.docx", "file_title": null, "created_at": "..." }
      ],
      "authors": [
        { "id": 9, "submission_id": 15, "author_id": null, "name": "Co Author", "email": "co@example.com", "institution": "BUET", "contribution_id": 3, "contribution": { "id": 3, "contribution_name": "Data Collection" } }
      ]
    }
  ],
  "total": 1, "current_page": 1, "last_page": 1, "per_page": 10
}
```

### 8.2 Submission detail

`GET /{school_username}/author/submission-detail/{id}` — Author. `{id}` = submission id. Includes the reviews forwarded to the author (reviewer names hidden).

```bash
curl "$BASE/$SCHOOL/author/submission-detail/15" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $AUTHOR_TOKEN"
```

**200**

```json
{
  "data": {
    "id": 15,
    "title": "A Study of Something",
    "submission_status": "Submitted",
    "files": [ "..." ],
    "authors": [ "..." ],
    "reviews": [
      {
        "id": 21,
        "submission_id": 15,
        "review_step": 1,
        "editor_status1": "ForwardToAuthor",
        "editor_status1_at": "2026-12-10 09:00:00",
        "author_status": null,
        "author_status_at": null,
        "editor_status2": null,
        "editor_status2_at": null,
        "questions": [
          { "id": 101, "submissionreviewer_id": 21, "question_id": 4, "review_step": 1, "reviewer_comment": "Please clarify the method.", "author_response": null, "rating": 3, "question": { "id": 4, "question_name": "Is the method clear?" } }
        ]
      }
    ]
  }
}
```

**404**: `{ "status": "error", "message": "Submission not found" }`

### 8.3 Start a submission (step 1)

`POST /{school_username}/author/submission-article-add` — Author

| Field | Rules |
|-------|-------|
| `articletype_id` | required, an active article type of this journal |

```bash
curl -X POST "$BASE/$SCHOOL/author/submission-article-add" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $AUTHOR_TOKEN" \
  -F 'articletype_id=1'
```

**200**

```json
{
  "message": "Submission created successfully",
  "data": { "id": 15, "articletype_id": 1, "volume_id": 1, "issue_id": 2, "submission_status": "Draft" }
}
```

Keep `data.id` for the next steps. Volume and issue are set from the journal's current volume and issue.

### 8.4 Change article type

`POST /{school_username}/author/submission-article-add/{id}` — Author. Same body as [8.3](#83-start-a-submission-step-1).

```bash
curl -X POST "$BASE/$SCHOOL/author/submission-article-add/15" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $AUTHOR_TOKEN" \
  -F 'articletype_id=2'
```

**200**: `{ "message": "Submission updated successfully", "data": { "id": 15, "articletype_id": 2, "submission_status": "Draft" } }`
**403**: `{ "status": "error", "message": "Only a draft submission can be changed" }`

### 8.5 Title, abstract, keywords (step 2)

`POST /{school_username}/author/submission-title/{id}` — Author

| Field | Rules |
|-------|-------|
| `title` | required, max 255 |
| `abstract` | required, at most **300 words** |
| `keywords` | required, 1–**6** keywords separated by `;`, each up to 100 characters |

```bash
curl -X POST "$BASE/$SCHOOL/author/submission-title/15" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $AUTHOR_TOKEN" \
  -F 'title=A Study of Something' \
  -F 'abstract=This paper studies ...' \
  -F 'keywords=science; technology; innovation'
```

**200**

```json
{
  "message": "Submission updated successfully",
  "data": {
    "id": 15,
    "title": "A Study of Something",
    "abstract": "This paper studies ...",
    "keywords": "science; technology; innovation",
    "abstract_word_count": 4,
    "keyword_count": 3,
    "submission_status": "Draft"
  }
}
```

**422** example: `{ "message": "Validation failed", "errors": { "keywords": ["You may enter at most 6 keywords (7 given)."] } }`

### 8.6 Add co-author (step 3)

`POST /{school_username}/author/submission-author/{id}` — Author. Sending the same email again updates that co-author.

| Field | Rules |
|-------|-------|
| `name` | required |
| `email` | required, email |
| `institution` | required |
| `contribution_id` | required, an active contribution of this journal |

```bash
curl -X POST "$BASE/$SCHOOL/author/submission-author/15" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $AUTHOR_TOKEN" \
  -F 'name=Co Author' \
  -F 'email=co@example.com' \
  -F 'institution=BUET' \
  -F 'contribution_id=3'
```

**200**

```json
{
  "message": "Author added successfully",
  "data": {
    "action": "added",
    "author": { "id": 9, "submission_id": 15, "name": "Co Author", "email": "co@example.com", "institution": "BUET", "contribution_id": 3 }
  }
}
```

`action` is `added` or `updated`.

### 8.7 Upload file (step 4)

`POST /{school_username}/author/submission-file/{id}` — Author. `multipart/form-data`. Max 20 MB.

| Field | Rules |
|-------|-------|
| `file_category` | required, one of the categories below |
| `file_name` | required, the file |
| `file_title` | optional, max 255 |

| `file_category` | File types | Notes |
|-----------------|-----------|-------|
| `Manuscript` | docx | Required before final submit. An anonymous copy (`AnyManuscript`) is made automatically |
| `Manuscript1` | docx | Revised manuscript, only after a step-1 review is forwarded to you |
| `Manuscript2` | docx | Revised manuscript, only after a step-2 review is forwarded to you |
| `Cover` | jpg, jpeg, png, pdf | |
| `Supplementary` | pdf, doc, docx, xls, xlsx, csv, txt, jpg, jpeg, png, zip | Several files allowed |
| `AnyManuscript`, `AnyManuscript1`, `AnyManuscript2` | docx | Normally generated by the server |

Every category except `Supplementary` keeps one file: a second upload replaces the first.

```bash
curl -X POST "$BASE/$SCHOOL/author/submission-file/15" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $AUTHOR_TOKEN" \
  -F 'file_category=Manuscript' \
  -F 'file_name=@/path/to/manuscript.docx' \
  -F 'file_title=Main manuscript'
```

**200**

```json
{
  "message": "File uploaded and anonymous manuscript generated successfully",
  "data": {
    "action": "added",
    "file": { "id": 30, "submission_id": 15, "file_category": "Manuscript", "file_title": "Main manuscript" },
    "anonymous_file": { "id": 31, "submission_id": 15, "file_category": "AnyManuscript", "file_title": "Main manuscript" }
  }
}
```

| Status | Body |
|--------|------|
| `403` | `{ "status": "error", "message": "Files can only be added to a draft submission" }` |
| `403` | `{ "status": "error", "message": "Manuscript1 can only be uploaded after a step 1 review is forwarded to you" }` |
| `404` | `{ "status": "error", "message": "Submission not found" }` |

### 8.8 Final submit (step 5)

`POST /{school_username}/author/submission-status/{id}` — Author

| Field | Rules |
|-------|-------|
| `submission_status` | required: `Submitted` |

```bash
curl -X POST "$BASE/$SCHOOL/author/submission-status/15" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $AUTHOR_TOKEN" \
  -F 'submission_status=Submitted'
```

**200**: `{ "message": "Submission submitted successfully", "data": { "id": 15, "submission_status": "Submitted" } }`

**422** (something missing):

```json
{
  "message": "The submission is not complete",
  "status": "error",
  "errors": { "file_category": ["Please upload the Manuscript file."] }
}
```

**403**: `{ "status": "error", "message": "This submission has already been submitted" }`

### 8.9 Download own file

`GET /{school_username}/author/submission-file-download/{id}` — Author. `{id}` = submission file id. Returns the file itself.

Access is allowed in two ways:

- **Submission author**: any file of their own submission.
- **Assigned reviewer**: only the anonymous files (`AnyManuscript`, `AnyManuscript1`, `AnyManuscript2`) of a submission assigned to them. Other files return 404, because they can identify the author.

```bash
curl -L -OJ "$BASE/$SCHOOL/author/submission-file-download/30" \
  -H "Authorization: Bearer $AUTHOR_TOKEN"
```

**200**: the file (binary). In the browser, use `fetch` → `blob()`.
**404**: `{ "status": "error", "message": "File not found" }`

### 8.10 Respond to a review comment

`POST /{school_username}/author/author-response` — Author

| Field | Rules |
|-------|-------|
| `submissionquestion_id` | required, the `questions[].id` from [8.2](#82-submission-detail) |
| `author_response` | required, max 10000 characters |

```bash
curl -X POST "$BASE/$SCHOOL/author/author-response" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $AUTHOR_TOKEN" \
  -F 'submissionquestion_id=101' \
  -F 'author_response=We added a section explaining the method.'
```

**200**: `{ "message": "Response saved successfully", "data": { "id": 101, "author_response": "We added a section ...", "...": "..." } }`
**422**: `{ "status": "error", "message": "Your response to this review is already submitted and cannot be changed" }`

### 8.11 Submit all responses

`POST /{school_username}/author/final-submit/{id}` — Author. `{id}` = review id (`reviews[].id` from [8.2](#82-submission-detail)).

| Field | Rules |
|-------|-------|
| `author_status` | required: `Completed` |

Every question of **all** reviews forwarded to you in the same `review_step` needs a response, and the revised manuscript (`Manuscript1` for step 1, `Manuscript2` for step 2) must be uploaded first. Each review is still submitted with its own call. Unanswered questions are listed in `errors.questions[]` with `review_id`, `submissionquestion_id` and `question_name`.

```bash
curl -X POST "$BASE/$SCHOOL/author/final-submit/21" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $AUTHOR_TOKEN" \
  -F 'author_status=Completed'
```

**200**

```json
{
  "message": "Response submitted successfully",
  "data": {
    "id": 21, "submission_id": 15, "review_step": 1,
    "editor_status1": "ForwardToAuthor", "editor_status1_at": "2026-12-10 09:00:00",
    "author_status": "Completed", "author_status_at": "2026-12-12 14:00:00",
    "editor_status2": null, "editor_status2_at": null
  }
}
```

| Status | Message |
|--------|---------|
| `422` | `Please write a response for all questions (2 of 5 not answered)` |
| `422` | `Please upload the revised manuscript (Manuscript1) before submitting your response` |
| `422` | `Your response to this review is already submitted` |

---

## 9. Reviewer workflow

Uses the author token. The author must have `reviewer_access = Yes` and a verified reviewer application, otherwise every route returns:

```json
{ "status": "error", "message": "Forbidden: You do not have reviewer access." }
```

### 9.1 My review assignments

`GET /{school_username}/reviewer/submission-list` — Author (reviewer)

Query: `review_status` (`Pending`, `Acknowledge`, `Completed`, `Canceled`), `review_step`, `submission_id`, `search`, `sortField`, `sortDirection`, `page`, `perPage` (default 10).

```bash
curl "$BASE/$SCHOOL/reviewer/submission-list" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $AUTHOR_TOKEN"
```

**200**

```json
{
  "data": [
    {
      "id": 21,
      "submission_id": 15,
      "reviewer_author_id": 8,
      "review_step": 1,
      "review_status": "Pending",
      "submission": {
        "id": 15, "articletype_id": 1, "volume_id": 1, "issue_id": 2,
        "title": "A Study of Something", "abstract": "...", "keywords": "science; technology",
        "submission_status": "Review", "created_at": "...",
        "articletype": { "id": 1, "article_type_name": "Original Article" },
        "volume": { "id": 1, "volume_name": "Volume 1" },
        "issue": { "id": 2, "issue_name": "Issue 2" },
        "files": [ { "id": 31, "submission_id": 15, "file_category": "AnyManuscript", "file_title": "Main manuscript", "created_at": "..." } ]
      }
    }
  ],
  "total": 1, "current_page": 1, "last_page": 1, "per_page": 10
}
```

Reviewers see the anonymous manuscript only. No author names.

### 9.2 Assignment detail

`GET /{school_username}/reviewer/submission-detail/{id}` — Author (reviewer). `{id}` = assignment id.

```bash
curl "$BASE/$SCHOOL/reviewer/submission-detail/21" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $AUTHOR_TOKEN"
```

**200**: `{ "data": { ...assignment as above..., "questions": [ { "id": 101, "question_id": 4, "review_step": 1, "reviewer_comment": null, "author_response": null, "rating": null, "question": { "id": 4, "question_name": "Is the method clear?", "rating": 5 } } ] } }`
**404**: `{ "status": "error", "message": "Review assignment not found" }`

### 9.3 Start review

`POST /{school_username}/reviewer/review_start` — Author (reviewer). Accept or decline an assignment.

- `Acknowledge`: starts the review and creates the question list for this step. Safe to call twice.
- `Canceled`: only `review_status` is updated, no questions are created. Allowed until the review is completed, and cannot be undone.

| Field | Rules |
|-------|-------|
| `submissionreviewer_id` | required, the assignment id |
| `review_status` | required: `Acknowledge` or `Canceled` |

```bash
curl -X POST "$BASE/$SCHOOL/reviewer/review_start" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $AUTHOR_TOKEN" \
  -F 'submissionreviewer_id=21' \
  -F 'review_status=Acknowledge'
```

**200** (`Acknowledge`)

```json
{
  "message": "Review started successfully",
  "data": {
    "submissionreviewer_id": 21,
    "submission_id": 15,
    "review_step": 1,
    "review_status": "Acknowledge",
    "added": 5,
    "questions": [ { "id": 101, "question_id": 4, "reviewer_comment": null, "rating": null, "question": { "id": 4, "question_name": "Is the method clear?" } } ]
  }
}
```

`message` is `"Review already started"` and `added` is `0` on a second call.

**200** (`Canceled`): `{ "message": "Review canceled successfully", "data": { "submissionreviewer_id": 21, "submission_id": 15, "review_step": 1, "review_status": "Canceled" } }`

| Status | Message |
|--------|---------|
| `422` | `This review is already completed` |
| `422` | `This review is already canceled` |
| `422` | `No active questions are set for review step 1` |

### 9.4 Comment on a question

`POST /{school_username}/reviewer/reviewer-comment` — Author (reviewer)

| Field | Rules |
|-------|-------|
| `submissionquestion_id` | required, `questions[].id` |
| `reviewer_comment` | required, max 10000 |
| `rating` | optional, 0 up to the question's max rating |

```bash
curl -X POST "$BASE/$SCHOOL/reviewer/reviewer-comment" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $AUTHOR_TOKEN" \
  -F 'submissionquestion_id=101' \
  -F 'reviewer_comment=Please clarify the method.' \
  -F 'rating=3'
```

**200**: `{ "message": "Comment saved successfully", "data": { "id": 101, "reviewer_comment": "Please clarify the method.", "rating": 3, "...": "..." } }`
**422**: `{ "status": "error", "message": "Rating must be between 0 and 5" }`

### 9.5 Submit review

`POST /{school_username}/reviewer/final-submit/{id}` — Author (reviewer). `{id}` = assignment id. Every question needs a comment.

| Field | Rules |
|-------|-------|
| `review_status` | required: `Completed` |

```bash
curl -X POST "$BASE/$SCHOOL/reviewer/final-submit/21" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $AUTHOR_TOKEN" \
  -F 'review_status=Completed'
```

**200**: `{ "message": "Review submitted successfully", "data": { "id": 21, "review_status": "Completed", "...": "..." } }`

| Status | Message |
|--------|---------|
| `422` | `Start the review first` |
| `422` | `Please write a comment for all questions (1 of 5 not answered)` |
| `422` | `This review is already submitted` |

---

## 10. Editor workflow

Staff token. Access: **Supperadmin**, or the **School** account for its own journal.

### Flow

```
reviewer-assign → (reviewer submits) → reviewer-comment (optional edit) → final-submit1 (forward to author)
→ (author responds) → author-response (optional edit) → final-submit2 (Finish or ForwardNextStep)
```

### 10.1 All submissions

`GET /{school_username}/editor/submission-list` — Staff

| Query | Description |
|-------|-------------|
| `submission_status` | `Draft`, `Submitted` or `Review` |
| `articletype_id`, `author_id`, `viewById` | filters |
| `search` | title or author name |
| `sortField`: `id`, `title`, `submission_status`, `created_at`, `updated_at` | |
| `sortDirection`, `page`, `perPage` (default 10) | |

```bash
curl "$BASE/$SCHOOL/editor/submission-list?submission_status=Submitted" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN"
```

**200**: [common list](#list-response-common-shape) of submissions with `files` and `authors` (as in [8.1](#81-my-submissions)).

### 10.2 Submission detail

`GET /{school_username}/editor/submission-detail/{id}` — Staff. With reviewers, their questions and comments.

```bash
curl "$BASE/$SCHOOL/editor/submission-detail/15" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN"
```

**200**

```json
{
  "data": {
    "id": 15,
    "title": "A Study of Something",
    "submission_status": "Submitted",
    "author": { "id": 7, "title": "Dr.", "name": "John Author", "email": "author@example.com", "phone": "01722222222", "country": "Bangladesh" },
    "files": [ "..." ],
    "authors": [ "..." ],
    "reviewers": [
      {
        "id": 21,
        "review_step": 1,
        "review_status": "Completed",
        "editor_status1": null,
        "author_status": null,
        "editor_status2": null,
        "reviewer_author": { "id": 8, "title": "Dr.", "name": "Rita Reviewer", "email": "rita@example.com" },
        "questions": [
          { "id": 101, "question_id": 4, "review_step": 1, "reviewer_comment": "Please clarify the method.", "author_response": null, "rating": 3, "updated_at": "...", "question": { "id": 4, "question_name": "Is the method clear?", "rating": 5, "serial": 1 } }
        ]
      }
    ]
  }
}
```

### 10.3 Reviewer list

`GET /{school_username}/editor/reviewer-list` — Staff. Verified, active reviewers with their workload.

| Query | Description |
|-------|-------------|
| `all` | `1` = include unverified/inactive too |
| `search` | reviewer name / email |
| `sortField`: `id`, `pending_reviews_count`, `total_reviews_count`, `created_at` | default `pending_reviews_count` |
| `sortDirection`, `page`, `perPage` (default 10) | |

```bash
curl "$BASE/$SCHOOL/editor/reviewer-list" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN"
```

**200**: [common list](#list-response-common-shape) of `{ "id", "author_id", "articletype_id", "verify_status", "pending_reviews_count", "total_reviews_count", "author": { ... } }`.

Use `author_id` as `reviewer_author_id` in [10.4](#104-assign-reviewer).

### 10.4 Assign reviewer

`POST /{school_username}/editor/reviewer-assign` — Staff

| Field | Rules |
|-------|-------|
| `submission_id` | required, a submission of this journal (status must be submitted) |
| `reviewer_author_id` | required, an active, verified reviewer; not an author of this submission |
| `review_step` | required, 1–20 |

```bash
curl -X POST "$BASE/$SCHOOL/editor/reviewer-assign" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -F 'submission_id=15' \
  -F 'reviewer_author_id=8' \
  -F 'review_step=1'
```

**200**

```json
{
  "message": "Reviewer assigned successfully",
  "data": {
    "assignment": { "id": 21, "submission_id": 15, "reviewer_author_id": 8, "review_step": 1, "review_status": "Pending" },
    "submission_status": "Review"
  }
}
```

| Status | Message |
|--------|---------|
| `422` | `Reviewers can only be assigned to a submitted submission (current status: Draft)` |
| `422` | `This person is not an active, verified reviewer of this school` |
| `422` | `An author of this submission cannot review it` |
| `422` | `This reviewer is already assigned to this submission in step 1` |

#### Remove reviewer

`POST /{school_username}/editor/reviewer-remove` — Staff. Only while `review_status` is `Pending` or `Canceled`. The assignment is deleted, including any questions and comments, and the reviewer can be assigned again.

| Field | Rules |
|-------|-------|
| `submission_id` | required |
| `reviewer_author_id` | required |
| `review_step` | required |

```bash
curl -X POST "$BASE/$SCHOOL/editor/reviewer-remove" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -F 'submission_id=15' \
  -F 'reviewer_author_id=8' \
  -F 'review_step=1'
```

**200**: `{ "message": "Reviewer removed successfully" }`

| Status | Message |
|--------|---------|
| `404` | `Review assignment not found` |
| `422` | `Only a Pending or Canceled reviewer can be removed (current status: Completed)` |

### 10.5 Edit reviewer comment

`POST /{school_username}/editor/reviewer-comment` — Staff. Allowed until the review is forwarded to the author.

| Field | Rules |
|-------|-------|
| `submissionquestion_id` | required |
| `reviewer_comment` | required, max 10000 |
| `rating` | optional |

```bash
curl -X POST "$BASE/$SCHOOL/editor/reviewer-comment" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -F 'submissionquestion_id=101' \
  -F 'reviewer_comment=Please clarify the sampling method.'
```

**200**: `{ "message": "Comment updated successfully", "data": { ... } }`
**422**: `{ "status": "error", "message": "Comments are already forwarded to the author and cannot be changed" }`

### 10.6 Forward review to author

`POST /{school_username}/editor/final-submit1/{id}` — Staff. `{id}` = assignment id.

Every reviewer of the same submission and `review_step` must have `review_status` = `Completed` (`Canceled` reviewers are ignored). Each review is still forwarded with its own call.

| Field | Rules |
|-------|-------|
| `editor_status1` | required: `ForwardToAuthor` |

```bash
curl -X POST "$BASE/$SCHOOL/editor/final-submit1/21" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -F 'editor_status1=ForwardToAuthor'
```

**200**: `{ "message": "Review forwarded to the author successfully", "data": { "id": 21, "editor_status1": "ForwardToAuthor", "...": "..." } }`

| Status | Message |
|--------|---------|
| `422` | `The reviewer has not submitted this review yet` |
| `422` | `This review is already forwarded to the author` |
| `422` | `All reviewers of this step must complete their review first (1 not completed)` |

### 10.7 Edit author response

`POST /{school_username}/editor/author-response` — Staff. Allowed after forwarding and before the final decision.

| Field | Rules |
|-------|-------|
| `submissionquestion_id` | required |
| `author_response` | required, max 10000 |

```bash
curl -X POST "$BASE/$SCHOOL/editor/author-response" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -F 'submissionquestion_id=101' \
  -F 'author_response=Edited response text.'
```

**200**: `{ "message": "Author response updated successfully", "data": { ... } }`

### 10.8 Final decision

`POST /{school_username}/editor/final-submit2/{id}` — Staff. `{id}` = assignment id. The author must have submitted responses.

| Field | Rules |
|-------|-------|
| `editor_status2` | required: `Finish` or `ForwardNextStep` |

`ForwardNextStep` creates a new assignment for the same reviewer at `review_step + 1` (max step 5).

```bash
curl -X POST "$BASE/$SCHOOL/editor/final-submit2/21" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -F 'editor_status2=ForwardNextStep'
```

**200**

```json
{
  "message": "Review forwarded to step 2 successfully",
  "data": {
    "assignment": { "id": 21, "review_step": 1, "editor_status2": "ForwardNextStep" },
    "next_assignment": { "id": 25, "review_step": 2, "review_status": "Pending" }
  }
}
```

With `Finish`: `message` is `"Review finished successfully"` and `next_assignment` is `null`.

| Status | Message |
|--------|---------|
| `422` | `The author has not submitted the response to this review yet` |
| `422` | `The final decision on this review is already made` |
| `422` | `Maximum review step (5) reached` |

### 10.9 Download file

| URL | Access |
|-----|--------|
| `GET /{school_username}/editor/submission-file-download/{id}` | Supperadmin, School (own journal) |
| `GET /{school_username}/submission-file-download/{id}` | Supperadmin |

`{id}` = submission file id.

```bash
curl -L -OJ "$BASE/$SCHOOL/editor/submission-file-download/30" \
  -H "Authorization: Bearer $TOKEN"
```

**200**: the file. **404**: `{ "status": "error", "message": "File not found" }`

### 10.10 Accept or reject submission

`POST /{school_username}/editor/submission-status/{id}` — Staff. `{id}` = submission id. Only while the submission is `Submitted` or `Review`; the decision cannot be changed afterwards.

| Field | Rules |
|-------|-------|
| `submission_status` | required: `Accepted`, `Rejected` or `Primary_Rejected` |

- `Rejected`, `Primary_Rejected`: only the status is updated.
- `Accepted`: the submission (title, abstract, keywords, volume, issue) and its authors are also copied to the archive as `Unpublished`. Add the file, page number and publish date with `archive-update` ([11.6](#116-archive-published-articles)). If the submission already has an archive, that archive is kept as it is, and the authors are copied only when it has none.

```bash
curl -X POST "$BASE/$SCHOOL/editor/submission-status/15" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -F 'submission_status=Accepted'
```

**200**

```json
{
  "message": "Submission accepted and added to the archive successfully",
  "data": {
    "id": 15,
    "submission_status": "Accepted",
    "archive": { "id": 3, "submission_id": 15, "title": "A Study of Something", "publish_status": "Unpublished", "archiveauthors": [ { "id": 8, "archive_id": 3, "serial": 1, "name": "John Author" } ] }
  }
}
```

`archive` is `null` for a rejection.

| Status | Message |
|--------|---------|
| `404` | `Submission not found` |
| `422` | `Only a Submitted or Review submission can be decided (current status: Draft)` |

---

## 11. Journal settings (CRUD)

Thirteen modules follow one pattern.

| Action | Method | URL |
|--------|--------|-----|
| List | GET | `/{school_username}/{module}` |
| Add | POST | `/{school_username}/{module}-add` |
| Update | POST | `/{school_username}/{module}-update/{id}` |
| Delete | DELETE | `/{school_username}/{module}-delete/{id}` |

**Access**
- **List**: any logged-in staff user.
- **Add / update / delete**: Supperadmin, Manager with `school_setting_access = Yes`, Agent assigned to the journal with `school_setting_access = Yes`, School (own journal), Employee with `Setting` permission (type `All`).

**Responses**

| Action | 200 body |
|--------|----------|
| List | [common list shape](#list-response-common-shape) (all columns, active and inactive) |
| Add | `{ "message": "Data added successfully" }` (archive and archive author also return `"data"`) |
| Update | `{ "message": "Data updated successfully" }` |
| Delete | `{ "message": "Data deleted successfully" }` |

Update or delete of an id that does not exist in this journal returns `500` with `"error": "No query results for model ..."`.

### 11.1 Full example: article type

```bash
# List
curl "$BASE/$SCHOOL/articletype?search=review&status=1&page=1&perPage=10" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN"

# Add
curl -X POST "$BASE/$SCHOOL/articletype-add" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'article_type_name=Review Article' -F 'serial=2' -F 'status=1'

# Update
curl -X POST "$BASE/$SCHOOL/articletype-update/2" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'article_type_name=Review Article' -F 'serial=3' -F 'status=0'

# Delete
curl -X DELETE "$BASE/$SCHOOL/articletype-delete/2" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN"
```

List **200**

```json
{
  "data": [
    {
      "id": 2,
      "school_username": "demo-journal",
      "article_type_name": "Review Article",
      "serial": 2,
      "status": 1,
      "created_by": 5,
      "updated_by": null,
      "created_at": "2026-12-01T10:00:00.000000Z",
      "updated_at": "2026-12-01T10:00:00.000000Z"
    }
  ],
  "total": 1, "current_page": 1, "last_page": 1, "per_page": 10
}
```

Add **422** (duplicate):

```json
{
  "message": "Validation failed",
  "errors": { "article_type_name": ["The article type name has already been taken."] }
}
```

### 11.2 Simple modules (name + serial + status)

Same body for add and update. The name must be unique within the journal. `status` defaults to `1` on add.

| Module (`{module}`) | Name field | Name rules | List search |
|---------------------|-----------|-----------|-------------|
| `articletype` | `article_type_name` | required, max 255 | name, serial |
| `supplementaryfile` | `file_name` | required | name, serial |
| `volume` | `volume_name` | required, max 255 | name, serial |
| `issue` | `issue_name` | required, max 255 | name, serial |
| `university` | `university_name` | required, max 255 | name, serial |
| `department` | `department_name` | required, max 255 | name, serial |
| `contribution` | `contribution_name` | required, max 255 | name, serial |

Other fields: `serial` (optional, integer), `status` (optional, `1`/`0`).

```bash
curl -X POST "$BASE/$SCHOOL/volume-add" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'volume_name=Volume 3' -F 'serial=3'

curl -X POST "$BASE/$SCHOOL/university-add" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'university_name=University of Dhaka' -F 'serial=1'
```

### 11.3 Designation

`/{s}/designation`, `-add`, `-update/{id}`, `-delete/{id}`. List default `perPage` 20, default sort `id`.

| Field | Rules |
|-------|-------|
| `designation_name` | required, unique in journal |
| `designation_bangla_name` | optional |
| `status` | optional |

```bash
curl -X POST "$BASE/$SCHOOL/designation-add" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'designation_name=Editor-in-Chief'
```

### 11.4 Review question

`/{s}/question`, `-add`, `-update/{id}`, `-delete/{id}`. Questions a reviewer answers at each review step.

| Field | Rules |
|-------|-------|
| `question_name` | required |
| `step_number` | required, integer (review step this question belongs to) |
| `rating` | optional, integer: the max rating (empty = no rating) |
| `serial` | optional |
| `status` | optional |

List adds the filter `step_number`.

```bash
curl -X POST "$BASE/$SCHOOL/question-add" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'question_name=Is the method clear?' -F 'step_number=1' -F 'rating=5' -F 'serial=1'
```

### 11.5 Email template

`/{s}/emailtamplate`, `-add`, `-update/{id}`, `-delete/{id}` (the URL is spelled `emailtamplate`).

| Field | Rules |
|-------|-------|
| `category_name` | required, max 255, unique in journal |
| `subject` | required, max 255 |
| `message` | optional (HTML allowed) |
| `status` | optional |

List adds the filter `category_name`.

```bash
curl -X POST "$BASE/$SCHOOL/emailtamplate-add" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'category_name=SubmissionReceived' \
  -F 'subject=We received your submission' \
  -F 'message=<p>Thank you for your submission.</p>'
```

### 11.6 Archive (published articles)

`/{s}/archive`, `-add`, `-update/{id}`, `-delete/{id}`. `multipart/form-data` for the file.

| Field | Rules |
|-------|-------|
| `submission_id` | optional link to a submission of this journal; each submission can be archived once |
| `title` | required, max 255 |
| `abstract`, `keywords` | optional |
| `volume_id`, `issue_id` | optional, of this journal |
| `submission_file` | optional, pdf/doc/docx, max 20 MB |
| `page_number` | optional, max 50 (e.g. `1-12`) |
| `publish_date` | optional, date |
| `publish_status` | optional: `Unpublished` (default) or `Published` |

Every field is saved as sent; nothing is copied from the submission. On update, send all fields: a missing or empty field is cleared (except `submission_file` and `publish_status`, which keep their value). Only `Published` rows appear on the public site.

```bash
curl -X POST "$BASE/$SCHOOL/archive-add" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'submission_id=15' \
  -F 'title=A Study of Something' \
  -F 'page_number=1-12' \
  -F 'publish_date=2026-11-01' \
  -F 'publish_status=Published' \
  -F 'submission_file=@/path/to/article.pdf'
```

**200**: `{ "message": "Data added successfully", "data": { "id": 3, "title": "A Study of Something", "submission_file_url": "https://...", "...": "..." } }`
**404** (update): `{ "status": "error", "message": "Archive not found" }`

### 11.7 Archive author

`/{s}/archiveauthor`, `-add`, `-update/{id}`, `-delete/{id}`. Authors shown on a published article.

| Field | Rules |
|-------|-------|
| `archive_id` | required, an archive (published article) of this journal |
| `name` | required |
| `email` | required, email; unique per archive |
| `institution` | required |
| `serial` | optional, ≥ 1 (next number if empty) |
| `author_id` | optional (matched by email if empty) |
| `contribution_id` | optional |

```bash
curl -X POST "$BASE/$SCHOOL/archiveauthor-add" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'archive_id=3' -F 'name=John Author' \
  -F 'email=author@example.com' -F 'institution=University of Dhaka' -F 'contribution_id=3'
```

**200**: `{ "message": "Data added successfully", "data": { "id": 8, "archive_id": 3, "serial": 1, "...": "..." } }`

---

## 12. Contact us

### 12.1 Send contact form (public)

`POST /{school_username}/contactus-add` — **no auth**

| Field | Rules |
|-------|-------|
| `name` | required, max 255 |
| `email` | optional, email |
| `phone`, `subject`, `message`, `comment` | optional |
| `text1` … `text4` | optional extra fields |

```bash
curl -X POST "$BASE/$SCHOOL/contactus-add" \
  -H 'Accept: application/json' \
  -F 'name=Visitor' \
  -F 'email=visitor@example.com' \
  -F 'subject=Question' \
  -F 'message=How do I submit?'
```

**200**: `{ "message": "Data added successfully" }`

### 12.2 List, update, delete

Staff. Access: Supperadmin, Manager, assigned Agent, School (when the journal's `contactus_access = All`), Employee with `ContactUsForm` permission.

| Action | Method | URL |
|--------|--------|-----|
| List | GET | `/{s}/contactus` (default `perPage` 40; filters `status`, `viewById`, `search`) |
| Update | POST | `/{s}/contactus-update/{id}` (same fields as add, plus `status`) |
| Delete | DELETE | `/{s}/contactus-delete/{id}` |

```bash
curl "$BASE/$SCHOOL/contactus?status=0" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN"

curl -X POST "$BASE/$SCHOOL/contactus-update/4" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'name=Visitor' -F 'status=1' -F 'comment=Replied by email'

curl -X DELETE "$BASE/$SCHOOL/contactus-delete/4" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN"
```

---

## 13. Employee permissions

### 13.1 Permission roles

`GET /{school_username}/permission_role` — Staff. All permission names, for the dropdown.

```bash
curl "$BASE/$SCHOOL/permission_role" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN"
```

**200**: `{ "data": [ { "id": 1, "permission": "Setting" }, { "id": 2, "permission": "WebsiteContent" } ] }`

### 13.2 List permissions

`GET /{school_username}/permission` — Staff

| Query | Description |
|-------|-------------|
| `groupByUser` | `1` = one row per employee with `total_permission` count |
| `search`, `sortField`, `sortDirection`, `page`, `perPage` (default 10) | |

```bash
curl "$BASE/$SCHOOL/permission?groupByUser=1" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN"
```

**200**

```json
{
  "data": [
    {
      "employee_user_id": 12,
      "total_permission": 2,
      "employee_user": { "id": 12, "name": "Jane Editor", "email": "jane@example.com", "phone": "01711111111", "username": "jane", "profile_picture": null }
    }
  ],
  "total": 1, "total_permissions": 2, "per_page": 10, "current_page": 1, "last_page": 1, "from": 1, "to": 1
}
```

Without `groupByUser`, each row is one permission and the response has no `total_permissions`.

### 13.3 Add, update, delete

Access: Supperadmin, Manager, assigned Agent, School, Employee with `PermissionManagement` (type `All`).

| Field | Rules |
|-------|-------|
| `employee_user_id` | required, user id of the employee |
| `permission_role` | required, a value from [13.1](#131-permission-roles) |
| `permission_type` | optional: `All` (full) or `Read` |

```bash
curl -X POST "$BASE/$SCHOOL/permission-add" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'employee_user_id=12' -F 'permission_role=Setting' -F 'permission_type=All'

curl -X POST "$BASE/$SCHOOL/permission-update/3" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'employee_user_id=12' -F 'permission_role=Setting' -F 'permission_type=Read'

curl -X DELETE "$BASE/$SCHOOL/permission-delete/3" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN"
```

**200**: `{ "message": "Data added successfully" }` / `"Data updated successfully"` / `"Permission deleted successfully"`

---

## 14. Employees

Access for list: Supperadmin, Manager, assigned Agent, School, Employee with `Payroll` (`All` or `Read`). Add/update/delete need `Payroll` type `All`.

### 14.1 List employees

`GET /{school_username}/employee` — Staff. Query: `search`, `sortField`, `sortDirection`, `page`, `perPage` (default 10).

```bash
curl "$BASE/$SCHOOL/employee?search=jane" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN"
```

**200**: [common list](#list-response-common-shape) of employees (as in [5.4](#54-employees-editorial-board)).

### 14.2 Add employee

`POST /{school_username}/employee-add` — Staff. `multipart/form-data`.

| Field | Rules |
|-------|-------|
| `name` | required |
| `phone` | required, unique |
| `email` | required, email, unique |
| `password` | required, min 6 |
| `title` | optional |
| `designation_id` | optional, designation id |
| `country` | optional |
| `profile_picture` | optional, jpeg/png/jpg, max 600 KB |

```bash
curl -X POST "$BASE/$SCHOOL/employee-add" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'title=Prof.' -F 'name=Jane Editor' -F 'phone=01711111111' \
  -F 'email=jane@example.com' -F 'password=secret123' -F 'designation_id=2' \
  -F 'profile_picture=@/path/to/photo.jpg'
```

**200**: `{ "message": "Data added successfully" }`

### 14.3 Update employee

`POST /{school_username}/employee-update/{id}` — Staff. Same fields as add, without `password`.

```bash
curl -X POST "$BASE/$SCHOOL/employee-update/4" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'name=Jane Editor' -F 'phone=01711111111' -F 'email=jane@example.com' -F 'designation_id=3'
```

**200**: `{ "message": "Data updated successfully" }`

### 14.4 Delete employee

```bash
curl -X DELETE "$BASE/$SCHOOL/employee-delete/4" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN"
```

**200**: `{ "message": "Employee deleted successfully" }`

### 14.5 Update own profile

`POST /{school_username}/employee-profile-update` — Staff (the logged-in employee)

| Field | Rules |
|-------|-------|
| `name`, `email`, `phone` | required |
| `title`, `country` | optional |
| `profile_picture` | optional image, max 600 KB |

```bash
curl -X POST "$BASE/$SCHOOL/employee-profile-update" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'name=Jane Editor' -F 'email=jane@example.com' -F 'phone=01711111111'
```

**200**: `{ "message": "Profile updated successfully" }`
**403**: `{ "message": "You are not authorized to update employee profile" }`

---

## 15. Website content (journal)

List: any logged-in staff user. Add/update/delete: Supperadmin, Manager, assigned Agent, School, Employee with `WebsiteContent` permission.

### 15.1 Page categories

| Action | Method | URL |
|--------|--------|-----|
| List | GET | `/{s}/pagecategory` (query: `ShowByCategorygroup`, `status`, `search`, `sortField`, `sortDirection`, `page`, `perPage`) |
| Add | POST | `/{s}/pagecategory-add` |
| Update | POST | `/{s}/pagecategory-update/{id}` |
| Delete | DELETE | `/{s}/pagecategory-delete/{id}` |

| Field | Rules |
|-------|-------|
| `page_category_name` | required, unique in journal |
| `page_category_name_bn` | optional |
| `parent_id` | optional, parent category id |
| `image` | optional, jpeg/png/jpg/pdf, max 2 MB |
| `serial` | optional, integer ≤ 255 |
| `date` | optional, date |
| `text` | optional |
| `personal_status` | optional |
| `status` | optional, `1`/`0` |

```bash
curl -X POST "$BASE/$SCHOOL/pagecategory-add" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'page_category_name=Editorial Board' -F 'parent_id=1' -F 'serial=2'

curl -X DELETE "$BASE/$SCHOOL/pagecategory-delete/4" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN"
```

**200**: `{ "message": "Data added successfully" }` / `"Data updated successfully"` / `"Page Category deleted successfully"`

### 15.2 Pages

| Action | Method | URL |
|--------|--------|-----|
| List | GET | `/{s}/page` (query: `status`, `search`, `sortField`, `sortDirection`, `page`, `perPage`) |
| Add | POST | `/{s}/page-add` |
| Update | POST | `/{s}/page-update/{id}` |
| Delete | DELETE | `/{s}/page-delete/{id}` |

| Field | Rules |
|-------|-------|
| `title` | required, max 255 |
| `date` | required, date |
| `page_category_id` | required, category id |
| `title_bn`, `content`, `content_bn` | optional |
| `link` | optional, max 255 |
| `image` | optional, jpeg/png/jpg/pdf, max 2 MB |
| `keywords`, `reference`, `to_cite` | optional |
| `issue`, `section` | optional, max 255 |
| `name`, `name_bn`, `designation`, `designation_bn` | optional (for person pages) |
| `phone` | optional, max 15 |
| `email` | optional |
| `serial` | optional, integer ≤ 255 |
| `status` | optional |

```bash
curl -X POST "$BASE/$SCHOOL/page-add" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'title=Aims and Scope' -F 'date=2026-01-01' -F 'page_category_id=1' \
  -F 'content=<p>The journal publishes ...</p>' \
  -F 'image=@/path/to/banner.jpg'
```

**200**: `{ "message": "Data added successfully" }`. Delete returns `{ "message": "Page Category deleted successfully" }`.

---

## 16. Website content (manager site)

The platform's own website. Content is stored under the fixed journal username `rayhanbabu`.

### 16.1 Public routes

API key. Same query and response as [5.2](#52-page-categories) and [5.3](#53-pages).

```bash
curl "$BASE/manager/web/page-category?ShowByCategorygroup=1" \
  -H 'Accept: application/json' -H "X-API-KEY: $API_KEY"

curl "$BASE/manager/web/page?page_category_id=1" \
  -H 'Accept: application/json' -H "X-API-KEY: $API_KEY"
```

### 16.2 Admin routes

Staff. Access: Supperadmin, Manager with `web_access = Yes`. Same fields as [15.1](#151-page-categories) and [15.2](#152-pages), with no `{school_username}` in the URL.

| Method | URL |
|--------|-----|
| GET | `/pagecategory` |
| POST | `/pagecategory-add` |
| POST | `/pagecategory-update/{id}` |
| DELETE | `/pagecategory-delete/{id}` |
| GET | `/page` |
| POST | `/page-add` |
| POST | `/page-update/{id}` |
| DELETE | `/page-delete/{id}` |

```bash
curl -X POST "$BASE/page-add" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'title=Pricing' -F 'date=2026-01-01' -F 'page_category_id=1'
```

---

## 17. Managers

Staff, **Supperadmin** only.

| Method | URL | Purpose |
|--------|-----|---------|
| GET | `/manager` | List (query: `search`, `status`, `viewById`, `sortField`, `sortDirection`, `page`, `perPage`) |
| POST | `/manager_add` | Add |
| GET | `/manager_view/{id}` | One manager |
| POST | `/manager_update/{id}` | Update |
| DELETE | `/manager_delete/{id}` | Delete |
| POST | `/manager_status` | Activate / deactivate |

**Add fields**

| Field | Rules |
|-------|-------|
| `name` | required |
| `email`, `phone`, `username` | required, unique |
| `password` | required, min 6, letters and digits only |
| `profile_picture` | optional image, max 600 KB |
| `school_edit_access`, `school_setting_access` | optional: `Yes` / `No` |

Update takes the same fields without `username` and `password`.

```bash
curl -X POST "$BASE/manager_add" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'name=Mark Manager' -F 'email=mark@example.com' -F 'phone=01733333333' \
  -F 'username=mark' -F 'password=secret123' -F 'school_edit_access=Yes'

curl -X POST "$BASE/manager_status" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'user_id=20' -F 'status=0'
```

| Action | 200 body |
|--------|----------|
| Add | `{ "message": "Manager added successfully" }` |
| Update | `{ "message": "Role updated successfully" }` |
| Delete | `{ "message": "Manager deleted successfully" }` |
| Status | `{ "message": "User status updated successfully" }` (fields `user_id`, `status`) |
| List | [common list](#list-response-common-shape); each row has `user` with `id, name, email, phone, username, profile_picture, status, school_edit_access, school_setting_access` |

---

## 18. Agents and school assignment

Staff. Access: Supperadmin, Manager with `agent_access = Yes`.

### 18.1 Agents

| Method | URL | Purpose |
|--------|-----|---------|
| GET | `/agent` | List (query: `search`, `status`, `viewById`, `sortField`, `sortDirection`, `page`, `perPage`) |
| POST | `/add_agent` | Add |
| GET | `/agent_view/{id}` | One agent |
| POST | `/agent_update/{id}` | Update |
| DELETE | `/agent_delete/{id}` | Delete |
| POST | `/agent_status` | Activate / deactivate (`id` = agent id, `status`) |

**Add fields**

| Field | Rules |
|-------|-------|
| `name`, `address`, `district`, `upazila` | required |
| `email`, `phone`, `username` | required, unique |
| `password` | required, letters and digits only |
| `member_id` | optional, unique |
| `nid_front_image`, `nid_back_image`, `profile_picture` | optional images, max 600 KB |
| `school_setting_access` | optional: `Yes` / `No` |
| `bkash_number`, `nagad_number`, `rocket_number`, `bank_name`, `account_name`, `account_number`, `branch_name`, `routing_number`, `swift_code` | optional payment details |

```bash
curl -X POST "$BASE/add_agent" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'name=Alex Agent' -F 'email=alex@example.com' -F 'phone=01744444444' \
  -F 'username=alex' -F 'password=secret123' \
  -F 'address=Mirpur' -F 'district=Dhaka' -F 'upazila=Mirpur' \
  -F 'profile_picture=@/path/to/photo.jpg'

curl -X POST "$BASE/agent_status" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'id=3' -F 'status=0'
```

**200**: `"Agent added successfully"`, `"Agent updated successfully"`, `"Agent deleted successfully"`, `"Agent status updated successfully"` (all as `{ "message": "..." }`).

### 18.2 School assignment

Link an agent to the journals they manage.

| Method | URL |
|--------|-----|
| GET | `/schoolassign` (query: `agent_id`, `school_username`, `assign_status`, `user_id`, `search`, `viewById`, `sortField`, `sortDirection`, `page`, `perPage`) |
| POST | `/schoolassign-add` |
| POST | `/schoolassign-update/{id}` |
| DELETE | `/schoolassign-delete/{id}` |

| Field | Rules |
|-------|-------|
| `school_username` | required, an existing username |
| `agent_id` | required, agent id |
| `assign_status` | optional, `1`/`0` |

```bash
curl -X POST "$BASE/schoolassign-add" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'school_username=demo-journal' -F 'agent_id=3' -F 'assign_status=1'
```

**200**: `{ "message": "Data added successfully" }`
**400**: `{ "message": "School assign already exists for this agent" }`
**404** (update/delete): `{ "message": "School assign not found" }`

---

## 19. Schools (journals)

### 19.1 List schools

`GET /schooladmin` — Staff. Access: Supperadmin, Manager, Agent.

Query: `search`, `status`, `viewById`, `sortField`, `sortDirection`, `page`, `perPage`.

```bash
curl "$BASE/schooladmin?search=demo" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN"
```

**200**: [common list](#list-response-common-shape); each row has the school fields plus `user`, `currentVolume { id, volume_name }`, `currentIssue { id, issue_name }`.

### 19.2 Add school

`POST /schooladmin-add` — Staff. Access: Supperadmin, Manager with `school_edit_access = Yes`.

| Field | Rules |
|-------|-------|
| `english_name`, `bangla_name` | required |
| `email`, `phone` | required, unique |
| `eiin` | required, unique. The journal username (`{school_username}`) is built from `english_name` without spaces (first 14 characters) + `eiin` |
| `password` | required, min 6, letters and digits only |
| `full_address`, `short_address`, `bangla_address` | optional |
| `profile_picture` | optional image, max 600 KB |
| `issn` | optional, max 50 |
| `doi` | optional, max 255 |
| `deadline` | optional, date |
| `application_status` | optional: `Open` / `Closed` |
| `expired_date` | optional, date |

```bash
curl -X POST "$BASE/schooladmin-add" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'english_name=Demo Journal' -F 'bangla_name=ডেমো জার্নাল' \
  -F 'email=admin@example.com' -F 'phone=01700000000' -F 'eiin=100200' \
  -F 'password=secret123' -F 'issn=1234-5678' -F 'application_status=Open'
```

**200**: `{ "message": "School added successfully" }`

### 19.3 Update school

`POST /schooladmin-update/{id}` — Staff. Same access as add.

Same fields as add (no `password`), plus `full_address` and `short_address` are **required**, and:

| Field | Rules |
|-------|-------|
| `current_volume_id` | optional, a volume of this journal (used for new submissions) |
| `current_issue_id` | optional, an issue of this journal |

```bash
curl -X POST "$BASE/schooladmin-update/2" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'english_name=Demo Journal' -F 'bangla_name=ডেমো জার্নাল' \
  -F 'email=admin@example.com' -F 'phone=01700000000' -F 'eiin=100200' \
  -F 'full_address=12 Road, Dhaka' -F 'short_address=Dhaka' \
  -F 'current_volume_id=1' -F 'current_issue_id=2'
```

**200**: `{ "message": "school updated successfully" }`

### 19.4 Delete and status

```bash
curl -X DELETE "$BASE/schooladmin-delete/2" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN"

curl -X POST "$BASE/schooladmin-status" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" \
  -F 'user_id=5' -F 'status=0'
```

**200**: delete → `{ "message": "Manager deleted successfully" }` (wording from the server), status → `{ "message": "User status updated successfully" }`

### 19.5 Invoice and commission

`GET /invoice-information`, `GET /commission-information` — Staff. Access: Supperadmin, Agent, Manager with `invoice_access = Yes`. Data comes from the external CMS and is passed through as-is.

| Query | Rules |
|-------|-------|
| `tran_id` | optional |
| `teacher_id`, `client_id` | optional, integer |
| `payment_status` | optional |
| `search` | optional |
| `sortField`, `sortDirection` (`asc`/`desc`) | optional |
| `page`, `perPage` (1–100) | optional |

```bash
curl "$BASE/invoice-information?payment_status=Paid&perPage=20" \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN"
```

**200**: the CMS response body.
**400**: `{ "message": "Agent member_id not found for teacher_id mapping" }`
