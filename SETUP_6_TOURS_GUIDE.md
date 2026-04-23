# Setup Guide: 6 Popular Indian Tour Packages

This guide will help you set up 6 comprehensive Indian tour packages for TravelVerse.

## Quick Setup

1. **Run the Setup Script**
   - Open your browser and navigate to: `http://localhost/tourism/setup_6_indian_tours.php`
   - The script will automatically:
     - Create all necessary database tables
     - Insert 6 tour packages with complete details
     - Add day-wise itineraries
     - Add tour images
     - Add inclusions and exclusions

2. **View the Tours**
   - After setup completes, visit: `http://localhost/tourism/tours/tours.php`
   - You should see all 6 tours displayed

## Tour Packages Included

1. **Golden Triangle Tour** (5 Days / 4 Nights) - ₹12,999
   - Delhi → Agra → Jaipur
   - Category: Heritage
   - Featured & Bestseller

2. **Kerala Backwaters & Beaches** (6 Days / 5 Nights) - ₹18,499
   - Cochin → Munnar → Alleppey → Kovalam
   - Category: Nature
   - Featured

3. **Goa Beach Holiday** (4 Days / 3 Nights) - ₹9,999
   - North Goa → South Goa
   - Category: Beach
   - Bestseller

4. **Himalayan Adventure (Manali-Leh)** (7 Days / 6 Nights) - ₹24,999
   - Manali → Rohtang Pass → Leh → Pangong Lake
   - Category: Adventure
   - Featured

5. **Rajasthan Royal Heritage** (8 Days / 7 Nights) - ₹22,499
   - Udaipur → Jaisalmer → Jodhpur → Pushkar
   - Category: Heritage
   - Featured

6. **Andaman Islands Escape** (5 Days / 4 Nights) - ₹16,999
   - Port Blair → Havelock Island → Neil Island
   - Category: Beach

## Features Included

### Each Tour Has:
- ✅ Complete tour description
- ✅ Day-wise detailed itinerary (morning, afternoon, evening activities)
- ✅ Multiple tour images with captions
- ✅ Inclusions and exclusions list
- ✅ Pricing, duration, and destination information
- ✅ Highlights and best season
- ✅ Ratings and reviews count

### Tour Listing Page (`tours/tours.php`)
- Grid layout with tour cards
- Filter by duration, price, destination, category
- Search functionality
- Responsive design

### Tour Detail Page (`tours/tour-detail.php`)
- Hero image carousel
- Detailed day-wise itinerary with expandable cards
- Tour gallery with lightbox
- Booking section with price calculator
- Inclusions/exclusions
- Customer reviews section
- Similar tours recommendations
- Social sharing buttons

## Database Tables Created

- `tours` - Main tour information
- `tour_itinerary` - Day-wise itinerary details
- `tour_images` - Tour images and gallery
- `tour_inclusions` - Inclusions and exclusions

## Troubleshooting

If you encounter any errors:

1. **Database Connection Error**
   - Check your `config.php` or `functions.php` database settings
   - Ensure MySQL is running

2. **Table Already Exists**
   - The script handles this automatically
   - If you want to start fresh, manually delete the tables first

3. **Missing Columns**
   - The code is designed to handle both old and new database schemas
   - It automatically detects which columns exist

## Next Steps

After setup:
1. Visit `tours/tours.php` to see all tours
2. Click on any tour to see detailed information
3. Test the booking functionality (if implemented)
4. Customize tour details as needed

## Notes

- Images are using Unsplash URLs (free stock photos)
- You can replace these with your own images
- All tour data is based on authentic Indian tour packages
- Prices are in Indian Rupees (₹)

---

**Created for TravelVerse Tourism Booking System**





