<?php
// profile.php
require_once 'config.php';
requireLogin();

$conn = getConnection();
$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Get user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get academic info
$stmt = $conn->prepare("SELECT * FROM academic_info WHERE user_id = ?");
$stmt->execute([$user_id]);
$academic = $stmt->fetch();

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['update_profile'])) {
        $first_name = sanitize($_POST['first_name']);
        $last_name = sanitize($_POST['last_name']);
        $middle_name = sanitize($_POST['middle_name']);
        $phone = sanitize($_POST['phone']);
        $mobile = sanitize($_POST['mobile']);
        $address = sanitize($_POST['address']);
        $city = sanitize($_POST['city']);
        $province = sanitize($_POST['province']);
        $zip_code = sanitize($_POST['zip_code']);
        $emergency_contact_name = sanitize($_POST['emergency_contact_name']);
        $emergency_contact_number = sanitize($_POST['emergency_contact_number']);
        $emergency_contact_relation = sanitize($_POST['emergency_contact_relation']);
        
        $full_name = $first_name . ' ' . ($middle_name ? $middle_name . ' ' : '') . $last_name;
        
        $query = "UPDATE users SET first_name=:first_name, last_name=:last_name, middle_name=:middle_name, 
                  full_name=:full_name, phone=:phone, mobile=:mobile, address=:address, city=:city, 
                  province=:province, zip_code=:zip_code, emergency_contact_name=:emergency_contact_name, 
                  emergency_contact_number=:emergency_contact_number, emergency_contact_relation=:emergency_contact_relation 
                  WHERE id=:id";
        $stmt = $conn->prepare($query);
        
        if($stmt->execute([
            ':first_name' => $first_name,
            ':last_name' => $last_name,
            ':middle_name' => $middle_name,
            ':full_name' => $full_name,
            ':phone' => $phone,
            ':mobile' => $mobile,
            ':address' => $address,
            ':city' => $city,
            ':province' => $province,
            ':zip_code' => $zip_code,
            ':emergency_contact_name' => $emergency_contact_name,
            ':emergency_contact_number' => $emergency_contact_number,
            ':emergency_contact_relation' => $emergency_contact_relation,
            ':id' => $user_id
        ])) {
            $_SESSION['full_name'] = $full_name;
            $message = "Profile updated successfully!";
            // Refresh user data
            $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
        } else {
            $error = "Failed to update profile.";
        }
    }
    
    if(isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if(password_verify($current_password, $user['password'])) {
            $password_errors = validatePassword($new_password);
            if(empty($password_errors)) {
                if($new_password == $confirm_password) {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $query = "UPDATE users SET password = :password WHERE id = :id";
                    $stmt = $conn->prepare($query);
                    if($stmt->execute([':password' => $hashed_password, ':id' => $user_id])) {
                        $message = "Password changed successfully!";
                    } else {
                        $error = "Failed to change password.";
                    }
                } else {
                    $error = "New passwords do not match.";
                }
            } else {
                $error = implode("<br>", $password_errors);
            }
        } else {
            $error = "Current password is incorrect.";
        }
    }
    
    if(isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
        $upload = uploadFile($_FILES['profile_pic'], 'profiles');
        if($upload['success']) {
            $query = "UPDATE users SET profile_pic = :profile_pic WHERE id = :id";
            $stmt = $conn->prepare($query);
            if($stmt->execute([':profile_pic' => $upload['filename'], ':id' => $user_id])) {
                $message = "Profile picture updated!";
                $user['profile_pic'] = $upload['filename'];
            }
        } else {
            $error = $upload['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - <?php echo SCHOOL_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --scc-red: #8B0000;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: #f5f5f5;
        }
        
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: 280px;
            background: var(--scc-red);
            color: white;
            transition: all 0.3s;
            z-index: 1000;
        }
        
        .main-content {
            margin-left: 280px;
            padding: 20px;
        }
        
        .profile-pic {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            background: white;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                margin-left: -280px;
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="p-4 text-center">
            <i class="bi bi-mortarboard-fill fs-1"></i>
            <h5 class="mt-2">SCC-SMS</h5>
            <p>Welcome, <?php echo $_SESSION['full_name']; ?></p>
        </div>
        <nav class="nav flex-column px-3">
            <a class="nav-link text-white" href="dashboard.php">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <a class="nav-link text-white" href="apply_scholarship.php">
                <i class="bi bi-plus-circle"></i> Apply Scholarship
            </a>
            <a class="nav-link text-white" href="my_applications.php">
                <i class="bi bi-files"></i> My Applications
            </a>
            <a class="nav-link text-white active" href="profile.php">
                <i class="bi bi-person"></i> My Profile
            </a>
            <a class="nav-link text-white" href="logout.php">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </nav>
    </div>
    
    <div class="main-content">
        <?php if($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="row g-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Personal Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <?php if($user['profile_pic']): ?>
                                <img src="uploads/<?php echo $user['profile_pic']; ?>" class="profile-pic">
                            <?php else: ?>
                                <div class="profile-pic bg-secondary d-flex align-items-center justify-content-center mx-auto">
                                    <i class="bi bi-person fs-1 text-white"></i>
                                </div>
                            <?php endif; ?>
                            <form method="POST" enctype="multipart/form-data" class="mt-3">
                                <input type="file" class="form-control form-control-sm" name="profile_pic" accept="image/*">
                                <button type="submit" name="update_pic" class="btn btn-sm btn-danger mt-2">Upload Photo</button>
                            </form>
                        </div>
                        
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">First Name</label>
                                    <input type="text" class="form-control" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Middle Name</label>
                                    <input type="text" class="form-control" name="middle_name" value="<?php echo htmlspecialchars($user['middle_name']); ?>">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Last Name</label>
                                    <input type="text" class="form-control" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Student ID</label>
                                <input type="text" class="form-control" value="<?php echo $user['student_id']; ?>" disabled>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Mobile Number</label>
                                    <input type="tel" class="form-control" name="mobile" value="<?php echo htmlspecialchars($user['mobile']); ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Landline</label>
                                    <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Address</label>
                                <input type="text" class="form-control" name="address" value="<?php echo htmlspecialchars($user['address']); ?>">
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">City</label>
                                    <input type="text" class="form-control" name="city" value="<?php echo htmlspecialchars($user['city']); ?>">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Province</label>
                                    <input type="text" class="form-control" name="province" value="<?php echo htmlspecialchars($user['province']); ?>">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">ZIP Code</label>
                                    <input type="text" class="form-control" name="zip_code" value="<?php echo htmlspecialchars($user['zip_code']); ?>">
                                </div>
                            </div>
                            
                            <h6 class="mt-3">Emergency Contact</h6>
                            <div class="row">
                                <div class="col-md-5 mb-3">
                                    <label class="form-label">Contact Name</label>
                                    <input type="text" class="form-control" name="emergency_contact_name" value="<?php echo htmlspecialchars($user['emergency_contact_name']); ?>">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Contact Number</label>
                                    <input type="tel" class="form-control" name="emergency_contact_number" value="<?php echo htmlspecialchars($user['emergency_contact_number']); ?>">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Relationship</label>
                                    <input type="text" class="form-control" name="emergency_contact_relation" value="<?php echo htmlspecialchars($user['emergency_contact_relation']); ?>">
                                </div>
                            </div>
                            
                            <button type="submit" name="update_profile" class="btn btn-danger w-100">Update Profile</button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Academic Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">School</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($academic['school_name'] ?? 'N/A'); ?>" disabled>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Year Level</label>
                                <input type="text" class="form-control" value="<?php echo $academic['year_level'] ?? 'N/A'; ?>" disabled>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Course</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($academic['course'] ?? 'N/A'); ?>" disabled>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Section</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($academic['section'] ?? 'N/A'); ?>" disabled>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">GPA</label>
                                <input type="text" class="form-control" value="<?php echo $academic['gpa'] ?? 'N/A'; ?>" disabled>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Change Password</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Current Password</label>
                                <input type="password" class="form-control" name="current_password" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">New Password</label>
                                <input type="password" class="form-control" name="new_password" required>
                                <small class="text-muted">8+ chars, uppercase, lowercase, number, special character</small>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" name="confirm_password" required>
                            </div>
                            <button type="submit" name="change_password" class="btn btn-warning w-100">Change Password</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>