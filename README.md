# Transportation Management System (Laravel 12 + Filament 4)

A production‑ready admin app to manage transportation companies, drivers, vehicles, and trips. Includes business rules (no overlapping trips), analytics widgets, a Manager Dashboard for availability, theme customization, and a comprehensive test suite.

---

## Table of Contents
- Prerequisites
- Quick Start
- Environment Setup (.env)
- Database & Seeders
- Admin Access
- Run & Build
- Project Structure
- Domain Models & Relationships
- Business Logic
- Filament Resources (CRUD)
- Dashboard & Widgets
- Manager Dashboard (Availability)
- Theme & UI Customization
- Global Search & Navigation Badges
- Testing (.env.testing, MySQL)
- Design Decisions
- Assumptions
- Performance Notes
- Troubleshooting
- License
- Contact

---

## Prerequisites
- PHP 8.2+
- Composer 2+
- Node.js 18+ and npm
- MySQL 8+
- PHP extensions: `pdo`, `mbstring`, `gd`

---

## Quick Start
```bash
git clone <repository-url>
cd hypersender-task

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Configure MySQL in `.env` (see next section), then:
```bash
php artisan migrate --seed
php artisan make:filament-user     # create admin account
npm run dev
php artisan serve                  # http://127.0.0.1:8000/admin
```

---

## Environment Setup (.env)
```env
APP_NAME="Transportation"
APP_ENV=local
APP_KEY=base64:...
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

# MySQL
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hypersender
DB_USERNAME=root
DB_PASSWORD=

# Cache/Queue (safe defaults for dev)
CACHE_DRIVER=file
SESSION_DRIVER=file
QUEUE_CONNECTION=sync
```

---

## Database & Seeders
- Initialize:
```bash
php artisan migrate --seed
```
- Recreate:
```bash
php artisan migrate:fresh --seed
```

Factories provide helpful states:
- Driver: `available()`, `unavailable()`, `expiredLicense()`, `forCompany($company)`
- Vehicle: `available()`, `van()`, `truck()`, `forCompany($company)`
- Trip: `scheduled()`, `inProgress()`, `completed()`, `forCompany($company, $driver = null, $vehicle = null)` (ensures same company/resources)

---

## Admin Access
- Create Filament admin user:
```bash
php artisan make:filament-user
```
- Panel URL: `http://127.0.0.1:8000/admin`

---

## Run & Build
```bash
npm run dev         # Vite dev server
php artisan serve   # Laravel dev server
npm run build       # Production assets
```

---

## Project Structure
```
app/
  Filament/
    Pages/ManagerDashboard.php
    Resources/Companies/, Drivers/, Vehicles/, Trips/
    Widgets/
      StatsOverview.php
      ActiveTripsTable.php
      TripsChart.php
      AvailableResourcesStats.php   # only on Manager page
      AvailableResourcesTable.php   # only on Manager page
  Models/Company.php, Driver.php, Vehicle.php, Trip.php
  Providers/Filament/AdminPanelProvider.php
resources/
  views/filament/components/
    theme-switcher.blade.php
    stats-badges.blade.php
  views/filament/pages/manager-dashboard.blade.php
database/migrations, factories, seeders
tests/Feature/CompanyManagementTest.php
tests/Feature/TripOverlapTest.php
```
<code_block_to_apply_changes_from>
```

- After you paste, replace “Your Name”, LinkedIn, and email with your real details.

---

## Domain Models & Relationships
- Company has many Drivers, Vehicles, Trips
- Driver belongs to Company; has many Trips
- Vehicle belongs to Company; has many Trips
- Trip belongs to Company, Driver, Vehicle

Common scopes and accessors:
- Trip: `active()`, `completed()`, `thisMonth()`, `today()`
- Company accessors: `availableDriversCount`, `availableVehiclesCount`, `activeTripsCount`

---

## Business Logic
- Overlapping Trips Prevention:
  - A driver/vehicle cannot be assigned to time‑overlapping trips.
  - Interval overlap rule: `(A.start <= B.end) AND (A.end >= B.start)`.
- Availability:
  - Drivers/Vehicles must be active + marked available
  - Must not have overlapping trips in the selected range (used by Manager Dashboard).

---

## Filament Resources (CRUD)
- Full CRUD for Companies, Drivers, Vehicles, Trips
- Features:
  - Forms with validation and relationships
  - Tables with search, sort, filters, bulk actions
  - Navigation groups, icons, and badges
- Built using Filament 4 conventions (forms/tables/pages split for clarity).

---

## Dashboard & Widgets
- `StatsOverview`: KPIs for companies, drivers, vehicles, active trips
- `ActiveTripsTable`: monitors scheduled/in‑progress trips
- `TripsChart`: monthly bars (scheduled, completed, cancelled)

Manager‑only widgets (not auto‑discovered on main dashboard):
- `AvailableResourcesStats`
- `AvailableResourcesTable`
Both set `protected static bool $isDiscovered = false;`.

---

## Manager Dashboard (Availability)
- Open “Manager Dashboard” from the sidebar
- Steps:
  1) Select `start_date` and `end_date`
  2) Click Search
  3) Livewire events update widgets:
     - `updateStatsWidget(start, end, hasSearched)`
     - `updateResourcesTable(start, end, hasSearched)`
- `AvailableResourcesStats`: counts of available drivers, vehicles, total, companies
- `AvailableResourcesTable`:
  - Combines Drivers + Vehicles into a unified list with a “type” badge
  - Manual `LengthAwarePaginator` to keep native Filament pagination feel
  - Page sizes: 10, 25, 50

---

## Theme & UI Customization
- Configured in `app/Providers/Filament/AdminPanelProvider.php`
- Dynamic primary color via session (`blue`, `green`, `orange`, `red`, `purple`)
- Topbar:
  - `stats-badges.blade.php`: badges for active trips, available drivers/vehicles
  - `theme-switcher.blade.php`: quick theme color switch (ready for custom color picker)
- Optional endpoint to persist a custom color:
  - `POST /admin/set-custom-color` with `color` param (wire to session/DB as you prefer)

---

## Global Search & Navigation Badges
- Each resource defines `getGloballySearchableAttributes()`
- Example: `TripResource` shows badge with active trips count; badge color reflects thresholds

---

## Testing (.env.testing, MySQL)
Create a dedicated testing database (once):
```sql
CREATE DATABASE hypersender_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Create `.env.testing`:
```env
APP_ENV=testing
APP_DEBUG=true
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hypersender_testing
DB_USERNAME=root
DB_PASSWORD=

CACHE_DRIVER=array
SESSION_DRIVER=array
QUEUE_CONNECTION=sync
```

