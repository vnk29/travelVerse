<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>TravelVerse — Discover India</title>

  <!-- CDN styles -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.css" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" />
  
  <!-- Adventure & Travel Themed Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Montserrat:wght@300;400;600;700;800;900&family=Playfair+Display:wght@700;800;900&family=Raleway:wght@300;400;600;700;800&display=swap" rel="stylesheet">

  <style>
    /* ---------- Theme & Layout ---------- */
    :root{
      --primary-1: #0b2545;    /* deep navy */
      --accent-1: #ff7a18;     /* warm orange */
      --accent-2: #1f8ef1;     /* bright blue */
      --glass: rgba(255,255,255,0.06);
      --card-radius: 14px;
      --container-max: 1180px;
      --muted: rgba(255,255,255,0.86);
    }
    html,body{height:100%; margin:0; padding:0; font-family:Inter, system-ui, -apple-system, 'Segoe UI', Roboto, Arial; color: #eaf3ff;}
    body{
      background: radial-gradient(1200px 600px at 5% 10%, rgba(31,142,241,0.08), transparent),
                  linear-gradient(180deg, #071026 0%, #071028 45%, #081027 100%);
      -webkit-font-smoothing:antialiased;
      -moz-osx-font-smoothing:grayscale;
      overflow-x:hidden;
      width: 100%;
      padding-bottom: 80px; /* Space for fixed bottom widget */
    }
    a { text-decoration:none; }

    /* ---------- Header overlay on hero ---------- */
    .page-wrap { padding-top: 0; }
    
    /* Make header transparent and overlay on hero */
    .navbar {
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      z-index: 1000;
      background: rgba(7, 16, 38, 0.3) !important;
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }
    .navbar .navbar-brand span,
    .navbar .nav-link {
      color: rgba(255, 255, 255, 0.95) !important;
      text-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
    }
    .navbar .nav-link:hover {
      color: rgba(255, 255, 255, 1) !important;
    }

    /* ---------- HERO ---------- */
    .hero {
      position: relative;
      min-height: 100vh;
      width: 100%;
      display: flex;
      align-items: center;
      overflow: hidden;
      padding-top: 80px;
      padding-bottom: 36px;
      margin: 0;
      margin-bottom: 20px;
    }

    /* hero video/iframe container that ensures clean cover regardless of viewport */
    .hero-media {
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      width: 100%;
      height: 100%;
      z-index: 0;
      overflow: hidden;
      pointer-events: none;
      display: block;
    }
    /* Ensure iframe covers full screen without cropping */
    .hero-media iframe,
    .hero-media video {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      min-width: 100%;
      min-height: 100%;
      object-fit: cover;
      filter: brightness(.45) saturate(1.05) contrast(.95);
      -webkit-filter: brightness(.45) saturate(1.05) contrast(.95);
    }
    
    /* For YouTube iframes, ensure proper aspect ratio coverage */
    .hero-media iframe {
      width: 100vw;
      height: 56.25vw; /* 16:9 aspect ratio */
      min-height: 100vh;
      min-width: 177.77vh; /* 16:9 aspect ratio */
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
    }
    
    /* Ensure full coverage on all screen sizes */
    @media (min-aspect-ratio: 16/9) {
      .hero-media iframe {
        width: 100vw;
        height: 56.25vw;
        min-height: 100vh;
      }
    }
    
    @media (max-aspect-ratio: 16/9) {
      .hero-media iframe {
        width: 177.77vh;
        height: 100vh;
        min-width: 100vw;
      }
    }

    /* Decorative gradient curtain on sides removed - video should cover full width */

    /* overlay for better text contrast - very light to not disturb video */
    .hero-overlay {
      position: absolute;
      inset: 0;
      z-index: 1;
      background: linear-gradient(90deg, rgba(2,7,22,0.25) 0%, transparent 40%, transparent 100%);
      backdrop-filter: blur(0px);
    }

    /* hero content container - positioned to left side */
    .hero-inner {
      position: relative;
      z-index: 2;
      width:100%;
      max-width: var(--container-max);
      margin: 0;
      margin-left: 5%;
      padding: clamp(28px, 6vw, 48px) 18px;
      display:flex;
      align-items:center;
      gap: 30px;
    }

    .hero-left {
      flex: 0 1 48%;
      max-width: 550px;
      color: #fff;
      padding-right: 20px;
      padding-top: 20px;
    }
    .hero-right {
      display: none; /* Remove the Lottie widget */
    }

    .hero-title {
      font-family: 'Montserrat', sans-serif;
      font-size: clamp(2.5rem, 5.5vw, 4rem);
      font-weight: 800;
      margin: 0 0 18px 0;
      line-height: 1.15;
      letter-spacing: -0.01em;
      /* Clean, elegant text without excessive shine */
      color: rgba(255, 255, 255, 0.92);
      text-shadow: 
        0 2px 8px rgba(0, 0, 0, 0.4),
        0 1px 4px rgba(0, 0, 0, 0.3);
      background: transparent;
      padding: 0;
      border-radius: 0;
      display: block;
      text-align: left;
    }
    
    .hero-title .accent {
      /* Simple gradient without animation */
      background: linear-gradient(135deg, #ff7a18, #1f8ef1);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      text-shadow: none;
      filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.2));
      position: relative;
    }

    .hero-sub {
      font-family: 'Raleway', sans-serif;
      font-size: clamp(1.05rem, 1.6vw, 1.25rem);
      font-weight: 400;
      line-height: 1.65;
      letter-spacing: 0.02em;
      /* Clean, readable subtitle */
      color: rgba(255, 255, 255, 0.85);
      margin-bottom: 28px;
      text-shadow: 
        0 2px 8px rgba(0, 0, 0, 0.4),
        0 1px 4px rgba(0, 0, 0, 0.3);
      background: transparent;
      padding: 0;
      border-radius: 0;
      display: block;
      max-width: 95%;
    }

    .hero-cta {
      margin-top: 8px;
      margin-bottom: 24px;
    }
    
    .hero-cta .btn {
      font-family: 'Montserrat', sans-serif;
      font-weight: 700;
      font-size: 1rem;
      letter-spacing: 0.5px;
      border-radius: 50px;
      padding: 14px 28px;
      box-shadow: 
        0 6px 20px rgba(0, 0, 0, 0.3),
        0 3px 10px rgba(0, 0, 0, 0.2);
      text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
      backdrop-filter: blur(4px);
      -webkit-backdrop-filter: blur(4px);
      opacity: 1;
      transition: all 0.3s ease;
      text-transform: uppercase;
      font-size: 0.9rem;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }
    
    .hero-cta .btn:hover {
      transform: translateY(-3px);
      box-shadow: 
        0 12px 32px rgba(0, 0, 0, 0.5),
        0 6px 16px rgba(0, 0, 0, 0.4);
      opacity: 1;
    }
    
    .hero-cta .btn-light {
      background: rgba(255, 255, 255, 0.98) !important;
      color: #0b2545 !important;
      border: 2px solid rgba(255, 255, 255, 1) !important;
      font-weight: 700 !important;
      text-shadow: none !important;
      box-shadow: 
        0 8px 24px rgba(0, 0, 0, 0.4),
        0 4px 12px rgba(0, 0, 0, 0.3),
        inset 0 1px 0 rgba(255, 255, 255, 0.9) !important;
    }
    
    .hero-cta .btn-light:hover {
      background: #fff !important;
      color: #0b2545 !important;
      transform: translateY(-3px);
      box-shadow: 
        0 12px 32px rgba(0, 0, 0, 0.5),
        0 6px 16px rgba(0, 0, 0, 0.4),
        inset 0 1px 0 rgba(255, 255, 255, 1) !important;
    }
    
    .hero-cta .btn-outline-light {
      border: 2px solid rgba(255, 255, 255, 0.6) !important;
      color: rgba(255, 255, 255, 0.9) !important;
      background: rgba(255, 255, 255, 0.08) !important;
    }
    
    .hero-cta .btn-outline-light:hover {
      background: rgba(255, 255, 255, 0.15) !important;
      border-color: rgba(255, 255, 255, 0.8) !important;
    }

    /* search bubble - more transparent */
    .hero-search {
      margin-top: 18px;
      display:flex;
      gap:8px;
      align-items:center;
      background: rgba(255, 255, 255, 0.08);
      padding: 10px;
      border-radius: 999px;
      border: 1px solid rgba(255,255,255,0.12);
      box-shadow: 0 4px 16px rgba(0, 0, 0, 0.2);
      max-width: 820px;
      backdrop-filter: blur(4px);
      -webkit-backdrop-filter: blur(4px);
      opacity: 0.9;
    }
    .hero-search input {
      background:transparent; border:0; outline:0; color:rgba(255, 255, 255, 0.6); padding:8px 10px; font-size:0.95rem; flex:1;
      text-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
    }
    .hero-search input::placeholder {
      color: rgba(255, 255, 255, 0.4);
    }
    .hero-search .form-select { 
      width:160px; 
      background:rgba(255, 255, 255, 0.08); 
      color:rgba(255, 255, 255, 0.6); 
      border:1px solid rgba(255, 255, 255, 0.15); 
      padding-left:8px; 
      padding-right:8px;
      text-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
    }

    /* illustration box on right */
    .hero-illustration {
      width:420px; height:320px; border-radius: 12px;
      background: linear-gradient(180deg, rgba(255,255,255,0.04), rgba(255,255,255,0.02));
      border: 1px solid rgba(255,255,255,0.04);
      box-shadow: 0 12px 40px rgba(2,6,23,0.5);
      display:flex; align-items:center; justify-content:center; padding:18px;
    }

    /* ---------- Content sections ---------- */
    .section {
      max-width: var(--container-max);
      margin: auto;
      padding: 40px 18px;
    }
    .services .service-card {
      background: linear-gradient(135deg, rgba(255,255,255,0.03), rgba(255,255,255,0.02));
      border: 1px solid rgba(255,255,255,0.04);
      color: var(--muted);
    }
    
    .services .service-card .btn-primary {
      background: linear-gradient(135deg, var(--accent-2), var(--accent-1)) !important;
      border: none !important;
      color: #fff !important;
      font-weight: 600 !important;
      box-shadow: 0 4px 15px rgba(31, 142, 241, 0.4) !important;
      transition: all 0.3s ease !important;
    }
    
    .services .service-card .btn-primary:hover {
      transform: translateY(-2px) !important;
      box-shadow: 0 6px 20px rgba(31, 142, 241, 0.5) !important;
    }

    .destination-card, .tour-card {
      border-radius: 12px;
      overflow: hidden;
      background: linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01));
      border: 1px solid rgba(255,255,255,0.04);
      box-shadow: 0 10px 28px rgba(2,6,23,0.45);
      transition: transform .28s ease, box-shadow .28s ease;
    }
    .destination-card:hover, .tour-card:hover { transform: translateY(-8px); box-shadow: 0 22px 60px rgba(2,6,23,0.6); }

    .destination-image { display:block; width:100%; height:200px; object-fit:cover; }

    /* testimonials */
    .testimonials { 
      background: linear-gradient(180deg, rgba(255,255,255,0.08), rgba(255,255,255,0.03)); 
      border-radius: 12px; 
      padding: 28px; 
      border: 1px solid rgba(255,255,255,0.15);
      backdrop-filter: blur(4px);
      -webkit-backdrop-filter: blur(4px);
    }
    .testimonial-item { 
      display:flex; 
      gap:14px; 
      align-items:flex-start;
      padding: 12px;
      border-radius: 8px;
      transition: background 0.3s ease;
    }
    .testimonial-item:hover {
      background: rgba(255,255,255,0.05);
    }
    .testimonial-avatar { 
      width:64px; 
      height:64px; 
      border-radius:10px; 
      object-fit:cover; 
      border:2px solid rgba(255,255,255,0.2);
      box-shadow: 0 2px 8px rgba(0,0,0,0.2);
    }

    /* popular itineraries */
    .itinerary-card { position:relative; border-radius: 12px; overflow:hidden; }
    .itinerary-card img { width:100%; height:160px; object-fit:cover; display:block; filter: contrast(.98) saturate(1.02); }

    /* CTA footer */
    .big-cta { 
      background: linear-gradient(135deg, #1f8ef1 0%, #6ee7b7 100%); 
      border-radius:16px; 
      padding: 32px 28px; 
      color: white; 
      display:flex; 
      align-items:center; 
      justify-content:space-between; 
      gap:16px;
      box-shadow: 0 8px 24px rgba(31,142,241,0.3);
      border: 1px solid rgba(255,255,255,0.2);
    }
    .big-cta h4 {
      color: #fff;
      font-weight: 700;
      margin: 0 0 8px 0;
      font-size: 1.5rem;
      text-shadow: 0 2px 4px rgba(0,0,0,0.2);
    }
    .big-cta p {
      color: rgba(255,255,255,0.95);
      margin: 0;
      font-size: 1rem;
      text-shadow: 0 1px 2px rgba(0,0,0,0.1);
    }
    .big-cta .btn { 
      border-radius:25px;
      padding: 12px 28px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      font-size: 0.9rem;
      box-shadow: 0 4px 12px rgba(0,0,0,0.2);
      transition: all 0.3s ease;
    }
    .big-cta .btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 16px rgba(0,0,0,0.3);
    }

    /* small screens */
    @media (max-width:992px){
      .hero-inner { 
        flex-direction: column; 
        align-items: stretch; 
        gap:18px; 
        margin-left: 3%;
        max-width: 90%;
      }
      .hero-left {
        flex: 1 1 100%;
        max-width: 100%;
      }
      .hero-media iframe { 
        width: 100vw;
        height: 56.25vw;
        min-height: 100vh;
        min-width: 177.77vh;
        transform: translate(-50%, -50%);
      }
      .hero-media video {
        width: 100%;
        height: 100%;
        min-width: 100%;
        min-height: 100%;
      }
      .destination-image { height:160px; }
      .hero-title, .hero-sub { display: block; }
    }
  </style>
