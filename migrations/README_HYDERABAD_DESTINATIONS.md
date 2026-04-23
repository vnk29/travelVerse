# Hyderabad Destinations Update

This migration updates the TravelVerse destinations database to show only tourist places within 100km of Hyderabad.

## What This Does

1. **Adds `distance_from_hyd` column** to the `places` table to store distance from Hyderabad center (17.3850°N, 78.4867°E)
2. **Deletes all existing destinations** from the database
3. **Inserts 12 new destinations** within 100km of Hyderabad with accurate data

## Destinations Added

1. Ramoji Film City (35 km)
2. Ananthagiri Hills (75 km)
3. Chilkur Balaji Temple (25 km)
4. Sanghi Temple (35 km)
5. Pochampally (50 km)
6. Keesaragutta Temple (45 km)
7. Rachakonda Fort (60 km)
8. Yadagirigutta Temple (60 km)
9. Bhongir Fort (50 km)
10. Kondapur Archaeological Site (20 km)
11. Vikarabad (70 km)
12. Medak Fort & Cathedral (95 km)

## How to Run

### Option 1: Run the PHP Script (Recommended)

```bash
php migrations/populate_hyderabad_destinations.php
```

This script will:
- Automatically add the `distance_from_hyd` column if it doesn't exist
- Delete all existing places
- Insert the 12 new destinations with calculated distances

### Option 2: Run SQL Migration First, Then PHP Script

1. First, run the SQL migration:
```sql
-- Run this in your MySQL client or phpMyAdmin
SOURCE migrations/add_distance_from_hyd.sql;
```

2. Then run the PHP script:
```bash
php migrations/populate_hyderabad_destinations.php
```

## Features Added

### Distance Display
- Distance badges on destination cards
- Distance shown in destination details
- Default sorting by distance (nearest first)

### Filtering
- Filter by distance range: 0-25km, 25-50km, 50-100km
- Filter by category: Temples, Forts, Nature, Cultural, Historical
- Sort by: Distance, Name, Price, Duration

### Directions
- "Get Directions" button on each destination card
- Opens Google Maps with destination coordinates
- Available on both listing and detail pages

## Database Changes

### New Column
- `distance_from_hyd` DECIMAL(5,2) - Distance in kilometers from Hyderabad center

### Index
- `idx_places_distance_hyd` - Index on `distance_from_hyd` for faster queries

## Notes

- All distances are calculated using the Haversine formula
- Images are sourced from Wikimedia Commons (verified photos)
- All destinations are within 100km radius of Hyderabad
- Default sort order is by distance (nearest first)

## Verification

After running the script, verify the data:

```sql
SELECT name, distance_from_hyd, location 
FROM places 
ORDER BY distance_from_hyd ASC;
```

You should see 12 destinations, all within 100km of Hyderabad.

