# AI Builds My Website

> **Live Application:** [https://ai-builds-my-website-js44.onrender.com](https://ai-builds-my-website-js44.onrender.com)

A full-stack, fact-verified SaaS website builder powered by **Laravel 13**, **MySQL**, **Google Gemini API**, and **PDF/Web Extraction**—built so any business owner can turn raw documents, links, and photos into a clean, editable, published website without coding or fabricated facts.

---

## Key Features

- **Multi-Step Business Onboarding**: Collects required basics (`name`, `city`), optional links (Instagram, Facebook, Website, Google Business Profile), and multiple private uploads (PDFs, price lists, catalogues, photos, logo) with SHA-256 duplicate detection and size/MIME validation.
- **8-Stage Backend Research & Extraction Pipeline**:
  1. Records owner input
  2. Parses uploaded PDFs/CSVs/TXTs via `smalot/pdfparser` (handling empty and corrupted PDFs cleanly)
  3. Extracts service/product pricing tables & contact info
  4. Fetches & parses accessible existing websites (with SSRF protection)
  5. Checks Instagram/Facebook honestly (flags login walls/blocks without fabricating content)
  6. Runs optional external Web Search (Serper/SerpAPI) when `WEB_SEARCH_API_KEY` is configured
  7. Detects missing fields (address, phone, hours, description, photos)
  8. Flags conflicting phone numbers, addresses, hours, and ambiguous multi-business matches
- **Golden Rule — Never Invent Facts**:
  - Dedicated Verification & Clarification screen (`Conflicting`, `Needs Confirmation`, `Missing`, `Verified`)
  - Post-generation `FactVerificationService` strips unverified phones, emails, prices, XSS, and all AI-branding phrases (`"AI Generated"`, `"Powered by AI"`, etc.) before saving or publishing
- **Visual Website Editor & Section Regeneration**:
  - Live preview iframe, section enable/disable, item repeaters, gallery photo manager, theme palette & font customizer
  - Per-section **"Regenerate This Section"** with side-by-side Accept/Reject draft review
  - Version history snapshots with one-click Restore
- **Responsive Preview & Public Publishing**:
  - Desktop / Tablet / Mobile viewport preview using the exact shared renderer
  - Publish / Unpublish / Republish workflow generating unique `/sites/{slug}` public URLs accessible without login

---

## Technology Stack

- **Backend**: PHP 8.6, Laravel 13, Eloquent ORM, Policy Authorization, Rate Limiting
- **Database**: MySQL (compatible migrations with `utf8mb4` index sizing; SQLite fallback supported for isolated local testing)
- **Frontend**: Blade Templates, Tailwind CSS v4 (Studio UI), Bootstrap 5 (isolated public site renderer), Vite 8, Vanilla ES Modules
- **AI Integration**: Google Gemini REST API (`generateContent` with structured JSON output)
- **Document Processing**: `smalot/pdfparser`

---

## Prerequisites

- PHP `>= 8.3` (tested on PHP `8.6.0`)
- Composer `>= 2.x`
- Node.js `>= 20` & npm
- MySQL `>= 8.0` (verified with Homebrew MySQL `9.6.0`)

---

## Installation & Setup

1. **Clone & install dependencies**
   ```bash
   composer install
   npm install
   npm run build
   ```

2. **Environment configuration**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Configure MySQL in `.env`**
   Create the MySQL database (`ai_builds_my_website`) using your local MySQL credentials:
   ```sql
   CREATE DATABASE ai_builds_my_website CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   Update `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=ai_builds_my_website
   DB_USERNAME=your_database_username
   DB_PASSWORD=your_database_password
   ```
   > **Local Environment Note:** On this workstation, Homebrew MySQL `9.6.0` is running (`root@localhost` requires a password). If you want to test immediately before entering your MySQL password, `.env` can temporarily use `DB_CONNECTION=sqlite` with `database/database.sqlite`, then switch back to `DB_CONNECTION=mysql` and run `php artisan migrate` once your MySQL credentials are set.

4. **Run database migrations**
   ```bash
   php artisan migrate
   ```

5. **Configure Gemini & Web Search APIs in `.env`**
   ```env
   GEMINI_API_KEY=your_gemini_api_key_here
   GEMINI_MODEL=gemini-2.0-flash

   # Optional external business search (Serper.dev or SerpAPI)
   WEB_SEARCH_PROVIDER=serper
   WEB_SEARCH_API_KEY=your_search_api_key_here
   ```

---

## Running the Application

```bash
php artisan serve
```

Visit `http://localhost:8000` in your browser.

> **Important Note on Public URLs:** Published sites at `http://localhost:8000/sites/{slug}` are accessible without login on your local server. For worldwide public internet access, deploy the Laravel application to a production server with a registered domain and HTTPS.

---

## Publishing & 24/7 Cloud Deployment

> **Note:** Streamlit Cloud only hosts Python apps and GitHub Pages only hosts static sites—neither can run PHP, Laravel, and MySQL. To keep this app online 24/7 after pushing to GitHub (even if you turn off your laptop or delete local files), deploy the GitHub repository to a PHP/Docker cloud host:

- **Option A — Railway / Render (via included `Dockerfile`)**:
  1. Push this repository to GitHub (`.env` is gitignored and never pushed).
  2. Create a **MySQL** database service on Railway (or Aiven/PlanetScale/managed MySQL).
  3. Create a Web Service connected to your GitHub repo—the included `Dockerfile` and `docker/entrypoint.sh` automatically build Vite assets, install Composer dependencies, run `php artisan migrate --force`, and serve Laravel on `$PORT`.
  4. Set your environment variables in the host dashboard: `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` (generate via `php artisan key:generate --show`), `APP_URL`, `DB_*`, `GEMINI_API_KEY`, `GEMINI_MODEL=gemini-3.5-flash-lite`, `WEB_SEARCH_API_KEY`, `ADMIN_EMAIL`, `ADMIN_REPORT_TOKEN`, and `ADMIN_NOTIFY_WEBHOOK_URL`.
- **Option B — Laravel Cloud (`cloud.laravel.com`)**:
  Connect the GitHub repository directly, attach a managed MySQL database, set the same environment variables, and deploy.

---

## Testing

Run the automated PHPUnit test suite (covers onboarding, validation, SSRF guards, duplicate uploads, empty/corrupted/valid PDFs, inaccessible social profiles, conflicting phones/addresses, ambiguous business matches, Gemini failure handling, fact-verification scrubbing, section regeneration, version restore, unique slugs, authorization, and public publishing):

```bash
php artisan test
```

Run code formatting checks:

```bash
vendor/bin/pint --format agent
```
