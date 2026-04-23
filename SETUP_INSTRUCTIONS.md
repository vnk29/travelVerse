# Tourism Website - Setup Instructions

## Overview
This tourism website has been updated with:
1. **Indian Tours Only** - All tours are now focused on Indian destinations
2. **Multiple Images** - Each tour has multiple images displayed in a gallery
3. **Detailed Day-to-Day Itinerary** - Complete day-by-day breakdown with activities, meals, and accommodations
4. **QR Code Payment** - Real-time payment system with QR code scanning
5. **Improved Payment Flow** - Better checkout experience with automatic payment verification

## Database Setup

### Step 1: Run Database Migrations

1. First, run the main schema (if not already done):
   ```sql
   source migrations/schema.sql
   ```

2. Then, update the tours table structure:
   ```sql
   source migrations/update_tours_schema.sql
   ```

3. Finally, insert Indian tours data:
   ```sql
   source migrations/indian_tours_data.sql
   ```

### Step 2: Verify Database

Check that tours are inserted:
```sql
SELECT COUNT(*) FROM tours;
SELECT id, title, price, location FROM tours LIMIT 5;
```

## Payment Configuration

### Step 3: Configure UPI Payment

1. Open `config/payment-config.php`
2. Find the line:
   ```php
   define('PAYMENT_UPI_ID', 'your-upi-id@paytm');
   ```
3. Replace `'your-upi-id@paytm'` with your actual UPI ID:
   - Examples: `yourname@paytm`, `yourname@ybl`, `yourname@phonepe`
   - Format: `username@provider`

### Step 4: Configure Payment Gateway (Optional)

If you want to use Razorpay or Stripe:
1. Get API keys from respective payment gateways
2. Update in `config/payment-config.php`:
   ```php
   define('RAZORPAY_KEY_ID', 'your_key_id');
   define('RAZORPAY_KEY_SECRET', 'your_key_secret');
   ```

## Features Implemented

### 1. Indian Tours
- 8 comprehensive Indian tour packages
- Reasonable pricing (₹9,999 to ₹22,999)
- Locations: Delhi, Agra, Jaipur, Kerala, Rajasthan, Goa, Varanasi, Himachal, Darjeeling, Mumbai

### 2. Multiple Images
- Each tour has 5 images
- Image gallery with clickable thumbnails
- Main image display with zoom capability

### 3. Day-to-Day Itinerary
- Detailed breakdown for each day
- Includes:
  - Day number and title
  - Activities for the day
  - Meals included
  - Accommodation details

### 4. QR Code Payment
- Automatic QR code generation
- Real-time payment verification (checks every 3 seconds)
- 15-minute expiration timer
- Works with all UPI apps (PhonePe, Google Pay, Paytm, etc.)

### 5. Payment Flow
1. User selects tour and quantity
2. Redirects to checkout page
3. Shows order summary
4. Displays QR code for payment
5. Automatically verifies payment
6. Redirects to booking confirmation on success

## File Changes

### New Files Created:
- `migrations/update_tours_schema.sql` - Database schema updates
- `migrations/indian_tours_data.sql` - Indian tours data
- `api/verify-payment.php` - Payment verification endpoint
- `api/confirm-payment.php` - Payment confirmation endpoint
- `includes/db.php` - Database connection (mysqli)

### Files Modified:
- `tours/tour-details.php` - Added image gallery and day itinerary
- `tours/tours.php` - Tour listing page with improved tour cards and filters
- `tours/book-tour.php` - Redirects to checkout
- `checkout.php` - Complete redesign with QR code payment
- `config/payment-config.php` - Added UPI ID configuration

## Testing

### Test Tour Booking Flow:
1. Go to Tours page
2. Click on any tour
3. Click "Book Now"
4. Fill in booking details
5. Submit to go to checkout
6. Verify QR code is displayed
7. Test payment verification (currently simulated)

### Test Payment Verification:
- The system polls every 3 seconds for payment status
- In production, integrate with actual payment gateway webhook
- Update `api/verify-payment.php` to check real payment status

## Production Setup

### For Real Payment Verification:

1. **Set up Payment Gateway Webhook:**
   - Configure webhook URL in your payment gateway dashboard
   - Point to: `your-domain.com/api/payment-webhook.php`
   - Create webhook handler to update booking status

2. **Update Payment Verification:**
   - Modify `api/verify-payment.php` to check actual payment gateway API
   - Or use webhook to update database directly

3. **Security:**
   - Use HTTPS for all payment pages
   - Validate all payment responses
   - Implement proper error handling
   - Log all payment transactions

## Support

If you need to add more tours:
1. Use the format in `migrations/indian_tours_data.sql`
2. Include: title, description, images (JSON array), day_itinerary (JSON array)
3. Set reasonable prices for Indian market
4. Add tour dates in `tour_dates` table

## Notes

- QR codes expire after 15 minutes
- Payment verification is currently simulated - integrate with real gateway for production
- All prices are in Indian Rupees (₹)
- Tours are filtered to show only Indian destinations

