# Car Rental Feature Setup

## Overview
The car rental feature has been added to your tourism website. Users can now:
- View available cars when they select a destination
- Browse all available cars
- Book cars for their destination trips

## Database Migration

To enable the car rental feature, you need to run the database migration:

### Option 1: Run PHP Migration Script (Recommended)
1. Open your browser and navigate to:
   ```
   http://localhost/tourism/migrations/run_migration.php
   ```
2. The script will automatically:
   - Add `location` and `destination_id` columns to `rental_cars` table
   - Add necessary indexes
   - Update existing cars with sample locations
   - Add more sample cars for different destinations

### Option 2: Run SQL Directly
1. Open phpMyAdmin or your MySQL client
2. Select your `tourism_db` database
3. Run the SQL from `migrations/add_location_to_rental_cars.sql`

## Features Added

### 1. Car Listing Page (`cars/list.php`)
- Browse all available cars
- Filter by destination or location
- Search by model/brand
- Shows cars filtered by destination when accessed from a destination page

### 2. Car Details Page (`cars/car-details.php`)
- View detailed information about a car
- See pricing and features
- Book the car directly

### 3. Car Booking Page (`cars/book-car.php`)
- Select pickup and return dates
- Calculate total rental cost
- Complete booking (requires login)

### 4. Destination Integration
- When viewing a destination (`places/place-details.php`), users will see:
  - Available cars for that destination in the sidebar
  - Link to view all cars for that destination

## Navigation
- "Rent Cars" link has been added to the main navigation menu
- Homepage "Rent Cars" button now links to the car listing page

## How It Works

1. **User selects a destination** → Views destination details page
2. **Available cars are shown** → In the sidebar of the destination page
3. **User clicks "View" or "View All Cars"** → Goes to car listing filtered by destination
4. **User selects a car** → Views car details
5. **User books the car** → Selects dates and completes booking
6. **Booking is saved** → Appears in user's "My Bookings" page

## Database Structure

The `rental_cars` table now includes:
- `location` - VARCHAR(150) - City/location where car is available
- `destination_id` - INT - Links to specific destination in `places` table

Cars can be linked to destinations in two ways:
1. Direct link via `destination_id` (exact match)
2. Location match via `location` field (fuzzy match)

## Testing

1. Run the migration script
2. Visit a destination page (e.g., `/tourism/places/place-details.php?id=1`)
3. Check the sidebar for "Available Car Rentals"
4. Click "View All Cars" to see the filtered listing
5. Try booking a car (requires login)

## Notes

- Cars are filtered by destination when `destination_id` is provided in the URL
- The booking system integrates with the existing `bookings` and `booking_items` tables
- Car availability status can be: 'available', 'rented', or 'maintenance'
- Daily rates are in INR (₹)

