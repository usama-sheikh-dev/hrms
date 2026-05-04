# Accreditation Management System

A Laravel 11 application with Filament admin panel for managing registrations.

## Prerequisites

Before you begin, ensure you have the following installed on your system:

- **PHP 8.2+** with the following extensions:
  - BCMath
  - Ctype
  - cURL
  - DOM
  - Fileinfo
  - JSON
  - Mbstring
  - OpenSSL
  - PCRE
  - PDO
  - PDO_MySQL
  - Tokenizer
  - XML
- **Composer** (PHP package manager)
- **Node.js** and **npm** (for frontend assets)
- **MySQL 5.7+** or **MariaDB 10.3+**

## Installation Steps

### 1. Install PHP Dependencies

```bash
composer install
```

### 2. Install Node Dependencies

```bash
npm install
```

### 3. Configure Environment

The `.env` file has been created with MySQL configuration. Update the following database settings in `.env` to match your MySQL setup:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=accreditation_management_sys
DB_USERNAME=root
DB_PASSWORD=your_mysql_password
```

**Important:** Replace `your_mysql_password` with your actual MySQL root password (or create a dedicated database user).

### 4. Create MySQL Database

Log into MySQL and create the database:

```bash
mysql -u root -p
```

Then run:

```sql
CREATE DATABASE registration_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;
```

### 5. Generate Application Key

```bash
php artisan key:generate
```

### 6. Run Migrations

This will create all necessary database tables:

```bash
php artisan migrate
```

**For developers joining the project or updating an existing database:** see **[DATABASE_MIGRATIONS_GUIDE.md](DATABASE_MIGRATIONS_GUIDE.md)** for project DB standards, how to run specific migrations, and a list of recent migrations.

### 7. (Optional) Install Filament Admin Panel

If you need to set up Filament admin panel:

```bash
php artisan filament:install --panels
```

### 8. Build Frontend Assets

For development:

```bash
npm run dev
```

For production:

```bash
npm run build
```

## Running the Application

### Development Server

Start the Laravel development server:

```bash
php artisan serve
```

The application will be available at `http://localhost:8000`

### Using the Dev Script

You can also use the convenient dev script that runs multiple services:

```bash
composer run dev
```

This will start:
- Laravel server
- Queue worker
- Log viewer (Pail)
- Vite dev server

## Database Configuration

The project is configured to use **MySQL** by default. The database configuration can be found in:
- `.env` file (environment variables)
- `config/database.php` (database configuration)

### Changing Database Credentials

Edit the `.env` file and update:
- `DB_HOST` - MySQL server host (default: 127.0.0.1)
- `DB_PORT` - MySQL server port (default: 3306)
- `DB_DATABASE` - Database name (default: registration_system)
- `DB_USERNAME` - MySQL username (default: root)
- `DB_PASSWORD` - MySQL password

## Project Structure

- `app/` - Application logic and models
- `config/` - Configuration files
- `database/migrations/` - Database migrations
- `resources/` - Views, CSS, and JavaScript
- `routes/` - Application routes
- `public/` - Public assets and entry point

**Database migrations:** See [DATABASE_MIGRATIONS_GUIDE.md](DATABASE_MIGRATIONS_GUIDE.md) for how to update the DB according to new migrations and project standards (table/column naming, `reg_` prefix, running single migrations, seeders).

## Features

- Laravel 11 framework
- Filament admin panel
- Spatie Laravel Permission package
- MySQL database support
- Modern frontend with Vite and Tailwind CSS

## Troubleshooting

### Database Connection Issues

1. Verify MySQL is running:
   ```bash
   mysql -u root -p
   ```

2. Check database credentials in `.env`

3. Ensure the database exists:
   ```sql
   SHOW DATABASES;
   ```

### Permission Issues

If you encounter permission issues with storage or cache:

```bash
php artisan storage:link
chmod -R 775 storage bootstrap/cache
```

### Clear Cache

If you experience caching issues:

```bash
php artisan optimize:clear
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
```

## License

MIT
