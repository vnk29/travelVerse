<?php
require_once __DIR__ . '/../functions.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';
    
    if ($email && $password) {
        try {
            $pdo = get_db_connection();
            $stmt = $pdo->prepare('SELECT id, password, name FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_email'] = $email;
                // store user name if available
                if (!empty($user['name'])) {
                    $_SESSION['user_name'] = $user['name'];
                }
                redirect('../index.php');
            } else {
                $error = 'Invalid email or password.';
            }
        } catch (Exception $e) {
            $error = 'Login error: ' . $e->getMessage();
        }
    } else {
        $error = 'Please enter valid email and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Tourism Booking</title>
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
                    <h1 class="auth-card-title">Welcome Back</h1>
                    <p class="auth-card-subtitle">Sign in to continue your journey</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert-auth alert-danger-auth" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="auth-form" id="loginForm" onsubmit="return handleSubmit(event)">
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
                        </label>
                        <div style="position: relative;">
                            <input 
                                type="password" 
                                class="form-control-auth" 
                                id="password" 
                                name="password" 
                                placeholder="Enter your password"
                                required
                                autocomplete="current-password"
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
                    </div>

                    <button type="submit" class="btn-auth" id="submitBtn">
                        <span id="submitText">Sign In</span>
                    </button>
                </form>

                <div class="auth-divider">
                    <span>New to TravelVerse?</span>
                </div>

                <p class="text-center" style="color: rgba(255, 255, 255, 0.8); margin-top: 1rem;">
                    Don't have an account? 
                    <a href="register.php" class="auth-link">Create one now</a>
                </p>

                <div class="demo-credentials">
                    <strong><i class="bi bi-info-circle me-2"></i>Demo Credentials:</strong>
                    <p><i class="bi bi-envelope me-2"></i>Email: john@example.com</p>
                    <p><i class="bi bi-key me-2"></i>Password: password</p>
                </div>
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

        // Form submission handler
        function handleSubmit(event) {
            const form = event.target;
            const submitBtn = document.getElementById('submitBtn');
            const submitText = document.getElementById('submitText');
            
            // Add loading state
            submitBtn.classList.add('loading');
            submitText.textContent = 'Signing In...';
            submitBtn.disabled = true;
            
            // Validate form
            if (!form.checkValidity()) {
                event.preventDefault();
                submitBtn.classList.remove('loading');
                submitText.textContent = 'Sign In';
                submitBtn.disabled = false;
                return false;
            }
            
            return true;
        }

        // Input validation with visual feedback
        document.querySelectorAll('.form-control-auth').forEach(input => {
            input.addEventListener('blur', function() {
                if (this.checkValidity()) {
                    this.classList.add('is-valid');
                    this.classList.remove('is-invalid');
                } else {
                    this.classList.add('is-invalid');
                    this.classList.remove('is-valid');
                }
            });

            input.addEventListener('input', function() {
                if (this.classList.contains('is-invalid') && this.checkValidity()) {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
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
