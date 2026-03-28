<?php
// register.php
require_once 'config.php';

$error = '';
$success = '';
$form_data = [];

// Get form data if exists
$fields = ['student_type', 'first_name', 'last_name', 'middle_name', 'suffix', 'birth_date', 'gender', 
         'civil_status', 'nationality', 'religion', 'email', 'username', 'mobile', 'phone', 'address', 'city', 
         'province', 'zip_code', 'emergency_contact_name', 'emergency_contact_number', 'emergency_contact_relation',
         'school_name', 'school_address', 'year_level', 'course', 'section', 'gpa'];

foreach($fields as $field) {
    $form_data[$field] = isset($_POST[$field]) ? sanitize($_POST[$field]) : '';
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Collect and validate all fields
    $first_name = sanitize($_POST['first_name']);
    $last_name = sanitize($_POST['last_name']);
    $middle_name = sanitize($_POST['middle_name']);
    $suffix = sanitize($_POST['suffix']);
    $birth_date = $_POST['birth_date'];
    $gender = $_POST['gender'];
    $civil_status = $_POST['civil_status'];
    $nationality = sanitize($_POST['nationality']);
    $religion = sanitize($_POST['religion']);
    $email = sanitize($_POST['email']);
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $mobile = sanitize($_POST['mobile']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $city = sanitize($_POST['city']);
    $province = sanitize($_POST['province']);
    $zip_code = sanitize($_POST['zip_code']);
    $emergency_contact_name = sanitize($_POST['emergency_contact_name']);
    $emergency_contact_number = sanitize($_POST['emergency_contact_number']);
    $emergency_contact_relation = sanitize($_POST['emergency_contact_relation']);
    
    // Academic Information
    $school_name = sanitize($_POST['school_name']);
    $school_address = sanitize($_POST['school_address']);
    $year_level = $_POST['year_level'];
    $course = sanitize($_POST['course']);
    $section = sanitize($_POST['section']);
    $gpa = $_POST['gpa'];
    
    $errors = [];
    
    // Personal Information Validation
    if(empty($first_name)) $errors[] = "First name is required";
    if(empty($last_name)) $errors[] = "Last name is required";
    if(empty($birth_date)) $errors[] = "Birth date is required";
    
    // Age validation (must be at least 15 years old)
    $birth_date_obj = new DateTime($birth_date);
    $today = new DateTime();
    $age = $today->diff($birth_date_obj)->y;
    if($age < 15) $errors[] = "You must be at least 15 years old to register";
    if($age > 100) $errors[] = "Invalid birth date";
    
    if(empty($gender)) $errors[] = "Gender is required";
    if(empty($civil_status)) $errors[] = "Civil status is required";
    if(empty($nationality)) $errors[] = "Nationality is required";
    
    // Contact Information Validation
    if(empty($email)) $errors[] = "Email is required";
    elseif(!validateEmail($email)) $errors[] = "Invalid email format";
    
    if(empty($mobile)) $errors[] = "Mobile number is required";
    elseif(!validatePhilippineMobile($mobile)) $errors[] = "Invalid Philippine mobile number format (e.g., 09171234567 or +639171234567)";
    
    if(empty($address)) $errors[] = "Address is required";
    if(empty($city)) $errors[] = "City is required";
    if(empty($province)) $errors[] = "Province is required";
    if(empty($zip_code)) $errors[] = "ZIP code is required";
    
    // Emergency Contact Validation
    if(empty($emergency_contact_name)) $errors[] = "Emergency contact name is required";
    if(empty($emergency_contact_number)) $errors[] = "Emergency contact number is required";
    elseif(!validatePhilippineMobile($emergency_contact_number)) $errors[] = "Invalid emergency contact number format";
    if(empty($emergency_contact_relation)) $errors[] = "Emergency contact relation is required";
    
    // Account Validation
    if(empty($username)) $errors[] = "Username is required";
    elseif(strlen($username) < 4) $errors[] = "Username must be at least 4 characters";
    elseif(!preg_match('/^[a-zA-Z0-9_]+$/', $username)) $errors[] = "Username can only contain letters, numbers, and underscore";
    
    // Password Validation
    $password_errors = validatePassword($password);
    if(!empty($password_errors)) {
        $errors = array_merge($errors, $password_errors);
    }
    if($password != $confirm_password) $errors[] = "Passwords do not match";
    
    // Academic Validation
    if(empty($school_name)) $errors[] = "School name is required";
    if(empty($year_level)) $errors[] = "Year level is required";
    if(empty($course)) $errors[] = "Course is required";
    if($gpa && ($gpa < 0 || $gpa > 4)) $errors[] = "GPA must be between 0 and 4";
    
    // Check if email exists
    $conn = getConnection();
    $check = $conn->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
    $check->execute([$email, $username]);
    if($check->rowCount() > 0) {
        $errors[] = "Email or username already exists";
    }
    
    if(empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $student_id = generateStudentId();
        $verification_token = bin2hex(random_bytes(32));
        
        $query = "INSERT INTO users (student_id, username, email, password, full_name, first_name, last_name, 
                  middle_name, suffix, birth_date, gender, civil_status, nationality, religion, mobile, phone, 
                  address, city, province, zip_code, emergency_contact_name, emergency_contact_number, 
                  emergency_contact_relation, role, status, verification_token) 
                  VALUES (:student_id, :username, :email, :password, :full_name, :first_name, :last_name, 
                  :middle_name, :suffix, :birth_date, :gender, :civil_status, :nationality, :religion, :mobile, 
                  :phone, :address, :city, :province, :zip_code, :emergency_contact_name, :emergency_contact_number, 
                  :emergency_contact_relation, 'student', 'pending', :verification_token)";
        
        $stmt = $conn->prepare($query);
        $full_name = $first_name . ' ' . ($middle_name ? $middle_name . ' ' : '') . $last_name . ($suffix ? ' ' . $suffix : '');
        
        if($stmt->execute([
            ':student_id' => $student_id,
            ':username' => $username,
            ':email' => $email,
            ':password' => $hashed_password,
            ':full_name' => $full_name,
            ':first_name' => $first_name,
            ':last_name' => $last_name,
            ':middle_name' => $middle_name,
            ':suffix' => $suffix,
            ':birth_date' => $birth_date,
            ':gender' => $gender,
            ':civil_status' => $civil_status,
            ':nationality' => $nationality,
            ':religion' => $religion,
            ':mobile' => $mobile,
            ':phone' => $phone,
            ':address' => $address,
            ':city' => $city,
            ':province' => $province,
            ':zip_code' => $zip_code,
            ':emergency_contact_name' => $emergency_contact_name,
            ':emergency_contact_number' => $emergency_contact_number,
            ':emergency_contact_relation' => $emergency_contact_relation,
            ':verification_token' => $verification_token
        ])) {
            $user_id = $conn->lastInsertId();
            
            // Insert academic information
            $acad_query = "INSERT INTO academic_info (user_id, school_name, school_address, year_level, course, section, gpa) 
                           VALUES (:user_id, :school_name, :school_address, :year_level, :course, :section, :gpa)";
            $acad_stmt = $conn->prepare($acad_query);
            $acad_stmt->execute([
                ':user_id' => $user_id,
                ':school_name' => $school_name,
                ':school_address' => $school_address,
                ':year_level' => $year_level,
                ':course' => $course,
                ':section' => $section,
                ':gpa' => $gpa ?: null
            ]);
            
            $success = "Registration successful! Your Student ID is: <strong>$student_id</strong><br>
                        Your account is pending approval. You will receive an email once approved.";
        } else {
            $error = "Registration failed. Please try again.";
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - <?php echo SCHOOL_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --scc-red: #8B0000;
            --scc-dark-red: #5a0000;
            --scc-grey: #4a4a4a;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: url('123.webp') no-repeat center center fixed;
            background-size: cover;
            position: relative;
        }
        
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.85);
            z-index: -1;
        }
        
        .register-container {
            max-width: 1000px;
            margin: 30px auto;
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
            padding: 25px;
            border: none;
        }
        
        .section-title {
            background: var(--scc-grey);
            color: white;
            padding: 10px 15px;
            margin: 20px 0 15px;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
        }
        
        .required-field::after {
            content: "*";
            color: red;
            margin-left: 5px;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--scc-red);
            box-shadow: 0 0 0 0.2rem rgba(139, 0, 0, 0.25);
        }
        
        .btn-register {
            background: var(--scc-red);
            border: none;
            padding: 12px;
            font-weight: 600;
            font-size: 1.1rem;
            border-radius: 10px;
        }
        
        .btn-register:hover {
            background: var(--scc-dark-red);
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
            .register-container {
                margin: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container register-container">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-mortarboard-fill fs-1"></i>
                <h3 class="mt-2">Student Registration</h3>
                <p class="mb-0">St. Cecilia College - Minglanilla, Cebu</p>
            </div>
            <div class="card-body p-4">
                <?php if($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if($success): ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        <?php echo $success; ?>
                        <div class="mt-3">
                            <a href="login.php" class="btn btn-success">Go to Login</a>
                        </div>
                    </div>
                <?php else: ?>
                    <form method="POST" action="" id="registrationForm">
                        <!-- Personal Information -->
                        <div class="section-title">
                            <i class="bi bi-person-badge me-2"></i> Personal Information
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label required-field">First Name</label>
                                <input type="text" class="form-control" name="first_name" value="<?php echo $form_data['first_name']; ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Middle Name</label>
                                <input type="text" class="form-control" name="middle_name" value="<?php echo $form_data['middle_name']; ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label required-field">Last Name</label>
                                <input type="text" class="form-control" name="last_name" value="<?php echo $form_data['last_name']; ?>" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Suffix</label>
                                <select class="form-select" name="suffix">
                                    <option value="">None</option>
                                    <option value="Jr." <?php echo $form_data['suffix'] == 'Jr.' ? 'selected' : ''; ?>>Jr.</option>
                                    <option value="Sr." <?php echo $form_data['suffix'] == 'Sr.' ? 'selected' : ''; ?>>Sr.</option>
                                    <option value="III" <?php echo $form_data['suffix'] == 'III' ? 'selected' : ''; ?>>III</option>
                                    <option value="IV" <?php echo $form_data['suffix'] == 'IV' ? 'selected' : ''; ?>>IV</option>
                                </select>
                            </div>
                            <div class="col-md-5 mb-3">
                                <label class="form-label required-field">Birth Date</label>
                                <input type="date" class="form-control" name="birth_date" value="<?php echo $form_data['birth_date']; ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label required-field">Gender</label>
                                <select class="form-select" name="gender" required>
                                    <option value="">Select Gender</option>
                                    <option value="male" <?php echo $form_data['gender'] == 'male' ? 'selected' : ''; ?>>Male</option>
                                    <option value="female" <?php echo $form_data['gender'] == 'female' ? 'selected' : ''; ?>>Female</option>
                                    <option value="other" <?php echo $form_data['gender'] == 'other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label required-field">Civil Status</label>
                                <select class="form-select" name="civil_status" required>
                                    <option value="">Select Status</option>
                                    <option value="single" <?php echo $form_data['civil_status'] == 'single' ? 'selected' : ''; ?>>Single</option>
                                    <option value="married" <?php echo $form_data['civil_status'] == 'married' ? 'selected' : ''; ?>>Married</option>
                                    <option value="widowed" <?php echo $form_data['civil_status'] == 'widowed' ? 'selected' : ''; ?>>Widowed</option>
                                    <option value="separated" <?php echo $form_data['civil_status'] == 'separated' ? 'selected' : ''; ?>>Separated</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label required-field">Nationality</label>
                                <input type="text" class="form-control" name="nationality" value="<?php echo $form_data['nationality'] ?: 'Filipino'; ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Religion</label>
                                <input type="text" class="form-control" name="religion" value="<?php echo $form_data['religion']; ?>">
                            </div>
                        </div>
                        
                        <!-- Contact Information -->
                        <div class="section-title">
                            <i class="bi bi-envelope me-2"></i> Contact Information
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label required-field">Email Address</label>
                                <input type="email" class="form-control" name="email" value="<?php echo $form_data['email']; ?>" required>
                                <small class="text-muted">We'll send verification to this address</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label required-field">Username</label>
                                <input type="text" class="form-control" name="username" value="<?php echo $form_data['username']; ?>" required>
                                <small class="text-muted">4+ characters, letters, numbers, underscore only</small>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label required-field">Mobile Number</label>
                                <input type="tel" class="form-control" name="mobile" value="<?php echo $form_data['mobile']; ?>" placeholder="09171234567" required>
                                <small class="text-muted">Philippine mobile number (e.g., 09171234567)</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Landline (Optional)</label>
                                <input type="tel" class="form-control" name="phone" value="<?php echo $form_data['phone']; ?>" placeholder="(032) 123-4567">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label class="form-label required-field">Address</label>
                                <input type="text" class="form-control" name="address" value="<?php echo $form_data['address']; ?>" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label required-field">City</label>
                                <input type="text" class="form-control" name="city" value="<?php echo $form_data['city']; ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label required-field">Province</label>
                                <input type="text" class="form-control" name="province" value="<?php echo $form_data['province']; ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label required-field">ZIP Code</label>
                                <input type="text" class="form-control" name="zip_code" value="<?php echo $form_data['zip_code']; ?>" required>
                            </div>
                        </div>
                        
                        <!-- Emergency Contact -->
                        <div class="section-title">
                            <i class="bi bi-telephone-plus me-2"></i> Emergency Contact
                        </div>
                        <div class="row">
                            <div class="col-md-5 mb-3">
                                <label class="form-label required-field">Contact Name</label>
                                <input type="text" class="form-control" name="emergency_contact_name" value="<?php echo $form_data['emergency_contact_name']; ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label required-field">Contact Number</label>
                                <input type="tel" class="form-control" name="emergency_contact_number" value="<?php echo $form_data['emergency_contact_number']; ?>" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label required-field">Relationship</label>
                                <input type="text" class="form-control" name="emergency_contact_relation" value="<?php echo $form_data['emergency_contact_relation']; ?>" placeholder="Parent/Guardian" required>
                            </div>
                        </div>
                        
                        <!-- Academic Information -->
                        <div class="section-title">
                            <i class="bi bi-book me-2"></i> Academic Information
                        </div>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label class="form-label required-field">School Name</label>
                                <input type="text" class="form-control" name="school_name" value="<?php echo $form_data['school_name']; ?>" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label class="form-label">School Address</label>
                                <input type="text" class="form-control" name="school_address" value="<?php echo $form_data['school_address']; ?>">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label class="form-label required-field">Year Level</label>
                                <select class="form-select" name="year_level" required>
                                    <option value="">Select Year</option>
                                    <option value="1st Year" <?php echo $form_data['year_level'] == '1st Year' ? 'selected' : ''; ?>>1st Year</option>
                                    <option value="2nd Year" <?php echo $form_data['year_level'] == '2nd Year' ? 'selected' : ''; ?>>2nd Year</option>
                                    <option value="3rd Year" <?php echo $form_data['year_level'] == '3rd Year' ? 'selected' : ''; ?>>3rd Year</option>
                                    <option value="4th Year" <?php echo $form_data['year_level'] == '4th Year' ? 'selected' : ''; ?>>4th Year</option>
                                    <option value="5th Year" <?php echo $form_data['year_level'] == '5th Year' ? 'selected' : ''; ?>>5th Year</option>
                                </select>
                            </div>
                            <div class="col-md-5 mb-3">
                                <label class="form-label required-field">Course</label>
                                <input type="text" class="form-control" name="course" value="<?php echo $form_data['course']; ?>" placeholder="e.g., BS Information Technology" required>
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label">Section</label>
                                <input type="text" class="form-control" name="section" value="<?php echo $form_data['section']; ?>">
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label">GPA (Optional)</label>
                                <input type="number" class="form-control" name="gpa" step="0.01" min="0" max="4" value="<?php echo $form_data['gpa']; ?>">
                            </div>
                        </div>
                        
                        <!-- Account Security -->
                        <div class="section-title">
                            <i class="bi bi-shield-lock me-2"></i> Account Security
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label required-field">Password</label>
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
                            <div class="col-md-6 mb-3">
                                <label class="form-label required-field">Confirm Password</label>
                                <input type="password" class="form-control" name="confirm_password" id="confirm_password" required>
                                <div id="passwordMatch" class="text-muted small mt-1"></div>
                            </div>
                        </div>
                        
                        <div class="form-check mb-4">
                            <input type="checkbox" class="form-check-input" id="terms" required>
                            <label class="form-check-label" for="terms">
                                I agree to the <a href="#" class="text-danger">Terms and Conditions</a> and 
                                <a href="#" class="text-danger">Privacy Policy</a> of St. Cecilia College
                            </label>
                        </div>
                        
                        <button type="submit" class="btn btn-register btn-primary w-100">
                            <i class="bi bi-check-circle me-2"></i> Register Now
                        </button>
                    </form>
                <?php endif; ?>
                
                <hr class="my-4">
                <div class="text-center">
                    <p>Already have an account? <a href="login.php" class="text-danger fw-bold">Login here</a></p>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password validation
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
        
        password.addEventListener('input', validatePassword);
        confirm.addEventListener('input', checkMatch);
        
        // Form validation
        document.getElementById('registrationForm').addEventListener('submit', function(e) {
            if(password.value !== confirm.value) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
            if(password.value.length < 8) {
                e.preventDefault();
                alert('Password must be at least 8 characters!');
                return false;
            }
        });
    </script>
</body>
</html>