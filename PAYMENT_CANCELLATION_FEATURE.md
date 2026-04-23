# Payment Cancellation Feature

## Overview
This feature allows users to request payment cancellation and refunds. When a user cancels a payment, they provide their UPI ID, and the admin processes the refund via QR code payment.

## Features Implemented

### 1. User Features
- **Cancel Payment**: Users can cancel paid bookings and request refunds
- **UPI ID Input**: Users must enter their UPI ID to receive the refund
- **Cancellation Reason**: Optional field for users to provide cancellation reason
- **Status Tracking**: Users can see the refund status (pending, processing, completed, rejected)

### 2. Admin Features
- **View Cancellation Requests**: Admin can see all cancellation requests with filters
- **Process Refunds**: Admin can process refunds by:
  - Generating/uploading QR code for UPI payment
  - Marking refund as "processing" when QR code is ready
  - Marking refund as "completed" after payment is sent
- **Email Notifications**: Admin receives email notifications when cancellation is requested
- **Dashboard Notifications**: Admin dashboard shows pending cancellation count

## Database Changes

### Migration File
Run the migration file to add cancellation support:
```sql
migrations/add_payment_cancellation.sql
```

This adds the following columns to the `bookings` table:
- `cancellation_requested_at` - Timestamp when cancellation was requested
- `user_upi_id` - User's UPI ID for refund
- `refund_status` - Status: pending, processing, completed, rejected
- `refund_processed_at` - Timestamp when refund was processed
- `refund_amount` - Amount to be refunded
- `admin_refund_qr_url` - QR code URL for admin to pay refund
- `cancellation_reason` - Optional reason for cancellation

## How to Use

### For Users

1. **Request Cancellation**:
   - Go to "My Bookings" page
   - Find a paid booking
   - Click "Cancel Payment" button
   - Enter your UPI ID (e.g., yourname@paytm, yourname@ybl, yourname@phonepe)
   - Optionally provide a cancellation reason
   - Submit the request

2. **Track Status**:
   - Check "My Bookings" page
   - View the "Refund Status" column
   - Status will update as admin processes the refund

### For Admin

1. **View Cancellation Requests**:
   - Go to Admin Dashboard
   - Click on "Payment Cancellations" in the sidebar
   - Or click the "Pending Cancellations" card on dashboard
   - Filter by status: All, Pending, Processing, Completed, Rejected

2. **Process Refund**:
   - Find a pending cancellation request
   - Click "Process Refund" button
   - Generate a UPI QR code with:
     - User's UPI ID
     - Refund amount
   - Upload the QR code image and enter its URL
   - Click "Mark as Processing"
   - Scan the QR code with your UPI app and send payment
   - After payment is sent, click "Mark Complete"

3. **Reject Refund** (if needed):
   - Admin can reject refund requests if necessary
   - This will mark the refund status as "rejected"

## Files Created/Modified

### New Files
- `migrations/add_payment_cancellation.sql` - Database migration
- `api/request-payment-cancellation.php` - API endpoint for cancellation requests
- `admin/manage-cancellations.php` - Admin interface for managing cancellations
- `PAYMENT_CANCELLATION_FEATURE.md` - This documentation

### Modified Files
- `user/my-bookings.php` - Added cancellation UI and refund status display
- `admin/dashboard.php` - Added pending cancellations count and notification card
- `admin/manage-bookings.php` - Added link to cancellations page

## Email Notifications

When a user requests cancellation, an email is automatically sent to the admin with:
- Booking details
- User information
- Refund amount
- User UPI ID
- Direct link to process the refund

The admin email is configured in `config/email-config.php` or uses the `ADMIN_EMAIL` constant.

## UPI QR Code Generation

To generate UPI QR codes, you can use:
1. Online UPI QR code generators
2. Payment gateway APIs (Razorpay, PhonePe, etc.)
3. UPI QR code generator libraries

The QR code should contain:
- Payee UPI ID: User's UPI ID
- Amount: Refund amount
- Transaction note: "Refund for Booking #[ID]"

## Security Considerations

1. **UPI ID Validation**: UPI IDs are validated using regex pattern
2. **User Authorization**: Only the booking owner can request cancellation
3. **Payment Status Check**: Only paid bookings can be cancelled
4. **Admin Authorization**: Only admins can process refunds
5. **Email Notifications**: Admin is notified of all cancellation requests

## Future Enhancements

Possible improvements:
- Automatic QR code generation using payment gateway APIs
- Real-time status updates via WebSockets
- Refund history and reports
- Automatic refund processing via payment gateway
- SMS notifications in addition to email
- Refund policy and terms acceptance

## Testing

To test the feature:

1. **Run Migration**:
   ```sql
   source migrations/add_payment_cancellation.sql
   ```

2. **User Flow**:
   - Create a booking with payment
   - Go to My Bookings
   - Click Cancel Payment
   - Enter UPI ID and submit

3. **Admin Flow**:
   - Login as admin
   - Check dashboard for pending cancellations
   - Go to Payment Cancellations page
   - Process a refund request
   - Mark as completed

## Support

For issues or questions, check:
- Database migration errors
- Email configuration
- UPI QR code generation
- Payment gateway integration (if applicable)

