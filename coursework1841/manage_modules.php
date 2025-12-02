<?php
require_once 'config.php';
requireAdmin();


$modules = $pdo->query("SELECT m.*, COUNT(q.id) as question_count 
                      FROM modules m 
                      LEFT JOIN questions q ON m.id = q.module_id 
                      GROUP BY m.id 
                      ORDER BY m.created_at DESC")->fetchAll();


if (isset($_POST['add_module'])) {
    $module_code = trim($_POST['module_code']);
    $module_name = trim($_POST['module_name']);
    $description = trim($_POST['description']);

    if (empty($module_code) || empty($module_name)) {
        $_SESSION['error'] = "Module code and name are required!";
    } else {
        
        $check_query = "SELECT id FROM modules WHERE module_code = :module_code";
        $check_stmt = $pdo->prepare($check_query);
        $check_stmt->bindParam(':module_code', $module_code);
        $check_stmt->execute();

        if ($check_stmt->rowCount() > 0) {
            $_SESSION['error'] = "Module code already exists!";
        } else {
            $query = "INSERT INTO modules (module_code, module_name, description) 
                      VALUES (:module_code, :module_name, :description)";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':module_code', $module_code);
            $stmt->bindParam(':module_name', $module_name);
            $stmt->bindParam(':description', $description);

            if ($stmt->execute()) {
                $_SESSION['success'] = "Module added successfully!";
                header("Location: manage_modules.php");
                exit;
            } else {
                $_SESSION['error'] = "Error adding module.";
            }
        }
    }
}


if (isset($_POST['update_module'])) {
    $module_id = $_POST['module_id'];
    $module_code = trim($_POST['module_code']);
    $module_name = trim($_POST['module_name']);
    $description = trim($_POST['description']);

    if (empty($module_code) || empty($module_name)) {
        $_SESSION['error'] = "Module code and name are required!";
    } else {
        
        $check_query = "SELECT id FROM modules WHERE module_code = :module_code AND id != :module_id";
        $check_stmt = $pdo->prepare($check_query);
        $check_stmt->bindParam(':module_code', $module_code);
        $check_stmt->bindParam(':module_id', $module_id);
        $check_stmt->execute();

        if ($check_stmt->rowCount() > 0) {
            $_SESSION['error'] = "Module code already exists!";
        } else {
            $query = "UPDATE modules SET module_code = :module_code, module_name = :module_name, description = :description WHERE id = :id";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':module_code', $module_code);
            $stmt->bindParam(':module_name', $module_name);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':id', $module_id);

            if ($stmt->execute()) {
                $_SESSION['success'] = "Module updated successfully!";
                header("Location: manage_modules.php");
                exit;
            } else {
                $_SESSION['error'] = "Error updating module.";
            }
        }
    }
}


if (isset($_GET['delete_module'])) {
    $module_id = $_GET['delete_module'];
    
    
    $check_questions = "SELECT COUNT(*) FROM questions WHERE module_id = :module_id";
    $check_stmt = $pdo->prepare($check_questions);
    $check_stmt->bindParam(':module_id', $module_id);
    $check_stmt->execute();
    $question_count = $check_stmt->fetchColumn();

    if ($question_count > 0) {
        $_SESSION['error'] = "Cannot delete module that has questions. Please delete or reassign the questions first.";
    } else {
        $query = "DELETE FROM modules WHERE id = :id";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':id', $module_id);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Module deleted successfully!";
        } else {
            $_SESSION['error'] = "Error deleting module.";
        }
    }
    
    header("Location: manage_modules.php");
    exit;
}
?>

<?php include 'templates/header.html.php'; ?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="bi bi-book"></i> Manage Modules</h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModuleModal">
            <i class="bi bi-plus-circle"></i> Add Module
        </button>
    </div>

    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Module Code</th>
                            <th>Module Name</th>
                            <th>Description</th>
                            <th>Questions</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($modules as $module): ?>
                        <tr>
                            <td><?= $module['id'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($module['module_code']) ?></strong>
                            </td>
                            <td><?= htmlspecialchars($module['module_name']) ?></td>
                            <td>
                                <?= !empty($module['description']) ? htmlspecialchars($module['description']) : '<span class="text-muted">No description</span>' ?>
                            </td>
                            <td>
                                <span class="badge bg-primary"><?= $module['question_count'] ?></span>
                            </td>
                            <td><?= date('M j, Y', strtotime($module['created_at'])) ?></td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-warning" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editModuleModal" 
                                            data-module-id="<?= $module['id'] ?>"
                                            data-module-code="<?= htmlspecialchars($module['module_code']) ?>"
                                            data-module-name="<?= htmlspecialchars($module['module_name']) ?>"
                                            data-module-description="<?= htmlspecialchars($module['description']) ?>">
                                        <i class="bi bi-pencil"></i> Edit
                                    </button>
                                    <?php if ($module['question_count'] == 0): ?>
                                        <a href="manage_modules.php?delete_module=<?= $module['id'] ?>" 
                                           class="btn btn-danger"
                                           onclick="return confirm('Are you sure you want to delete this module?')">
                                            <i class="bi bi-trash"></i> Delete
                                        </a>
                                    <?php else: ?>
                                        <button class="btn btn-danger" disabled 
                                                title="Cannot delete module with questions">
                                            <i class="bi bi-trash"></i> Delete
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>


<div class="modal fade" id="addModuleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Module</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="post">
                    <div class="mb-3">
                        <label class="form-label">Module Code *</label>
                        <input type="text" class="form-control" name="module_code" 
                               placeholder="e.g., COMP1841" required maxlength="20">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Module Name *</label>
                        <input type="text" class="form-control" name="module_name" 
                               placeholder="e.g., Web Programming 1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3" 
                                  placeholder="Optional module description"></textarea>
                    </div>
                    <div class="d-grid">
                        <button type="submit" name="add_module" class="btn btn-primary">Add Module</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Edit Module Modal -->
<div class="modal fade" id="editModuleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Module</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="post">
                    <input type="hidden" name="module_id" id="edit_module_id">
                    <div class="mb-3">
                        <label class="form-label">Module Code *</label>
                        <input type="text" class="form-control" name="module_code" 
                               id="edit_module_code" required maxlength="20">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Module Name *</label>
                        <input type="text" class="form-control" name="module_name" 
                               id="edit_module_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" id="edit_module_description" 
                                  rows="3"></textarea>
                    </div>
                    <div class="d-grid">
                        <button type="submit" name="update_module" class="btn btn-primary">Update Module</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>

document.addEventListener('DOMContentLoaded', function() {
    const editModal = document.getElementById('editModuleModal');
    
    editModal.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        const moduleId = button.getAttribute('data-module-id');
        const moduleCode = button.getAttribute('data-module-code');
        const moduleName = button.getAttribute('data-module-name');
        const moduleDescription = button.getAttribute('data-module-description');
        
        document.getElementById('edit_module_id').value = moduleId;
        document.getElementById('edit_module_code').value = moduleCode;
        document.getElementById('edit_module_name').value = moduleName;
        document.getElementById('edit_module_description').value = moduleDescription;
    });
});
</script>

<?php include 'templates/footer.html.php'; ?>