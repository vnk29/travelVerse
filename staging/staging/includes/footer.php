<?php
// Footer partial
?>
<footer class="footer-small">
    <div class="container py-5">
        <div class="row">
            <div class="col-md-4 mb-3">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <img src="/tourism/images/general/logo.svg" alt="TravelVerse" width="36" height="36" />
                    <h5 style="color:var(--purple-accent);margin:0;">TravelVerse</h5>
                </div>
                <p class="text-muted">Your gateway to extraordinary adventures. Discover breathtaking destinations and create unforgettable memories.</p>
                <p class="text-muted small">support@travelverse.com<br>9397007009</p>
            </div>
            <div class="col-md-2 mb-3">
                <h6>Company</h6>
                <ul class="list-unstyled text-muted">
                    <li><a href="/tourism/about.php" class="text-muted">About Us</a></li>
                    <li><a href="#" class="text-muted">Careers</a></li>
                    <li><a href="#" class="text-muted">Press</a></li>
                    <li><a href="#" class="text-muted">Blog</a></li>
                </ul>
            </div>
            <div class="col-md-2 mb-3">
                <h6>Support</h6>
                <ul class="list-unstyled text-muted">
                    <li><a href="#" class="text-muted">Help Center</a></li>
                    <li><a href="#" class="text-muted">Contact Us</a></li>
                    <li><a href="#" class="text-muted">Privacy Policy</a></li>
                </ul>
            </div>
            <div class="col-md-4 mb-3">
                <h6>Discover</h6>
                <ul class="list-unstyled text-muted">
                    <li><a href="/tourism/tours/tour-listing.php" class="text-muted">Tours</a></li>
                    <li><a href="/tourism/places/search-places.php" class="text-muted">Destinations</a></li>
                    <li><a href="#" class="text-muted">Travel Guides</a></li>
                </ul>
            </div>
        </div>
        <div class="text-center text-muted small mt-4">&copy; 2025 TravelVerse. All rights reserved.</div>
    </div>
</footer>

<!-- Lottie Player -->
<script src="https://unpkg.com/@lottiefiles/lottie-player@latest/dist/lottie-player.min.js"></script>

<!-- GSAP - Animations & ScrollTrigger -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/ScrollTrigger.min.js"></script>

<!-- AOS - Scroll Animations -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>

<!-- Initialize AOS -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        AOS.init({
            duration: 800,
            easing: 'ease-in-out',
            once: true,
            offset: 100
        });
    });
</script>
