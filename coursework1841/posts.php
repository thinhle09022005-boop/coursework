<?php
require_once 'config.php';


$search = isset($_GET['search']) ? $_GET['search'] : '';
$module_id = isset($_GET['module_id']) ? $_GET['module_id'] : '';

$query = "SELECT q.*, u.username, u.first_name, u.last_name, m.module_name, m.module_code 
          FROM questions q 
          LEFT JOIN users u ON q.user_id = u.id 
          LEFT JOIN modules m ON q.module_id = m.id 
          WHERE 1=1";

$params = [];

if (!empty($search)) {
    $query .= " AND (q.title LIKE ? OR q.content LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($module_id)) {
    $query .= " AND q.module_id = ?";
    $params[] = $module_id;
}

$query .= " ORDER BY q.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$questions = $stmt->fetchAll();


$modules = $pdo->query("SELECT * FROM modules")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Questions - Student Q&A System</title>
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

    <div class="container py-5">
        <div class="row mb-4">
            <div class="col">
                <h1>All Questions</h1>
                <p class="text-muted">Browse all questions from students</p>
            </div>
            <div class="col-auto">
                <?php if (isLoggedIn()): ?>
                    <a href="add_post.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Ask Question
                    </a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Login to Ask Question
                    </a>
                <?php endif; ?>
            </div>
        </div>

       
        <div class="card mb-4">
            <div class="card-body">
                <form method="get" action="posts.php">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <input type="text" class="form-control" name="search" 
                                   placeholder="Search questions..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" name="module_id">
                                <option value="">All Modules</option>
                                <?php foreach ($modules as $module): ?>
                                    <option value="<?= $module['id'] ?>" 
                                        <?= ($module_id == $module['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($module['module_code']) ?> - <?= htmlspecialchars($module['module_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-1">
                            <button type="submit" class="btn btn-outline-primary w-100">
                                <i class="bi bi-search"></i>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        
        <div class="row">
            <?php if (count($questions) > 0): ?>
                <?php foreach ($questions as $question): ?>
                    <div class="col-12 mb-4">
                        <div class="card card-hover">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-8">
                                        <h5 class="card-title">
                                            <a href="question_detail.php?id=<?= $question['id'] ?>" 
                                               class="text-decoration-none text-dark">
                                                <?= htmlspecialchars($question['title']) ?>
                                            </a>
                                        </h5>
                                        <p class="card-text text-muted">
                                            <?= substr(strip_tags($question['content']), 0, 200) ?>
                                            <?= strlen($question['content']) > 200 ? '...' : '' ?>
                                        </p>
                                        
                                        
                                        <?php if (!empty($question['image_path'])): ?>
                                            <div class="mb-2">
                                                <img src="<?= $question['image_path'] ?>" 
                                                     alt="Question image" 
                                                     class="img-thumbnail" 
                                                     style="max-width: 200px; max-height: 150px;">
                                            </div>
                                        <?php endif; ?>

                                        <div class="d-flex gap-2 mb-2">
                                            <span class="badge bg-success">
                                                <?= htmlspecialchars($question['module_code']) ?>
                                            </span>
                                            <?php if ($question['is_resolved']): ?>
                                                <span class="badge bg-success">
                                                    <i class="bi bi-check-circle"></i> Resolved
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-warning">
                                                    <i class="bi bi-question-circle"></i> Unresolved
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="d-flex gap-3 text-muted small">
                                            <span>
                                                <i class="bi bi-person"></i> 
                                                <?= htmlspecialchars($question['first_name'] . ' ' . $question['last_name']) ?>
                                                (<?= htmlspecialchars($question['username']) ?>)
                                            </span>
                                            <span>
                                                <i class="bi bi-calendar"></i> 
                                                <?= date('M j, Y', strtotime($question['created_at'])) ?>
                                            </span>
                                            <span>
                                                <i class="bi bi-chat"></i> 
                                                <?php 
                                                
                                                $answers_count = $pdo->prepare("SELECT COUNT(*) FROM answers WHERE question_id = ?");
                                                $answers_count->execute([$question['id']]);
                                                $answer_count = $answers_count->fetchColumn();
                                                echo $answer_count . ' answer' . ($answer_count != 1 ? 's' : '');
                                                ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        
                                        <div class="d-flex flex-column align-items-end gap-2">
                                            <?php if (isLoggedIn() && ($_SESSION['user_id'] == $question['user_id'] || isAdmin())): ?>
                                                <div class="btn-group">
                                                    <a href="edit_post.php?id=<?= $question['id'] ?>" 
                                                       class="btn btn-warning btn-sm">
                                                        <i class="bi bi-pencil"></i> Edit
                                                    </a>
                                                    <a href="delete_post.php?id=<?= $question['id'] ?>" 
                                                       class="btn btn-danger btn-sm" 
                                                       onclick="return confirm('Are you sure you want to delete this question?')">
                                                        <i class="bi bi-trash"></i> Delete
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <a href="question_detail.php?id=<?= $question['id'] ?>" 
                                               class="btn btn-outline-primary btn-sm">
                                                <i class="bi bi-eye"></i> View Details
                                            </a>
                                            
                                            <?php if ($answer_count > 0): ?>
                                                <a href="question_detail.php?id=<?= $question['id'] ?>" 
                                                   class="btn btn-outline-success btn-sm">
                                                    <i class="bi bi-chat"></i> View Answers
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="card text-center py-5">
                        <div class="card-body">
                            <i class="bi bi-question-circle display-1 text-muted"></i>
                            <h3 class="mt-3">No Questions Found</h3>
                            <p class="text-muted">
                                <?php if (!empty($search) || !empty($module_id)): ?>
                                    Try adjusting your search criteria or 
                                    <a href="posts.php" class="text-decoration-none">view all questions</a>.
                                <?php else: ?>
                                    Be the first to ask a question!
                                <?php endif; ?>
                            </p>
                            <?php if (isLoggedIn()): ?>
                                <a href="add_post.php" class="btn btn-primary mt-3">
                                    <i class="bi bi-plus-circle"></i> Add First Question
                                </a>
                            <?php else: ?>
                                <a href="login.php" class="btn btn-primary mt-3">
                                    <i class="bi bi-plus-circle"></i> Login to Add Question
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        
        <?php if (count($questions) > 0): ?>
        <nav aria-label="Page navigation">
            <ul class="pagination justify-content-center">
                <li class="page-item disabled">
                    <a class="page-link" href="#" tabindex="-1">Previous</a>
                </li>
                <li class="page-item active"><a class="page-link" href="#">1</a></li>
                <li class="page-item"><a class="page-link" href="#">2</a></li>
                <li class="page-item"><a class="page-link" href="#">3</a></li>
                <li class="page-item">
                    <a class="page-link" href="#">Next</a>
                </li>
            </ul>
        </nav>
        <?php endif; ?>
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