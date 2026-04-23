# Payment Approval System - Setup Guide

This guide explains the new payment approval system where users submit payment details manually and admins approve them.

## Features

✅ **User Payment Submission:**
- Users can submit payment transaction details after making payment
- Upload payment screenshot (optional)
- Add transaction ID/reference number
- Add additional notes

✅ **Admin Payment Approval:**
- View all pending payments
- See transaction details and screenshots
- Approve or reject payments
- When approved, payment status becomes "paid" and booking is confirmed

✅ **Payment Status Flow:**
- `unpaid` → User hasn't submitted payment
- `pending` → User submitted payment, waiting for admin approval
- `paid` → Admin approved payment, booking confirmed
- `refunded` → Payment refunded (cancellation)

## Setup Instructions

### Step 1: Run Database Migration

Run the SQL migration to add required fields to the bookings table:

**Option A: Via phpMyAdmin**
1. Open phpMyAdmin
2. Select your database
3. Go to SQL tab
4. Copy and paste the contents of `migrations/add_payment_approval_fields.sql`
5. Click "Go"

**Option B: Via MySQL Command Line**
```bash
mysql -u your_username -p your_database < migrations/add_payment_approval_fields.sql
```

**Option C: Via PHP Script**
```bash
php migrations/add_payment_approval_fields.php
```

### Step 2: Create Uploads Directory

Create the directory for payment screenshots:

```bash
mkdir -p uploads/payment_screenshots
chmod 755 uploads/payment_screenshots
```

Or create it manually:
- Create folder: `uploads/payment_screenshots/`
- Set permissions to 755 (readable/writable by web server)

### Step 3: Verify Setup

1. **Check Database:**
   - Verify these columns exist in `bookings` table:
     - `transaction_id` (VARCHAR 100)
     - `transaction_screenshot` (VARCHAR 500)
     - `payment_submitted_at` (DATETIME)
     - `payment_notes` (TEXT)
   - Verify `payment_status` enum includes 'pending'

2. **Test User Flow:**
   - Go to checkout page
   - Make a payment (or simulate)
   - Submit payment details with transaction ID
   - Verify status shows "pending"

3. **Test Admin Flow:**
   - Login as admin
   - Go to Manage Bookings
   - Click "Pending Payments" filter
   - Review payment details
   - Approve or reject payment

## How It Works

### User Side

1. **Payment Page (`checkout.php`):**
   - User sees QR code for payment
   - After payment, user fills form:
     - Transaction ID (required)
     - Payment Screenshot (optional)
     - Additional Notes (optional)
   - User clicks "Submit Payment Details"
   - Status changes to "pending"

2. **My Bookings (`user/my-bookings.php`):**
   - Shows payment status badge
   - "pending" status shows "Under review"
   - "unpaid" status shows "Complete Payment" button

### Admin Side

1. **Manage Bookings (`admin/manage-bookings.php`):**
   - Filter by "Pending Payments" to see all pending payments
   - Each pending payment shows:
     - Transaction ID
     - Submission date
     - Payment screenshot (if uploaded)
     - Additional notes
   - Actions available:
     - **Review** - Opens modal with full payment details
     - **Approve** - Approves payment, confirms booking
     - **Reject** - Rejects payment, user can resubmit

2. **Payment Approval:**
   - When admin approves:
     - `payment_status` → "paid"
     - `status` → "confirmed"
     - Booking is now active
   - When admin rejects:
     - `payment_status` → "unpaid"
     - Transaction details cleared
     - User can resubmit

## Database Schema

### New Fields in `bookings` Table

```sql
transaction_id VARCHAR(100) - Transaction ID/Reference Number
transaction_screenshot VARCHAR(500) - Path to uploaded screenshot
payment_submitted_at DATETIME - When user submitted payment
payment_notes TEXT - Additional notes from user
```

### Updated `payment_status` Enum

```sql
ENUM('unpaid', 'pending', 'paid', 'refunded')
```

## File Structure

```
tourism/
├── checkout.php                          # Payment page with submission form
├── api/
│   └── submit-payment.php               # Handles payment submission
├── admin/
│   └── manage-bookings.php              # Admin panel with approval system
├── user/
│   └── my-bookings.php                  # User bookings with status display
├── migrations/
│   ├── add_payment_approval_fields.sql  # Database migration
│   └── add_payment_approval_fields.php  # PHP migration script
└── uploads/
    └── payment_screenshots/              # Payment screenshot storage
```

## Troubleshooting

### Payment submission fails
- Check `uploads/payment_screenshots/` directory exists and is writable
- Check file size limit (max 5MB)
- Check allowed file types (JPG, PNG, GIF)

### Admin can't see pending payments
- Verify database migration ran successfully
- Check `payment_status` column includes 'pending' in enum
- Clear browser cache

### Screenshots not displaying
- Verify file path is correct
- Check file permissions (should be readable by web server)
- Check file exists in `uploads/payment_screenshots/`

## Security Notes

- File uploads are validated (type and size)
- Only logged-in users can submit payments
- Only admins can approve/reject payments
- Transaction details are sanitized before display
- Screenshot files are stored outside web root (recommended for production)

## Next Steps

1. ✅ Run database migration
2. ✅ Create uploads directory
3. ✅ Test payment submission
4. ✅ Test admin approval
5. ✅ Customize email notifications (optional)
6. ✅ Add payment verification webhooks (optional)

---

**Created for TravelVerse Tourism Platform**
*Last Updated: 2024*