</head>
<body>
  <?php include __DIR__ . '/includes/header.php'; ?>

  <div class="page-wrap">
    <!-- HERO -->
    <section class="hero" aria-label="Hero - Discover">
      <div class="hero-media" aria-hidden="true">
        <!-- YouTube background - keep as high quality source; adjusted CSS above forces a cover-like behavior.
             Replace the video ID with another if you want a different clip. -->
        <iframe id="heroYT"
                src="https://www.youtube.com/embed/9oZVMcF55tQ?autoplay=1&mute=1&controls=0&loop=1&playlist=9oZVMcF55tQ&rel=0&modestbranding=1"
                frameborder="0" allow="autoplay; encrypted-media" allowfullscreen
                title="Travel hero"></iframe>
        <!-- Optional fallback direct MP4 (commented). To use, comment out iframe and uncomment video tag.
        <video autoplay muted loop playsinline>
          <source src="https://static.mixkit.co/videos/preview/mixkit-curving-mountain-road-21010-medium.mp4" type="video/mp4">
        </video>
        -->
      </div>

      <div class="hero-overlay" aria-hidden="true"></div>

      <div class="hero-inner">
        <div class="hero-left" data-aos="fade-up">
          <h1 class="hero-title">Discover India's most <span class="accent">magical</span> places</h1>
          <p class="hero-sub">Hand-picked tours, trusted local guides and effortless bookings — start your next meaningful adventure now.</p>

          <div class="d-flex gap-2 hero-cta">
            <a href="tours/tours.php" class="btn btn-lg btn-light">Browse Tours <i class="bi bi-arrow-right ms-2"></i></a>
            <a href="#featured-destinations" class="btn btn-lg btn-outline-light">Popular Places</a>
          </div>

          <div class="hero-search mt-4" role="search" data-aos="fade-up" data-aos-delay="120">
            <i class="bi bi-search fs-5 pe-2" style="color:rgba(255,255,255,0.8)"></i>
            <input id="quick-search" placeholder="Search city, attraction or tour" aria-label="Search">
            <select id="search-type" class="form-select form-select-sm">
              <option value="tours">Tours</option>
              <option value="places">Places</option>
              <option value="cars">Rentals</option>
            </select>
            <button id="search-now" class="btn btn-primary">Search</button>
          </div>

          <!-- small stats row - clean and simple -->
          <div class="d-flex gap-4 mt-4" style="flex-wrap:wrap;">
            <div class="p-3" style="min-width:130px; background:rgba(0, 0, 0, 0.15); border-radius:10px; backdrop-filter:blur(3px); -webkit-backdrop-filter:blur(3px); border:1px solid rgba(255,255,255,0.08); opacity:0.9; transition:all 0.3s ease;" onmouseover="this.style.transform='translateY(-2px)'; this.style.opacity='1';" onmouseout="this.style.transform='translateY(0)'; this.style.opacity='0.9';">
              <div style="font-family:'Raleway',sans-serif; font-size:0.8rem; font-weight:500; color:rgba(255,255,255,0.75); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:8px;">Trips planned</div>
              <div style="font-family:'Montserrat',sans-serif; font-weight:700; font-size:1.6rem; color:rgba(255,255,255,0.95); text-shadow:0 2px 6px rgba(0,0,0,0.4);">12,458</div>
            </div>
            <div class="p-3" style="min-width:130px; background:rgba(0, 0, 0, 0.15); border-radius:10px; backdrop-filter:blur(3px); -webkit-backdrop-filter:blur(3px); border:1px solid rgba(255,255,255,0.08); opacity:0.9; transition:all 0.3s ease;" onmouseover="this.style.transform='translateY(-2px)'; this.style.opacity='1';" onmouseout="this.style.transform='translateY(0)'; this.style.opacity='0.9';">
              <div style="font-family:'Raleway',sans-serif; font-size:0.8rem; font-weight:500; color:rgba(255,255,255,0.75); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:8px;">Local guides</div>
              <div style="font-family:'Montserrat',sans-serif; font-weight:700; font-size:1.6rem; color:rgba(255,255,255,0.95); text-shadow:0 2px 6px rgba(0,0,0,0.4);">328</div>
            </div>
            <div class="p-3" style="min-width:130px; background:rgba(0, 0, 0, 0.15); border-radius:10px; backdrop-filter:blur(3px); -webkit-backdrop-filter:blur(3px); border:1px solid rgba(255,255,255,0.08); opacity:0.9; transition:all 0.3s ease;" onmouseover="this.style.transform='translateY(-2px)'; this.style.opacity='1';" onmouseout="this.style.transform='translateY(0)'; this.style.opacity='0.9';">
              <div style="font-family:'Raleway',sans-serif; font-size:0.8rem; font-weight:500; color:rgba(255,255,255,0.75); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:8px;">Happy travellers</div>
              <div style="font-family:'Montserrat',sans-serif; font-weight:700; font-size:1.6rem; color:rgba(255,255,255,0.95); text-shadow:0 2px 6px rgba(0,0,0,0.4);">9,200+</div>
            </div>
          </div>
        </div>

      </div>
    </section>

    <!-- SERVICES -->
    <section class="section services" aria-label="Services">
      <div class="row g-4">
        <div class="col-md-4" data-aos="fade-up">
          <div class="service-card p-3">
            <div style="width:72px; height:72px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:28px; background:linear-gradient(135deg,var(--accent-2),var(--accent-1)); color:white; margin-right:12px;">
              <i class="bi bi-compass-fill"></i>
            </div>
            <div>
              <h5 style="margin-bottom:6px; color:var(--muted)">Book Tours</h5>
              <p style="margin-bottom:6px; font-size:0.95rem; color:rgba(235,245,255,0.8)">Curated experiences, vetted guides and flexible dates to suit your travel style.</p>
              <a href="tours/tours.php" class="btn btn-sm btn-primary">Browse Tours</a>
            </div>
          </div>
        </div>

        <div class="col-md-4" data-aos="fade-up" data-aos-delay="80">
          <div class="service-card p-3">
            <div style="width:72px; height:72px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:28px; background:linear-gradient(135deg,#6ee7b7,#3b82f6); color:white; margin-right:12px;">
              <i class="bi bi-geo-alt-fill"></i>
            </div>
            <div>
              <h5 style="margin-bottom:6px; color:var(--muted)">Find Places</h5>
              <p style="margin-bottom:6px; font-size:0.95rem; color:rgba(235,245,255,0.8)">Discover offbeat places and travel tips from locals.</p>
              <a href="places/gallery.php" class="btn btn-sm btn-success">Explore Places</a>
            </div>
          </div>
        </div>

        <div class="col-md-4" data-aos="fade-up" data-aos-delay="160">
          <div class="service-card p-3">
            <div style="width:72px; height:72px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:28px; background:linear-gradient(135deg,#ffb347,#ff7a18); color:white; margin-right:12px;">
              <i class="bi bi-car-front-fill"></i>
            </div>
            <div>
              <h5 style="margin-bottom:6px; color:var(--muted)">Rent Cars</h5>
              <p style="margin-bottom:6px; font-size:0.95rem; color:rgba(235,245,255,0.8)">Reliable cars with simple pickup/drop-off and transparent pricing.</p>
              <a href="cars/list.php" class="btn btn-sm btn-warning">Rent Now</a>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- FEATURED DESTINATIONS -->
    <section id="featured-destinations" class="section" aria-label="Popular Destinations">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h3 style="margin:0 0 6px 0;">Popular Destinations</h3>
          <p style="margin:0; color:rgba(235,245,255,0.72)">Places travellers loved this year</p>
        </div>
        <div>
          <a href="places/gallery.php" class="btn btn-outline-light">View All <i class="bi bi-grid-3x3-gap ms-1"></i></a>
        </div>
      </div>

      <div class="row g-4">
        <?php
        try {
          $pdo = get_db_connection();
          $stmt = $pdo->prepare('SELECT id,name,short_desc,location,image_url,entry_fee FROM places WHERE image_url IS NOT NULL AND image_url != "" ORDER BY RAND() LIMIT 6');
          $stmt->execute();
          $destinations = $stmt->fetchAll();
          foreach($destinations as $destination):
        ?>
          <div class="col-lg-4 col-md-6" data-tilt data-aos="zoom-in">
            <div class="destination-card">
              <img class="destination-image" src="<?php echo htmlspecialchars($destination['image_url']); ?>" alt="<?php echo htmlspecialchars($destination['name']); ?>">
              <div class="p-3">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:10px;">
                  <h5 style="margin:0"><?php echo htmlspecialchars($destination['name']); ?></h5>
                  <div style="font-weight:700; color:var(--accent-1)"><?php echo ($destination['entry_fee']>0)? '₹'.number_format($destination['entry_fee']): 'Free'; ?></div>
                </div>
                <p style="margin:8px 0 0 0; color:rgba(235,245,255,0.78)"><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($destination['location']); ?></p>
                <p style="margin-top:8px; color:rgba(235,245,255,0.72)"><?php echo htmlspecialchars($destination['short_desc']); ?></p>
                <a href="places/place-details.php?id=<?php echo $destination['id']; ?>" class="btn btn-outline-light btn-sm">View Details</a>
              </div>
            </div>
          </div>
        <?php
          endforeach;
        } catch (Exception $e) {
          echo '<div class="alert alert-danger">Error loading destinations: '.htmlspecialchars($e->getMessage()).'</div>';
        }
        ?>
      </div>
    </section>

    <!-- POPULAR ITINERARIES -->
    <section class="section" aria-label="Popular Itineraries">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h3 style="margin:0 0 6px 0;">Popular Itineraries</h3>
          <p style="margin:0; color:rgba(235,245,255,0.72)">Prebuilt trips people loved — customizable</p>
        </div>
        <div>
          <a href="tours/tours.php" class="btn btn-outline-light">See All Tours</a>
        </div>
      </div>

      <div class="row g-4">
        <?php
        try {
          $pdo = get_db_connection();
          
          // Check which columns exist in the tours table
          $columns = [];
          $stmt = $pdo->query("SHOW COLUMNS FROM tours");
          $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
          $useNewSchema = in_array('tour_id', $columns);
          
          $idField = $useNewSchema ? 'tour_id' : 'id';
          $nameField = $useNewSchema ? 'tour_name' : 'title';
          
          // Check if optional columns exist
          $hasIsFeatured = in_array('is_featured', $columns);
          $hasIsBestseller = in_array('is_bestseller', $columns);
          $hasDurationDays = in_array('duration_days', $columns);
          $hasShortDesc = in_array('short_desc', $columns);
          $hasDescription = in_array('description', $columns);
          $hasFeaturedImage = in_array('featured_image', $columns);
          $hasImageUrl = in_array('image_url', $columns);
          
          // Build SELECT query with only existing columns
          $selectFields = [$idField, $nameField];
          if ($hasShortDesc) $selectFields[] = 'short_desc';
          if ($hasDescription) $selectFields[] = 'description';
          if ($hasDurationDays) $selectFields[] = 'duration_days';
          if ($hasFeaturedImage) $selectFields[] = 'featured_image';
          if ($hasImageUrl) $selectFields[] = 'image_url';
          if ($hasIsFeatured) $selectFields[] = 'is_featured';
          if ($hasIsBestseller) $selectFields[] = 'is_bestseller';
          
          // Build query - prioritize featured and bestseller tours
          $query = "SELECT " . implode(", ", $selectFields) . " FROM tours WHERE 1=1";
          
          // Filter for featured image
          if ($hasFeaturedImage) {
            $query .= " AND featured_image IS NOT NULL AND featured_image != ''";
          } elseif ($hasImageUrl) {
            $query .= " AND image_url IS NOT NULL AND image_url != ''";
          }
          
          // Order by featured and bestseller first, then by ID
          $orderBy = [];
          if ($hasIsFeatured) {
            $orderBy[] = "is_featured DESC";
          }
          if ($hasIsBestseller) {
            $orderBy[] = "is_bestseller DESC";
          }
          $orderBy[] = "$idField ASC";
          
          if (!empty($orderBy)) {
            $query .= " ORDER BY " . implode(", ", $orderBy);
          }
          
          $query .= " LIMIT 3";
          
          $stmt = $pdo->prepare($query);
          $stmt->execute();
          $tours = $stmt->fetchAll(PDO::FETCH_ASSOC);
          
          if (empty($tours)) {
            // Fallback: get any tours if no featured ones exist
            $query = "SELECT " . implode(", ", $selectFields) . " FROM tours";
            if ($hasImageUrl) {
              $query .= " WHERE image_url IS NOT NULL AND image_url != ''";
            }
            $query .= " ORDER BY $idField ASC LIMIT 3";
            $stmt = $pdo->prepare($query);
            $stmt->execute();
            $tours = $stmt->fetchAll(PDO::FETCH_ASSOC);
          }
          
          if (!empty($tours)) {
            $delay = 0;
            foreach($tours as $tour):
              $tourId = $tour[$idField];
              $tourName = $tour[$nameField] ?? 'Tour';
              $duration = isset($tour['duration_days']) ? $tour['duration_days'] : 0;
              $shortDesc = $tour['short_desc'] ?? '';
              if (empty($shortDesc) && isset($tour['description'])) {
                $shortDesc = substr($tour['description'], 0, 100) . '...';
              }
              if (empty($shortDesc)) {
                $shortDesc = 'Explore amazing destinations and create unforgettable memories.';
              }
              
              // Get image
              $imageUrl = '';
              if ($hasFeaturedImage && !empty($tour['featured_image'])) {
                $imageUrl = $tour['featured_image'];
              } elseif ($hasImageUrl && !empty($tour['image_url'])) {
                $imageUrl = $tour['image_url'];
              }
              if (empty($imageUrl)) {
                $imageUrl = 'https://images.unsplash.com/photo-1488646953014-85cb44e25828?w=800&h=600&fit=crop';
              }
              
              // Format duration text
              $durationText = $duration > 0 ? $duration . ' day' . ($duration > 1 ? 's' : '') : '';
          ?>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="<?php echo $delay; ?>">
              <div class="itinerary-card">
                <img src="<?php echo htmlspecialchars($imageUrl); ?>" alt="<?php echo htmlspecialchars($tourName); ?>">
                <div class="p-3">
                  <h5 style="margin:0;"><?php echo htmlspecialchars($tourName); ?><?php echo $durationText ? ' — ' . $durationText : ''; ?></h5>
                  <p style="margin:6px 0 0 0; color:rgba(235,245,255,0.72)"><?php echo htmlspecialchars($shortDesc); ?></p>
                  <div class="mt-3"><a href="tours/tour-detail.php?id=<?php echo $tourId; ?>" class="btn btn-sm btn-primary">View</a></div>
                </div>
              </div>
            </div>
          <?php
              $delay += 80;
            endforeach;
          } else {
            // If no tours found, show a message
          ?>
            <div class="col-12">
              <div class="alert alert-info text-center">
                <p style="margin:0; color:rgba(235,245,255,0.72)">No tours available at the moment. Please check back later.</p>
              </div>
            </div>
          <?php
          }
        } catch (Exception $e) {
          // If tours table doesn't exist, show fallback message
          if (strpos($e->getMessage(), "doesn't exist") !== false || strpos($e->getMessage(), "Unknown table") !== false) {
            echo '<div class="col-12"><div class="alert alert-info text-center"><p style="margin:0; color:rgba(235,245,255,0.72)">Tours are being set up. Please check back soon.</p></div></div>';
          } else {
            echo '<div class="col-12"><div class="alert alert-danger">Error loading itineraries: '.htmlspecialchars($e->getMessage()).'</div></div>';
          }
        }
        ?>
      </div>
    </section>

    <!-- TESTIMONIALS -->
    <section class="section" aria-label="Testimonials">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h3 style="margin:0 0 8px 0;color:rgba(255,255,255,0.95);font-weight:700;font-size:1.75rem;">Traveller Stories</h3>
          <p style="margin:0; color:rgba(255,255,255,0.8);font-size:1rem;">Real experiences from real travellers</p>
        </div>
        <div>
          <a href="reviews.php" class="btn btn-outline-light" style="border:2px solid rgba(255,255,255,0.3);color:rgba(255,255,255,0.9);font-weight:600;">All Reviews</a>
        </div>
      </div>

      <div class="testimonials" data-aos="fade-up">
        <div class="row g-3">
          <!-- Testimonial 1 -->
          <div class="col-md-6">
            <div class="testimonial-item">
              <img class="testimonial-avatar" src="https://images.unsplash.com/photo-1544005313-94ddf0286df2?q=80&w=800&auto=format&fit=crop&ixlib=rb-4.0.3&s=..." alt="avatar">
              <div>
                <div style="font-weight:700;color:rgba(255,255,255,0.95);font-size:1rem;">Anita R. <small style="color:rgba(255,255,255,0.7);font-weight:400;"> · Bengaluru</small></div>
                <div style="color:rgba(255,255,255,0.9);margin-top:8px;line-height:1.6;font-size:0.95rem;">"Our Munnar trip planned by TravelVerse was flawless — cozy stays, friendly guide and lovely moments. Highly recommended!"</div>
                <div style="margin-top:10px;"><small style="color:rgba(255,255,255,0.7);font-size:0.85rem;">Stayed: Dec 2024 · 4 days</small></div>
              </div>
            </div>
          </div>

          <!-- Testimonial 2 -->
          <div class="col-md-6">
            <div class="testimonial-item">
              <img class="testimonial-avatar" src="https://images.unsplash.com/photo-1545996124-73b9c2e5f8d0?q=80&w=800&auto=format&fit=crop&ixlib=rb-4.0.3&s=..." alt="avatar2">
              <div>
                <div style="font-weight:700;color:rgba(255,255,255,0.95);font-size:1rem;">Rahul K. <small style="color:rgba(255,255,255,0.7);font-weight:400;"> · Mumbai</small></div>
                <div style="color:rgba(255,255,255,0.9);margin-top:8px;line-height:1.6;font-size:0.95rem;">"Great cars and transparent pricing. Pickup was prompt and support responded quickly when we needed a change."</div>
                <div style="margin-top:10px;"><small style="color:rgba(255,255,255,0.7);font-size:0.85rem;">Rented: Jan 2025</small></div>
              </div>
            </div>
          </div>

          <!-- Add more testimonials or make dynamic from DB -->
        </div>
      </div>
    </section>

    <!-- BIG CTA -->
    <section class="section" aria-label="Call to Action">
      <div class="big-cta" data-aos="fade-up">
        <div>
          <h4 style="margin:0 0 6px 0;">Ready to plan your next trip?</h4>
          <p style="margin:0; opacity:0.92">Let us craft an itinerary that fits your style — relaxation, adventure or culture.</p>
        </div>
        <div class="d-flex gap-2">
          <a href="tours/tours.php" class="btn btn-light">Start Exploring</a>
          <a href="contact.php" class="btn btn-outline-light">Contact Us</a>
        </div>
      </div>
    </section>

  </div><!-- /.page-wrap -->

  <?php include __DIR__ . '/includes/footer.php'; ?>

  <!-- CDN scripts -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/vanilla-tilt@1.7.2/dist/vanilla-tilt.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/lottie-web@5.9.4/build/player/lottie.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.0/gsap.min.js"></script>

  <script>
    // AOS init
    AOS.init({ duration: 700, once: true, easing:'ease-out-cubic' });

    // tilt init
    VanillaTilt.init(document.querySelectorAll('[data-tilt]'), { max: 10, speed: 700, glare: true, "max-glare": 0.12 });

    // Lottie animation removed - widget no longer needed

    // Search routing
    document.getElementById('search-now').addEventListener('click', function(){
      var q = document.getElementById('quick-search').value.trim();
      var t = document.getElementById('search-type').value;
      if(!q) { /* optional: show a toast */ return; }
      if(t === 'tours') window.location.href = '/tourism/tours/tours.php?q=' + encodeURIComponent(q);
      else if(t === 'places') window.location.href = '/tourism/places/gallery.php?q=' + encodeURIComponent(q);
      else window.location.href = '/tourism/cars/list.php?q=' + encodeURIComponent(q);
    });
    document.getElementById('quick-search').addEventListener('keydown', function(e){ if(e.key === 'Enter') document.getElementById('search-now').click(); });

    // GSAP for subtle hero button entrance
    gsap.from('.hero-cta .btn', { y: 18, opacity: 0, stagger: 0.12, duration: 0.9, delay: 0.2, ease: 'power3.out' });

    // Manage YouTube iframe playback to save bandwidth
    (function manageYT(){
      var iframe = document.getElementById('heroYT');
      if(!iframe) return;
      var src = iframe.src;
      // Intersection observer toggles src to stop playback if hero scrolled away
      var io = new IntersectionObserver(function(entries){
        entries.forEach(function(entry){
          if(entry.isIntersecting){
            if(!iframe.src) iframe.src = src;
          } else {
            // remove src temporarily
            iframe.src = '';
            setTimeout(function(){ iframe.src = src; }, 220);
          }
        });
      }, { threshold: 0.5 });
      io.observe(document.querySelector('.hero'));
    })();
  </script>
</body>
</html>
