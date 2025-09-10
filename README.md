# Transportation Management System

A comprehensive Laravel 12 + Filament 4 application for managing transportation operations including companies, drivers, vehicles, and trips.

## Features

### 🏢 Company Management
- CRUD operations for transportation companies
- Track active/inactive status
- Real-time statistics for drivers, vehicles, and trips
- Global search functionality

### 👨‍💼 Driver Management
- Complete driver profiles with license information
- License expiry tracking and alerts
- Availability status management
- Trip assignment with overlap prevention
- Performance tracking

### 🚛 Vehicle Management
- Comprehensive vehicle information (make, model, year, capacity)
- Fuel type tracking
- Availability status
- Driver assignment (many-to-many relationship)
- Maintenance scheduling ready

### 🗺️ Trip Management
- Advanced trip scheduling with overlap detection
- Real-time status tracking (Scheduled, In Progress, Completed, Cancelled)
- Route management (origin/destination)
- Duration and distance tracking
- Business logic for preventing double-booking

### 📊 Dashboard & Analytics
- Real-time statistics overview
- Monthly trip trends with interactive charts
- Active trips monitoring
- KPI tracking and reporting

## Technical Stack

- **Backend**: Laravel 12
- **Admin Panel**: Filament 4
- **Database**: MySQL/SQLite
- **Frontend**: Livewire 3 (via Filament)
- **Charts**: Chart.js integration
- **Authentication**: Laravel Sanctum

## Installation

1. **Clone the repository**
```bash
git clone <repository-url>
cd hypersender-task
```

2. **Install dependencies**
```bash
composer install
npm install
```

3. **Environment setup**
```bash
cp .env.example .env
php artisan key:generate
```

4. **Database setup**
```bash
# Configure your database in .env
php artisan migrate --seed
```

5. **Create admin user**
```bash
php artisan make:filament-user
```

6. **Start development server**
```bash
php artisan serve
npm run dev
```

7. **Access the application**
- Admin Panel: `http://localhost:8000/admin`

## Business Logic

### Trip Overlap Prevention
The system automatically prevents:
- Double-booking of drivers
- Double-booking of vehicles
- Scheduling conflicts with real-time validation

### Key Relationships
- Companies have many Drivers, Vehicles, and Trips
- Drivers belong to Companies and can operate multiple Vehicles
- Vehicles belong to Companies and can be operated by multiple Drivers
- Trips belong to Companies and are assigned to specific Drivers and Vehicles

### Performance Optimizations
- Eager loading for related models
- Database indexing for frequent queries
- Cached statistics for dashboard widgets
- Optimized queries for large datasets

## Testing

```bash
# Run feature tests
php artisan test

# Run with coverage
php artisan test --coverage
```

## Key Design Decisions

1. **Separation of Concerns**: Each resource has its own form, table, and page classes
2. **Business Logic**: Implemented in models with proper validation
3. **User Experience**: Real-time feedback and intuitive interface design
4. **Performance**: Optimized queries and caching strategies
5. **Scalability**: Modular architecture for easy extension

## Security Features

- Authentication middleware
- CSRF protection
- Input validation and sanitization
- Authorization policies (ready for implementation)

## Future Enhancements

- Mobile app integration
- Real-time GPS tracking
- Advanced reporting and analytics
- Multi-tenant architecture
- API endpoints for third-party integrations

## License

MIT License - see LICENSE file for details.
