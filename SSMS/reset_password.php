<?php
// reset_password.php
require_once 'config.php';

$error = '';
$success = '';
$token = isset($_GET['token']) ? $_GET['token'] : '';

if(empty($token)) {
    header("Location: login.php");
    exit();
}

$conn = getConnection();
$stmt = $conn->prepare("SELECT email FROM password_resets WHERE token = :token AND expires_at > NOW()");
$stmt->execute([':token' => $token]);
$reset = $stmt->fetch();

if(!$reset) {
    $error = "Invalid or expired reset token. Please request a new password reset.";
}

if($_SERVER['REQUEST_METHOD'] == 'POST' && !$error) {
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    $password_errors = validatePassword($password);
    
    if(!empty($password_errors)) {
        $error = implode("<br>", $password_errors);
    } elseif($password != $confirm_password) {
        $error = "Passwords do not match";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("UPDATE users SET password = :password WHERE email = :email");
        if($stmt->execute([':password' => $hashed_password, ':email' => $reset['email']])) {
            // Delete used token
            $stmt = $conn->prepare("DELETE FROM password_resets WHERE token = :token");
            $stmt->execute([':token' => $token]);
            
            $success = "Password reset successful! You can now login with your new password.";
        } else {
            $error = "Failed to reset password. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - <?php echo SCHOOL_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --scc-red: #8B0000;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: url('123.webp') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            position: relative;
        }
        
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            z-index: -1;
        }
        
        .reset-container {
            max-width: 450px;
            margin-top: 100px;
        }
        
        .card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        
        .card-header {
            background: var(--scc-red);
            color: white;
            text-align: center;
            padding: 30px;
            border: none;
        }
        
        .card-body {
            padding: 40px;
        }
        
        .btn-reset {
            background: var(--scc-red);
            border: none;
            padding: 12px;
            border-radius: 10px;
            font-weight: 600;
        }
        
        .password-requirements {
            font-size: 0.8rem;
            color: #6c757d;
            margin-top: 5px;
        }
        
        .password-requirements ul {
            margin-bottom: 0;
            padding-left: 20px;
        }
        
        .password-requirements li {
            list-style: none;
            position: relative;
            padding-left: 20px;
        }
        
        .password-requirements li::before {
            content: "✗";
            position: absolute;
            left: 0;
            color: #dc3545;
        }
        
        .password-requirements li.valid::before {
            content: "✓";
            color: #28a745;
        }
        
        @media (max-width: 768px) {
            .reset-container {
                margin: 50px 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5 reset-container">
                <div class="card">
                    <div class="card-header">
                        <i class="bi bi-lock-fill fs-1"></i>
                        <h4 class="mt-2">Reset Password</h4>
                        <p class="mb-0">Create a new password for your account</p>
                    </div>
                    <div class="card-body">
                        <?php if($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <?php if($success): ?>
                            <div class="alert alert-success">
                                <?php echo $success; ?>
                                <div class="mt-2">
                                    <a href="login.php" class="btn btn-success btn-sm">Go to Login</a>
                                </div>
                            </div>
                        <?php elseif(!$error): ?>
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label">New Password</label>
                                    <input type="password" class="form-control" name="password" id="password" required>
                                    <div class="password-requirements mt-2" id="passwordRequirements">
                                        <ul>
                                            <li id="req-length">At least 8 characters</li>
                                            <li id="req-upper">At least one uppercase letter</li>
                                            <li id="req-lower">At least one lowercase letter</li>
                                            <li id="req-number">At least one number</li>
                                            <li id="req-special">At least one special character (!@#$%^&*)</li>
                                        </ul>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Confirm New Password</label>
                                    <input type="password" class="form-control" name="confirm_password" id="confirm_password" required>
                                    <div id="passwordMatch" class="text-muted small mt-1"></div>
                                </div>
                                <button type="submit" class="btn btn-reset btn-primary w-100">Reset Password</button>
                            </form>
                        <?php endif; ?>
                        
                        <hr class="my-4">
                        
                        <div class="text-center">
                            <p><a href="login.php" class="text-danger fw-bold">Back to Login</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const password = document.getElementById('password');
        const confirm = document.getElementById('confirm_password');
        const matchDiv = document.getElementById('passwordMatch');
        
        function validatePassword() {
            const val = password.value;
            document.getElementById('req-length').classList.toggle('valid', val.length >= 8);
            document.getElementById('req-upper').classList.toggle('valid', /[A-Z]/.test(val));
            document.getElementById('req-lower').classList.toggle('valid', /[a-z]/.test(val));
            document.getElementById('req-number').classList.toggle('valid', /[0-9]/.test(val));
            document.getElementById('req-special').classList.toggle('valid', /[!@#$%^&*(),.?":{}|<>]/.test(val));
        }
        
        function checkMatch() {
            if(confirm.value === password.value && confirm.value !== '') {
                matchDiv.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i> Passwords match';
                matchDiv.className = 'text-success small mt-1';
            } else if(confirm.value !== '') {
                matchDiv.innerHTML = '<i class="bi bi-x-circle-fill text-danger"></i> Passwords do not match';
                matchDiv.className = 'text-danger small mt-1';
            } else {
                matchDiv.innerHTML = '';
            }
        }
        
        if(password) {
            password.addEventListener('input', validatePassword);
            confirm.addEventListener('input', checkMatch);
        }
    </script>
</body>
</html>