# GitHub Copilot — Jalen Filament Starter

Follow repository root **AGENTS.md** for language, commit style, security, PHP 8.3+, admin path, CSP, and package vs app boundaries.

Key pointers:

- Change map and gates live under `.cursor/rules/` (synced to other AI IDEs via `scripts/sync-ai-tooling.php`).
- Do not introduce Tailwind CDN / Google Fonts on the front; use `public/css/front.css` (`jf-` classes).
- Admin path is `ADMIN_PATH` from `.env` (default `j7p3w8`), never hardcode `/admin`.
- Demo `.env` is intentionally tracked; never remove it from git tracking; rotate secrets for production.

See `docs/ai-tooling.md` for Cursor / Trae / CodeBuddy / Qoder / DeepSeek Harness layouts.
