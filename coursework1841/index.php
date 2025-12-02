<?php
require_once 'config.php';

$query = "SELECT q.*, u.username, m.module_name 
          FROM questions q 
          LEFT JOIN users u ON q.user_id = u.id 
          LEFT JOIN modules m ON q.module_id = m.id 
          ORDER BY q.created_at DESC 
          LIMIT 6";
$stmt = $pdo->prepare($query);
$stmt->execute();
$recent_questions = $stmt->fetchAll();

include 'templates/home.html.php';
?>