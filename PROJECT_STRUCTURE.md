# TravelVerse Tourism Platform - Project Structure

## 📁 Complete Project Directory Structure

```
tourism/
│
├── 📄 Root Files
│   ├── index.php                          # Main landing page
│   ├── landing.php                        # Landing page
│   ├── about.php                          # About page
│   ├── checkout.php                       # Checkout page
│   ├── config.php                         # Main database configuration
│   ├── functions.php                      # Global utility functions
│   ├── components-showcase.php            # UI components showcase
│   ├── check_places.php                   # Places validation script
│   ├── check_and_setup_tours.php          # Tours setup checker
│   ├── checkout.php                       # Payment checkout
│   │
│   ├── 🔧 Setup & Migration Scripts
│   ├── setup_admin.php                    # Admin user setup
│   ├── setup_tours.php                    # Tours setup script
│   ├── setup_tours_comprehensive.php      # Comprehensive tours setup
│   ├── setup_tours_comprehensive_fixed.php # Fixed tours setup
│   ├── setup_6_indian_tours.php           # 6 Indian tours setup
│   ├── run-migrations.php                 # Migration runner
│   ├── run_payment_migration.php          # Payment migration runner
│   ├── create-wishlist-table.php          # Wishlist table creator
│   ├── execute_delete_tours.php           # Delete tours script
│   ├── fix_tours_now.php                  # Tour fixes
│   ├── fix_goa_duplicates_now.php         # Goa duplicates fix
│   ├── fix_duplicate_goa_tours.php        # Goa duplicates fix
│   ├── insert_tours_now.php               # Insert tours script
│   ├── remove_tours_now.php               # Remove tours script
│   ├── test_and_fix_tours.php             # Test and fix tours
│   │
│   ├── 📚 Documentation
│   ├── TOURS_SETUP_README.md              # Tours setup guide
│   ├── ADMIN_SETUP.md                     # Admin setup guide
│   ├── CARS_SETUP.md                      # Cars setup guide
│   ├── HYDERABAD_SETUP.md                 # Hyderabad setup guide
│   ├── SETUP_INSTRUCTIONS.md              # General setup instructions
│   ├── SETUP_TOURS_INSTRUCTIONS.md        # Tours setup instructions
│   ├── SETUP_6_TOURS_GUIDE.md             # 6 tours setup guide
│   ├── PAYMENT_APPROVAL_SETUP.md          # Payment approval setup
│   ├── PAYMENT_CANCELLATION_FEATURE.md    # Payment cancellation guide
│   ├── TOURS_SETUP_COMPLETE.md            # Tours setup completion
│   ├── TOUR_IMPROVEMENTS_SUMMARY.md        # Tour improvements summary
│   ├── HEADER_FIX_SUMMARY.md              # Header fix summary
│   ├── HYDERABAD_DESTINATIONS_UPDATE_SUMMARY.md # Hyderabad destinations update
│   ├── RUN_MIGRATION_NOW.md               # Migration instructions
│   ├── DEPLOYMENT.txt                     # Deployment guide
│   │
│   ├── ⚙️ Configuration Files
│   ├── netlify.toml                        # Netlify configuration
│   ├── vercel.json                        # Vercel configuration
│   ├── run.ps1                            # PowerShell runner script
│   │
│   └── 📦 Archives
│       └── backup_modified_files_2025-11-14.zip # Backup archive
│
├── 📁 admin/                              # Admin Panel
│   ├── index.php                          # Admin login/index
│   ├── index.jsp                          # Admin JSP index (legacy)
│   ├── dashboard.php                      # Admin dashboard
│   ├── dashboard.jsp                      # Admin JSP dashboard (legacy)
│   │
│   ├── 📁 Management Pages
│   ├── manage-users.php                   # User management
│   ├── manage-bookings.php                # Booking management
│   ├── manage-bookings.jsp                # JSP booking management (legacy)
│   ├── manage-cancellations.php           # Cancellation management
│   ├── manage-tours.php                   # Tour management
│   ├── manage-tours.jsp                   # JSP tour management (legacy)
│   ├── manage-places.php                  # Places management
│   ├── manage-places.jsp                  # JSP places management (legacy)
│   ├── manage-cars.php                    # Car rental management
│   ├── manage-cars.jsp                    # JSP car management (legacy)
│   ├── pending-payments.php               # Pending payments management
│   ├── delete-all-destinations.php        # Delete destinations utility
│   │
│   ├── 📁 includes/
│   │   └── sidebar.php                    # Admin sidebar component
│   │
│   ├── 📁 css/
│   │   └── admin-sidebar.css              # Admin sidebar styles
│   │
│   ├── 📁 legacy_jsp/                     # Legacy JSP files
│   │   ├── dashboard.jsp
│   │   ├── index.jsp
│   │   ├── manage-bookings.jsp
│   │   ├── manage-cars.jsp
│   │   ├── manage-places.jsp
│   │   ├── manage-tours.jsp
│   │   └── WEB-INF-web.xml
│   │
│   └── 📁 WEB-INF/                        # JSP configuration
│       ├── web.xml                        # JSP web configuration
│       └── lib/                           # JSP libraries
│
├── 📁 api/                                # API Endpoints
│   ├── destinations.php                   # Destinations API
│   ├── nearby-places.php                  # Nearby places API
│   ├── weather.php                        # Weather API
│   ├── send-email.php                     # Email sending API
│   │
│   ├── 💳 Payment APIs
│   ├── process-payment.php                # Process payment
│   ├── submit-payment.php                 # Submit payment
│   ├── verify-payment.php                 # Verify payment
│   ├── confirm-payment.php                # Confirm payment
│   ├── cancel-pending-payment.php         # Cancel pending payment
│   ├── request-payment-cancellation.php   # Request payment cancellation
│   └── auto-cancel-expired-payments.php   # Auto-cancel expired payments
│
├── 📁 tours/                              # Tours Module
│   ├── tours.php                          # Tour listing page
│   ├── tour-detail.php                    # Individual tour details
│   ├── book-tour.php                      # Tour booking page
│   ├── check-availability.php             # Availability checker
│   ├── tour-map.php                       # Tour map view
│   └── weather.php                        # Tour weather info
│
├── 📁 places/                             # Tourist Places Module
│   ├── find-places.php                    # Find places page
│   ├── place-details.php                  # Place details page
│   ├── search-places.php                  # Search places
│   ├── filter-places.php                  # Filter places
│   └── gallery.php                        # Places gallery
│
├── 📁 cars/                               # Car Rental Module
│   ├── list.php                           # Car listing page
│   ├── car-details.php                    # Car details page
│   └── book-car.php                       # Car booking page
│
├── 📁 user/                               # User Module
│   ├── login.php                          # User login
│   ├── register.php                       # User registration
│   ├── logout.php                         # User logout
│   ├── dashboard.php                      # User dashboard
│   ├── profile.php                        # User profile
│   ├── settings.php                       # User settings
│   ├── my-bookings.php                    # User bookings
│   ├── my-trips.php                       # User trips
│   ├── wishlist.php                       # User wishlist
│   ├── reviews.php                        # User reviews
│   ├── cancel-booking.php                 # Cancel booking
│   ├── create-missing-tables.php          # Create missing tables
│   │
│   └── 📁 api/                            # User API endpoints
│       ├── add-wishlist.php               # Add to wishlist
│       ├── remove-wishlist.php            # Remove from wishlist
│       ├── check-wishlist.php             # Check wishlist status
│       └── download-invoice.php           # Download invoice
│
├── 📁 config/                             # Configuration Files
│   ├── email-config.php                   # Email service configuration
│   ├── google-maps-config.php             # Google Maps API config
│   ├── payment-config.php                 # Payment gateway config
│   └── weather-config.php                 # Weather API config
│
├── 📁 includes/                           # Shared Includes
│   ├── db.php                             # Database connection
│   ├── header.php                         # Site header
│   ├── footer.php                         # Site footer
│   ├── hero.php                           # Hero section
│   ├── hero-video.php                     # Hero video section
│   └── email-integration.php              # Email integration functions
│
├── 📁 css/                                # Stylesheets
│   ├── style.css                          # Main stylesheet
│   ├── auth.css                           # Authentication styles
│   ├── responsive.css                     # Responsive styles
│   └── header-adaptive.css                # Adaptive header styles
│
├── 📁 js/                                 # JavaScript Files
│   ├── script.js                          # Main JavaScript
│   ├── validation.js                     # Form validation
│   ├── hero.js                            # Hero section scripts
│   └── jquery.min.js                      # jQuery library
│
├── 📁 images/                             # Image Assets
│   ├── 📁 general/
│   │   └── logo.svg                       # Site logo
│   ├── 📁 tourist-places/                 # Tourist place images
│   ├── 📁 cars/                           # Car images
│   └── 📁 videos/
│       └── dummy.txt                      # Video placeholder
│
├── 📁 uploads/                            # User Uploads
│   ├── 📁 cars/                           # Uploaded car images
│   │   ├── car_1_*.jpg
│   │   ├── car_2_*.jpg
│   │   ├── car_4_*.jpg
│   │   └── car_5_*.jpg
│   ├── 📁 tours/                          # Uploaded tour images
│   │   ├── tour_6_*.webp
│   │   ├── tour_7_*.jpg
│   │   ├── tour_8_*.jpg
│   │   ├── tour_9_*.jpg
│   │   ├── tour_10_*.jpg
│   │   └── tour_11_*.jpg
│   └── 📁 payment_screenshots/             # Payment proof images
│       ├── payment_1_*.png
│       └── payment_6_*.png
│
├── 📁 migrations/                         # Database Migrations
│   ├── 📄 Schema Files
│   ├── schema.sql                         # Main database schema
│   ├── create_tours_schema.sql            # Tours schema
│   ├── setup_comprehensive_tours.sql      # Comprehensive tours setup
│   ├── setup_comprehensive_tours_fixed.sql # Fixed tours setup
│   ├── expand_tours_comprehensive.sql     # Expand tours schema
│   ├── update_tours_schema.sql            # Update tours schema
│   │
│   ├── 📄 Data Files
│   ├── insert_6_indian_tours.sql          # Insert 6 Indian tours
│   ├── insert_6_indian_tours_comprehensive.sql # Comprehensive 6 tours
│   ├── indian_tours_data.sql              # Indian tours data
│   ├── comprehensive_indian_tours.sql     # Comprehensive Indian tours
│   │
│   ├── 📄 Feature Migrations
│   ├── add_payment_columns.sql            # Add payment columns
│   ├── add_payment_approval_fields.sql    # Payment approval fields
│   ├── add_payment_approval_fields_fixed.sql # Fixed payment approval
│   ├── add_payment_cancellation.sql       # Payment cancellation feature
│   ├── add_wishlist_reviews.sql           # Wishlist and reviews
│   ├── add_admin_role.sql                 # Admin role
│   ├── add_location_to_rental_cars.sql    # Car location field
│   ├── add_distance_from_hyd.sql          # Hyderabad distance field
│   ├── setup_admin_user.sql               # Admin user setup
│   │
│   ├── 📄 Utility Scripts
│   ├── add_payment_columns.php            # PHP payment columns
│   ├── add_payment_approval_fields.php    # PHP payment approval
│   ├── add_hyderabad_distance_column.php  # Hyderabad distance PHP
│   ├── run_migration.php                  # Migration runner
│   ├── run_hyderabad_migration.php        # Hyderabad migration runner
│   ├── populate_hyderabad_destinations.php # Populate Hyderabad data
│   ├── delete_all_bookings.php            # Delete all bookings
│   ├── remove_all_tours.php               # Remove all tours
│   ├── remove_all_tours.sql               # SQL remove tours
│   │
│   └── 📄 Documentation
│       └── README_HYDERABAD_DESTINATIONS.md # Hyderabad destinations guide
│
├── 📁 staging/                            # Staging Environment (duplicate structure)
│   └── [Similar structure to root for staging/testing]
│
└── 📁 ui_screenshots_2025-11-14/          # UI Screenshots
    └── [9 PNG screenshot files]
```

