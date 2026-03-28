<?php
// index.php
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --scc-red: #8B0000;
            --scc-dark-red: #5a0000;
            --scc-grey: #4a4a4a;
            --scc-light-grey: #6c6c6c;
            --scc-bg-grey: #f5f5f5;
        }
        
        * {
            font-family: 'Poppins', sans-serif;
        }
        
        body {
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
            background: rgba(0, 0, 0, 0.75);
            z-index: -1;
        }
        
        .navbar {
            background: var(--scc-red);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }
        
        .hero {
            min-height: 85vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: white;
            padding: 100px 0;
        }
        
        .hero h1 {
            font-size: 3.5rem;
            font-weight: 700;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            margin-bottom: 20px;
        }
        
        .hero h2 {
            font-size: 2rem;
            margin-bottom: 20px;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }
        
        .hero p {
            font-size: 1.2rem;
            margin-bottom: 30px;
        }
        
        .btn-scc {
            background: var(--scc-red);
            color: white;
            border: none;
            padding: 12px 35px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s;
            margin: 0 10px;
        }
        
        .btn-scc:hover {
            background: var(--scc-dark-red);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }
        
        .btn-outline-scc {
            background: transparent;
            color: white;
            border: 2px solid var(--scc-red);
            padding: 12px 35px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s;
            margin: 0 10px;
        }
        
        .btn-outline-scc:hover {
            background: var(--scc-red);
            color: white;
            transform: translateY(-2px);
        }
        
        .feature-card {
            background: rgba(255,255,255,0.95);
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            transition: all 0.3s;
            height: 100%;
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .feature-icon {
            width: 80px;
            height: 80px;
            background: var(--scc-red);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }
        
        .feature-icon i {
            font-size: 40px;
            color: white;
        }
        
        .footer {
            background: var(--scc-grey);
            color: white;
            padding: 40px 0 20px;
            margin-top: 50px;
        }
        
        .bg-light {
            background: rgba(245, 245, 245, 0.95) !important;
        }
        
        .card {
            background: white;
            border: none;
            transition: transform 0.3s;
        }
        
        .card:hover {
            transform: translateY(-5px);
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .animate {
            animation: fadeInUp 0.8s ease-out;
        }
        
        @media (max-width: 768px) {
            .hero h1 {
                font-size: 2rem;
            }
            .hero h2 {
                font-size: 1.3rem;
            }
            .btn-scc, .btn-outline-scc {
                margin: 5px;
                padding: 10px 25px;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-mortarboard-fill me-2"></i>
                SCC-SMS
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#about">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#scholarships">Scholarships</a>
                    </li>
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">Logout</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="btn btn-outline-light me-2" href="login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-light" href="register.php">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    
    <section class="hero">
        <div class="container text-center animate">
            <h1>St. Cecilia College</h1>
            <h2>Scholarship Management System</h2>
            <p class="lead">Empowering students through quality education and financial support</p>
            <?php if(!isset($_SESSION['user_id'])): ?>
                <div>
                    <a href="register.php" class="btn btn-scc btn-lg">Apply Now</a>
                    <a href="#about" class="btn btn-outline-scc btn-lg">Learn More</a>
                </div>
            <?php else: ?>
                <a href="dashboard.php" class="btn btn-scc btn-lg">Go to Dashboard</a>
            <?php endif; ?>
        </div>
    </section>
    
    <section class="py-5" id="about">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="bi bi-award"></i>
                        </div>
                        <h4>Quality Education</h4>
                        <p>Providing excellence in education with Catholic values and traditions</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="bi bi-cash-stack"></i>
                        </div>
                        <h4>Financial Support</h4>
                        <p>Various scholarship programs to support deserving students</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="bi bi-people"></i>
                        </div>
                        <h4>Community</h4>
                        <p>Join a vibrant community of scholars and achievers</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <section class="py-5 bg-light" id="scholarships">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-5 fw-bold">Available Scholarships</h2>
                <p class="lead">Find the scholarship that fits your academic journey</p>
            </div>
            <div class="row g-4">
                <?php
                $conn = getConnection();
                $stmt = $conn->query("SELECT * FROM scholarships WHERE status='open' ORDER BY deadline ASC LIMIT 3");
                if($stmt->rowCount() > 0):
                    while($scholarship = $stmt->fetch(PDO::FETCH_ASSOC)):
                ?>
                <div class="col-md-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title text-danger"><?php echo htmlspecialchars($scholarship['title']); ?></h5>
                            <h6 class="text-primary">₱<?php echo number_format($scholarship['amount'], 2); ?></h6>
                            <p class="text-muted">Deadline: <?php echo formatDate($scholarship['deadline']); ?></p>
                            <p class="card-text"><?php echo substr(htmlspecialchars($scholarship['description']), 0, 100); ?>...</p>
                            <a href="register.php" class="btn btn-danger">Apply Now</a>
                        </div>
                    </div>
                </div>
                <?php 
                    endwhile;
                else:
                ?>
                <div class="col-12 text-center">
                    <p class="text-muted">No scholarships available at the moment.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <h5>St. Cecilia College</h5>
                    <p>Minglanilla, Cebu, Philippines</p>
                    <p><i class="bi bi-telephone"></i> (032) 123-4567</p>
                    <p><i class="bi bi-envelope"></i> info@scc.edu.ph</p>
                </div>
                <div class="col-md-4 mb-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="#" class="text-white-50 text-decoration-none">About SCC</a></li>
                        <li><a href="#" class="text-white-50 text-decoration-none">Admission</a></li>
                        <li><a href="#" class="text-white-50 text-decoration-none">Scholarships</a></li>
                        <li><a href="#" class="text-white-50 text-decoration-none">Contact Us</a></li>
                    </ul>
                </div>
                <div class="col-md-4 mb-4">
                    <h5>Follow Us</h5>
                    <div class="d-flex gap-3">
                        <a href="#" class="text-white-50"><i class="bi bi-facebook fs-4"></i></a>
                        <a href="#" class="text-white-50"><i class="bi bi-twitter fs-4"></i></a>
                        <a href="#" class="text-white-50"><i class="bi bi-instagram fs-4"></i></a>
                    </div>
                </div>
            </div>
            <hr class="bg-white-50">
            <div class="text-center">
                <p>&copy; 2024 St. Cecilia College - Scholarship Management System. All rights reserved.</p>
            </div>
        </div>
    </footer>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>