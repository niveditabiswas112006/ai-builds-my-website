# Architectural & Engineering Decisions (`DECISIONS.md`)

## 1. Technologies Selected and Why

- **Laravel 13 (PHP 8.6)**: Provides mature server-side validation, Eloquent ORM, database migrations, Policy-based authorization, rate limiting (`RateLimiter::for('ai-generation')`), and private/public disk storage out of the box.
- **MySQL (`utf8mb4`)**: Primary relational database schema designed with foreign keys, composite indexes, unique constraints (`slug`, `public_slug`, `(business_id, field_key)`), JSON columns for structured section payloads and snapshots, and soft deletes for recoverable business/website records.
- **Tailwind CSS v4 (Studio UI) + Bootstrap 5 (Generated Website Renderer)**: Deliberately separated into two distinct Vite entry points (`resources/css/app.css` and `resources/css/site-renderer.css`) so Bootstrap's reboot/utilities never clash with Tailwind's studio classes, while published business websites benefit from Bootstrap 5's responsive grid and CSS custom property theming.
- **Google Gemini REST API via Laravel HTTP Client**: Direct REST calls (`x-goog-api-key` header, `responseMimeType: application/json`) keep API keys strictly server-side, avoid heavy SDK lock-in, and allow deterministic `Http::fake()` testing for success, HTTP 429/500 failures, and malformed JSON responses.
- **`smalot/pdfparser`**: Pure-PHP PDF parsing works directly inside Composer without requiring system `poppler-utils` (`pdftotext`) installation.

---

## 2. Application Architecture

The backend follows a clean Service-Controller-Policy architecture:

- **Controllers (`app/Http/Controllers/`)**: Thin HTTP orchestration, validation, authorization (`BusinessPolicy`), and redirects/responses.
- **Services (`app/Services/`)**:
  - `SafeUrlValidator`: Blocks `localhost`, loopback, `.local`/`.internal`, and private/reserved RFC1918 IP ranges (SSRF protection).
  - `PdfExtractionService`: Extracts text from PDFs, CSVs, and TXT files while categorizing empty and corrupted PDFs cleanly.
  - `WebResearchService`: Inspects existing websites, checks social URLs honestly (detecting login gates / HTTP 403 / 429), and queries external Web Search APIs when configured.
  - `BusinessResearchPipelineService`: Orchestrates the 8 visible stages, reconciles details, detects conflicts/gaps, and opens `ClarificationRequest` items.
  - `FactVerificationService`: Enforces the Golden Rule across confirmed snapshots and post-AI sanitization.
  - `WebsiteGeneratorService`: Generates conditional website JSON via Gemini and supports single-section draft regeneration.
  - `WebsitePublisherService`: Validates readiness, generates collision-safe unique slugs, snapshots immutable published JSON, and toggles publication state.

---

## 3. Database Design Decisions

- **Traceability First**: `extracted_business_details` links directly to `business_sources` and `uploaded_files` with `verification_status` (`verified`, `user_provided`, `needs_confirmation`, `unavailable`, `conflicting`, `not_found`) and `confidence`.
- **Canonical Verification Ledger (`verification_records`)**: Enforces a unique `(business_id, field_key)` record representing the owner-confirmed truth used for website generation.
- **Immutable Publishing Snapshots (`website_publications`)**: Publishing freezes a validated JSON snapshot in `published_snapshot` so ongoing draft edits in the editor do not leak onto the live site until the owner clicks **Republish Updates**.
- **Private Storage Isolation**: Uploaded PDFs and raw documents are stored on Laravel's `local` disk (`storage/app/private`). Only image assets (`photo`/`logo`) attached to an active published site are served via `business.assets.show`.

---

## 4. AI Integration Decisions

- **Structured JSON Generation, Never Raw Code**: Gemini never outputs raw PHP, Blade, or executable JavaScript. It returns structured JSON constrained to predefined schemas rendered safely through Blade components (`public-site-renderer.blade.php`) with output escaping.
- **No Fake Fallbacks**: If `GEMINI_API_KEY` or `WEB_SEARCH_API_KEY` is missing or an API returns an error, the application surfaces the exact error or `unavailable` source status rather than simulating success.
- **Draft Regeneration (`draft_regeneration`)**: Regenerating a section never overwrites live edited content immediately; it writes to a draft column so the owner can inspect and click **Accept Revision** or **Reject & Keep Current**.

