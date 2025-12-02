<?php
require_once 'config.php';
requireAdmin();


$search = isset($_GET['search']) ? $_GET['search'] : '';
$module_id = isset($_GET['module_id']) ? $_GET['module_id'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';


$query = "SELECT q.*, u.username, u.first_name, u.last_name, m.module_name, m.module_code,
          (SELECT COUNT(*) FROM answers a WHERE a.question_id = q.id) as answer_count
          FROM questions q 
          LEFT JOIN users u ON q.user_id = u.id 
          LEFT JOIN modules m ON q.module_id = m.id 
          WHERE 1=1";

$params = [];

if (!empty($search)) {
    $query .= " AND (q.title LIKE ? OR q.content LIKE ? OR u.username LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($module_id)) {
    $query .= " AND q.module_id = ?";
    $params[] = $module_id;
}

if (!empty($status)) {
    if ($status === 'resolved') {
        $query .= " AND q.is_resolved = TRUE";
    } elseif ($status === 'unresolved') {
        $query .= " AND q.is_resolved = FALSE";
    }
}

$query .= " ORDER BY q.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$questions = $stmt->fetchAll();


$modules = $pdo->query("SELECT * FROM modules ORDER BY module_code")->fetchAll();


if (isset($_GET['delete_question'])) {
    $question_id = $_GET['delete_question'];
    
    
    $get_question = "SELECT image_path FROM questions WHERE id = :id";
    $get_stmt = $pdo->prepare($get_question);
    $get_stmt->bindParam(':id', $question_id);
    $get_stmt->execute();
    $question_to_delete = $get_stmt->fetch();
    
    
    if ($question_to_delete && $question_to_delete['image_path']) {
        deleteOldImage($question_to_delete['image_path']);
    }
    
    
    $delete_query = "DELETE FROM questions WHERE id = :id";
    $delete_stmt = $pdo->prepare($delete_query);
    $delete_stmt->bindParam(':id', $question_id);
    
    if ($delete_stmt->execute()) {
        $_SESSION['success'] = "Question deleted successfully!";
    } else {
        $_SESSION['error'] = "Error deleting question.";
    }
    
    header("Location: manage_questions.php");
    exit;
}


if (isset($_GET['toggle_resolve'])) {
    $question_id = $_GET['toggle_resolve'];
    
    $toggle_query = "UPDATE questions SET is_resolved = NOT is_resolved WHERE id = :id";
    $toggle_stmt = $pdo->prepare($toggle_query);
    $toggle_stmt->bindParam(':id', $question_id);
    
    if ($toggle_stmt->execute()) {
        $_SESSION['success'] = "Question status updated!";
    } else {
        $_SESSION['error'] = "Error updating question status.";
    }
    
    header("Location: manage_questions.php");
    exit;
}
?>

<?php include 'templates/header.html.php'; ?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="bi bi-question-square"></i> Manage Questions</h1>
    </div>

    
    <div class="card mb-4">
        <div class="card-body">
            <form method="get" action="manage_questions.php">
                <div class="row g-3">
                    <div class="col-md-4">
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
                                    <?= htmlspecialchars($module['module_code']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" name="status">
                            <option value="">All Status</option>
                            <option value="resolved" <?= ($status === 'resolved') ? 'selected' : '' ?>>Resolved</option>
                            <option value="unresolved" <?= ($status === 'unresolved') ? 'selected' : '' ?>>Unresolved</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-filter"></i> Filter
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>User</th>
                            <th>Module</th>
                            <th>Answers</th>
                            <th>Created</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($questions) > 0): ?>
                            <?php foreach ($questions as $question): ?>
                            <tr>
                                <td><?= $question['id'] ?></td>
                                <td>
                                    <a href="question_detail.php?id=<?= $question['id'] ?>" 
                                       class="text-decoration-none" 
                                       title="<?= htmlspecialchars($question['title']) ?>">
                                        <?= htmlspecialchars(substr($question['title'], 0, 50)) ?>
                                        <?= strlen($question['title']) > 50 ? '...' : '' ?>
                                    </a>
                                    <?php if (!empty($question['image_path'])): ?>
                                        <i class="bi bi-image text-primary ms-1" title="Has image"></i>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($question['first_name'] . ' ' . $question['last_name']) ?>
                                    <br>
                                    <small class="text-muted">@<?= htmlspecialchars($question['username']) ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-secondary">
                                        <?= htmlspecialchars($question['module_code']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-primary"><?= $question['answer_count'] ?></span>
                                </td>
                                <td><?= date('M j, Y', strtotime($question['created_at'])) ?></td>
                                <td>
                                    <?php if ($question['is_resolved']): ?>
                                        <span class="badge bg-success">
                                            <i class="bi bi-check-circle"></i> Resolved
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">
                                            <i class="bi bi-question-circle"></i> Unresolved
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="question_detail.php?id=<?= $question['id'] ?>" 
                                           class="btn btn-info" title="View">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="edit_post.php?id=<?= $question['id'] ?>" 
                                           class="btn btn-warning" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="manage_questions.php?toggle_resolve=<?= $question['id'] ?>" 
                                           class="btn btn-<?= $question['is_resolved'] ? 'warning' : 'success' ?>" 
                                           title="<?= $question['is_resolved'] ? 'Mark as Unresolved' : 'Mark as Resolved' ?>">
                                            <i class="bi bi-<?= $question['is_resolved'] ? 'x-circle' : 'check-circle' ?>"></i>
                                        </a>
                                        <a href="manage_questions.php?delete_question=<?= $question['id'] ?>" 
                                           class="btn btn-danger"
                                           onclick="return confirm('Are you sure you want to delete this question? This will also delete all answers.')"
                                           title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-4">
                                    <i class="bi bi-question-circle display-1 text-muted"></i>
                                    <h4 class="mt-3">No Questions Found</h4>
                                    <p class="text-muted">
                                        <?php if (!empty($search) || !empty($module_id) || !empty($status)): ?>
                                            Try adjusting your search criteria.
                                        <?php else: ?>
                                            No questions have been posted yet.
                                        <?php endif; ?>
                                    </p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            
            <?php if (count($questions) > 0): ?>
            <div class="mt-4 p-3 bg-light rounded">
                <div class="row text-center">
                    <div class="col-md-3">
                        <h4 class="text-primary"><?= count($questions) ?></h4>
                        <small class="text-muted">Total Questions</small>
                    </div>
                    <div class="col-md-3">
                        <h4 class="text-success">
                            <?= count(array_filter($questions, function($q) { return $q['is_resolved']; })) ?>
                        </h4>
                        <small class="text-muted">Resolved</small>
                    </div>
                    <div class="col-md-3">
                        <h4 class="text-warning">
                            <?= count(array_filter($questions, function($q) { return !$q['is_resolved']; })) ?>
                        </h4>
                        <small class="text-muted">Unresolved</small>
                    </div>
                    <div class="col-md-3">
                        <h4 class="text-info">
                            <?= array_sum(array_column($questions, 'answer_count')) ?>
                        </h4>
                        <small class="text-muted">Total Answers</small>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'templates/footer.html.php'; ?>