# Search Save

A small PHP web app with a modern frontend for semantic web search. Type a query, get rich results back in seconds, and browse past searches stored in Supabase.

Behind the simple UI runs a selfhosted production pipeline:

**Webhook → Trigger.dev → Exa.ai → Supabase**

## What it does

- **New Search** — submit a search term and display results as individual cards (title, URL, highlights, images)
- **History** — load all saved searches from the database for a selected date range
- **Password protection** — optional site-wide login to keep the app and API private

Every live search is handled synchronously by a webhook (`mode=sync`). Trigger.dev orchestrates the workflow: it calls Exa.ai for neural/semantic search and automatically persists the full result payload to Supabase. This app is the read/write frontend on top of that pipeline.

## Architecture

```
Browser (app.html)
    │
    ├─ POST /api.php          → webhook (new search)
    └─ GET  /api.php?from&to  → Supabase REST API (history)
            │
            ▼
    Trigger.dev task "search-save"
            │
            ├─ Exa.ai semantic search
            └─ INSERT into Supabase `search_save` table
```

### Database table: `search_save`

| Column       | Type        | Description                          |
|--------------|-------------|--------------------------------------|
| `id`         | `int8`      | Primary key                          |
| `created`    | `timestamptz` | When the search was saved         |
| `searchterm` | `text`      | The query string                     |
| `result`     | `text`      | JSON string of Exa search results    |

The `result` column stores a JSON object with `results[]`, `searchTime`, `costDollars`, and related metadata.

## Project structure

```
search-save/
├── index.php          # Entry point: login gate + serves app.html
├── app.html           # Main UI (search form, history, result cards)
├── api.php            # JSON API: search proxy + history endpoint
├── auth.php           # Session-based password protection
├── config.php         # Secrets & settings (gitignored)
├── config_example.php # Template for config.php
└── .gitignore
```

## Requirements

- PHP 8+ with `curl` and `session` support
- A running [Trigger.dev](https://trigger.dev) task wired to your webhook
- A Supabase project with the `search_save` table
- Webhook URL and secret for the `search-save` trigger

## Setup

1. **Clone the repository**

   ```bash
   git clone <repo-url>
   cd search-save
   ```

2. **Create your config**

   ```bash
   cp config_example.php config.php
   ```

   Edit `config.php` and set:

   | Key              | Description                                      |
   |------------------|--------------------------------------------------|
   | `supabase_url`   | Supabase project URL                             |
   | `supabase_key`   | Supabase anon/service key                        |
   | `webhook_url`    | Sync webhook endpoint for the search-save task   |
   | `webhook_secret` | Value sent as `X-Webhook-Secret` header        |
   | `site_password`  | Login password (leave empty to disable auth)     |

   Environment variables `SUPABASE_URL`, `SUPABASE_KEY`, and `SITE_PASSWORD` override the hardcoded fallbacks when set.

3. **Run locally**

   ```bash
   php -S localhost:8080
   ```

   Open [http://localhost:8080/index.php](http://localhost:8080/index.php)

   On Apache/nginx, point the document root at this folder and ensure `index.php` is the default index.

## Usage

### New Search tab

1. Enter a search term (e.g. `Latest news on Nvidia`)
2. Click **Search**
3. Results appear as separate cards below the form

### History tab

1. Pick a **From** and **To** date (defaults to the last 7 days)
2. Click **Load searches**
3. Each saved search is shown as a group with its term, timestamp, and result cards

### Logout

Use the **Log out** link in the header (`index.php?logout=1`).

## API

All endpoints require an authenticated session when `site_password` is set.

### `POST /api.php` — run a search

**Request**

```http
POST /api.php
Content-Type: application/json

{
  "searchterm": "Latest news on Nvidia"
}
```

**Response** (proxied from webhook)

```json
{
  "success": true,
  "triggerId": "search-save",
  "runId": "run_…",
  "output": {
    "id": 3,
    "created": "2026-06-23T07:40:07.83452+00:00",
    "searchterm": "…",
    "result": {
      "results": [ … ],
      "searchTime": 904.4,
      "costDollars": { "total": 0.007 }
    }
  }
}
```

### `GET /api.php?from=…&to=…` — search history

**Request**

```http
GET /api.php?from=2026-06-01&to=2026-06-23
```

**Response**

```json
{
  "success": true,
  "from": "2026-06-01",
  "to": "2026-06-23",
  "count": 3,
  "searches": [
    {
      "id": 5,
      "created": "2026-06-23T07:57:41.807245+00:00",
      "searchterm": "FIFA World Cup 2026 latest results",
      "result": { "results": [ … ] }
    }
  ]
}
```

## Security

- **`config.php` is gitignored** — never commit secrets; use `config_example.php` as a reference
- Webhook secret and Supabase key stay server-side in PHP; the browser never sees them
- `site_password` enables a simple session-based login for the UI and API
- Set `site_password` to an empty string to disable password protection entirely

## Login page

When password protection is enabled, unauthenticated visitors see a login form plus a short overview of the underlying pipeline (Webhook, Trigger.dev, Exa.ai, Supabase).

See it running live at [search.andierni.ch](https://search.andierni.ch)