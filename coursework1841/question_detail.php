<?php
require_once 'config.php';

if (!isset($_GET['id'])) {
    redirect('posts.php');
}

$question_id = $_GET['id'];


$query = "SELECT q.*, u.username, u.first_name, u.last_name, m.module_name, m.module_code 
          FROM questions q 
          LEFT JOIN users u ON q.user_id = u.id 
          LEFT JOIN modules m ON q.module_id = m.id 
          WHERE q.id = :id";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':id', $question_id);
$stmt->execute();
$question = $stmt->fetch();

if (!$question) {
    redirect('posts.php');
}


$answers_query = "SELECT a.*, u.username, u.first_name, u.last_name, u.role 
                  FROM answers a 
                  LEFT JOIN users u ON a.user_id = u.id 
                  WHERE a.question_id = :question_id 
                  ORDER BY a.is_accepted DESC, a.created_at ASC";
$answers_stmt = $pdo->prepare($answers_query);
$answers_stmt->bindParam(':question_id', $question_id);
$answers_stmt->execute();
$answers = $answers_stmt->fetchAll();


if ($_POST && isset($_POST['answer_content']) && isLoggedIn()) {
    $answer_content = trim($_POST['answer_content']);
    
    if (!empty($answer_content)) {
        $insert_answer = "INSERT INTO answers (question_id, user_id, content) 
                         VALUES (:question_id, :user_id, :content)";
        $stmt = $pdo->prepare($insert_answer);
        $stmt->bindParam(':question_id', $question_id);
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
        $stmt->bindParam(':content', $answer_content);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Your answer has been posted!";
            header("Location: question_detail.php?id=" . $question_id);
            exit;
        }
    }
}


if (isset($_GET['accept_answer']) && isLoggedIn()) {
    $answer_id = $_GET['accept_answer'];
    
    if (isAdmin()) {
        
        $reset_query = "UPDATE answers SET is_accepted = FALSE WHERE question_id = :question_id";
        $reset_stmt = $pdo->prepare($reset_query);
        $reset_stmt->bindParam(':question_id', $question_id);
        $reset_stmt->execute();
        
        
        $accept_query = "UPDATE answers SET is_accepted = TRUE WHERE id = :answer_id";
        $accept_stmt = $pdo->prepare($accept_query);
        $accept_stmt->bindParam(':answer_id', $answer_id);
        
        if ($accept_stmt->execute()) {
            
            $update_question = "UPDATE questions SET is_resolved = TRUE WHERE id = :question_id";
            $update_stmt = $pdo->prepare($update_question);
            $update_stmt->bindParam(':question_id', $question_id);
            $update_stmt->execute();
            
            $_SESSION['success'] = "Answer accepted! Question marked as resolved.";
            header("Location: question_detail.php?id=" . $question_id);
            exit;
        }
    } else {
        $_SESSION['error'] = "You don't have permission to accept answers.";
        header("Location: question_detail.php?id=" . $question_id);
        exit;
    }
}


