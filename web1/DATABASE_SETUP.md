# Ginba Hotel Management System - Database Setup Guide

## 🔧 Database Connection Setup

This guide will help you set up the database connection for the Ginba Hotel Management System.

### Prerequisites

1. **XAMPP Installation**: Make sure XAMPP is installed on your system
2. **XAMPP Running**: Both Apache and MySQL services should be running

### Quick Setup Steps

1. **Start XAMPP Services**:
   - Open XAMPP Control Panel
   - Start Apache and MySQL services
   - Verify services are running (green status)

2. **Access Database Setup**:
   - Open your browser
   - Navigate to: `http://localhost/groupsA7/db_setup.php`
   - This will check your database connection and setup

3. **Run Initial Setup** (if needed):
   - If tables are missing, click "Run Database Setup"
   - Navigate to: `http://localhost/groupsA7/setup.php`

### Database Configuration

The system uses the following database settings (configured in `connection.php`):

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'DB');
```

### Troubleshooting

#### ❌ "XAMPP services are not running"
- Open XAMPP Control Panel
- Click "Start" for Apache and MySQL
- Wait for services to turn green
- Refresh the database setup page

#### ❌ "Database DB does not exist"
- The setup script will automatically create the database
- If it fails, check MySQL permissions

#### ❌ "Cannot connect to database DB"
- Ensure MySQL is running on port 3306
- Check if another application is using the port
- Verify MySQL credentials

#### ❌ "Tables missing"
- Run `setup.php` to create all required tables
- Check the setup completion message

### Database Tables

The system requires these tables:
- `users` - User accounts
- `admins` - Administrator accounts
- `roles` - User roles
- `user_roles` - User-role assignments
- `bookings` - Room bookings
- `food_menu` - Food items
- `food_orders` - Food orders
- `payments` - Payment records
- `combined_reservations` - Combined bookings

### Testing Connection

To test your database connection:

1. Visit: `http://localhost/groupsA7/db_setup.php`
2. Check all status indicators are green
3. Try accessing the main application

### Support

If you encounter issues:

1. Check XAMPP services are running
2. Verify database setup is complete
3. Check PHP error logs in XAMPP
4. Ensure no firewall is blocking port 3306

### File Structure

```
groupsA7/
├── connection.php      # Database connection configuration
├── db_setup.php        # Database setup and verification
├── setup.php          # Initial database setup script
├── xampp_status.php   # XAMPP services checker
└── db_status.php      # Database status utility
```

### Security Notes

- Default MySQL credentials are used (root/no password)
- For production, change credentials in `connection.php`
- Consider using environment variables for sensitive data
- Regularly backup your database

---

**🎉 Your Ginba Hotel Management System is now ready!**