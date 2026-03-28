<?php
// notifications.php
require_once 'config.php';
requireLogin();

$conn = getConnection();
$user_id = $_SESSION['user_id'];

// Mark all as read
if(isset($_POST['mark_all_read'])) {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->execute([$user_id]);
    header("Location: notifications.php");
    exit();
}

// Mark single as read
if(isset($_GET['read'])) {
    $id = $_GET['read'];
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    header("Location: notifications.php");
    exit();
}

// Delete notification
if(isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    header("Location: notifications.php");
    exit();
}

// Get notifications
$stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

$unread_count = getUnreadNotifications($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - <?php echo SCHOOL_NAME; ?></title>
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
        
        .notification-item {
            background: white;
            border-radius: 10px;
            padding: 15px 20px;
            margin-bottom: 10px;
            transition: all 0.3s;
            border-left: 4px solid transparent;
        }
        
        .notification-item.unread {
            background: #fff5f5;
            border-left-color: var(--scc-red);
        }
        
        .notification-item:hover {
            transform: translateX(5px);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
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
            <?php if($_SESSION['role'] == 'admin'): ?>
                <a class="nav-link text-white" href="manage_scholarships.php">
                    <i class="bi bi-book"></i> Manage Scholarships
                </a>
                <a class="nav-link text-white" href="manage_users.php">
                    <i class="bi bi-people"></i> Manage Users
                </a>
                <a class="nav-link text-white" href="view_applications.php">
                    <i class="bi bi-file-text"></i> View Applications
                </a>
            <?php elseif($_SESSION['role'] == 'student'): ?>
                <a class="nav-link text-white" href="apply_scholarship.php">
                    <i class="bi bi-plus-circle"></i> Apply Scholarship
                </a>
                <a class="nav-link text-white" href="my_applications.php">
                    <i class="bi bi-files"></i> My Applications
                </a>
                <a class="nav-link text-white" href="profile.php">
                    <i class="bi bi-person"></i> My Profile
                </a>
            <?php endif; ?>
            <a class="nav-link text-white active" href="notifications.php">
                <i class="bi bi-bell"></i> Notifications
                <?php if($unread_count > 0): ?>
                    <span class="badge bg-white text-danger ms-2"><?php echo $unread_count; ?></span>
                <?php endif; ?>
            </a>
            <a class="nav-link text-white" href="logout.php">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </nav>
    </div>
    
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4>Notifications</h4>
            <?php if($unread_count > 0): ?>
                <form method="POST" class="m-0">
                    <button type="submit" name="mark_all_read" class="btn btn-danger btn-sm">
                        <i class="bi bi-check-all"></i> Mark All as Read
                    </button>
                </form>
            <?php endif; ?>
        </div>
        
        <?php if(count($notifications) > 0): ?>
            <?php foreach($notifications as $notif): ?>
                <div class="notification-item <?php echo !$notif['is_read'] ? 'unread' : ''; ?>">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center mb-2">
                                <i class="bi bi-bell-fill text-danger me-2"></i>
                                <strong><?php echo htmlspecialchars($notif['title']); ?></strong>
                                <?php if(!$notif['is_read']): ?>
                                    <span class="badge bg-danger ms-2">New</span>
                                <?php endif; ?>
                            </div>
                            <p class="mb-2"><?php echo nl2br(htmlspecialchars($notif['message'])); ?></p>
                            <small class="text-muted">
                                <i class="bi bi-clock"></i> <?php echo formatDate($notif['created_at']); ?>
                            </small>
                        </div>
                        <div class="ms-3">
                            <?php if(!$notif['is_read']): ?>
                                <a href="?read=<?php echo $notif['id']; ?>" class="btn btn-sm btn-outline-danger me-1" title="Mark as read">
                                    <i class="bi bi-check"></i>
                                </a>
                            <?php endif; ?>
                            <a href="?delete=<?php echo $notif['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Delete" onclick="return confirm('Delete this notification?')">
                                <i class="bi bi-trash"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-bell-slash fs-1 text-muted"></i>
                <p class="text-muted mt-3">No notifications yet</p>
                <a href="dashboard.php" class="btn btn-danger btn-sm">Go to Dashboard</a>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>