<?php
// forgot_password.php
require_once 'config.php';

$error = '';
$success = '';

if(isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = sanitize($_POST['email']);
    
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT id, full_name FROM users WHERE email = ?");
    $stmt->execute([$email]);
    
    if($stmt->rowCount() > 0) {
        $user = $stmt->fetch();
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Store token
        $stmt = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (:email, :token, :expires)");
        $stmt->execute([':email' => $email, ':token' => $token, ':expires' => $expires]);
        
        // In a real application, send email here
        $reset_link = BASE_URL . "reset_password.php?token=" . $token;
        
        $success = "Password reset link has been sent to your email.<br>
                    <small class='text-muted'>Demo link: <a href='$reset_link'>$reset_link</a></small>";
    } else {
        $error = "Email address not found in our records.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - <?php echo SCHOOL_NAME; ?></title>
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
        
        .forgot-container {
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
        
        .btn-reset:hover {
            background: #5a0000;
        }
        
        @media (max-width: 768px) {
            .forgot-container {
                margin: 50px 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5 forgot-container">
                <div class="card">
                    <div class="card-header">
                        <i class="bi bi-key-fill fs-1"></i>
                        <h4 class="mt-2">Forgot Password</h4>
                        <p class="mb-0">Enter your email to reset your password</p>
                    </div>
                    <div class="card-body">
                        <?php if($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <?php if($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Email Address</label>
                                <input type="email" class="form-control" name="email" required autofocus>
                            </div>
                            <button type="submit" class="btn btn-reset btn-primary w-100">Send Reset Link</button>
                        </form>
                        
                        <hr class="my-4">
                        
                        <div class="text-center">
                            <p>Remember your password? <a href="login.php" class="text-danger fw-bold">Login here</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