if (isset($_GET['delete_answer']) && isLoggedIn()) {
    $answer_id = $_GET['delete_answer'];
    
    // Check if the user owns the answer or is admin
    $check_answer = "SELECT * FROM answers WHERE id = :answer_id";
    $check_stmt = $pdo->prepare($check_answer);
    $check_stmt->bindParam(':answer_id', $answer_id);
    $check_stmt->execute();
    $answer_to_delete = $check_stmt->fetch();
    
    if ($answer_to_delete && ($_SESSION['user_id'] == $answer_to_delete['user_id'] || isAdmin())) {
        $delete_query = "DELETE FROM answers WHERE id = :answer_id";
        $delete_stmt = $pdo->prepare($delete_query);
        $delete_stmt->bindParam(':answer_id', $answer_id);
        
        if ($delete_stmt->execute()) {
            $_SESSION['success'] = "Answer deleted successfully!";
            header("Location: question_detail.php?id=" . $question_id);
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($question['title']) ?> - Student Q&A System</title>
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
        <div class="row">
            <div class="col-lg-8">
                <!-- Question -->
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <h1 class="card-title h3"><?= htmlspecialchars($question['title']) ?></h1>
                            <?php if (isLoggedIn() && ($_SESSION['user_id'] == $question['user_id'] || isAdmin())): ?>
                                <div class="btn-group">
                                    <a href="edit_post.php?id=<?= $question['id'] ?>" class="btn btn-warning btn-sm">
                                        <i class="bi bi-pencil"></i> Edit
                                    </a>
                                    <a href="delete_post.php?id=<?= $question['id'] ?>" class="btn btn-danger btn-sm" 
                                       onclick="return confirm('Are you sure?')">
                                        <i class="bi bi-trash"></i> Delete
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-3">
                            <span class="badge bg-success me-2"><?= htmlspecialchars($question['module_code']) ?></span>
                            <?php if ($question['is_resolved']): ?>
                                <span class="badge bg-success"><i class="bi bi-check-circle"></i> Resolved</span>
                            <?php else: ?>
                                <span class="badge bg-warning"><i class="bi bi-question-circle"></i> Unresolved</span>
                            <?php endif; ?>
                        </div>

                        
                        <?php if (!empty($question['image_path'])): ?>
                            <div class="mb-4 text-center">
                                <img src="<?= $question['image_path'] ?>" 
                                     alt="Question image" 
                                     class="img-fluid rounded" 
                                     style="max-height: 400px;">
                            </div>
                        <?php endif; ?>

                        <div class="question-content mb-4">
                            <?= nl2br(htmlspecialchars($question['content'])) ?>
                        </div>

                        <div class="d-flex justify-content-between align-items-center text-muted small">
                            <div>
                                <i class="bi bi-person"></i> 
                                Asked by <?= htmlspecialchars($question['first_name'] . ' ' . $question['last_name']) ?>
                                (<?= htmlspecialchars($question['username']) ?>)
                            </div>
                            <div>
                                <i class="bi bi-calendar"></i> 
                                <?= date('F j, Y \a\t g:i A', strtotime($question['created_at'])) ?>
                            </div>
                        </div>
                    </div>
                </div>

                
                <div class="answers-section">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3>
                            <?= count($answers) ?> Answer<?= count($answers) !== 1 ? 's' : '' ?>
                        </h3>
                    </div>

                    <?php if (count($answers) > 0): ?>
                        <?php foreach ($answers as $answer): ?>
                            <div class="card mb-3 <?= $answer['is_accepted'] ? 'border-success' : '' ?>">
                                <div class="card-body">
                                    <?php if ($answer['is_accepted']): ?>
                                        <div class="alert alert-success py-2 mb-3">
                                            <i class="bi bi-check-circle-fill"></i> 
                                            <strong>Accepted Answer</strong>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="answer-content mb-3">
                                        <?= nl2br(htmlspecialchars($answer['content'])) ?>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="text-muted small">
                                            <i class="bi bi-person"></i> 
                                            Answered by 
                                            <strong><?= htmlspecialchars($answer['first_name'] . ' ' . $answer['last_name']) ?></strong>
                                            (<?= htmlspecialchars($answer['username']) ?>)
                                            <?php if ($answer['role'] === 'admin'): ?>
                                                <span class="badge bg-danger ms-1">Admin</span>
                                            <?php endif; ?>
                                            • 
                                            <i class="bi bi-calendar"></i> 
                                            <?= date('M j, Y \a\t g:i A', strtotime($answer['created_at'])) ?>
                                        </div>

                                        <div class="answer-actions">
                                            <?php if (isLoggedIn()): ?>
                                                <?php if (!$question['is_resolved'] && isAdmin()): ?>
                                                    <a href="question_detail.php?id=<?= $question['id'] ?>&accept_answer=<?= $answer['id'] ?>" 
                                                       class="btn btn-success btn-sm"
                                                       onclick="return confirm('Mark this as the accepted answer?')">
                                                        <i class="bi bi-check-circle"></i> Accept
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <?php if ($_SESSION['user_id'] == $answer['user_id'] || isAdmin()): ?>
                                                    <a href="question_detail.php?id=<?= $question['id'] ?>&delete_answer=<?= $answer['id'] ?>" 
                                                       class="btn btn-danger btn-sm"
                                                       onclick="return confirm('Are you sure you want to delete this answer?')">
                                                        <i class="bi bi-trash"></i> Delete
                                                    </a>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="card text-center py-5">
                            <div class="card-body">
                                <i class="bi bi-chat-dots display-1 text-muted"></i>
                                <h4 class="mt-3">No Answers Yet</h4>
                                <p class="text-muted">Be the first to answer this question!</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Answer Form -->
                <?php if (isLoggedIn()): ?>
                    <div class="card mt-4">
                        <div class="card-header bg-light">
                            <h4 class="mb-0"><i class="bi bi-pencil-square"></i> Your Answer</h4>
                        </div>
                        <div class="card-body">
                            <form method="post">
                                <div class="mb-3">
                                    <label for="answer_content" class="form-label">Write your answer *</label>
                                    <textarea class="form-control" id="answer_content" name="answer_content" 
                                              rows="6" placeholder="Provide a detailed answer to help the question author..."
                                              required></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-send"></i> Post Your Answer
                                </button>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card mt-4">
                        <div class="card-body text-center">
                            <h5>Want to answer this question?</h5>
                            <p class="text-muted">Please log in to post an answer.</p>
                            <a href="login.php" class="btn btn-primary">Log In</a>
                            <a href="register.php" class="btn btn-outline-primary">Register</a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="col-lg-4">
                
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Question Info</h5>
                        <ul class="list-unstyled">
                            <li class="mb-2">
                                <strong>Module:</strong><br>
                                <?= htmlspecialchars($question['module_name']) ?>
                            </li>
                            <li class="mb-2">
                                <strong>Asked:</strong><br>
                                <?= date('M j, Y', strtotime($question['created_at'])) ?>
                            </li>
                            <li class="mb-2">
                                <strong>Status:</strong><br>
                                <?= $question['is_resolved'] ? 
                                    '<span class="badge bg-success">Resolved</span>' : 
                                    '<span class="badge bg-warning">Unresolved</span>' ?>
                            </li>
                            <li class="mb-2">
                                <strong>Answers:</strong><br>
                                <span class="badge bg-primary"><?= count($answers) ?></span>
                            </li>
                        </ul>
                        <div class="d-grid gap-2">
                            <a href="posts.php" class="btn btn-outline-primary">
                                <i class="bi bi-arrow-left"></i> Back to Questions
                            </a>
                            <a href="add_post.php" class="btn btn-primary">
                                <i class="bi bi-plus-circle"></i> Add Question
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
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