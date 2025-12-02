<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';


$query = "SELECT * FROM users WHERE id = :id";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':id', $user_id);
$stmt->execute();
$user = $stmt->fetch();

if (!$user) {
    $_SESSION['error'] = "User not found!";
    redirect('index.php');
}


if ($_POST && isset($_POST['update_profile'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $bio = trim($_POST['bio']);

   
    if (empty($first_name) || empty($last_name) || empty($username) || empty($email)) {
        $error = "Please fill in all required fields!";
    } else {
        $check_query = "SELECT id FROM users WHERE (username = :username OR email = :email) AND id != :user_id";
        $check_stmt = $pdo->prepare($check_query);
        $check_stmt->bindParam(':username', $username);
        $check_stmt->bindParam(':email', $email);
        $check_stmt->bindParam(':user_id', $user_id);
        $check_stmt->execute();

        if ($check_stmt->rowCount() > 0) {
            $error = "Username or email already exists!";
        } else {
            $update_query = "UPDATE users SET first_name = :first_name, last_name = :last_name, 
                            username = :username, email = :email, bio = :bio 
                            WHERE id = :id";
            $update_stmt = $pdo->prepare($update_query);
            $update_stmt->bindParam(':first_name', $first_name);
            $update_stmt->bindParam(':last_name', $last_name);
            $update_stmt->bindParam(':username', $username);
            $update_stmt->bindParam(':email', $email);
            $update_stmt->bindParam(':bio', $bio);
            $update_stmt->bindParam(':id', $user_id);

            if ($update_stmt->execute()) {
                
                $_SESSION['username'] = $username;
                $_SESSION['email'] = $email;
                $_SESSION['first_name'] = $first_name;
                $_SESSION['last_name'] = $last_name;
                
                $success = "Profile updated successfully!";
                
                
                $stmt->execute();
                $user = $stmt->fetch();
            } else {
                $error = "There was an error updating your profile.";
            }
        }
    }
}

if ($_POST && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = "Please fill in all password fields!";
    } elseif ($new_password !== $confirm_password) {
        $error = "New passwords do not match!";
    } elseif (strlen($new_password) < 6) {
        $error = "New password must be at least 6 characters long!";
    } else {
        if ($current_password === $user['password']) {
            $update_password = "UPDATE users SET password = :password WHERE id = :id";
            $password_stmt = $pdo->prepare($update_password);
            $password_stmt->bindParam(':password', $new_password);
            $password_stmt->bindParam(':id', $user_id);

            if ($password_stmt->execute()) {
                $success = "Password changed successfully!";
            } else {
                $error = "There was an error changing your password.";
            }
        } else {
            $error = "Current password is incorrect!";
        }
    }
}


$stats_query = "SELECT 
    (SELECT COUNT(*) FROM questions WHERE user_id = :user_id) as question_count,
    (SELECT COUNT(*) FROM answers WHERE user_id = :user_id) as answer_count,
    (SELECT COUNT(*) FROM questions q 
     JOIN answers a ON q.id = a.question_id 
     WHERE a.user_id = :user_id AND a.is_accepted = TRUE) as accepted_answers";
$stats_stmt = $pdo->prepare($stats_query);
$stats_stmt->bindParam(':user_id', $user_id);
$stats_stmt->execute();
$user_stats = $stats_stmt->fetch();

$user_questions = $pdo->prepare("
    SELECT q.*, m.module_name, m.module_code,
    (SELECT COUNT(*) FROM answers a WHERE a.question_id = q.id) as answer_count,
    (SELECT COUNT(*) FROM answers a WHERE a.question_id = q.id AND a.is_accepted = TRUE) as accepted_answer_count
    FROM questions q 
    LEFT JOIN modules m ON q.module_id = m.id 
    WHERE q.user_id = :user_id 
    ORDER BY q.created_at DESC
");
$user_questions->bindParam(':user_id', $user_id);
$user_questions->execute();
$user_questions = $user_questions->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Student Q&A System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        .navbar-brand { font-weight: bold; }
        .hero-section { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .card-hover:hover { transform: translateY(-5px); transition: all 0.3s ease; }
        .admin-badge { background-color: #dc3545; }
    </style>
</head>
<body>
    
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-question-circle"></i> Student Q&A
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php"><i class="bi bi-house"></i> Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="posts.php"><i class="bi bi-list-ul"></i> All Questions</a>
                    </li>
                    <?php if (isLoggedIn()): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="add_post.php"><i class="bi bi-plus-circle"></i> Add Question</a>
                    </li>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav">
                    <?php if (isLoggedIn()): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person"></i> 
                            <?php echo $_SESSION['username']; ?>
                            <?php if (isAdmin()): ?>
                                <span class="badge admin-badge ms-1">Admin</span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person-circle"></i> Profile</a></li>
                            <?php if (isAdmin()): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><h6 class="dropdown-header">Admin Panel</h6></li>
                                <li><a class="dropdown-item" href="admin_dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                                <li><a class="dropdown-item" href="manage_users.php"><i class="bi bi-people"></i> Manage Users</a></li>
                                <li><a class="dropdown-item" href="manage_modules.php"><i class="bi bi-book"></i> Manage Modules</a></li>
                                <li><a class="dropdown-item" href="manage_questions.php"><i class="bi bi-question-square"></i> Manage Questions</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                        </ul>
                    </li>
                    <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php"><i class="bi bi-box-arrow-in-right"></i> Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="register.php"><i class="bi bi-person-plus"></i> Register</a>
                    </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php"><i class="bi bi-envelope"></i> Contact</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show m-3" role="alert">
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show m-3" role="alert">
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="container-fluid py-4">
        <div class="row">
           
            <div class="col-md-4 mb-4">
                <div class="card shadow">
                    <div class="card-body text-center">
                        
                        <div class="mb-3">
                            <div class="rounded-circle bg-primary d-inline-flex align-items-center justify-content-center"
                                 style="width: 150px; height: 150px;">
                                <i class="bi bi-person-fill text-white" style="font-size: 3rem;"></i>
                            </div>
                        </div>
                        
                        <h4><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></h4>
                        <p class="text-muted">@<?= htmlspecialchars($user['username']) ?></p>
                        
                        <?php if (!empty($user['bio'])): ?>
                            <p class="text-muted"><?= htmlspecialchars($user['bio']) ?></p>
                        <?php endif; ?>
                        
                        
                        <div class="row mt-4">
                            <div class="col-4">
                                <div class="border rounded p-2">
                                    <h5 class="mb-0 text-primary"><?= $user_stats['question_count'] ?></h5>
                                    <small>Questions</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="border rounded p-2">
                                    <h5 class="mb-0 text-success"><?= $user_stats['answer_count'] ?></h5>
                                    <small>Answers</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="border rounded p-2">
                                    <h5 class="mb-0 text-warning"><?= $user_stats['accepted_answers'] ?></h5>
                                    <small>Accepted</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            
            <div class="col-md-8">
               
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success"><?= $success ?></div>
                <?php endif; ?>

                
                <div class="card shadow mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="bi bi-person-gear"></i> Edit Profile
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">First Name *</label>
                                    <input type="text" class="form-control" name="first_name" 
                                           value="<?= htmlspecialchars($user['first_name']) ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Last Name *</label>
                                    <input type="text" class="form-control" name="last_name" 
                                           value="<?= htmlspecialchars($user['last_name']) ?>" required>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Username *</label>
                                    <input type="text" class="form-control" name="username" 
                                           value="<?= htmlspecialchars($user['username']) ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email *</label>
                                    <input type="email" class="form-control" name="email" 
                                           value="<?= htmlspecialchars($user['email']) ?>" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Bio</label>
                                <textarea class="form-control" name="bio" rows="3" 
                                          placeholder="Tell us about yourself..."><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                            </div>

                            <button type="submit" name="update_profile" class="btn btn-primary">
                                <i class="bi bi-check-circle"></i> Update Profile
                            </button>
                        </form>
                    </div>
                </div>

                
                <div class="card shadow mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="bi bi-shield-lock"></i> Change Password
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <div class="mb-3">
                                <label class="form-label">Current Password *</label>
                                <input type="password" class="form-control" name="current_password" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">New Password *</label>
                                <input type="password" class="form-control" name="new_password" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Confirm New Password *</label>
                                <input type="password" class="form-control" name="confirm_password" required>
                            </div>

                            <button type="submit" name="change_password" class="btn btn-warning">
                                <i class="bi bi-key"></i> Change Password
                            </button>
                        </form>
                    </div>
                </div>

                
                <div class="card shadow">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="bi bi-question-circle"></i> My Questions (<?= count($user_questions) ?>)
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($user_questions)): ?>
                            <?php foreach ($user_questions as $question): ?>
                                <div class="mb-3 pb-3 border-bottom">
                                    <h6 class="mb-1">
                                        <a href="question_detail.php?id=<?= $question['id'] ?>" class="text-decoration-none">
                                            <?= htmlspecialchars($question['title']) ?>
                                        </a>
                                    </h6>
                                    <div class="small text-muted">
                                        <span class="badge bg-secondary"><?= $question['module_code'] ?></span>
                                        • <?= date('M j, Y', strtotime($question['created_at'])) ?>
                                        • <span class="badge bg-primary"><?= $question['answer_count'] ?> answers</span>
                                        <?php if ($question['accepted_answer_count'] > 0): ?>
                                            <span class="badge bg-success">Solved</span>
                                        <?php endif; ?>
                                        <?php if ($question['is_resolved']): ?>
                                            <span class="badge bg-success">Resolved</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="bi bi-question-circle display-1 text-muted"></i>
                                <h5 class="mt-3">No Questions Yet</h5>
                                <p class="text-muted">You haven't asked any questions yet.</p>
                                <a href="add_post.php" class="btn btn-primary">Ask Your First Question</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

   
    <footer class="bg-dark text-light mt-5">
        <div class="container py-4">
            <div class="row">
                <div class="col-md-6">
                    <h5>Student Q&A System</h5>
                    <p>A platform for students to help each other with coursework questions.</p>
                </div>
                <div class="col-md-3">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="text-light">Home</a></li>
                        <li><a href="posts.php" class="text-light">All Questions</a></li>
                        <li><a href="contact.php" class="text-light">Contact</a></li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h5>Connect</h5>
                    <div class="d-flex gap-3">
                        <a href="#" class="text-light"><i class="bi bi-facebook"></i></a>
                        <a href="#" class="text-light"><i class="bi bi-twitter"></i></a>
                        <a href="#" class="text-light"><i class="bi bi-linkedin"></i></a>
                    </div>
                </div>
            </div>
            <hr>
            <div class="text-center">
                <p>&copy; 2025 Student Q&A System. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>