Run tests:
```bash
php artisan test
php artisan test --testsuite=Feature
php artisan test --coverage
```

Included suites:
- `Feature/TripOverlapTest.php`:
  - Creates non‑overlapping trips
  - Prevents driver/vehicle overlaps
  - Allows valid non‑overlaps
  - Ignores completed trips in overlap checks
- `Feature/CompanyManagementTest.php`:
  - Relationships, active scope, statistics accessors
  - Unique email constraint
  - Deletion cascades

Tip: when creating trips in tests, pass explicit IDs to keep data within the same company:
```php
Trip::factory()->create([
  'company_id' => $company->id,
  'driver_id'  => $drivers->random()->id,
  'vehicle_id' => $vehicles->random()->id,
]);
```

---

## Design Decisions
1) Clear separation of forms/tables/pages/widgets per resource  
2) Business logic lives in models (easy to test and reuse)  
3) Page↔Widget communication via Livewire events  
4) Manual pagination in availability table to merge two models while keeping native UI  
5) Performance: eager loading, indexes, concise widget queries

---

## Assumptions
- Single‑tenant
- Basic auth only (roles/permissions can be added later with Filament Shield)
- No real‑time GPS (future enhancement)
- Charting via Filament’s Chart.js integration

---

## Performance Notes
- Suggested DB indexes:
  - `trips`: `driver_id`, `vehicle_id`, `start_time`, `end_time`, `status`
  - `drivers`: `company_id`, `is_active`, `is_available`
  - `vehicles`: `company_id`, `is_active`, `is_available`
- Use `with('company')` in widgets/queries that render lists
- Cache heavy dashboard metrics if needed (ready for extension)

---

## Troubleshooting
- Manager widgets appear on the main dashboard:
  - Ensure both have `protected static bool $isDiscovered = false;`
- Availability shows empty:
  - Pick a valid date range and click Search
- Theme color doesn’t change:
  - Try the topbar switcher; clear session/cookies if needed
- Tests create extra companies/drivers/vehicles:
  - Always pass `company_id`, `driver_id`, `vehicle_id` explicitly

---

## License
MIT

---
## Screenshots

### Dashboard Overview
![Dashboard with KPIs and Statistics](resources/screenshots/1.png)

### Manager Dashboard - Available Resources
![Manager Dashboard showing available drivers and vehicles](resources/screenshots/2.png)

### Trip Management Interface
![Trip management with scheduling and status tracking](resources/screenshots/3.png)

### Theme Customization
![Theme switcher and color customization options](resources/screenshots/4.png)

### Analytics and Charts
![Monthly trips overview with interactive charts](resources/screenshots/5.png)
## Contact
- Developer: Abdelrahman Mahmoud
- LinkedIn: https://www.linkedin.com/in/abdelrahman-el-khabet-6096b7253/
- Email: abdoalkhabet556@gmail.com
