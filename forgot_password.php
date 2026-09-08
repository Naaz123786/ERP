<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <!-- 🚀 THIS IS THE MAGIC FIX: Forces mobile phones to render at correct 100% scale -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Reset Password — Successworks</title>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="theme.css?v=2" rel="stylesheet">
    
    <style>
        body {
            background-color: #f1f5f9; /* Soft modern background */
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
        }

        /* Smooth Step Transitions */
        .step { display: none; animation: fadeIn 0.4s ease; }
        .step.active { display: block; }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .reset-wrapper {
            width: 100%;
            padding: 20px;
            display: flex;
            justify-content: center;
        }

        /* 🚀 BIGGER, MODERN CARD DESIGN */
        .reset-card {
            background-color: #ffffff;
            border-radius: 24px;
            padding: 40px 32px;
            border: none;
            border-top: 8px solid #2563eb; /* Successworks Blue */
            box-shadow: 0 20px 40px rgba(0,0,0,0.08);
            width: 100%;
            max-width: 440px; /* Perfect wide size for Desktop */
        }

        .reset-card h4 {
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 12px;
            font-size: 26px;
        }

        .reset-card p.subtitle, 
        .reset-card #display-question {
            color: #64748b;
            font-size: 15px;
            margin-bottom: 28px;
            font-weight: 600;
            line-height: 1.5;
        }

        /* 🚀 BIGGER, CLEANER INPUT FIELDS */
        .reset-card .form-control {
            border-radius: 12px;
            padding: 14px 16px;
            font-size: 16px;
            border: 1.5px solid #cbd5e1;
            box-shadow: none !important;
            transition: all 0.2s;
            font-weight: 600;
            color: #0f172a;
            margin-bottom: 24px;
        }

        .reset-card .form-control:focus {
            border-color: #2563eb;
            background-color: #eff6ff;
        }

        /* 🚀 BOLD BUTTONS */
        .btn-action {
            border-radius: 12px;
            padding: 14px;
            font-size: 16px;
            font-weight: 700;
            border: none;
            transition: all 0.2s;
            width: 100%;
            background-color: #2563eb;
            color: #fff;
        }

        .btn-action:hover {
            background-color: #1d4ed8;
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(37,99,235,0.2);
            color: #fff;
        }

        .btn-success-action {
            background-color: #16a34a;
        }
        .btn-success-action:hover {
            background-color: #15803d;
            box-shadow: 0 8px 16px rgba(22,163,74,0.2);
            color: #fff;
        }

        .back-link {
            display: inline-block;
            margin-top: 24px;
            color: #94a3b8;
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
            transition: color 0.2s;
        }
        .back-link:hover { color: #0f172a; }

        /* 🚀 MOBILE ADJUSTMENTS */
        @media (max-width: 576px) {
            .reset-card {
                padding: 32px 24px;
                border-radius: 20px;
            }
            .reset-card h4 { font-size: 24px; }
            .form-control { padding: 14px 16px; font-size: 15px; }
            .btn-action { padding: 14px; }
        }
    </style>
</head>
<body class="d-flex justify-content-center align-items-center vh-100">
    
    <div class="reset-wrapper">
        <div class="card reset-card text-center">
            
            <!-- STEP 1: MOBILE NUMBER -->
            <div id="step1" class="step active">
                <div style="font-size: 40px; margin-bottom: 10px;">🔒</div>
                <h4>Forgot Password?</h4>
                <p class="subtitle">Enter your registered mobile number to verify your identity.</p>
                
                <input type="text" id="mobile" class="form-control text-center" placeholder="Enter Mobile Number" autofocus>
                <button onclick="sendMobile()" class="btn btn-action">Continue</button>
                
                <a href="login.php" class="back-link">← Back to Login</a>
            </div>

            <!-- STEP 2: SECURITY QUESTION -->
            <div id="step2" class="step">
                <div style="font-size: 40px; margin-bottom: 10px;">🛡️</div>
                <h4>Security Check</h4>
                <p id="display-question" class="subtitle"></p>
                
                <input type="text" id="answer" class="form-control text-center" placeholder="Enter your answer">
                <button onclick="verifyAnswer()" class="btn btn-action">Verify Answer</button>
                
                <a href="login.php" class="back-link">← Back to Login</a>
            </div>

            <!-- STEP 3: NEW PASSWORD -->
            <div id="step3" class="step">
                <div style="font-size: 40px; margin-bottom: 10px;">🔑</div>
                <h4>Set New Password</h4>
                <p class="subtitle">Please enter a strong new password for your account.</p>
                
                <form action="update_password.php" method="POST">
                    <input type="hidden" name="mobile" id="final_mobile">
                    <input type="password" name="new_password" class="form-control text-center" placeholder="Enter New Password" required>
                    <button type="submit" class="btn btn-action btn-success-action">Update Password</button>
                </form>
            </div>

        </div>
    </div>

    <script>
        let currentMobile = "";
        
        function sendMobile() {
            currentMobile = document.getElementById('mobile').value.trim();
            if(!currentMobile) {
                alert("Please enter a mobile number.");
                return;
            }
            
            let formData = new FormData();
            formData.append('mobile', currentMobile);
            
            fetch('check_security.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if(data.status === 'success') {
                    document.getElementById('step1').classList.remove('active');
                    document.getElementById('step2').classList.add('active');
                    document.getElementById('display-question').innerText = data.question;
                    document.getElementById('answer').focus();
                } else { 
                    alert(data.message); 
                }
            });
        }
        
        function verifyAnswer() {
            let answer = document.getElementById('answer').value.trim();
            if(!answer) {
                alert("Please enter your answer.");
                return;
            }
            
            let formData = new FormData();
            formData.append('mobile', currentMobile);
            formData.append('answer', answer);
            
            fetch('verify_answer.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if(data.status === 'success') {
                    document.getElementById('final_mobile').value = currentMobile;
                    document.getElementById('step2').classList.remove('active');
                    document.getElementById('step3').classList.add('active');
                } else { 
                    alert(data.message); 
                }
            });
        }
        
        // Allow pressing "Enter" key to submit inputs
        document.getElementById('mobile').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') sendMobile();
        });
        document.getElementById('answer').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') verifyAnswer();
        });
    </script>
</body>
</html>
1