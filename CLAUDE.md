# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project overview

Native PHP warehouse/inventory system for PT. Jaya Pratama Groserindo. Main flows: role-based login, master barang and supplier data, purchase orders, goods receipt (`barang_masuk`), goods issue (`barang_keluar`), Director approval workflow, notifications, and reports.

The app is not a framework project. `index.php` is the authenticated front controller/router. It starts session, loads `config/controller.php` before output so form handlers can redirect, checks login, then includes `includes/header.php`, `includes/sidebar.php`, selected `pages/*.php`, and `includes/footer.php`.

## Commands

```bash
# PHP dependencies: PhpSpreadsheet
composer install

# Node dependencies: Tailwind only
npm install

# Run locally from repo root
php -S localhost:8000

# Import database into local MySQL/MariaDB
mysql -u root -p db_jpt_grosir < db_jpt_grosir.sql

# Apply schema migrations when needed
mysql -u root -p db_jpt_grosir < db_migration_satuan.sql
mysql -u root -p db_jpt_grosir < db_migration_harga.sql
mysql -u root -p db_jpt_grosir < db_migration_roles_supplier.sql

# PHP syntax check single file
php -l path/to/file.php

# PHP syntax check common app files
find . -name '*.php' -not -path './vendor/*' -print0 | xargs -0 -n1 php -l
```

No working test, lint, or build scripts are configured. `npm test` is placeholder and exits with error. `npx tailwindcss --help` currently fails because installed `tailwindcss` package exposes no CLI binary in this setup.

## Database and configuration

- Database connection lives in `config/database.php`; defaults are local MySQL/MariaDB database `db_jpt_grosir`, user `root`, password `root`.
- Base schema and seed data live in `db_jpt_grosir.sql`; incremental schema changes live in `db_migration_*.sql`.
- Core tables: `users`, `barang`, `gambar_barang`, `suppliers`, `purchase_orders`, `po_details`, `barang_masuk`, `barang_masuk_detail`, `barang_keluar`, `barang_keluar_detail`, `notifications`.

## Architecture

- `login.php` handles unauthenticated login with `password_verify()`, sets `$_SESSION['user_id']`, `$_SESSION['nama_lengkap']`, and `$_SESSION['role']`, then redirects to a role default page.
- `index.php` uses `$_GET['page']` plus an allowlist to map kebab-case route names to `pages/{snake_case}.php`. Add new pages to both the allowlist and sidebar role map if they need navigation.
- `config/controller.php` is the central mutation layer. It handles POST form actions via `action` + `page_source`, approval POSTs via `workflow_action`, and delete actions via GET. Keep redirect-capable mutations here because it is included before HTML output.
- `pages/*.php` files render page UI and run page-specific SELECT queries. Many pages post back to `index.php` using hidden `page_source`.
- `includes/sidebar.php` owns role-to-menu visibility. Roles currently used: `Direktur`, `Staf Purchasing`, `Staf Gudang`, `Administrator IT`.
- `includes/table_helper.php` provides shared table search, sorting, and pagination controls used by multiple list pages.
- `assets/js/script.js` owns shared browser behavior for barang/user modals and mobile sidebar. Several pages also include inline page-specific JavaScript for Select2, Chart.js, and modals.
- `api_get_images.php` is a small JSON endpoint used by `assets/js/script.js` when editing barang images.
- `upload_handler.php` imports Excel/CSV-like spreadsheet uploads for barang/supplier through PhpSpreadsheet. `download_template.php` generates `.xlsx` import templates.

## Approval and stock flow

- PO creation creates `purchase_orders` + `po_details`, status approval `Pending`, then notifies Director.
- Director approval of PO marks it approved and notifies warehouse staff.
- Goods receipt (`delivery-order`) creates `barang_masuk` + details with status approval `Pending`; stock is not increased yet.
- Director approval of `barang_masuk` increases `barang.stok` and may mark PO `Selesai Diterima` via `updatePOStatusAfterBMApproval()`.
- Goods issue (`barang-keluar`) checks current stock and creates `barang_keluar` + details with status approval `Pending`; stock is not reduced yet.
- Director approval of `barang_keluar` reduces `barang.stok`.

## Frontend assets

- Styling is Tailwind-generated CSS plus small custom/print CSS. Runtime includes both `assets/css/style.css` and `src/output.css` from `includes/header.php`.
- External browser libraries are loaded by CDN in `includes/header.php`: Font Awesome, SweetAlert2, Chart.js, jQuery, and Select2.
- `tailwind.config.js` scans `./**/*.php` and `./assets/js/**/*.js`, but current Tailwind CLI command is not usable without adding/fixing the CLI package.

## Reference docs

- `docs/DFD_Level_0_Context_Diagram.md` and `docs/DFD_Level_1.md` document system scope, actors, process flow, and data stores. Use them for business-flow context before changing approval, inventory, or reporting behavior.
