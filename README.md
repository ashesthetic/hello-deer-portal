# Hello Deer Portal

Internal management app for Hello Deer Convenience Store & Gas Station
(Alberta, Canada). Laravel 13, Blade + Tailwind v4 + Alpine.js via Vite,
mobile-first, module-based. See `CLAUDE.md` for conventions and
`docs/adr/` for the reasoning behind the architecture.

- Local: `https://portal.hellodeer.test`
- Production: `https://portal.hellodeer.ca`

## Setup from zero

Assumes [Valet](https://laravel.com/docs/13.x/valet) is already installed
(`composer global require laravel/valet && valet install`), Composer, and
Node LTS.

```bash
git clone <repo> portal && cd portal

composer install
npm install

cp .env.example .env
php artisan key:generate

# Create the local database (MySQL via Valet, root/no password by default)
mysql -u root -e "CREATE DATABASE portal_dev CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

php artisan migrate --seed
php artisan storage:link

npm run build   # or `npm run dev` while actively developing (see below)
```

Then link and secure the site with Valet — see the next section.

### Valet: link, secure, HTTPS

Run these from the project root, in order:

```bash
valet link portal.hellodeer      # serves this dir at http://portal.hellodeer.test
valet secure portal.hellodeer    # issues a trusted local TLS cert, switches to HTTPS
valet restart                    # picks up the new nginx config
```

Verify: `https://portal.hellodeer.test` loads with no certificate warning.
`valet secure` re-run later (e.g. after a Valet upgrade) just re-issues the
cert — safe to repeat.

To reverse: `valet unsecure portal.hellodeer` then `valet unlink portal.hellodeer`.

### Running the dev server

Vite needs to run alongside Valet (Valet serves the PHP app; Vite serves
hot-reloading assets):

```bash
npm run dev
```

`vite.config.js` points `laravel-vite-plugin`'s `detectTls` option at
`portal.hellodeer.test` explicitly (the Valet-issued cert wouldn't
auto-detect otherwise, since the directory name `portal` doesn't match the
Valet host `portal.hellodeer.test`) — so the Vite dev server itself also
runs over HTTPS, avoiding a mixed-content block in the browser.

### Storage / uploaded files

`php artisan storage:link` symlinks `public/storage` → `storage/app/public`.
Since Valet serves `public/` directly, an uploaded file at
`storage/app/public/foo.jpg` resolves at
`https://portal.hellodeer.test/storage/foo.jpg` — same HTTPS host, no
separate asset domain needed.

### PHP `date.timezone`

Set `date.timezone = UTC` in php.ini — both locally (Valet's PHP) and in
production. This matches `config('app.timezone')`, which is hardcoded
`UTC` and must never change (see `.claude/rules/datetime.md`); keeping
PHP's own default timezone in sync means PHP's date/time functions never
disagree with the app about what "now" means.

## Testing on a real phone

The site is only reachable on `127.0.0.1` by default (Valet's own
security default). To reach it from a phone on the same Wi-Fi:

1. **Open the site to the LAN.** Edit
   `~/.config/valet/Nginx/portal.hellodeer.test` and remove the
   `127.0.0.1:` prefix from the `listen 443` and `listen 80` directives
   (there are usually two `listen` lines to edit). Then `valet restart`.
2. **Find your Mac's LAN IP** (System Settings → Wi-Fi → Details, or
   `ipconfig getifaddr en0`).
3. **Point the phone at `portal.hellodeer.test`.** The phone doesn't have
   Valet's DNS resolution, so it needs to be told that hostname means your
   Mac's LAN IP — either add a hosts-file entry on the phone (needs a
   jailbreak/root on most phones, so usually impractical) or, far
   simpler, add a **local DNS override on your router** for
   `portal.hellodeer.test` → your Mac's LAN IP. Most consumer routers
   support this under "Local DNS" / "DNS rebind protection exceptions" /
   similar.
4. **Accept the one certificate warning.** Valet's TLS certificates are
   only trusted in your Mac's own keychain, not the phone's — the phone
   will show a self-signed-certificate warning the first time. Accept it
   (in Safari: Advanced → visit this website anyway) and it won't
   reappear for that host.
5. **Vite dev server on the phone too:** `.env`'s `VITE_HMR_HOST` is
   already set to `portal.hellodeer.test`, so hot reload works from the
   phone the same way once step 3 is in place — no extra config.

This keeps the dev site off the public internet (unlike `valet share`,
which tunnels it out via ngrok/Cloudflare/Expose) at the cost of a bit
more one-time router configuration.

## Common commands

```bash
php artisan module:make Entry                          # scaffold a new module
php artisan module:make-controller Entry DailyData
php artisan module:make-model Entry FuelDelivery        # includes BelongsToStore, SoftDeletes, an Operational audit tier
php artisan module:make-service Entry DailySalesCalculator
php artisan module:make-migration Entry create_shifts_table --create=shifts

php artisan module:list                                 # every module, enabled/priority/description
php artisan module:enable Entry / module:disable Entry
php artisan module:cache                                 # cache the module manifest — run before deploying
php artisan module:clear

php artisan migrate                                      # picks up every enabled module's migrations
php artisan migrate:fresh --seed                          # rebuild + reseed local DB from scratch

php artisan test                                          # app's own tests + every module's tests
composer check                                             # Pint (check mode) + PHPStan + full test suite
vendor/bin/pint                                             # auto-fix formatting
vendor/bin/phpstan analyse                                  # level 5 — see phpstan.neon for raising it
```

## Architecture, in one paragraph

`modules/{Name}/` is a self-contained module — controllers, models,
services, routes, migrations, views, tests, config, translations. A
`module.json` (`enabled`, `priority`, `provider`) is all a module needs;
`Modules\Core\ModuleManager` discovers every `modules/*/module.json` at
boot and registers each enabled module's service provider, in
priority-then-name order — `php artisan module:cache` freezes that
discovery into `bootstrap/cache/modules.php` for production. Nothing about
adding a module edits `bootstrap/providers.php`, `routes/web.php`, or
`composer.json`. Full reasoning in `docs/adr/`.

## Local dev credentials

See `CLAUDE.local.md` (gitignored, not in this file — it has actual
sign-in details for this machine).
