# Reservation System Setup Guide

## Overview
The reservation system allows students to reserve available computers in laboratories, with admin approval and automatic computer release on logout.

## Database Setup

### Step 1: Create Database Tables
Navigate to: `http://localhost/sitin/setup_reservations.php`

This will create three tables:
- **computers** - Stores available computers by lab
- **reservations** - Stores student reservation requests and their status
- **reservation_logs** - Stores historical logs of all reservations

### Step 2: Seed Computers
Navigate to: `http://localhost/sitin/admin/seed_computers.php`

This will populate the database with computers for each lab:
- Lab 524: 20 computers
- Lab 526: 20 computers
- Lab 528: 15 computers
- Lab Mac: 10 computers
- Lab Multimedia: 8 computers

(You can edit the counts in `admin/seed_computers.php` as needed)

## System Flow

### Student Side
1. Student clicks "Reservation" in the navigation
2. Selects a laboratory from the sidebar
3. Views available computers (green) and reserved/in-use computers (yellow)
4. Clicks on an available computer to select it
5. Fills in reservation details:
   - Date & Time (must be in future)
   - Programming Language
   - Purpose/Notes
6. Submits the reservation (status: pending)
7. Waits for admin approval

### Admin Side
1. Admin navigates to "Reservations" in the menu
2. Views "Reservation Requests" tab (pending reservations)
3. Can filter by laboratory
4. For each request:
   - **Accept**: Computer marked as reserved, student gets confirmation
   - **Deny**: Rejection with optional reason
   - **View**: See full details
5. Views "Logs" tab to see history of all completed/denied reservations

### Automatic Release
- When a student logs out (admin logs them out from View Sit-in Records):
  - Reserved computer is automatically marked as "available"
  - Reservation is marked as "completed"
  - Computer becomes available for other students to reserve

## Files Created

```
sitin/
├── reservation.php                    # Student reservation page
├── admin/
│   ├── reservations.php              # Admin reservation management
│   └── seed_computers.php            # Computer database seeder
├── process/
│   ├── process_reservation.php       # Handle student reservation submission
│   ├── process_reservation_decision.php  # Handle admin accept/deny
│   ├── helpers_reservation.php       # Helper functions for computer release
│   └── process_logout_sitin.php      # UPDATED - Calls release on logout
├── setup_reservations.php            # Create database tables
└── db/db.php                         # Database connection (unchanged)
```

## Database Schema

### computers table
```sql
- id (INT PRIMARY KEY)
- lab (VARCHAR 50)
- computer_number (INT)
- status (ENUM: available, reserved, in-use, maintenance)
- created_at (TIMESTAMP)
```

### reservations table
```sql
- id (INT PRIMARY KEY)
- student_id (VARCHAR 50)
- computer_id (INT FOREIGN KEY)
- lab (VARCHAR 50)
- computer_number (INT)
- programming_language (VARCHAR 100)
- purpose (TEXT)
- reservation_date (DATE)
- reservation_time (TIME)
- status (ENUM: pending, accepted, denied, completed, cancelled)
- admin_notes (TEXT)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)
```

### reservation_logs table
```sql
- id (INT PRIMARY KEY)
- reservation_id (INT FOREIGN KEY)
- student_id (VARCHAR 50)
- lab (VARCHAR 50)
- computer_number (INT)
- programming_language (VARCHAR 100)
- purpose (TEXT)
- reservation_date (DATE)
- reservation_time (TIME)
- status (VARCHAR 50)
- admin_notes (TEXT)
- created_at (TIMESTAMP)
```

## Features

✓ Students can only have one active reservation per lab
✓ Admin can accept/deny with optional notes
✓ Computers automatically become available after student logout
✓ Complete audit trail of all reservations
✓ Filter reservations by laboratory
✓ Real-time status updates
✓ Date/time validation (must be in future)

## Customization

### Add/Remove Labs
Edit the labs array in:
- `reservation.php` (line ~11)
- `admin/reservations.php` (line ~13)
- `admin/seed_computers.php` (lines after ~39)

### Adjust Computer Count
Edit `admin/seed_computers.php` and update the `$labs` array before running.

### Computer Status Values
You can add more status values by modifying the ENUM in `setup_reservations.php`:
- available
- reserved
- in-use
- maintenance (for broken computers)

## Troubleshooting

**Issue**: Setup page shows "tables already exist"
- Solution: This is expected if you run it multiple times. Just proceed.

**Issue**: Admin reservation link not showing
- Solution: Make sure you updated the navigation in dashboard.php

**Issue**: Student can't see computers
- Solution: Make sure you ran both setup_reservations.php and seed_computers.php

**Issue**: Computer doesn't become available after logout
- Solution: Check that process_logout_sitin.php has the updated code with release function call

## Future Enhancements

- Integration with lab management system (IP tracking, computer status)
- Automatic cancellation of expired reservations
- Email notifications for acceptance/denial
- Recurring reservations
- Computer-specific features tracking
- Reservation time conflicts prevention
