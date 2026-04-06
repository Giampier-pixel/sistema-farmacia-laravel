# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

A pharmacy management system (Sistema de Farmacia) built with Laravel 11 + Filament v3. The entire admin UI is Filament-based — there are no custom controllers for admin features. The only non-Filament route is `billing.print` for printing receipts.

## Commands

### Development
```bash
composer run dev          # Start all services: PHP server, queue worker, log watcher (pail), Vite
npm run dev               # Frontend assets only (Vite)
```

### Testing
```bash
php artisan test                                   # Run all tests
php artisan test tests/Feature/BillingServiceTest.php  # Run a single test file
php artisan test --filter testMethodName           # Run a specific test
```
Tests use PostgreSQL (`sistema_farmacia_test` database) — see `phpunit.xml`. A real DB is required; no SQLite fallback for tests.

### Code Style
```bash
./vendor/bin/pint          # Laravel Pint (PSR-12 formatter)
```

### Database
```bash
php artisan migrate
php artisan migrate:fresh --seed   # Wipe and reseed
```

### Production Deploy
```bash
bash deploy/deploy.sh              # Standard deploy
bash deploy/deploy.sh --fresh-migrate  # Wipe DB (destructive, prompts confirmation)
```

## Architecture

### Filament Admin Panel
All admin functionality lives in `app/Filament/`:
- **Resources** — CRUD for: Products, Medicines, Categories, Racks, Suppliers, Members, Users, Returns (medicines & products), and Activity Logs
- **Pages** — `PointOfSale` (POS terminal), `ReportsPage`, `SettingsPage`
- **Widgets** — `StatsOverviewWidget`, `MonthlySalesChart`, `MonthlyPurchasesChart`

Roles and permissions use `spatie/laravel-permission` + `bezhansalleh/filament-shield`. The `RolePolicy` in `app/Policies/` controls access.

### Service Layer
Business logic is isolated in `app/Services/`:
- **`BillingService`** — POS checkout: adds items to `Cart` (immediately deducting stock), then finalizes into `SoldBilling` + `FinalBilling` records. Uses `DB::transaction` throughout.
- **`StockService`** — Inventory management: adds stock (creates `Product` + `Purchase` record), deducts stock on sale.
- **`ReturnService`** — Handles medicine/product returns and restores stock.

### Key Data Models
- `Product` — inventory item with qty, price, discount, tax; soft-deleted; belongs to Category, Rack, Supplier, User
- `Medicine` — prescription items (separate from OTC products)
- `Cart` — per-user shopping cart; stock is reserved immediately on add (not at checkout)
- `SoldBilling` / `FinalBilling` — billing records created at checkout
- `Member` — loyalty/wallet customers; has `MwalletHistory` for wallet transactions
- `Configuration` — single-row settings table; always accessed via `Configuration::current()`
- `ActivityLog` — audit trail

### Frontend
Tailwind CSS + Vite. Filament handles most UI; custom Blade views only for the POS page (`resources/views/filament/pages/point-of-sale.blade.php`) and the print receipt view (`resources/views/billing/print-bill.blade.php`).

## Important Patterns

- **Stock reservation**: Stock is deducted when items are added to `Cart`, not at final checkout. Removing from cart or canceling a sale must restore stock.
- **Single-row config**: Use `Configuration::current()` (never query by arbitrary id).
- **All DB writes in transactions**: Follow the existing pattern in services — wrap multi-table writes in `DB::transaction()`.
- **Filament Shield permissions**: New Resources need shield permissions registered via `php artisan shield:generate --all`.
