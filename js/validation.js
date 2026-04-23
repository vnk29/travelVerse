function validateForm(form) {
    var inputs = form.querySelectorAll('[required]');
    for (var i = 0; i < inputs.length; i++) {
        if (!inputs[i].value.trim()) {
            alert('Please fill all required fields.');
            inputs[i].focus();
            return false;
        }
    }
    
    // Email validation
    var emailInputs = form.querySelectorAll('[type="email"]');
    for (var i = 0; i < emailInputs.length; i++) {
        var email = emailInputs[i].value.trim();
        if (email && !isValidEmail(email)) {
            alert('Please enter a valid email address.');
            emailInputs[i].focus();
            return false;
        }
    }
    
    return true;
}

function isValidEmail(email) {
    var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}
