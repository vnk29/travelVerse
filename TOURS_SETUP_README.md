# TravelVerse Tours System - Setup Guide

This guide will help you set up the comprehensive tours system with 6 Indian tour packages.

## Features

✅ **6 Popular Indian Tour Packages:**
1. Golden Triangle Tour (Delhi → Agra → Jaipur) - 5D/4N - ₹12,999
2. Kerala Backwaters & Beaches - 6D/5N - ₹18,499
3. Goa Beach Holiday - 4D/3N - ₹9,999
4. Himalayan Adventure (Manali-Leh) - 7D/6N - ₹24,999
5. Rajasthan Royal Heritage - 8D/7N - ₹22,499
6. Andaman Islands Escape - 5D/4N - ₹16,999

✅ **Tour Listing Page** (`tours/tours.php`)
- Beautiful grid layout with tour cards
- Advanced filters (duration, price, destination, category)
- Search functionality
- Responsive design

✅ **Tour Detail Page** (`tours/tour-detail.php`)
- Hero image carousel
- Day-wise itinerary with expandable timeline
- Tour gallery with lightbox
- Booking section with price calculator
- Reviews section
- Similar tours recommendations
- Share buttons (WhatsApp, Facebook, Twitter)

✅ **Database Schema**
- `tours` - Main tour information
- `tour_itinerary` - Day-wise detailed itinerary
- `tour_images` - Tour images and gallery
- `tour_inclusions` - What's included/excluded

## Setup Instructions

### Option 1: Automated Setup (Recommended)

1. Open your browser and navigate to:
   ```
   http://localhost/tourism/setup_tours_comprehensive.php
   ```

2. The script will automatically:
   - Create all necessary database tables
   - Insert all 6 tour packages with complete data
   - Verify the setup

3. Once complete, visit:
   ```
   http://localhost/tourism/tours/tours.php
   ```

### Option 2: Manual Setup

1. **Create Database Tables:**
   ```sql
   -- Run the SQL file in phpMyAdmin or MySQL command line
   source migrations/setup_comprehensive_tours.sql
   ```

2. **Insert Tour Data:**
   ```sql
   -- Run the SQL file
   source migrations/insert_6_indian_tours_comprehensive.sql
   ```

## Database Structure

### Tours Table
- `tour_id` - Primary key
- `tour_name` - Tour name
- `description` - Full description
- `duration_days` / `duration_nights` - Duration
- `price` - Starting price per person
- `destinations` - Comma-separated destinations
- `highlights` - Key highlights
- `best_season` - Best time to visit
- `category` - Tour type (Heritage, Nature, Beach, Adventure)
- `rating` - Average rating (0-5)
- `reviews_count` - Number of reviews
- `featured_image` - Main image URL
- `is_featured` / `is_bestseller` - Badge flags

### Tour Itinerary Table
- `itinerary_id` - Primary key
- `tour_id` - Foreign key to tours
- `day_number` - Day number (1, 2, 3...)
- `day_title` - Day title
- `morning_activity` - Morning activities
- `afternoon_activity` - Afternoon activities
- `evening_activity` - Evening activities
- `meals` - Meals included
- `accommodation` - Accommodation details
- `travel_distance` - Travel distance (if applicable)
- `images` - Comma-separated image URLs

### Tour Images Table
- `image_id` - Primary key
- `tour_id` - Foreign key to tours
- `image_url` - Image URL
- `image_caption` - Image caption
- `is_featured` - Featured image flag
- `display_order` - Display order

### Tour Inclusions Table
- `inclusion_id` - Primary key
- `tour_id` - Foreign key to tours
- `type` - 'inclusion' or 'exclusion'
- `item` - Item description
- `display_order` - Display order

## File Structure

```
tourism/
├── tours/
│   ├── tours.php              # Tour listing page
│   ├── tour-detail.php        # Tour detail page
│   ├── book-tour.php          # Booking page
│   └── ...
├── migrations/
│   ├── setup_comprehensive_tours.sql           # Database schema
│   └── insert_6_indian_tours_comprehensive.sql # Tour data
├── setup_tours_comprehensive.php               # Setup script
└── TOURS_SETUP_README.md                        # This file
```

## Features Overview

### Tour Listing Page Features
- ✅ Grid layout (2 columns desktop, 1 column mobile)
- ✅ Filter by duration (3-5 days, 5-7 days, 7+ days)
- ✅ Filter by price range
- ✅ Filter by destination
- ✅ Filter by category (Heritage, Nature, Beach, Adventure)
- ✅ Search functionality
- ✅ Tour cards with:
  - Featured image
  - Duration badge
  - Price display
  - Rating stars
  - Highlights list
  - Bestseller/Featured badges

### Tour Detail Page Features
- ✅ Hero image carousel (5-6 images)
- ✅ Tour overview with description
- ✅ Key highlights section
- ✅ Day-wise itinerary with:
  - Expandable/collapsible day cards
  - Timeline design
  - Morning/Afternoon/Evening activities
  - Meals, accommodation, travel distance
  - Day images (2-3 per day)
- ✅ Tour gallery (15-20 images) with lightbox
- ✅ Inclusions & Exclusions lists
- ✅ Booking section with:
  - Date picker
  - Traveler count selector
  - Price calculator
  - Book Now button
- ✅ Reviews section with sample reviews
- ✅ Similar tours recommendations
- ✅ Share buttons (WhatsApp, Facebook, Twitter)

## Styling

The tours system uses:
- **Primary Colors:** Orange (#f97316) and Blue (#3b82f6)
- **Bootstrap 5.3.0** for responsive layout
- **Bootstrap Icons** for icons
- **Custom CSS** for timeline, cards, and animations

## Image Requirements

All tour images use Unsplash URLs for demonstration. In production, you should:
1. Replace with actual tour location images
2. Store images in `/assets/images/tours/[tour-name]/`
3. Use minimum resolution: 1920x1080px for hero, 800x600px for gallery
4. Verify images match actual locations

## Troubleshooting

### Tours not showing?
1. Check if tables were created: `SHOW TABLES;`
2. Check if tours exist: `SELECT COUNT(*) FROM tours;`
3. Verify database connection in `config.php`

### Images not loading?
- Check image URLs in database
- Verify Unsplash URLs are accessible
- Check browser console for errors

### Filters not working?
- Check if category/destination data exists
- Verify GET parameters are being passed
- Check browser console for JavaScript errors

## Next Steps

1. ✅ Run setup script
2. ✅ Visit tours listing page
3. ✅ Test filters and search
4. ✅ View tour details
5. ✅ Customize images and content
6. ✅ Add more tours via admin panel

## Support

For issues or questions, check:
- Database connection settings in `config.php`
- PHP error logs
- Browser console for JavaScript errors

---

**Created for TravelVerse Tourism Platform**
*Last Updated: 2024*





