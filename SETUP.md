# MediPass Ghana Setup Guide

This guide explains how to set up and run the MediPass Ghana application locally.

## Prerequisites
- **PHP 8.0+**
- **MySQL 8.0+**
- A local web server (Apache/Nginx) or PHP's built-in server.

## 1. Database Initialization

Because the standard PowerShell terminal has issues with the `<` redirection operator, you must use the standard Windows Command Prompt (`cmd.exe`) to import the database schema.

1. Open a terminal and change to the `database` folder of this project.
2. Run the following command using `cmd`:

```cmd
cmd /c "mysql -u root -p < medipass_ghana.sql"
```
*(If your local MySQL `root` user does not have a password, omit the `-p` flag).*

This script will:
- Create the `medipass_ghana` database.
- Create all tables, constraints, and triggers.
- Insert sample seed data so you can log in immediately.

## 2. Configuration
Ensure that the database credentials in `config/app.php` match your local MySQL setup:
```php
define('DB_HOST',        'localhost');
define('DB_PORT',        '3306');
define('DB_NAME',        'medipass_ghana');
define('DB_USER',        'root'); // Change if necessary
define('DB_PASS',        '');     // Change if necessary
```

*(Note: In a true production environment, these should be moved to a `.env` file).*

## 3. Running the Server

If you are not using XAMPP/WAMP, you can use PHP's built-in development server. 

From the root of the project directory (`group3`), run:

```bash
php -S localhost:8000
```

Then, open your web browser and navigate to:
`http://localhost:8000`

## 4. Test Accounts
You can register new accounts via the UI, or log in with the seeded data (passwords for seeded users are typically set in the SQL file, commonly `Password123!`).

Enjoy building MediPass Ghana!
