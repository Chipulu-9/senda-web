# Senda Inventory System

Web version of the **Senda Automated Inventory System**, migrated from `Senda.xlsx` into PHP + MySQL with a modern dashboard UI.

## Features

- **Authentication** with role-based access (admin, manager, stores staff)
- **Issuance lifecycle** — Issue → Return with stock enforcement
- **Dashboard** — laptops out now, overdue returns, low stock, notifications
- **Delivery Module** — register incoming laptops
- **Management Module** — issue/return tracking with configurable penalties
- **Stock Management** — live totals from active issuances
- **Alerts** — active issuance thresholds for lectures and stores personnel
- **Reports** — CSV export for deliveries, penalties, and audit log
- **Administration** — users, system rules, audit history (admin only)

## Default Login Accounts

| Username | Password | Role |
|----------|----------|------|
| admin | admin123 | Full access + Administration |
| manager | manager123 | View, alerts, reports |
| stores | stores123 | Deliveries, issue, return |

## Setup (XAMPP)

1. Start **Apache** and **MySQL**
2. Install database:

```bash
php scripts/setup_database.php
```

3. Copy `.env.example` to `.env` if needed
4. Run the app:

```bash
cd public
php -S localhost:8080
```

Open `http://localhost:8080/login.php`

## Role Permissions

| Action | Admin | Manager | Stores Staff |
|--------|-------|---------|--------------|
| Dashboard / Stock / Main Menu | Yes | Yes | Yes |
| Deliveries (add/edit) | Yes | No | Yes |
| Issue / Return laptops | Yes | No | Yes |
| Alerts | Yes | Yes | No |
| Reports | Yes | Yes | No |
| Administration | Yes | No | No |
| Delete records | Yes | No | No |

## Design

UI follows a **60-30-10** color rule:
- **60%** neutral backgrounds and cards
- **30%** primary blue (sidebar, buttons, navigation)
- **10%** accent amber (CTAs, warnings, highlights)

## Business Rules

Configurable in **Administration → Settings**:
- Penalty threshold (default 8 hours)
- Penalty fees (K100 / K200 for Apple)
- Alert thresholds for lectures and stores personnel

Stock **issued out** counts only laptops with `ISSUED` status (not yet returned).
