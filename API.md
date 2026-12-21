# Waqtak API — v1

Base URL: `{APP_URL}/api/v1`
Auth: Sanctum bearer token. Send `Authorization: Bearer <token>` and `Accept: application/json`.

All timestamps in responses are UTC ISO-8601 (`starts_at`, `ends_at`, `due_at`).
Every resource also carries the wall clock the user typed (`date`, `start_time`,
`local_start`, …) in their own timezone, so a client never has to do the maths.

## Auth

| Method | Path | Body | Notes |
| --- | --- | --- | --- |
| POST | `/auth/register` | `name, email, password, password_confirmation, timezone?, locale?` | Creates the user, four default categories and a token. `201`. |
| POST | `/auth/login` | `email, password, device_name?` | `{user, token}`. `403` when the account is suspended. |
| POST | `/auth/logout` | — | Revokes the current token. |
| GET | `/me` | — | Current user. |
| PATCH | `/me` | `name?, timezone?, locale?, current_password?, password?` | Password change needs the current one. |

```bash
curl -s -X POST http://127.0.0.1:8000/api/v1/auth/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"mo@waqtak.test","password":"password","device_name":"android"}'
```

## Schedule

| Method | Path | Query | Notes |
| --- | --- | --- | --- |
| GET | `/today` | — | Same shape as `/day` for the user's local today. |
| GET | `/day` | `date=YYYY-MM-DD` | `blocks`, `tasks`, `summary`, `current_block`, `now`. |
| GET | `/week` | `start=YYYY-MM-DD` | Seven `days`, each with its own blocks and tasks. |

Day response (trimmed):

```json
{
  "date": "2026-12-20",
  "timezone": "Africa/Cairo",
  "now": "2026-12-20T12:00:00+00:00",
  "summary": {
    "block_count": 5, "planned_minutes": 315, "open_tasks": 3, "done_tasks": 0,
    "overdue_tasks": 1, "current_block_id": 42, "next_block_id": 43,
    "next_block_at": "2026-12-20T18:00:00+00:00"
  },
  "current_block": {"id": 42, "title": "شغل مركّز على عرض العميل", "start_time": "13:20"},
  "blocks": [
    {
      "id": 42,
      "title": "شغل مركّز على عرض العميل",
      "notes": "الشريحة الأولى: المشكلة، الحل، والأرقام.",
      "date": "2026-12-20",
      "start_time": "13:20",
      "end_time": "15:20",
      "timezone": "Africa/Cairo",
      "starts_at": "2026-12-20T11:20:00+00:00",
      "ends_at": "2026-12-20T13:20:00+00:00",
      "local_start": "2026-12-20T13:20:00+02:00",
      "local_end": "2026-12-20T15:20:00+02:00",
      "duration_minutes": 120,
      "reminder_lead_minutes": 10,
      "recurrence": "none",
      "recurrence_days": null,
      "series_id": null,
      "is_now": true,
      "is_past": false,
      "category": {"id": 1, "name": "عمل", "color": "#5B8CFF", "icon": "briefcase", "sort_order": 0}
    }
  ],
  "tasks": []
}
```

## Blocks

| Method | Path | Body / Query | Notes |
| --- | --- | --- | --- |
| GET | `/blocks` | `date`, or `from`+`to`, or `category_id` | Defaults to today. |
| POST | `/blocks` | `title, date, start_time, end_time, notes?, category_id?, reminder_lead_minutes?, recurrence?, recurrence_days?, timezone?` | Returns `block` and `created_count`. |
| GET | `/blocks/{id}` | — | `404` if it belongs to someone else. |
| PATCH | `/blocks/{id}` | any field + `scope=single|series` | `series` applies to this and every later instance. |
| DELETE | `/blocks/{id}` | `?scope=single|series` | `series` removes the whole series. |

- `start_time` / `end_time` accept `HH:MM` or `HH:MM:SS`. If the end is not after the
  start the block is treated as crossing midnight.
- `recurrence`: `none` | `daily` | `weekly`. `recurrence_days` is ISO weekdays `1..7`
  (Monday = 1) and only used with `weekly`.
- `reminder_lead_minutes`: `-1` = no reminder, `0` = exactly at the item's own time,
  `n > 0` = n minutes before.
- Recurring blocks are materialised 120 days ahead; `php artisan schedule:extend` tops
  them up, so a series never runs out.

## Tasks

| Method | Path | Body / Query | Notes |
| --- | --- | --- | --- |
| GET | `/tasks` | `status=open|done|all`, `date`, `from`, `to`, `overdue=1`, `priority`, `category_id`, `limit` | Default `status=open`. |
| POST | `/tasks` | `title, due_date, due_time?, priority?, category_id?, reminder_lead_minutes?, recurrence?, recurrence_days?` | |
| PATCH | `/tasks/{id}` | any field + `scope` | |
| POST | `/tasks/{id}/complete` | `note?` | Sets `done`, `completed_at`, `completion_note`; cancels the pending reminder. |
| POST | `/tasks/{id}/reopen` | — | Clears the completion. |
| DELETE | `/tasks/{id}` | `?scope=single|series` | |

`priority`: `low` | `normal` | `high` | `urgent`.

## Categories

| Method | Path | Body |
| --- | --- | --- |
| GET | `/categories` | — |
| POST | `/categories` | `name, color?, icon?, sort_order?` |
| PATCH | `/categories/{id}` | same |
| DELETE | `/categories/{id}` | — |

Deleting a category keeps the blocks and tasks (they become uncategorised).

## Devices and reminders

| Method | Path | Body | Notes |
| --- | --- | --- | --- |
| GET | `/devices` | — | Registered push targets. |
| POST | `/devices` | `token, platform?, device_name?` | Idempotent per token. |
| DELETE | `/devices/{id}` | — | |
| GET | `/reminders` | `limit?` | Pending reminders the server will send. |

## Errors

- `401` missing or invalid token
- `403` suspended account, or an admin-only route
- `404` the resource belongs to another user (we never reveal it exists)
- `422` validation: `{"message": "...", "errors": {"field": ["..."]}}`

## Reminder timing

A reminder fires at `start - reminder_lead_minutes` (blocks) or `due - reminder_lead_minutes`
(tasks), computed in UTC and stored on the `reminders` row. `0` fires at the item's own
time; `-1` creates no reminder at all. The dispatcher (`reminders:dispatch`) sends anything
due and cancels reminders more than 60 minutes late instead of firing them.

Example: a block at 21:00 in `Africa/Cairo` with a 10-minute lead stores
`starts_at = 19:00 UTC` and a reminder at `18:50 UTC` — 20:50 on the user's clock.

## Timezones — how to not get this wrong

The server stores every instant in UTC and keeps the wall clock the user entered next
to it. A daily 09:00 block in Cairo is 07:00 UTC in winter and 06:00 UTC in summer, and
stays 09:00 on the phone through the switch. When you build a client:

1. Create items with `date` + `start_time` in the user's zone (the server converts).
2. Render `start_time` / `local_start`, never a UTC value, for anything the user reads.
3. Compare with `starts_at` / `due_at` for "is it now / overdue".