## 🏗️ Architecture Overview

### **Frontend Structure**
- **Root Pages**: Landing, About, Checkout
- **Module Pages**: Tours, Places, Cars, User Dashboard
- **Shared Components**: Header, Footer, Hero sections
- **Styles**: Modular CSS files for different sections
- **Scripts**: jQuery-based JavaScript for interactivity

### **Backend Structure**
- **Admin Panel**: Full CRUD operations for all entities
- **API Endpoints**: RESTful APIs for data operations
- **User Management**: Authentication, profiles, bookings
- **Payment System**: Payment processing, verification, cancellation
- **Database**: MySQL with migration system

### **Key Modules**

#### 1. **Tours Module** (`/tours/`)
- Tour listing with filters
- Detailed tour pages with itineraries
- Booking system
- Weather integration

#### 2. **Places Module** (`/places/`)
- Tourist places discovery
- Search and filter functionality
- Place details and galleries
- Nearby places API

#### 3. **Cars Module** (`/cars/`)
- Car rental listing
- Car details and booking
- Image uploads

#### 4. **User Module** (`/user/`)
- Authentication (login/register)
- Dashboard and profile
- Bookings and trips management
- Wishlist functionality
- Reviews system

#### 5. **Admin Module** (`/admin/`)
- Dashboard and analytics
- User management
- Booking management
- Tour/Place/Car management
- Payment approval system

