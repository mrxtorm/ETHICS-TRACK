<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$form_data = $_SESSION['form_data'] ?? [];
$errors = $_SESSION['errors'] ?? [];
unset($_SESSION['form_data'], $_SESSION['errors']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - EthicsTrack</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/auth.css">
    <style>
        /* Match login page logo style: circular image (larger for visibility) */
        .logo-image {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            object-fit: cover;
            border: none;
            outline: none;
        }
        .logo-icon { border: none !important; outline: none !important; background: transparent !important; }
        .auth-logo { border: none !important; outline: none !important; }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card register-card">
            <!-- Header -->
            <div class="auth-header">
                <div class="auth-logo">
                    <div class="logo-icon">
                        <img src="assets/Logo/logo.jpg" alt="EthicsTrack logo" class="logo-image" />
                    </div>
                    <div class="logo-text">EthicsTrack</div>
                </div>
                <div class="logo-text">Create Account</div>
            </div>
            
            <!-- Content -->
            <div class="auth-content">
            
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle alert-icon"></i>
                        <?php 
                        echo $_SESSION['error'];
                        unset($_SESSION['error']);
                        ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="index.php?page=register_submit" id="registerForm">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCSRFToken()) ?>">
                    <!-- Name Row -->
                    <div class="form-row">
                        <div class="form-group half">
                            <label class="form-label">First Name</label>
                            <div class="input-container">
                                <i class="fas fa-user input-icon"></i>
                                <input type="text" 
                                       name="first_name" 
                                       class="form-input" 
                                       placeholder="Enter first name"
                                       required
                                       value="<?php echo htmlspecialchars($form_data['first_name'] ?? ''); ?>">
                            </div>
                            <?php if (isset($errors['first_name'])): ?>
                                <span class="error-message"><?php echo $errors['first_name']; ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group half">
                            <label class="form-label">Last Name</label>
                            <div class="input-container">
                                <i class="fas fa-user input-icon"></i>
                                <input type="text" 
                                       name="last_name" 
                                       class="form-input" 
                                       placeholder="Enter last name"
                                       required
                                       value="<?php echo htmlspecialchars($form_data['last_name'] ?? ''); ?>">
                            </div>
                            <?php if (isset($errors['last_name'])): ?>
                                <span class="error-message"><?php echo $errors['last_name']; ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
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
                                   value="<?php echo htmlspecialchars($form_data['email'] ?? ''); ?>">
                        </div>
                        <?php if (isset($errors['email'])): ?>
                            <span class="error-message"><?php echo $errors['email']; ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Password Row -->
                    <div class="form-row">
                        <div class="form-group half">
                            <label class="form-label">Password</label>
                            <div class="input-container">
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" 
                                       name="password" 
                                       id="password"
                                       class="form-input" 
                                       placeholder="Create password"
                                       required>
                                <button type="button" class="password-toggle">
                                <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <?php if (isset($errors['password'])): ?>
                                <span class="error-message"><?php echo $errors['password']; ?></span>
                            <?php endif; ?>
                            
                            <!-- Password strength indicator -->
                            <div class="password-strength" id="passwordStrength" style="display: inline-block;">
                                <div class="strength-bar">
                                    <div class="strength-bar-fill" id="strengthBar"></div>
                                </div>
                                <span class="strength-text" id="strengthText"></span>
                            </div>
                        </div>
                        
                        <div class="form-group half">
                            <label class="form-label">Confirm Password</label>
                            <div class="input-container">
                                <i class="fas fa-check-circle input-icon"></i>
                                <input type="password" 
                                       name="confirm_password" 
                                       id="confirm_password"
                                       class="form-input" 
                                       placeholder="Confirm password"
                                       required>
                                <button type="button" class="password-toggle">
                                <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <?php if (isset($errors['confirm_password'])): ?>
                                <span class="error-message"><?php echo $errors['confirm_password']; ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Phone -->
                    <div class="form-group">
                        <label class="form-label">Phone Number</label>
                        <div class="input-container">
                            <i class="fas fa-phone input-icon"></i>
                            <input type="text" 
                                   name="phone_number" 
                                   class="form-input" 
                                   placeholder="09123456789 or +639123456789"
                                   value="<?php echo htmlspecialchars($form_data['phone_number'] ?? ''); ?>">
                        </div>
                        <?php if (isset($errors['phone_number'])): ?>
                            <span class="error-message"><?php echo $errors['phone_number']; ?></span>
                        <?php endif; ?>
                        <span class="helper-text">
                            <i class="fas fa-info-circle"></i> Philippine mobile number format
                        </span>
                    </div>
                    
                    <!-- Department (was college), Course (was department), Position -->
                    <div class="form-group">
                        <label class="form-label">Department</label>
                        <select name="department" class="form-select">
                            <option value="">Select Department</option>
                            <option value="School of Advanced Studies (SAS)" <?php echo ($form_data['department'] ?? '') == 'School of Advanced Studies (SAS)' ? 'selected' : ''; ?>>School of Advanced Studies (SAS)</option>
                            <option value="College of Fisheries and Marine Sciences (CFMS)" <?php echo ($form_data['department'] ?? '') == 'College of Fisheries and Marine Sciences (CFMS)' ? 'selected' : ''; ?>>College of Fisheries and Marine Sciences (CFMS)</option>
                            <option value="College of Teacher Education (CTE)" <?php echo ($form_data['department'] ?? '') == 'College of Teacher Education (CTE)' ? 'selected' : ''; ?>>College of Teacher Education (CTE)</option>
                            <option value="College of Business and Management (CBM)" <?php echo ($form_data['department'] ?? '') == 'College of Business and Management (CBM)' ? 'selected' : ''; ?>>College of Business and Management (CBM)</option>
                            <option value="College of Sciences (COS)" <?php echo ($form_data['department'] ?? '') == 'College of Sciences (COS)' ? 'selected' : ''; ?>>College of Sciences (COS)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Course</label>
                        <select name="course" class="form-select">
                            <option value="">Select Course</option>
                            <option value="Computer Science" <?php echo ($form_data['course'] ?? '') == 'Computer Science' ? 'selected' : ''; ?>>Computer Science</option>
                            <option value="Engineering" <?php echo ($form_data['course'] ?? '') == 'Engineering' ? 'selected' : ''; ?>>Engineering</option>
                            <option value="Medicine" <?php echo ($form_data['course'] ?? '') == 'Medicine' ? 'selected' : ''; ?>>Medicine</option>
                            <option value="Biology" <?php echo ($form_data['course'] ?? '') == 'Biology' ? 'selected' : ''; ?>>Biology</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Position</label>
                        <select name="position" class="form-select">
                            <option value="">Select Position</option>
                            <option value="Student" <?php echo ($form_data['position'] ?? '') == 'Student' ? 'selected' : ''; ?>>Student</option>
                            <option value="Faculty" <?php echo ($form_data['position'] ?? '') == 'Faculty' ? 'selected' : ''; ?>>Faculty</option>
                            <option value="Non-teaching" <?php echo ($form_data['position'] ?? '') == 'Non-teaching' ? 'selected' : ''; ?>>Non-teaching</option>
                        </select>
                    </div>
                    
                    <!-- Terms -->
                    <div class="terms-group">
                        <input type="checkbox" id="terms" name="terms" required>
                        <label for="terms">
                            I agree to the <a href="#">Terms of Service</a> and 
                            <a href="#">Privacy Policy</a>
                        </label>
                    </div>
                    
                    <!-- Submit Button -->
                    <div style="display: flex; justify-content: center; margin-top: 25px;">
                        <button type="submit" class="btn btn-primary" style="width: auto; min-width: 400px; padding: 14px 40px;">
                            <i class="fas fa-user-plus" style="margin-right: 8px;"></i>
                            Create Account
                        </button>
                    </div>
                </form>
                
                <div class="auth-footer">
                    <p>Already have an account? <a href="index.php?page=login">Sign in</a></p>
                    <p><a href="index.php?page=home"><i class="fas fa-home"></i> Back to Home</a></p>
                </div>
            </div>
        </div>
    </div>
    
    <script src="assets/js/auth.js"></script>
    <script src="assets/js/courses.js"></script>
</body>
</html>