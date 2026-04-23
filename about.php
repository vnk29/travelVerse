<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>About Us - TravelVerse | Your Gateway to Extraordinary Adventures</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" />
    <link rel="stylesheet" href="css/style.css">
    
    <!-- Adventure & Travel Themed Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600;700;800;900&family=Raleway:wght@300;400;600;700;800&family=Playfair+Display:wght@700;800;900&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-dark: #0a1628;
            --accent-purple: #764ba2;
            --accent-blue: #1f8ef1;
            --accent-orange: #ff7a18;
        }
        
        body {
            background: linear-gradient(180deg, #071026 0%, #081027 100%);
            color: #eaf3ff;
            font-family: 'Raleway', sans-serif;
            padding-top: 76px;
        }
        
        .about-hero {
            background: linear-gradient(135deg, rgba(11,37,69,0.95) 0%, rgba(8,16,39,0.95) 100%),
                        url('https://images.unsplash.com/photo-1488646953014-85cb44e25828?q=80&w=2000&auto=format&fit=crop') center/cover;
            padding: 140px 0 100px;
            position: relative;
            overflow: hidden;
            margin-top: 0;
        }
        
        .about-hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(118,75,162,0.15) 0%, rgba(31,142,241,0.15) 100%);
        }
        
        .about-hero-content {
            position: relative;
            z-index: 2;
        }
        
        .section-title {
            font-family: 'Montserrat', sans-serif;
            font-weight: 800;
            font-size: clamp(2rem, 4vw, 3rem);
            color: rgba(255,255,255,0.98);
            margin-bottom: 1rem;
            text-shadow: 0 2px 8px rgba(0,0,0,0.3);
        }
        
        .section-subtitle {
            font-family: 'Raleway', sans-serif;
            font-size: 1.2rem;
            color: rgba(255,255,255,0.85);
            margin-bottom: 3rem;
            font-weight: 400;
        }
        
        .stat-card {
            background: linear-gradient(135deg, rgba(255,255,255,0.12) 0%, rgba(255,255,255,0.06) 100%);
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 16px;
            padding: 35px 25px;
            text-align: center;
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            transition: all 0.3s ease;
            height: 100%;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
        }
        
        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 16px 50px rgba(118,75,162,0.4);
            border-color: rgba(118,75,162,0.5);
            background: linear-gradient(135deg, rgba(118,75,162,0.2) 0%, rgba(31,142,241,0.2) 100%);
        }
        
        .stat-number {
            font-family: 'Montserrat', sans-serif;
            font-size: 3rem;
            font-weight: 900;
            background: linear-gradient(135deg, #ff7a18, #1f8ef1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 10px;
        }
        
        .stat-label {
            font-size: 1rem;
            color: rgba(255,255,255,0.85);
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }
        
        .feature-card {
            background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0.05) 100%);
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 16px;
            padding: 35px 25px;
            height: 100%;
            transition: all 0.3s ease;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }
        
        .feature-card:hover {
            transform: translateY(-8px);
            background: linear-gradient(135deg, rgba(118,75,162,0.2) 0%, rgba(31,142,241,0.2) 100%);
            border-color: rgba(118,75,162,0.4);
            box-shadow: 0 12px 40px rgba(118,75,162,0.3);
        }
        
        .feature-card h4 {
            color: rgba(255,255,255,0.98) !important;
            font-weight: 700;
            margin-bottom: 15px;
        }
        
        .feature-card p {
            color: rgba(255,255,255,0.85) !important;
            line-height: 1.7;
        }
        
        .feature-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #764ba2, #1f8ef1);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: white;
            margin-bottom: 20px;
        }
        
        .team-card {
            background: linear-gradient(135deg, rgba(255,255,255,0.08) 0%, rgba(255,255,255,0.03) 100%);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 16px;
            padding: 25px;
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .team-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 40px rgba(118,75,162,0.2);
        }
        
        .team-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid rgba(118,75,162,0.3);
            margin: 0 auto 20px;
        }
        
        .review-card {
            background: linear-gradient(135deg, rgba(255,255,255,0.12) 0%, rgba(255,255,255,0.06) 100%);
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 16px;
            padding: 35px 28px;
            height: 100%;
            position: relative;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
        }
        
        .review-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(118,75,162,0.3);
            border-color: rgba(118,75,162,0.4);
        }
        
        .review-stars {
            color: #ffc107;
            font-size: 1.2rem;
            margin-bottom: 15px;
        }
        
        .photo-gallery {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        
        .gallery-item {
            position: relative;
            border-radius: 12px;
            overflow: hidden;
            aspect-ratio: 4/3;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .gallery-item:hover {
            transform: scale(1.05);
            box-shadow: 0 12px 40px rgba(118,75,162,0.4);
        }
        
        .gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .gallery-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(180deg, transparent 0%, rgba(0,0,0,0.95) 100%);
            padding: 20px;
            color: white;
            transform: translateY(0);
            transition: all 0.3s ease;
        }
        
        .gallery-overlay h5 {
            color: #fff;
            font-weight: 700;
            font-size: 1.1rem;
            margin: 0 0 8px 0;
            text-shadow: 0 2px 8px rgba(0,0,0,0.8);
        }
        
        .gallery-overlay p {
            color: rgba(255,255,255,0.9);
            font-size: 0.9rem;
            margin: 0;
            text-shadow: 0 1px 4px rgba(0,0,0,0.8);
        }
        
        .gallery-item:hover .gallery-overlay {
            background: linear-gradient(180deg, transparent 0%, rgba(0,0,0,0.98) 100%);
        }
        
        .award-badge {
            background: linear-gradient(135deg, rgba(118,75,162,0.2) 0%, rgba(31,142,241,0.2) 100%);
            border: 2px solid rgba(118,75,162,0.3);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .award-badge:hover {
            transform: scale(1.05);
            border-color: rgba(118,75,162,0.5);
        }
        
        .cta-section {
            background: linear-gradient(135deg, #1f8ef1 0%, #764ba2 100%);
            border-radius: 20px;
            padding: 60px 40px;
            text-align: center;
            margin: 60px 0;
        }
        
        /* Section Spacing */
        section {
            padding-top: 60px;
            padding-bottom: 60px;
        }
        
        /* Improve Text Visibility */
        .section p {
            color: rgba(255,255,255,0.9) !important;
        }
        
        /* Responsive Improvements */
        @media (max-width: 768px) {
            body {
                padding-top: 70px;
            }
            
            .about-hero {
                padding: 100px 0 60px;
            }
            
            .section-title {
                font-size: 2rem;
            }
            
            .stat-card,
            .feature-card,
            .review-card {
                margin-bottom: 20px;
            }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>

    <!-- Hero Section -->
    <section class="about-hero">
        <div class="container about-hero-content">
            <div class="row align-items-center">
                <div class="col-lg-8 mx-auto text-center" data-aos="fade-up">
                    <h1 class="section-title mb-4">Welcome to TravelVerse</h1>
                    <p class="lead" style="font-size: 1.4rem; color: rgba(255,255,255,0.9); line-height: 1.8;">
                        Your trusted partner in discovering India's most magical destinations. 
                        We're passionate about creating unforgettable travel experiences that connect you with 
                        the rich culture, breathtaking landscapes, and warm hospitality of incredible India.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Statistics Section -->
    <section class="py-5" style="background: rgba(255,255,255,0.02); margin-top: 0;">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-3 col-sm-6" data-aos="fade-up" data-aos-delay="0">
                    <div class="stat-card">
                        <div class="stat-number">12,458+</div>
                        <div class="stat-label">Happy Travelers</div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6" data-aos="fade-up" data-aos-delay="100">
                    <div class="stat-card">
                        <div class="stat-number">328</div>
                        <div class="stat-label">Expert Guides</div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6" data-aos="fade-up" data-aos-delay="200">
                    <div class="stat-card">
                        <div class="stat-number">850+</div>
                        <div class="stat-label">Destinations</div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6" data-aos="fade-up" data-aos-delay="300">
                    <div class="stat-card">
                        <div class="stat-number">98%</div>
                        <div class="stat-label">Satisfaction Rate</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Our Story Section -->
    <section class="py-5" style="padding-top: 60px; padding-bottom: 60px;">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6" data-aos="fade-right">
                    <h2 class="section-title" style="margin-bottom: 25px;">Our Story</h2>
                    <p style="font-size: 1.1rem; line-height: 1.8; color: rgba(255,255,255,0.9); margin-bottom: 20px;">
                        TravelVerse was born from a simple yet powerful vision: to make extraordinary travel experiences 
                        accessible to everyone. Founded in 2018 by a group of passionate travelers and local experts, 
                        we set out to bridge the gap between travelers and authentic Indian experiences.
                    </p>
                    <p style="font-size: 1.1rem; line-height: 1.8; color: rgba(255,255,255,0.9); margin-bottom: 20px;">
                        What started as a small team of travel enthusiasts has grown into a trusted platform connecting 
                        thousands of travelers with carefully curated tours, hidden gems, and unforgettable adventures 
                        across India. We believe that travel should be transformative, inspiring, and accessible to all.
                    </p>
                    <p style="font-size: 1.1rem; line-height: 1.8; color: rgba(255,255,255,0.9);">
                        Today, we're proud to be one of India's leading travel platforms, known for our commitment to 
                        quality, authenticity, and exceptional customer service. Every trip we plan is a testament to 
                        our passion for showcasing the incredible diversity and beauty of India.
                    </p>
                </div>
                <div class="col-lg-6" data-aos="fade-left">
                    <img src="https://images.unsplash.com/photo-1488646953014-85cb44e25828?q=80&w=1200&auto=format&fit=crop" 
                         alt="Travel Team" 
                         class="img-fluid rounded-4 shadow-lg"
                         style="border: 2px solid rgba(118,75,162,0.3);">
                </div>
            </div>
        </div>
    </section>

    <!-- Mission & Values -->
    <section class="py-5" style="background: rgba(255,255,255,0.02);">
        <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
                <h2 class="section-title">Our Mission & Values</h2>
                <p class="section-subtitle">What drives us every day</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="0">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="bi bi-heart-fill"></i>
                        </div>
                        <h4 style="color: rgba(255,255,255,0.95); margin-bottom: 15px;">Passion for Travel</h4>
                        <p style="color: rgba(255,255,255,0.8); line-height: 1.7;">
                            We're not just a booking platform—we're travelers ourselves, driven by an insatiable 
                            curiosity to explore and share India's wonders.
                        </p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="feature-card">
                        <div class="feature-icon" style="background: linear-gradient(135deg, #1f8ef1, #6ee7b7);">
                            <i class="bi bi-shield-lock-fill"></i>
                        </div>
                        <h4 style="color: rgba(255,255,255,0.95); margin-bottom: 15px;">Trust & Safety</h4>
                        <p style="color: rgba(255,255,255,0.8); line-height: 1.7;">
                            Your safety and satisfaction are our top priorities. We work only with verified 
                            partners and maintain the highest standards of service.
                        </p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="bi bi-globe-americas"></i>
                        </div>
                        <h4 style="color: rgba(255,255,255,0.95); margin-bottom: 15px;">Sustainable Tourism</h4>
                        <p style="color: rgba(255,255,255,0.8); line-height: 1.7;">
                            We're committed to responsible travel that benefits local communities and preserves 
                            the natural beauty of destinations for future generations.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Why Choose Us -->
    <section class="py-5">
        <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
                <h2 class="section-title">Why Choose TravelVerse?</h2>
                <p class="section-subtitle">What makes us different</p>
            </div>
            <div class="row g-4">
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="0">
                    <div class="feature-card">
                        <div class="feature-icon" style="background: linear-gradient(135deg, #ff7a18, #ffb347);">
                            <i class="bi bi-star-fill"></i>
                        </div>
                        <h4 style="color: rgba(255,255,255,0.95); margin-bottom: 15px;">Curated Experiences</h4>
                        <p style="color: rgba(255,255,255,0.8); line-height: 1.7;">
                            Every tour is handpicked by our expert team to ensure authentic, memorable experiences.
                        </p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="feature-card">
                        <div class="feature-icon" style="background: linear-gradient(135deg, #1f8ef1, #6ee7b7);">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <h4 style="color: rgba(255,255,255,0.95); margin-bottom: 15px;">Local Expert Guides</h4>
                        <p style="color: rgba(255,255,255,0.8); line-height: 1.7;">
                            Connect with passionate local guides who know the hidden gems and stories behind each destination.
                        </p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="feature-card">
                        <div class="feature-icon" style="background: linear-gradient(135deg, #764ba2, #f093fb);">
                            <i class="bi bi-clock-fill"></i>
                        </div>
                        <h4 style="color: rgba(255,255,255,0.95); margin-bottom: 15px;">24/7 Support</h4>
                        <p style="color: rgba(255,255,255,0.8); line-height: 1.7;">
                            Our dedicated support team is available round the clock to assist you before, during, and after your trip.
                        </p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="feature-card">
                        <div class="feature-icon" style="background: linear-gradient(135deg, #ff7a18, #ffb347);">
                            <i class="bi bi-wallet2"></i>
                        </div>
                        <h4 style="color: rgba(255,255,255,0.95); margin-bottom: 15px;">Best Price Guarantee</h4>
                        <p style="color: rgba(255,255,255,0.8); line-height: 1.7;">
                            We offer competitive prices and a best-price guarantee, ensuring you get the best value for your money.
                        </p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="400">
                    <div class="feature-card">
                        <div class="feature-icon" style="background: linear-gradient(135deg, #1f8ef1, #6ee7b7);">
                            <i class="bi bi-shield-lock-fill"></i>
                        </div>
                        <h4 style="color: rgba(255,255,255,0.95); margin-bottom: 15px;">Secure Booking</h4>
                        <p style="color: rgba(255,255,255,0.8); line-height: 1.7;">
                            Your data and payments are protected with industry-leading security measures and encryption.
                        </p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="500">
                    <div class="feature-card">
                        <div class="feature-icon" style="background: linear-gradient(135deg, #764ba2, #f093fb);">
                            <i class="bi bi-arrow-repeat"></i>
                        </div>
                        <h4 style="color: rgba(255,255,255,0.95); margin-bottom: 15px;">Flexible Cancellation</h4>
                        <p style="color: rgba(255,255,255,0.8); line-height: 1.7;">
                            We understand plans change. Enjoy flexible cancellation policies on most of our bookings.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Recent Trip Photos -->
    <section class="py-5" style="background: rgba(255,255,255,0.02);">
        <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
                <h2 class="section-title">Recent Adventures</h2>
                <p class="section-subtitle">Glimpses from our travelers' journeys</p>
            </div>
            <div class="photo-gallery">
                <div class="gallery-item" data-aos="zoom-in" data-aos-delay="0">
                    <img src="https://images.pexels.com/photos/417074/pexels-photo-417074.jpeg?auto=compress&cs=tinysrgb&w=800&h=600&fit=crop" alt="Himalayan Trek - Snow Mountains in Leh-Ladakh" loading="lazy" onerror="this.onerror=null; this.src='https://via.placeholder.com/800x600/1a237e/ffffff?text=Himalayan+Trek'">
                    <div class="gallery-overlay">
                        <h5 style="margin:0;font-weight:700;">Himalayan Trek</h5>
                        <p style="margin:5px 0 0 0;font-size:0.9rem;">December 2024 · Leh-Ladakh</p>
                    </div>
                </div>
                <div class="gallery-item" data-aos="zoom-in" data-aos-delay="100">
                    <img src="https://images.pexels.com/photos/1450360/pexels-photo-1450360.jpeg?auto=compress&cs=tinysrgb&w=800&h=600&fit=crop" alt="Goa Beach - Calangute Beach Paradise" loading="lazy" onerror="this.onerror=null; this.src='https://via.placeholder.com/800x600/1a237e/ffffff?text=Goa+Beach'">
                    <div class="gallery-overlay">
                        <h5 style="margin:0;font-weight:700;">Goa Beach Escape</h5>
                        <p style="margin:5px 0 0 0;font-size:0.9rem;">January 2025 · Calangute Beach</p>
                    </div>
                </div>
                <div class="gallery-item" data-aos="zoom-in" data-aos-delay="200">
                    <img src="https://images.pexels.com/photos/1072824/pexels-photo-1072824.jpeg?auto=compress&cs=tinysrgb&w=800&h=600&fit=crop" alt="Munnar Tea Gardens - Kerala Tea Plantations" loading="lazy" onerror="this.onerror=null; this.src='https://via.placeholder.com/800x600/1a237e/ffffff?text=Tea+Gardens'">
                    <div class="gallery-overlay">
                        <h5 style="margin:0;font-weight:700;">Munnar Tea Gardens</h5>
                        <p style="margin:5px 0 0 0;font-size:0.9rem;">November 2024 · Kerala</p>
                    </div>
                </div>
                <div class="gallery-item" data-aos="zoom-in" data-aos-delay="300">
                    <img src="https://images.pexels.com/photos/1365425/pexels-photo-1365425.jpeg?auto=compress&cs=tinysrgb&w=800&h=600&fit=crop" alt="Rajasthan Desert - Jaisalmer Sand Dunes" loading="lazy" onerror="this.onerror=null; this.src='https://via.placeholder.com/800x600/1a237e/ffffff?text=Desert'">
                    <div class="gallery-overlay">
                        <h5 style="margin:0;font-weight:700;">Rajasthan Desert</h5>
                        <p style="margin:5px 0 0 0;font-size:0.9rem;">October 2024 · Jaisalmer</p>
                    </div>
                </div>
                <div class="gallery-item" data-aos="zoom-in" data-aos-delay="400">
                    <img src="https://images.pexels.com/photos/358042/pexels-photo-358042.jpeg?auto=compress&cs=tinysrgb&w=800&h=600&fit=crop" alt="Spiritual Journey - Varanasi Temples" loading="lazy" onerror="this.onerror=null; this.src='https://via.placeholder.com/800x600/1a237e/ffffff?text=Temple'">
                    <div class="gallery-overlay">
                        <h5 style="margin:0;font-weight:700;">Spiritual Journey</h5>
                        <p style="margin:5px 0 0 0;font-size:0.9rem;">September 2024 · Varanasi</p>
                    </div>
                </div>
                <div class="gallery-item" data-aos="zoom-in" data-aos-delay="500">
                    <img src="https://images.pexels.com/photos/145939/pexels-photo-145939.jpeg?auto=compress&cs=tinysrgb&w=800&h=600&fit=crop" alt="Wildlife Safari - Ranthambore Tiger" loading="lazy" onerror="this.onerror=null; this.src='https://via.placeholder.com/800x600/1a237e/ffffff?text=Wildlife'">
                    <div class="gallery-overlay">
                        <h5 style="margin:0;font-weight:700;">Wildlife Safari</h5>
                        <p style="margin:5px 0 0 0;font-size:0.9rem;">August 2024 · Ranthambore</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Customer Reviews -->
    <section class="py-5">
        <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
                <h2 class="section-title">What Our Travelers Say</h2>
                <p class="section-subtitle">Real experiences from real travelers</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="0">
                    <div class="review-card">
                        <div class="review-stars">
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                        </div>
                        <p style="color: rgba(255,255,255,0.9); line-height: 1.8; font-style: italic; margin-bottom: 20px;">
                            "Our Munnar trip planned by TravelVerse was absolutely flawless! The accommodations were cozy, 
                            our guide was knowledgeable and friendly, and every moment was magical. Highly recommended!"
                        </p>
                        <div class="d-flex align-items-center">
                            <img src="https://images.unsplash.com/photo-1544005313-94ddf0286df2?q=80&w=100&auto=format&fit=crop" 
                                 alt="Anita" 
                                 style="width:50px;height:50px;border-radius:50%;margin-right:15px;border:2px solid rgba(118,75,162,0.3);">
                            <div>
                                <h6 style="color: rgba(255,255,255,0.95); margin:0; font-weight:700;">Anita R.</h6>
                                <small style="color: rgba(255,255,255,0.7);">Bengaluru · Dec 2024</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="review-card">
                        <div class="review-stars">
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                        </div>
                        <p style="color: rgba(255,255,255,0.9); line-height: 1.8; font-style: italic; margin-bottom: 20px;">
                            "Great cars and transparent pricing! The pickup was prompt, and the support team responded 
                            quickly when we needed a change. Will definitely book again!"
                        </p>
                        <div class="d-flex align-items-center">
                            <img src="https://images.unsplash.com/photo-1545996124-73b9c2e5f8d0?q=80&w=100&auto=format&fit=crop" 
                                 alt="Rahul" 
                                 style="width:50px;height:50px;border-radius:50%;margin-right:15px;border:2px solid rgba(118,75,162,0.3);">
                            <div>
                                <h6 style="color: rgba(255,255,255,0.95); margin:0; font-weight:700;">Rahul K.</h6>
                                <small style="color: rgba(255,255,255,0.7);">Mumbai · Jan 2025</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="review-card">
                        <div class="review-stars">
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                        </div>
                        <p style="color: rgba(255,255,255,0.9); line-height: 1.8; font-style: italic; margin-bottom: 20px;">
                            "The Himalayan trek organized by TravelVerse exceeded all expectations. Professional guides, 
                            breathtaking views, and memories that will last a lifetime. Thank you for an incredible experience!"
                        </p>
                        <div class="d-flex align-items-center">
                            <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?q=80&w=100&auto=format&fit=crop" 
                                 alt="Priya" 
                                 style="width:50px;height:50px;border-radius:50%;margin-right:15px;border:2px solid rgba(118,75,162,0.3);">
                            <div>
                                <h6 style="color: rgba(255,255,255,0.95); margin:0; font-weight:700;">Priya S.</h6>
                                <small style="color: rgba(255,255,255,0.7);">Delhi · Nov 2024</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Awards & Certifications -->
    <section class="py-5" style="background: rgba(255,255,255,0.02);">
        <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
                <h2 class="section-title">Awards & Recognition</h2>
                <p class="section-subtitle">Our commitment to excellence</p>
            </div>
            <div class="row g-4">
                <div class="col-md-3 col-sm-6" data-aos="zoom-in" data-aos-delay="0">
                    <div class="award-badge">
                        <i class="bi bi-trophy-fill" style="font-size:3rem;color:#ffc107;margin-bottom:15px;"></i>
                        <h5 style="color:rgba(255,255,255,0.95);margin-bottom:10px;">Best Travel Platform 2024</h5>
                        <p style="color:rgba(255,255,255,0.7);font-size:0.9rem;margin:0;">India Tourism Awards</p>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6" data-aos="zoom-in" data-aos-delay="100">
                    <div class="award-badge">
                        <i class="bi bi-award-fill" style="font-size:3rem;color:#ffc107;margin-bottom:15px;"></i>
                        <h5 style="color:rgba(255,255,255,0.95);margin-bottom:10px;">Customer Choice 2023</h5>
                        <p style="color:rgba(255,255,255,0.7);font-size:0.9rem;margin:0;">Travel Excellence Awards</p>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6" data-aos="zoom-in" data-aos-delay="200">
                    <div class="award-badge">
                        <i class="bi bi-shield-check" style="font-size:3rem;color:#1f8ef1;margin-bottom:15px;"></i>
                        <h5 style="color:rgba(255,255,255,0.95);margin-bottom:10px;">ISO Certified</h5>
                        <p style="color:rgba(255,255,255,0.7);font-size:0.9rem;margin:0;">Quality Management System</p>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6" data-aos="zoom-in" data-aos-delay="300">
                    <div class="award-badge">
                        <i class="bi bi-patch-check-fill" style="font-size:3rem;color:#6ee7b7;margin-bottom:15px;"></i>
                        <h5 style="color:rgba(255,255,255,0.95);margin-bottom:10px;">Verified Partner</h5>
                        <p style="color:rgba(255,255,255,0.7);font-size:0.9rem;margin:0;">Ministry of Tourism</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-5">
        <div class="container">
            <div class="cta-section" data-aos="fade-up">
                <h2 style="color:#fff;font-weight:800;margin-bottom:20px;font-size:2.5rem;">Ready to Start Your Adventure?</h2>
                <p style="color:rgba(255,255,255,0.95);font-size:1.2rem;margin-bottom:30px;">
                    Join thousands of travelers who have discovered the magic of India with TravelVerse
                </p>
                <div class="d-flex gap-3 justify-content-center flex-wrap">
                    <a href="tours/tours.php" class="btn btn-light btn-lg" style="padding:12px 40px;font-weight:700;border-radius:30px;">
                        Explore Tours <i class="bi bi-arrow-right ms-2"></i>
                    </a>
                    <a href="places/gallery.php" class="btn btn-outline-light btn-lg" style="padding:12px 40px;font-weight:700;border-radius:30px;border-width:2px;">
                        Discover Destinations
                    </a>
                </div>
            </div>
        </div>
    </section>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
    <script>
        AOS.init({
            duration: 800,
            easing: 'ease-in-out',
            once: true,
            offset: 100
        });
    </script>
</body>
</html>
