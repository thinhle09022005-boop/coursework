<?php
require_once 'config.php';
requireAdmin();


$users_count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$questions_count = $pdo->query("SELECT COUNT(*) FROM questions")->fetchColumn();
$modules_count = $pdo->query("SELECT COUNT(*) FROM modules")->fetchColumn();
$messages_count = $pdo->query("SELECT COUNT(*) FROM contact_messages")->fetchColumn();


$recent_questions = $pdo->query("
    SELECT q.*, u.username, m.module_name 
    FROM questions q 
    LEFT JOIN users u ON q.user_id = u.id 
    LEFT JOIN modules m ON q.module_id = m.id 
    ORDER BY q.created_at DESC 
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);


$recent_users = $pdo->query("
    SELECT * FROM users 
    ORDER BY created_at DESC 
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include 'templates/header.html.php'; ?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="bi bi-speedometer2"></i> Admin Dashboard</h1>
        <div class="btn-group">
            <a href="manage_users.php" class="btn btn-outline-primary">Manage Users</a>
            <a href="manage_questions.php" class="btn btn-outline-primary">Manage Questions</a>
        </div>
    </div>

    
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Users</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $users_count ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-people fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Total Questions</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $questions_count ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-question-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Modules</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $modules_count ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-book fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Contact Messages</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $messages_count ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-envelope fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        
        <div class="col-lg-6 mb-4">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Recent Questions</h6>
                </div>
                <div class="card-body">
                    <?php foreach ($recent_questions as $question): ?>
                        <div class="mb-3 pb-3 border-bottom">
                            <h6 class="font-weight-bold">
                                <a href="question_detail.php?id=<?= $question['id'] ?>" class="text-decoration-none">
                                    <?= htmlspecialchars($question['title']) ?>
                                </a>
                            </h6>
                            <div class="small text-muted">
                                By <?= htmlspecialchars($question['username']) ?> • 
                                <?= date('M j, Y', strtotime($question['created_at'])) ?> •
                                <?= htmlspecialchars($question['module_name']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <a href="manage_questions.php" class="btn btn-primary btn-sm">View All Questions</a>
                </div>
            </div>
        </div>

        
        <div class="col-lg-6 mb-4">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Recent Users</h6>
                </div>
                <div class="card-body">
                    <?php foreach ($recent_users as $user): ?>
                        <div class="mb-3 pb-3 border-bottom">
                            <h6 class="font-weight-bold"><?= htmlspecialchars($user['username']) ?></h6>
                            <div class="small text-muted">
                                <?= htmlspecialchars($user['email']) ?> • 
                                <?= date('M j, Y', strtotime($user['created_at'])) ?> •
                                <span class="badge <?= $user['role'] === 'admin' ? 'bg-danger' : 'bg-secondary' ?>">
                                    <?= ucfirst($user['role']) ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <a href="manage_users.php" class="btn btn-primary btn-sm">View All Users</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'templates/footer.html.php'; ?>