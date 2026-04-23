# Complete Tours Setup Instructions

## 🎯 Overview
This guide will help you set up the complete Tours system with 6 Indian tour packages, featuring:
- Beautiful tour listing page with filters
- Detailed tour pages with day-wise itinerary timeline
- Multiple accurate images per tour
- Comprehensive descriptions
- Professional UI/UX

## 📋 Step-by-Step Setup

### Step 1: Run Database Schema
First, create the new database tables:

**Option A: Via phpMyAdmin**
1. Open phpMyAdmin
2. Select your `tourism_db` database
3. Go to SQL tab
4. Copy and paste the contents of `migrations/create_tours_schema.sql`
5. Click "Go"

**Option B: Via Browser**
1. Open: `http://localhost/tourism/setup_tours.php`
2. This will automatically create tables and insert tours

### Step 2: Insert Tour Data
After creating tables, insert the 6 tour packages:

**Option A: Via phpMyAdmin**
1. Open SQL tab in phpMyAdmin
2. Copy and paste contents of `migrations/insert_6_indian_tours.sql`
3. Click "Go"

**Option B: Via Browser**
- The `setup_tours.php` script will do this automatically

### Step 3: Verify Setup
1. Visit: `http://localhost/tourism/tours/tours.php`
2. You should see 6 tour cards
3. Click any tour to see the detailed page

## 📦 What's Included

### 6 Tour Packages:
1. **Golden Triangle Tour** - 5D/4N - ₹12,999
2. **Kerala Backwaters & Beaches** - 6D/5N - ₹18,499
3. **Goa Beach Holiday** - 4D/3N - ₹9,999
4. **Himalayan Adventure (Manali-Leh)** - 7D/6N - ₹24,999
5. **Rajasthan Royal Heritage** - 8D/7N - ₹22,499
6. **Andaman Islands Escape** - 5D/4N - ₹16,999

### Features:
✅ Day-wise detailed itinerary with timeline UI
✅ Multiple images per tour (5+ images)
✅ Comprehensive descriptions (500+ words each)
✅ Inclusions/Exclusions lists
✅ Filters (duration, price, destination, category)
✅ Rating and reviews
✅ Price calculator
✅ Responsive design
✅ Beautiful timeline UI for itinerary

## 🎨 Pages Created

1. **tours/tours.php** - Tour listing page with filters
2. **tours/tour-detail.php** - Detailed tour page with timeline itinerary
3. **migrations/create_tours_schema.sql** - Database schema
4. **migrations/insert_6_indian_tours.sql** - Tour data

## 🔧 Troubleshooting

### If tours don't appear:
1. Check if tables were created: Run `SHOW TABLES;` in phpMyAdmin
2. Check if tours exist: Run `SELECT COUNT(*) FROM tours;`
3. Verify schema: Check if `tour_id` column exists

### If images don't load:
- Images are loaded from Unsplash (online)
- Ensure internet connection
- Images will load automatically

### If itinerary doesn't show:
- Check if `tour_itinerary` table exists
- Verify data was inserted: `SELECT COUNT(*) FROM tour_itinerary;`

## 📝 Next Steps

After setup is complete:
1. ✅ Tours will appear on `tours/tours.php`
2. ✅ Click any tour to see detailed page
3. ✅ Users can filter, search, and book tours
4. ✅ All images and descriptions are ready

## 🎯 Quick Setup (Recommended)

**Just run this in your browser:**
```
http://localhost/tourism/setup_tours.php
```

This will:
- Create all tables
- Insert all 6 tours
- Insert all itinerary data
- Insert all images
- Insert all inclusions/exclusions
- Show verification

**That's it! Your tours are ready!** 🎉

