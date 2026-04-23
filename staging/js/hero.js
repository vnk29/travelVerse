// Hero landing interactions and animations

document.addEventListener('DOMContentLoaded', function() {
  // Smooth scroll on scroll indicator click
  const scrollIndicator = document.querySelector('.scroll-indicator');
  if (scrollIndicator) {
    scrollIndicator.addEventListener('click', function() {
      window.scrollBy({
        top: window.innerHeight,
        behavior: 'smooth'
      });
    });
  }

  // Search form submit handler
  const btnSearchSubmit = document.querySelector('.btn-search-submit');
  if (btnSearchSubmit) {
    btnSearchSubmit.addEventListener('click', function(e) {
      e.preventDefault();
      const destination = document.querySelector('.glass-search-input[placeholder*="Where"]').value;
      const date = document.querySelector('input[type="date"]').value;
      const travelers = document.querySelector('select').value;

      if (!destination.trim()) {
        alert('Please enter a destination');
        return;
      }

      // Build search URL with parameters
      const params = new URLSearchParams({
        destination: destination,
        date: date || '',
        travelers: travelers || '1 traveler'
      });

      // Redirect to tours page with search params
      window.location.href = '/tourism/tours/tour-listing.php?' + params.toString();
    });
  }

  // Optional: Add keyboard navigation for search
  const searchInputs = document.querySelectorAll('.glass-search-input');
  searchInputs.forEach((input, index) => {
    input.addEventListener('keypress', function(e) {
      if (e.key === 'Enter' && index === searchInputs.length - 1) {
        btnSearchSubmit.click();
      }
    });
  });

  // Add smooth hover effect to buttons
  const ctaButtons = document.querySelectorAll('.btn-cta');
  ctaButtons.forEach(button => {
    button.addEventListener('mouseenter', function() {
      this.style.transform = 'scale(1.06)';
    });
    button.addEventListener('mouseleave', function() {
      this.style.transform = 'scale(1)';
    });
  });
});
