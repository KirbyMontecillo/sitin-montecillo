# Database Setup Guide - SIT-IN Management System

## Overview
This guide provides complete instructions for setting up the SIT-IN database on another PC.

---

## Prerequisites
- **XAMPP** or any MySQL server installed
- **MySQL Client** or **phpMyAdmin** access
- The `DATABASE_SETUP.sql` file from this project

---

## Method 1: Using phpMyAdmin (Easiest)

### Step 1: Start XAMPP
1. Open XAMPP Control Panel
2. Click **Start** next to Apache and MySQL

### Step 2: Access phpMyAdmin
1. Open browser and go to: `http://localhost/phpmyadmin`
2. Login with default credentials (Username: `root`, Password: empty)

### Step 3: Import SQL File
1. Click **Import** tab at the top
2. Click **Choose File** and select `DATABASE_SETUP.sql`
3. Scroll down and click **Go** button
4. Wait for success message

### Step 4: Verify Database
1. In left sidebar, you should see `sit_in_db` database
2. Click it to expand and see all 8 tables created

---

## Method 2: Using MySQL Command Line

### Step 1: Open Command Prompt/PowerShell
- Press `Win + R`, type `cmd`, then Enter

### Step 2: Navigate to MySQL
```bash
cd C:\xampp\mysql\bin
```

### Step 3: Run the SQL File
```bash
mysql -u root < "C:\path\to\DATABASE_SETUP.sql"
```
Replace `C:\path\to\` with the actual path to the file.

### Step 4: Verify (Optional)
```bash
mysql -u root
USE sit_in_db;
SHOW TABLES;
```

---

## Method 3: Using MySQL Workbench

### Step 1: Open MySQL Workbench
- Launch MySQL Workbench application

### Step 2: Connect to Server
- Click your local connection

### Step 3: Create New Script Tab
- Click **File** → **New Query Tab**

### Step 4: Open SQL File
- Click **File** → **Open SQL Script**
- Select `DATABASE_SETUP.sql`

### Step 5: Execute
- Press `Ctrl + Shift + Enter` to execute entire script

---

## Database Structure

The setup creates 8 tables:

### 1. **students**
- Student account information
- Fields: student_id, name, email, password, course, sessions, etc.

### 2. **sitin**
- Log of student lab sessions
- Fields: student_id, lab, programming_language, computer_id, status, timestamps

### 3. **computers**
- Available computers by lab
- Fields: id, lab, computer_number, status

### 4. **reservations**
- Computer reservation requests
- Fields: student_id, computer_id, reservation_date, status, etc.

### 5. **reservation_logs**
- Historical log of reservations
- Stores completed/denied reservations

### 6. **notifications**
- Student notifications (check-in, reservations, etc.)
- Fields: student_id, type, title, message, is_read

### 7. **announcements**
- Admin announcements
- Fields: id, content, created_at

### 8. **sitin_ratings**
- Admin and student ratings for sessions
- Fields: sitin_id, rating (1-5), comment

---

## Post-Setup: Initial Configuration

### 1. Seed Computers (Required)
After importing the SQL, add computers to labs:

**Option A: Using Web Interface**
```
http://localhost/sitin/admin/seed_computers.php
```

**Option B: Using Database Commands**
```sql
INSERT INTO computers (lab, computer_number, status) VALUES 
('524', 1, 'available'), ('524', 2, 'available'), ('524', 3, 'available'),
('526', 1, 'available'), ('526', 2, 'available'),
('530', 1, 'available'), ('530', 2, 'available'),
('542', 1, 'available'), ('542', 2, 'available'),
('544', 1, 'available'), ('544', 2, 'available');
```

### 2. Create Admin Account (Required)
Create an admin user with admin privileges:

```sql
INSERT INTO students (student_id, last_name, first_name, email, password, course_level) 
VALUES (
    'admin',
    'Administrator',
    'System',
    'admin@localhost',
    '$2y$10$V6N6Vq8v9R8L4K2W4X1Z8A7M5S6H3B2C1E9F7D4P3Q8T5R2L1J9K0',
    'admin'
);
```

**Note:** The password above is bcrypt hash for "admin123". To create your own:
- Use an online bcrypt generator (search "bcrypt generator")
- Or generate in PHP: `echo password_hash('your_password', PASSWORD_BCRYPT);`

---

## Database Connection File

The application uses: `c:\xampp\htdocs\sitin\db\db.php`

Connection details:
- **Host:** localhost
- **Database:** sit_in_db
- **Username:** root
- **Password:** (empty by default in XAMPP)

If you change these, update the connection file accordingly.

---

## Troubleshooting

### Error: "Access Denied"
- Ensure MySQL is running in XAMPP Control Panel
- Check username/password in `db/db.php`

### Error: "Database not found"
- Verify `sit_in_db` was created
- Check for typos in database name

### Error: "Table already exists"
- The SQL file uses `CREATE TABLE IF NOT EXISTS`
- Safe to run multiple times

### Foreign Key Errors
- Ensure tables are created in correct order (handled by the SQL file)
- Check that student_id exists before inserting related records

---

## Useful MySQL Commands

```sql
-- Check if database exists
SHOW DATABASES;

-- Select the database
USE sit_in_db;

-- View all tables
SHOW TABLES;

-- Check table structure
DESCRIBE students;
DESCRIBE sitin;

-- Count records in each table
SELECT COUNT(*) FROM students;
SELECT COUNT(*) FROM sitin;
SELECT COUNT(*) FROM computers;

-- Delete database (if needed for fresh start)
DROP DATABASE sit_in_db;
```

---

## Quick Setup Summary

1. ✓ Copy `DATABASE_SETUP.sql` to new PC
2. ✓ Start MySQL/XAMPP
3. ✓ Import `DATABASE_SETUP.sql` (any method above)
4. ✓ Verify all 8 tables created in phpMyAdmin
5. ✓ Seed computers using web interface or SQL
6. ✓ Create admin account
7. ✓ Test login at `http://localhost/sitin/login.php`

---

## Need Help?

- Check XAMPP MySQL error log
- Verify file permissions
- Ensure XAMPP paths are correct
- Test database connection: `php -f db/db.php`

---

**Last Updated:** April 2026
