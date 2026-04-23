# Admin Panel Setup Guide

This guide will help you set up and use the admin panel for the TravelVerse tourism booking system.

## Prerequisites

- PHP 7.4 or higher
- MySQL/MariaDB database
- Web server (Apache/Nginx)

## Installation Steps

### 1. Run the Database Migration

First, you need to add the `role` column to the users table. Run the following SQL migration:

```sql
-- Run this in phpMyAdmin or MySQL command line
ALTER TABLE users 
ADD COLUMN role ENUM('user', 'admin') DEFAULT 'user' AFTER password;

-- Update existing admin user (if exists)
UPDATE users SET role = 'admin' WHERE email = 'admin@example.com';

-- Create index for faster role queries
CREATE INDEX idx_user_role ON users(role);
```

Or use the migration file:
- Open `migrations/add_admin_role.sql` in phpMyAdmin and execute it.

### 2. Create an Admin User

If you don't have an admin user yet, you can:

**Option A: Update existing user to admin**
```sql
UPDATE users SET role = 'admin' WHERE email = 'your-email@example.com';
```

**Option B: Create a new admin user**
```sql
INSERT INTO users (name, email, password, role) 
VALUES ('Admin Name', 'admin@example.com', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWDeS86xNqrjlqG2', 'admin');
-- Password: password (change this immediately!)
```

**Option C: Use the setup script (Recommended)**
1. Navigate to: `http://localhost/tourism/setup_admin.php`
2. Click "Create Admin User"
3. This will create an admin user with:
   - Username: `admin`
   - Password: `admin`
   - Email: `admin@admin.com`

**Option D: Manual SQL setup**
```sql
-- Run this SQL to create admin user
INSERT INTO users (name, email, password, role) 
VALUES ('admin', 'admin@admin.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');
-- Username: admin, Password: admin
```

⚠️ **Important**: Change the default password immediately after first login!

## Accessing the Admin Panel

1. Navigate to: `http://localhost/tourism/admin/index.php`
2. Login with:
   - **Username:** `admin`
   - **Password:** `admin`
3. You'll be redirected to the admin dashboard

**Note:** You can login with either the username "admin" or the email "admin@admin.com"

## Admin Panel Features

### Dashboard
- View statistics (users, bookings, revenue, etc.)
- See recent bookings
- Quick access to all management sections

### Manage Users
- View all registered users
- Search users by name or email
- Delete users (cannot delete admin users)
- Promote users to admin role

### Manage Bookings
- View all bookings with filters (All, Pending, Confirmed, Cancelled)
- See booking details including items
- Confirm pending bookings
- Cancel bookings (automatically refunds payment)

### Manage Tours
- View all tours
- Add new tours
- Edit existing tours
- Delete tours
- Search tours

### Manage Destinations
- View all destinations/places
- Add new destinations
- Edit existing destinations
- Delete destinations
- Search destinations

### Manage Cars
- View all rental cars
- Filter by availability status
- Add new cars
- Edit existing cars
- Delete cars
- Search cars

## Security Notes

1. **Change Default Passwords**: Always change default admin passwords
2. **Admin Access**: Only users with `role = 'admin'` can access the admin panel
3. **Session Security**: Admin sessions are protected by the `require_admin()` function
4. **Data Protection**: Admin users cannot be deleted through the interface

## Troubleshooting

### "Access denied" error
- Ensure your user has `role = 'admin'` in the database
- Check that you're logged in with the correct account

### Can't see admin link in header
- Make sure you're logged in as an admin user
- Clear browser cache and cookies
- Check that `is_admin()` function works correctly

### Database errors
- Ensure all migrations have been run
- Check database connection in `config.php`
- Verify table structure matches the schema

## File Structure

```
admin/
├── index.php              # Admin login page
├── dashboard.php          # Admin dashboard
├── manage-users.php       # User management
├── manage-bookings.php    # Booking management
├── manage-tours.php       # Tour management
├── manage-places.php      # Destination management
└── manage-cars.php        # Car rental management

migrations/
└── add_admin_role.sql     # Database migration for admin role
```

## Support

For issues or questions, check:
- Database connection settings in `config.php`
- PHP error logs
- Browser console for JavaScript errors

