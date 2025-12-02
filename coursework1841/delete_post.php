<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$id = $_GET['id'];

$query = "SELECT * FROM questions WHERE id = :id";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$question = $stmt->fetch();

if ($question['user_id'] != $_SESSION['user_id'] && !isAdmin()) {
    redirect('posts.php');
}

if ($question['image_path'] && file_exists($question['image_path'])) {
    unlink($question['image_path']);
}

$query = "DELETE FROM questions WHERE id = :id";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();

redirect('posts.php');
?>