---

## 5. How the "Never Invent Facts" Rule Is Implemented

1. **Conflict & Ambiguity Detection**: Multiple phone numbers, differing addresses/hours, or multiple web search place matches automatically create `ClarificationRequest` records instead of silently picking one.
2. **Honest Restricted-Source Reporting**: When Instagram or Facebook returns a login gate or HTTP 403/429, the source is marked `unavailable` and the owner is prompted to upload screenshots or price lists.
3. **Post-AI Fact Scrubbing (`FactVerificationService::validateAndSanitizeWebsiteData`)**:
   - Overwrites `contact` section fields directly from `confirmed_snapshot`.
   - Strips any price on `services`/`products` that does not match a verified price from confirmed records.
   - Scans generated text for unverified phone numbers or email addresses and redacts them.
   - Strips XSS/HTML tags and removes forbidden AI-branding phrases (`"AI Generated"`, `"Generated by AI"`, `"Powered by AI"`, `"Created by Artificial Intelligence"`).
   - Rejects any gallery/hero image URL not belonging to the owner's uploaded assets.

---

## 6. Implemented Features, What Was Cut, and What's Next

### Implemented (Key Choices)
- Full authentication, multi-business isolation, Business Switcher, and real-time `auth_activity_logs` mobile activity report + optional `ntfy` push notifications
- Multi-step onboarding with live file previews, SHA-256 duplicate detection, SSRF-safe URL checks, and server-side validation
- Real 8-stage research pipeline + `smalot/pdfparser` PDF/CSV/TXT parsing + Serper web search integration
- Full Clarification & Verification center enforcing the *Never Invent Facts* rule
- Gemini structured website generation (`gemini-3.5-flash-lite` with `503` fallback), conditional sections, visual section editor, single-section regeneration (Accept/Reject), theme/font editor, and version restore
- Desktop/Tablet/Mobile preview and public `/sites/{slug}` publishing/unpublishing
- Production `Dockerfile` deployed live at `https://ai-builds-my-website-js44.onrender.com` and local MySQL `9.6.0` (`ai_builds_my_website`) migrated with 17 automated PHPUnit tests (140 assertions)

### What Was Cut (Intentionally Simplified)
- **Synchronous Research Pipeline instead of Queue Workers**: Research runs synchronously inside the request so single-container free-tier hosting (Render Free Tier) requires no separate Redis/Supervisor worker process.
- **Predefined Curated Blade Templates instead of Freeform Drag-and-Drop Canvas**: Gemini outputs structured JSON mapped to sanitized, responsive Bootstrap 5 Blade components rather than arbitrary AI-generated HTML/JS—guaranteeing layout consistency and preventing XSS.
- **No Unofficial Social Media Scraping Bypass**: Instead of headless Chromium/Selenium workarounds for Instagram/Facebook login walls, blocked social URLs are honestly marked `unavailable` and routed to owner upload/confirmation.
- **Email Inbox Verification (`MustVerifyEmail`) Left Optional**: Signup logs users directly into the studio without requiring external SMTP setup during local/demo evaluation.

### Current Limitations
- **Scanned Image-Only PDFs**: Purely image-based PDFs without an embedded text layer return `empty` status unless OCR/Gemini vision is enabled.
- **Render Free Tier Ephemeral Disk**: On Render's `$0/month` Free Tier, local SQLite and uploaded files reset on container rebuilds/redeployments; attaching managed Cloud MySQL + S3/persistent volume resolves this in production.

### What's Next (Future Improvements)
- Queue-backed asynchronous research jobs with Server-Sent Events / live progress streaming for large multi-PDF uploads.
- Gemini Vision OCR pass for photographed paper menus and Instagram screenshots.
- Managed Cloud MySQL + S3 object storage + custom domain CNAME binding and SSL provisioning for published business sites.
