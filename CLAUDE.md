# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Environment

- **Stack**: PHP + MySQL, served via WAMP on Windows
- **URL**: `http://php/ADIIL2/Adiil2/` (WAMP virtual host `php` → `C:\wamp64\www\php\`)
- **Database**: MySQL, DB name `sae`, user `root`, no password (WAMP default)
- **No build step, no package manager, no test runner** — pure PHP served directly by Apache

## Architecture

Custom MVC framework (no third-party framework).

**Request flow:**
```
http://php/ADIIL2/Adiil2/controller/method/params
  → root .htaccess → public/
  → public/.htaccess → public/index.php?url=controller/method/params
  → config/config.php (loads .env, defines constants)
  → core/Router.php (parses url, instantiates controller, calls method)
  → app/controllers/XxxController.php extends Controller
  → app/models/Xxx.php (uses Database)
  → app/views/pages/xxx.php (HTML with PHP, includes layouts manually)
```

**Key constants defined in `config/config.php`** (sourced from `.env`):
- `ROOT`, `APP`, `CORE`, `PUBLIC_PATH`, `VIEWS`
- `APP_URL` — base URL used for redirects in `Controller::redirect()`
- `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`

**Routing convention:** URL segment `foo` maps to `FooController` (file: `app/controllers/FooController.php`), second segment maps to method name, remaining segments are method params. Default controller: `HomeController::index()`.

**Database access:** `Database::select($sql, $types, $args)` returns array of assoc arrays. `Database::query($sql, $types, $args)` returns insert ID. Uses `mysqli` prepared statements with bind types string (`"ssi"` etc.).

**Views:** Views are plain PHP files. Layouts are included manually:
```php
<?php require_once VIEWS . '/layouts/header.php'; ?>
<!-- content -->
<?php require_once VIEWS . '/layouts/footer.php'; ?>
```
Data is passed via `$this->view('pages/foo', $data)` which calls `extract($data)`.

**Session:** Started in `public/index.php`. `$_SESSION['userid']` = logged-in member ID, `$_SESSION['isAdmin']` = true if admin.

## Database Schema Notes

The `EVENEMENT`, `GRADE`, and `ARTICLE` tables have a `deleted BOOLEAN` column (soft-delete). This column was added as a migration at the bottom of `script.sql` — if setting up a fresh database, run the full `script.sql` including the `ALTER TABLE` statements at the end.

## Parts Not Yet Migrated to MVC

- `admin/` — standalone admin panel, not using the MVC structure
- `api/` — standalone API files
- `old_files/` — legacy PHP pages being progressively migrated
