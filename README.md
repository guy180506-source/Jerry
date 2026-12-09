# JERRY — Beyond the Game

A cinematic, responsive gaming portfolio with an editable profile, games, gameplay links, milestones, gallery, contact form, and password-protected studio.

## Run locally

This workspace uses PHP, not Next.js. Install PHP with cURL and fileinfo enabled, then run:

```bat
php -S localhost:8000 router.php
```

Open `http://localhost:8000`. The public site uses `data/db.json` when Supabase is not configured. Admin access stays disabled until `ADMIN_PASSWORD` is set in the server environment or `.env`. The admin ID defaults to `Jerry`; set `ADMIN_ID` to change it.

Copy `.env.example` to `.env`, replace the example values, and never commit `.env`. Use a unique, long administrator password. There is no default password.

## Supabase setup

1. Run [`supabase/migrations/202612040001_initial.sql`](supabase/migrations/202612040001_initial.sql) in the Supabase SQL editor.
2. Set `SUPABASE_URL` and a server-only `SUPABASE_SECRET_KEY` in `.env`.
3. Configure `ADMIN_ID` and `ADMIN_PASSWORD` separately. The password stays server-side; the login requires both the ID and password.
4. Restart PHP. The first request imports the initial public content into `jerry_site_state`; public writes are not granted by the migration's RLS policies.

The current PHP integration stores portfolio content as one JSONB state document and stores contact messages in the existing table. It does **not** use Supabase Auth or the normalized `profiles`, `games`, `gameplay_videos`, and `gallery_images` tables requested in the original product brief. The admin is protected by a PHP session and a server-configured password; deploy only behind HTTPS and a PHP host you control.

## Studio and media

- Visit `/admin/login` to sign in. `/admin` opens the private studio after authentication.
- Admin sign-in persists across browser restarts for up to 400 days, or until you sign out.
- Profile, games, videos, milestones, gallery entries, recent admin actions and site metadata are stored in the configured backend.
- YouTube entries accept YouTube watch, shorts, embed and short-link URLs. The homepage shows up to three Shorts and two regular videos, with a link to the channel for more.
- Game detail pages show up to three matching Shorts and two regular videos, your saved gaming-experience notes, and achievements. Add or edit a game's personal notes and achievements in Studio; enter achievements you have actually earned.
- Gameplay videos from the channel are linked to games when their title or description identifies the game. Manually added videos can be linked to a game in Studio. Homepage milestones count saved play statuses, videos, and entered personal notes without inventing achievements.
- The configured YouTube channel's public RSS feed is checked on page load and every five minutes while the portfolio is open. New uploads and Shorts are imported automatically; admin-deleted channel videos and games are not re-added.
- Images can be referenced by an HTTPS URL or uploaded to `assets/uploads`. Uploads are limited to JPEG, PNG, WebP and GIF, up to 5 MB each. The PHP process must be allowed to write to `assets`.
- Uploaded files use the web host's local filesystem. They are not written to Supabase Storage; use persistent server storage/backups for production.
- Visitor analytics are not configured, so the dashboard does not invent visitor counts. The milestones section shows games played, gameplay videos, recorded achievements, and gaming experience.

## Deployment notes

This is not a Vercel/Next.js app. Deploy it to a PHP-capable host that supports PHP sessions, cURL, SimpleXML, fileinfo, writable image storage, and HTTPS. Apache deployments need `mod_rewrite` and the included `.htaccess` rules enabled. Keep `.env` outside version control, disable directory listing, and back up both the database and uploaded images.

## Included experience

- Cinematic landing page, profile, curated game cards with dedicated detail pages, game-linked YouTube gameplay, per-game achievements and experience notes, editable milestones, gallery filtering/lightbox and validated contact form.
- Responsive mobile navigation, an auto-advancing and swipeable game carousel with slide controls, a compact sticky header, scroll-triggered slide reveals, Material-inspired click ripples, reduced-motion support, keyboard-accessible dialogs, lazy-loaded media and semantic page sections.
- Password-gated admin views for profile, games, gameplay, gallery, achievements, messages and website settings.
