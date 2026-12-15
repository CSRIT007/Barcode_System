# Smile Barcode Inventory System

A PHP barcode/inventory management system: product catalog with Code 39
barcode generation, stock movement audit log, role/permission-based user
accounts, reports, and Excel export — built on top of a set of PHP array
practice scripts.

## Requirements

- **PHP 8.1+** with **GD** and **pdo_mysql** extensions
- **MySQL 8** (Laragon includes this)
- No Composer / no build step

If you don't already have PHP/MySQL, use [Laragon](https://laragon.org/)
(or [XAMPP](https://www.apachefriends.org/)).

The inventory app prefers MySQL when `pdo_mysql` can connect (see below).
If MySQL is unavailable, it still falls back to JSON files under
`inventory/data/`.

## Running on localhost

This project ships with `router.php`, which must be passed to PHP's
built-in server so the standalone practice scripts and the Inventory app
both get themed correctly.

### Windows (PowerShell)

Find your `php.exe` first if it's not already on your `PATH`. If you used
Laragon, it's under `C:\laragon\bin\php\php-<version>\php.exe`.

```powershell
$phpExe  = "C:\laragon\bin\php\php-8.5.8-nts-Win32-vs17-x64\php.exe"  # adjust to your version
$extDir  = "C:\laragon\bin\php\php-8.5.8-nts-Win32-vs17-x64\ext"
$docroot = "D:\2.year2\7. PHP (CS 216)\Barcode_System"                # this project folder

& $phpExe -d "extension_dir=$extDir" -d "extension=php_gd.dll" -S 127.0.0.1:8000 -t "$docroot" "$docroot\router.php"
```

> The `-d extension=php_gd.dll` flags are only needed if your PHP build
> doesn't already have GD enabled by default (check with `php -m | findstr gd`).
> If GD is already enabled, you can drop both `-d` flags.

### macOS / Linux

```bash
php -S 127.0.0.1:8000 -t . router.php
```

(GD is enabled by default in most PHP builds on macOS/Linux — check with
`php -m | grep gd`; install `php-gd` via your package manager if it's missing.)

### Open it

Visit **http://127.0.0.1:8000/** in your browser. From there:

- **Smile Barcode Inventory System** (the full app) → `/inventory/index.php`
- **Barcode Generator** (single barcode, no login) → `/barcode_generator.php`
- **Practice scripts** (the 47 numbered PHP exercises) → linked from the homepage

To stop the server, close the terminal window or process running it.

## MySQL setup (before deploy)

1. Start Laragon → **Start All** (MySQL must be running).
2. Create the database and tables:

```powershell
$mysql = "C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe"   # adjust version
Get-Content "D:\2.year2\7. PHP (CS 216)\Barcode_System\inventory\sql\schema.sql" -Raw | & $mysql -u root
```

3. Edit DB credentials if needed: [`inventory/includes/config.local.php`](inventory/includes/config.local.php)
   (database `smile_barcode`; set `db_pass` in `config.local.php` to match MySQL).
4. Import existing JSON shop data once:

```powershell
$phpExe = "C:\laragon\bin\php\php-8.5.8-nts-Win32-vs17-x64\php.exe"
& $phpExe "D:\2.year2\7. PHP (CS 216)\Barcode_System\inventory\tools\migrate_json_to_mysql.php"
```

5. Confirm PHP has `pdo_mysql` enabled (`php -m` should list it). Laragon’s
   Apache PHP usually already does; for CLI, ensure `php.ini` loads
   `extension=pdo_mysql`.

JSON files under `inventory/data/` are kept as a backup after import.
App backups (Settings → Backup) also write a `.sql` dump when MySQL is active.

## Logging in

The Inventory System requires a login. Use the shop admin account (not the
old classroom default). Change passwords from **Users** (Admin only).

Roles are **Admin** (full access) and **Staff** — Admin can grant Staff extra
rights (Manage Products and/or View Reports & Export).

## Project structure

```
/                       Root: script list (index.php), barcode generator, shared barcode.php endpoint
├── lib/                Shared Code 39 barcode encoder + practice-script theme wrapper
├── router.php          PHP built-in server router (themes the practice scripts)
├── 01_*.PHP … 23_*.PHP 47 standalone PHP array-practice exercises
└── inventory/          The Inventory System app
    ├── includes/       functions.php, db.php, db_repository.php, auth.php, layout
    ├── sql/schema.sql  MySQL schema
    ├── tools/migrate_json_to_mysql.php   One-time JSON → MySQL import
    ├── data/           JSON backup / fallback storage
    ├── index.php       Dashboard
    ├── add.php / edit.php / delete.php   Product CRUD
    ├── sale.php        Sale & Return
    ├── reports.php / report_view.php / export*.php
    ├── stocktake.php   Stock Count & Scan
    └── login.php / logout.php
```

## Notes

- Primary storage is **MySQL** (`smile_barcode`). JSON remains as fallback and
  migration source.
- If you restart the PHP built-in server, pass `router.php` and enable GD /
  `pdo_mysql` as shown above.
