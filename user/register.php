<?php
require_once __DIR__ . '/../functions.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (!$name) {
        $error = 'Name is required.';
    } elseif (!$email) {
        $error = 'Valid email is required.';
    } elseif (!$password || strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $pdo = get_db_connection();
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'Email already registered.';
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('INSERT INTO users (name, email, password) VALUES (?, ?, ?)');
                $stmt->execute([$name, $email, $hashed_password]);
                
                // Auto-login after registration
                $_SESSION['user_id'] = $pdo->lastInsertId();
                redirect('dashboard.php');
            }
        } catch (Exception $e) {
            $error = 'Registration error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register - Tourism Booking</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/auth.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    
    <div class="auth-page-container">
        <!-- Floating Particles -->
        <div class="floating-particles">
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
        </div>

        <!-- Auth Card -->
        <div class="auth-card-wrapper">
            <div class="auth-card">
                <div class="auth-card-header">
                    <h1 class="auth-card-title">Join TravelVerse</h1>
                    <p class="auth-card-subtitle">Start your adventure today</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert-auth alert-danger-auth" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="auth-form" id="registerForm" onsubmit="return handleSubmit(event)">
                    <div class="form-group-auth">
                        <label for="name" class="form-label-auth">
                            <i class="bi bi-person me-2"></i>Full Name
                        </label>
                        <div style="position: relative;">
                            <input 
                                type="text" 
                                class="form-control-auth" 
                                id="name" 
                                name="name" 
                                placeholder="Enter your full name"
                                required
                                autocomplete="name"
                                minlength="2"
                            >
                            <i class="bi bi-person input-icon"></i>
                        </div>
                    </div>

                    <div class="form-group-auth">
                        <label for="email" class="form-label-auth">
                            <i class="bi bi-envelope me-2"></i>Email Address
                        </label>
                        <div style="position: relative;">
                            <input 
                                type="email" 
                                class="form-control-auth" 
                                id="email" 
                                name="email" 
                                placeholder="Enter your email"
                                required
                                autocomplete="email"
                            >
                            <i class="bi bi-envelope input-icon"></i>
                        </div>
                    </div>

                    <div class="form-group-auth">
                        <label for="password" class="form-label-auth">
                            <i class="bi bi-lock me-2"></i>Password
                            <small style="display: block; font-size: 0.85rem; font-weight: 400; margin-top: 0.25rem; opacity: 0.7;">
                                (Minimum 6 characters)
                            </small>
                        </label>
                        <div style="position: relative;">
                            <input 
                                type="password" 
                                class="form-control-auth" 
                                id="password" 
                                name="password" 
                                placeholder="Create a password"
                                required
                                autocomplete="new-password"
                                minlength="6"
                            >
                            <button 
                                type="button" 
                                class="password-toggle" 
                                onclick="togglePassword('password')"
                                aria-label="Toggle password visibility"
                            >
                                <i class="bi bi-eye" id="passwordToggleIcon"></i>
                            </button>
                        </div>
                        <div id="passwordStrength" style="margin-top: 0.5rem; font-size: 0.85rem;"></div>
                    </div>

                    <div class="form-group-auth">
                        <label for="confirm_password" class="form-label-auth">
                            <i class="bi bi-lock-fill me-2"></i>Confirm Password
                        </label>
                        <div style="position: relative;">
                            <input 
                                type="password" 
                                class="form-control-auth" 
                                id="confirm_password" 
                                name="confirm_password" 
                                placeholder="Confirm your password"
                                required
                                autocomplete="new-password"
                            >
                            <button 
                                type="button" 
                                class="password-toggle" 
                                onclick="togglePassword('confirm_password')"
                                aria-label="Toggle password visibility"
                            >
                                <i class="bi bi-eye" id="confirm_passwordToggleIcon"></i>
                            </button>
                        </div>
                        <div id="passwordMatch" style="margin-top: 0.5rem; font-size: 0.85rem;"></div>
                    </div>

                    <button type="submit" class="btn-auth" id="submitBtn">
                        <span id="submitText">Create Account</span>
                    </button>
                </form>

                <div class="auth-divider">
                    <span>Already a member?</span>
                </div>

                <p class="text-center" style="color: rgba(255, 255, 255, 0.8); margin-top: 1rem;">
                    Already have an account? 
                    <a href="login.php" class="auth-link">Sign in here</a>
                </p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password toggle functionality
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(inputId + 'ToggleIcon');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        }

        // Password strength checker
        function checkPasswordStrength(password) {
            let strength = 0;
            let feedback = [];
            
            if (password.length >= 6) strength++;
            else feedback.push('At least 6 characters');
            
            if (password.length >= 8) strength++;
            if (/[a-z]/.test(password)) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            return { strength, feedback };
        }

        // Password match checker
        function checkPasswordMatch() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchDiv = document.getElementById('passwordMatch');
            
            if (confirmPassword.length === 0) {
                matchDiv.innerHTML = '';
                return;
            }
            
            if (password === confirmPassword) {
                matchDiv.innerHTML = '<i class="bi bi-check-circle-fill text-success me-1"></i>Passwords match';
                matchDiv.style.color = 'rgba(76, 175, 80, 0.9)';
                document.getElementById('confirm_password').classList.add('is-valid');
                document.getElementById('confirm_password').classList.remove('is-invalid');
            } else {
                matchDiv.innerHTML = '<i class="bi bi-x-circle-fill text-danger me-1"></i>Passwords do not match';
                matchDiv.style.color = 'rgba(244, 67, 54, 0.9)';
                document.getElementById('confirm_password').classList.add('is-invalid');
                document.getElementById('confirm_password').classList.remove('is-valid');
            }
        }

        // Form submission handler
        function handleSubmit(event) {
            const form = event.target;
            const submitBtn = document.getElementById('submitBtn');
            const submitText = document.getElementById('submitText');
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            // Check password match
            if (password !== confirmPassword) {
                event.preventDefault();
                document.getElementById('confirm_password').classList.add('is-invalid');
                document.getElementById('confirm_password').focus();
                return false;
            }
            
            // Add loading state
            submitBtn.classList.add('loading');
            submitText.textContent = 'Creating Account...';
            submitBtn.disabled = true;
            
            // Validate form
            if (!form.checkValidity()) {
                event.preventDefault();
                submitBtn.classList.remove('loading');
                submitText.textContent = 'Create Account';
                submitBtn.disabled = false;
                return false;
            }
            
            return true;
        }

        // Real-time password strength indicator
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthDiv = document.getElementById('passwordStrength');
            const { strength, feedback } = checkPasswordStrength(password);
            
            if (password.length === 0) {
                strengthDiv.innerHTML = '';
                return;
            }
            
            let strengthText = '';
            let strengthColor = '';
            
            if (strength <= 2) {
                strengthText = 'Weak';
                strengthColor = 'rgba(244, 67, 54, 0.9)';
            } else if (strength <= 4) {
                strengthText = 'Medium';
                strengthColor = 'rgba(255, 193, 7, 0.9)';
            } else {
                strengthText = 'Strong';
                strengthColor = 'rgba(76, 175, 80, 0.9)';
            }
            
            strengthDiv.innerHTML = `<i class="bi bi-shield-check me-1"></i>Password strength: <strong style="color: ${strengthColor}">${strengthText}</strong>`;
            
            // Update input styling
            if (password.length >= 6) {
                this.classList.remove('is-invalid');
                if (strength >= 3) {
                    this.classList.add('is-valid');
                }
            } else {
                this.classList.remove('is-valid');
            }
        });

        // Real-time password match checker
        document.getElementById('confirm_password').addEventListener('input', checkPasswordMatch);
        document.getElementById('password').addEventListener('input', checkPasswordMatch);

        // Input validation with visual feedback
        document.querySelectorAll('.form-control-auth').forEach(input => {
            input.addEventListener('blur', function() {
                if (this.id === 'confirm_password') {
                    checkPasswordMatch();
                    return;
                }
                
                if (this.checkValidity()) {
                    this.classList.add('is-valid');
                    this.classList.remove('is-invalid');
                } else {
                    this.classList.add('is-invalid');
                    this.classList.remove('is-valid');
                }
            });

            input.addEventListener('input', function() {
                if (this.id === 'confirm_password') {
                    checkPasswordMatch();
                    return;
                }
                
                if (this.classList.contains('is-invalid') && this.checkValidity()) {
                    this.classList.remove('is-invalid');
                    if (this.id === 'password' && this.value.length >= 6) {
                        this.classList.add('is-valid');
                    }
                }
            });
        });

        // Add entrance animation to form elements
        document.addEventListener('DOMContentLoaded', function() {
            const inputs = document.querySelectorAll('.form-control-auth');
            inputs.forEach((input, index) => {
                input.style.animationDelay = `${0.5 + index * 0.1}s`;
                input.style.animation = 'slide-in-up 0.6s ease-out both';
            });

            // Navbar scroll effect
            const navbar = document.querySelector('.navbar');
            if (navbar) {
                window.addEventListener('scroll', function() {
                    if (window.scrollY > 50) {
                        navbar.classList.add('scrolled');
                    } else {
                        navbar.classList.remove('scrolled');
                    }
                });
            }
        });
    </script>
</body>
</html>
