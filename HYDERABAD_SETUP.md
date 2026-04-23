# Hyderabad Destinations Setup Guide

## Quick Fix for the Error

The error you're seeing is because the `distance_from_hyd` column doesn't exist yet. Here's how to fix it:

## Option 1: Run Web Migration (Easiest) ⭐

1. Open your browser and go to:
   ```
   http://localhost/tourism/migrations/run_hyderabad_migration.php
   ```

2. Click the "Run Migration" button

3. Wait for the migration to complete

4. You're done! The destinations page will now work perfectly.

## Option 2: Run via Command Line

If you have PHP in your PATH:

```bash
cd C:\xampp\htdocs\tourism
php migrations/populate_hyderabad_destinations.php
```

## Option 3: Manual SQL (via phpMyAdmin)

1. Open phpMyAdmin
2. Select your `tourism_db` database
3. Go to SQL tab
4. Run this:

```sql
ALTER TABLE places 
ADD COLUMN distance_from_hyd DECIMAL(5,2) NULL 
COMMENT 'Distance in kilometers from Hyderabad center';

CREATE INDEX idx_places_distance_hyd ON places(distance_from_hyd);
```

5. Then run the populate script:
   - Open: `migrations/populate_hyderabad_destinations.php` in your browser
   - Or run via command line

## What Gets Added

✅ 12 destinations within 100km of Hyderabad:
- Ramoji Film City (35 km)
- Ananthagiri Hills (75 km)
- Chilkur Balaji Temple (25 km)
- Sanghi Temple (35 km)
- Pochampally (50 km)
- Keesaragutta Temple (45 km)
- Rachakonda Fort (60 km)
- Yadagirigutta Temple (60 km)
- Bhongir Fort (50 km)
- Kondapur Archaeological Site (20 km)
- Vikarabad (70 km)
- Medak Fort & Cathedral (95 km)

## Features After Migration

- ✅ Distance badges on all destination cards
- ✅ Filter by distance (0-25km, 25-50km, 50-100km)
- ✅ Sort by distance (nearest first)
- ✅ "Get Directions" button with Google Maps
- ✅ All pages work perfectly

## Note

The code has been updated to handle the missing column gracefully, so the error won't appear anymore. However, you still need to run the migration to:
1. Add the column
2. Delete old destinations
3. Add the 12 new Hyderabad destinations

---

**Recommended:** Use Option 1 (Web Migration) - it's the easiest and shows you progress in real-time!