### **Configuration Files**
- `config.php` - Main database configuration
- `config/email-config.php` - Email service settings
- `config/google-maps-config.php` - Maps API configuration
- `config/payment-config.php` - Payment gateway settings
- `config/weather-config.php` - Weather API configuration

### **Database Migrations**
- Comprehensive migration system in `/migrations/`
- Schema files for table creation
- Data files for initial data population
- Feature-specific migrations
- PHP migration runners

### **File Uploads**
- `/uploads/cars/` - Car images
- `/uploads/tours/` - Tour images
- `/uploads/payment_screenshots/` - Payment proof images

## 🔄 Technology Stack

- **Backend**: PHP (with some legacy JSP files)
- **Database**: MySQL
- **Frontend**: HTML, CSS, JavaScript, jQuery
- **UI Framework**: Bootstrap 5.3.0
- **Icons**: Bootstrap Icons
- **Deployment**: Netlify, Vercel support

## 📝 Notes

- Legacy JSP files exist in `/admin/legacy_jsp/` for backward compatibility
- Staging environment has a duplicate structure in `/staging/`
- Multiple setup scripts available for different features
- Comprehensive documentation in markdown files
- Migration system supports incremental updates

---

**Last Updated**: 2024
**Project**: TravelVerse Tourism Platform


