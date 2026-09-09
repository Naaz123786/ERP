<?php
session_start();
$business = strtolower(trim($_GET['business'] ?? ''));
if (!in_array($business, ['manufacturing', 'garage', 'hotel'], true)) {
    $business = 'manufacturing';
}
$refCode = trim($_GET['ref'] ?? '');
$sourceParam = trim($_GET['source'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Successworks - Register</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="theme.css?v=2" rel="stylesheet">
    <style>
        .auth-card { 
            background-color: #ffffff; 
            border: 2px solid #d1d9e6;
            border-top: 6px solid #001a40; 
            border-radius: 16px; 
            padding: 2rem;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        .btn-dark-blue { background-color: #001a40; color: #ffffff; font-weight: 600; border-radius: 8px; }
        .btn-dark-blue:hover { background-color: #00509e; color: #ffffff; }
        .text-dark-blue { color: #001a40; }
    </style>
</head>
<body class="d-flex justify-content-center align-items-center vh-100">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5 col-lg-4">
                <div class="auth-card text-center">
                    <i class="fa-solid fa-user-plus fa-3x text-dark-blue mb-3"></i>
                    <h4 class="fw-bold text-dark mb-4">Create Account</h4>
                    
                    <form action="process_register.php" method="POST">
                        <input type="hidden" name="referral_code" value="<?php echo htmlspecialchars($refCode); ?>">
                        <input type="hidden" name="acquisition_source" value="<?php echo htmlspecialchars($sourceParam); ?>">

                        <div class="mb-3 text-start">
                            <label class="form-label small fw-bold text-muted mb-1">Business Type</label>
                            <select name="business_type" class="form-select" required>
                                <option value="manufacturing" <?php echo $business === 'manufacturing' ? 'selected' : ''; ?>>Manufacturing / Retail Shop</option>
                                <option value="garage" <?php echo $business === 'garage' ? 'selected' : ''; ?>>Automobile Garage</option>
                                <option value="hotel" <?php echo $business === 'hotel' ? 'selected' : ''; ?>>Hotel &amp; Restaurant</option>
                            </select>
                        </div>
                        <div class="mb-3 text-start">
                            <input type="text" name="username" class="form-control" placeholder="Your Name" required>
                        </div>
                        <div class="mb-3 text-start">
                            <input type="email" name="email" class="form-control" placeholder="Email Address" required>
                        </div>
                        <div class="mb-3 text-start">
                            <input type="text" name="mobile" class="form-control" placeholder="Mobile Number" required>
                        </div>
                        <div class="mb-3 text-start">
                            <input type="password" name="password" class="form-control" placeholder="Password" required>
                        </div>
                        <div class="mb-3 text-start">
                            <select name="security_question" class="form-select" required>
                                <option value="">Select Security Question</option>
                                <option value="What is your favorite color?">What is your favorite color?</option>
                                <option value="What was your first school?">What was your first school?</option>
                                <option value="What is your mother's name?">What is your mother's name?</option>
                            </select>
                        </div>
                        <div class="mb-4 text-start">
                            <input type="text" name="security_answer" class="form-control" placeholder="Your Answer" required>
                        </div>
                        
                        <button type="submit" class="btn btn-dark-blue w-100 py-2 mb-3">Register</button>
                    </form>

                    <div class="text-center">
                        <p class="small text-muted">Already have an account? <a href="login.php" class="text-decoration-none fw-bold text-dark-blue">Login Here</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>