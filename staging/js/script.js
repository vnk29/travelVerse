// Main JavaScript file for Tourism Booking System
document.addEventListener('DOMContentLoaded', function() {
    console.log('Tourism Booking System (staging): script loaded');
    
    // Add smooth scrolling
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({ behavior: 'smooth' });
            }
        });
    });

    // Minimal autocomplete stub for staging (non-blocking)
    try {
        const destInput = document.querySelector('input[name="q"]');
        if (destInput) {
            destInput.addEventListener('input', function(){
                // placeholder for future autocomplete; no network calls in staging
                // keeps accessibility and keyboard interactions intact
            });
        }
    } catch (e) {
        console.warn('Autocomplete init failed:', e);
    }
});
