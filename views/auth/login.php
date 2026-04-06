<?php
/**
 * Login form - Shown when user visits index.php?page=login
 * Form posts to index.php?page=login_submit; AuthController handles validation and session.
 */
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - EthicsTrack</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/auth.css">
    <style>
        /* Additional style for the logo image */
        .logo-image {
            width: 64px; /* Larger for better visibility */
            height: 64px; /* Larger for better visibility */
            border-radius: 50%; /* This makes it circular */
            object-fit: cover; /* Ensures image maintains aspect ratio */
            border: none; /* Remove any border */
            outline: none; /* Remove any outline */
        }
        
        /* Remove any default border that might be coming from the parent */
        .logo-icon {
            border: none !important;
            outline: none !important;
            background: transparent !important;
        }
        
        /* Ensure the auth-logo container doesn't add any border */
        .auth-logo {
            border: none !important;
            outline: none !important;
        }
        
        /* New styles to match Neograde layout */
        .auth-header {
            margin-bottom: 10px !important; /* Reduce space below header */
            border-bottom: none !important; /* THIS REMOVES THE LINE */
        }
        
        .auth-tagline {
            margin-top: -5px !important; /* Remove space above tagline */
            margin-bottom: 10px !important; /* Reduce space below tagline */
            font-size: 14px; /* Slightly smaller to match Neograde */
        }
        
        .auth-content {
            padding-top: 0 !important; /* Remove top padding */
        }
        
        .form-group:first-of-type {
            margin-top: 5px !important; /* Minimal space before Email Address */
        }
        
        /* Adjust the title div spacing */
        .auth-title {
            margin: 0 !important;
            padding: 0 !important;
        }
        
        .auth-title div {
            margin: 0 !important;
            padding: 0 !important;
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <!-- Header -->
            <div class="auth-header">
                <div class="auth-logo">
                    <div class="logo-icon">
                        <!-- Update this path to match where you put the image -->
                        <img src="assets/Logo/logo.jpg" 
                            alt="State Ethics Track Logo" 
                            class="logo-image">
                    </div>
                    <div class="logo-text">E T H I C S T R A C K</div>
                </div>
                <p class="auth-tagline">Research Ethics Review Management System</p>
            </div>
            
            <!-- Content -->
            <div class="auth-content">
                <div class="auth-title">
                    <div style="text-align: center; margin: \0; padding: 0;">
                    </div>
                </div>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle alert-icon"></i>
                        <?php 
                        echo $_SESSION['error'];
                        unset($_SESSION['error']);
                        ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle alert-icon"></i>
                        <?php 
                        echo $_SESSION['success'];
                        unset($_SESSION['success']);
                        ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="index.php?page=login_submit" id="loginForm">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCSRFToken()) ?>">
                    <!-- Email -->
                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <div class="input-container">
                            <i class="fas fa-envelope input-icon"></i>
                            <input type="email" 
                                   name="email" 
                                   class="form-input" 
                                   placeholder="Enter your email"
                                   required
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                        </div>
                    </div>
                    
                    <!-- Password -->
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <div class="input-container">
                            <i class="fas fa-lock input-icon"></i>
                            <input type="password" 
                                   name="password" 
                                   id="password" 
                                   class="form-input" 
                                   placeholder="Enter your password"
                                   required>
                            <button type="button" class="password-toggle">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Remember & Forgot -->
                    <div class="form-options">
                        <div class="checkbox-group">
                            <input type="checkbox" id="remember" name="remember">
                            <label for="remember">Remember me</label>
                        </div>
                        <a href="#" class="forgot-link">Forgot password?</a>
                    </div>
                    
                    <!-- Submit Button -->
                    <div style="text-align: center;">
                        <button type="submit" class="btn btn-primary" style="width: auto; min-width: 380px;">
                            <i class="fas fa-sign-in-alt"></i>
                            Log in
                        </button>
                    </div>
                </form>
                
                <div class="auth-footer">
                    <p>Don't have an account? <a href="index.php?page=register">Create account</a></p>
                    <p><a href="index.php?page=home"><i class="fas fa-home"></i> Back to Home</a></p>
                </div>
            </div>
        </div>
    </div>

                     <!-- Footer -->
            <div class="-footer">
                © 2026 Research Ethics Review Management System: <a href="mailto:info@neograde.net">info@neograde.net</a>
            </div>
        </div>
    </div>
    
    <script src="assets/js/auth.js"></script>
</body>
</html>