<?php
// Premium Hero landing section with video background, parallax, and enhanced animations
?>
<section class="hero-landing" data-parallax="true">
    <!-- Premium Video Background with Parallax -->
    <div class="hero-video-background parallax-layer" data-speed="0.5">
        <video autoplay muted loop playsinline id="heroVideo" poster="https://images.pexels.com/photos/1054218/pexels-photo-1054218.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=1">
            <source src="https://sample-videos.com/zip/10/mp4/SampleVideo_1280x720_1mb.mp4" type="video/mp4">
            <source src="https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/BigBuckBunny.mp4" type="video/mp4">
            <source src="https://videos.pexels.com/video-files/2169880/2169880-hd_1920_1080_25fps.mp4" type="video/mp4">
            Your browser does not support the video tag.
        </video>
    </div>

    <!-- Enhanced Video Overlay with Gradient -->
    <div class="video-overlay"></div>

    <!-- Premium Animated Background Shapes -->
    <div class="hero-background-shapes">
        <div class="premium-shape shape-1"></div>
        <div class="premium-shape shape-2"></div>
        <div class="premium-shape shape-3"></div>
        <div class="premium-shape shape-4"></div>
        <div class="premium-shape shape-5"></div>
        <div class="premium-shape shape-6"></div>
    </div>

    <!-- Hero Content with Parallax -->
    <div class="hero-content parallax-layer" data-speed="0.2">
        <div class="hero-text-wrapper">
            <!-- Enhanced Animated Title -->
            <h1 class="hero-landing-title premium-title">
                <span class="typewriter" data-text="Discover Incredible India"></span>
            </h1>

            <!-- Enhanced Animated Subtitle -->
            <p class="hero-landing-subtitle premium-subtitle">
                <span class="word-stagger">Explore</span>
                <span class="word-stagger">breathtaking</span>
                <span class="word-stagger">destinations</span>
                <span class="word-stagger">across</span>
                <span class="word-stagger">India</span>
            </p>

            <!-- Premium Glassmorphism Card with Enhanced Search -->
            <div class="hero-glass-card premium-glass-card">
                <div class="glass-card-inner">
                    <div class="search-group premium-search-group">
                        <div class="search-input-wrapper premium-input-wrapper">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input
                                type="text"
                                id="destinationSearch"
                                class="glass-search-input premium-search-input"
                                placeholder="Where do you want to go?"
                                autocomplete="off"
                                aria-label="Search destinations"
                            >
                            <!-- Autocomplete Dropdown -->
                            <div id="autocompleteDropdown" class="autocomplete-dropdown"></div>
                        </div>
                        <div class="search-input-wrapper premium-input-wrapper">
                            <i class="bi bi-calendar" aria-hidden="true"></i>
                            <input
                                type="date"
                                id="checkinDate"
                                class="glass-search-input premium-search-input"
                                aria-label="Check-in date"
                            >
                        </div>
                        <div class="search-input-wrapper premium-input-wrapper">
                            <i class="bi bi-people" aria-hidden="true"></i>
                            <select id="travelersCount" class="glass-search-input premium-search-input" aria-label="Number of travelers">
                                <option value="1">1 traveler</option>
                                <option value="2">2 travelers</option>
                                <option value="3">3 travelers</option>
                                <option value="4">4 travelers</option>
                                <option value="5+">5+ travelers</option>
                            </select>
                        </div>
                        <button class="btn-search-submit premium-search-btn" aria-label="Search tours">
                            <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Premium CTA Buttons with Ripple Effects -->
        <div class="hero-cta-row premium-cta-row">
            <a href="/tourism/tours/tour-listing.php" class="btn btn-primary btn-lg btn-cta premium-cta-btn ripple-effect" data-ripple="true">
                <i class="bi bi-compass" aria-hidden="true"></i>
                <span>Explore Tours</span>
            </a>
            <a href="/tourism/user/register.php" class="btn btn-secondary btn-lg btn-cta premium-cta-btn ripple-effect" data-ripple="true">
                <i class="bi bi-hand-index" aria-hidden="true"></i>
                <span>Get Started</span>
            </a>
        </div>


    </div>

    <!-- Floating Elements for Premium Feel -->
    <div class="floating-elements">
        <div class="floating-element element-1">
            <i class="bi bi-geo-alt-fill"></i>
        </div>
        <div class="floating-element element-2">
            <i class="bi bi-camera-fill"></i>
        </div>
        <div class="floating-element element-3">
            <i class="bi bi-heart-fill"></i>
        </div>
    </div>
</section>
