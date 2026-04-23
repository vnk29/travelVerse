<?php
// Simplified hero for the staging site — static hero image and search bar
?>
<section class="hero">
  <div class="container">
    <div class="hero-text-wrapper">
      <h1 class="hero-title">Discover Incredible India</h1>
      <p class="hero-sub">Explore breathtaking destinations across India</p>

      <div class="search-bar" role="search" aria-label="Search tours">
        <form action="/tourism/tours/tour-listing.php" method="get" class="d-flex w-100">
          <input type="search" name="q" class="form-control" placeholder="Where do you want to go?" aria-label="Search destinations">
          <input type="date" name="date" class="form-control d-none d-md-block ms-2" aria-label="Date">
          <select name="guests" class="form-control d-none d-md-block ms-2" aria-label="Guests">
            <option value="1">1 traveler</option>
            <option value="2">2 travelers</option>
            <option value="3">3 travelers</option>
            <option value="4">4 travelers</option>
            <option value="5">5+ travelers</option>
          </select>
          <button class="btn btn-primary ms-2" type="submit">Search</button>
        </form>
      </div>

      <div class="hero-cta-row mt-4">
        <a href="/tourism/tours/tour-listing.php" class="btn btn-primary btn-lg btn-cta">Explore Tours</a>
        <a href="/tourism/user/register.php" class="btn btn-secondary btn-lg btn-cta">Get Started</a>
      </div>
    </div>
  </div>
</section>
