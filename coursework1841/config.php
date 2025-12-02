<?php
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);


$host = 'localhost';
$db_name = 'student_qa_system';
$username = 'root';
$password = '';


try {
    $pdo = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    error_log("Connection error: " . $e->getMessage());
    die("Database connection failed: " . $e->getMessage());
}


function uploadImage($fileInputName, $targetDir = "uploads/") {
    $result = [
        'success' => false,
        'message' => '',
        'file_path' => '',
        'file_name' => ''
    ];
    
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK) {
        $result['message'] = "No file uploaded or upload error.";
        return $result;
    }
    
    $originalFileName = basename($_FILES[$fileInputName]["name"]);
    $fileType = strtolower(pathinfo($originalFileName, PATHINFO_EXTENSION));
    
 
    $fileName = uniqid() . '_' . time() . '.' . $fileType;
    $targetFile = $targetDir . $fileName;
    
    
    $allowedTypes = ['jpg', 'png', 'jpeg', 'gif', 'webp'];
    if (!in_array($fileType, $allowedTypes)) {
        $result['message'] = "Sorry, only JPG, JPEG, PNG, GIF & WEBP files are allowed.";
        return $result;
    }
    
    
    if ($_FILES[$fileInputName]["size"] > 5000000) {
        $result['message'] = "Sorry, your file is too large. Maximum size is 5MB.";
        return $result;
    }
    
    
    if (move_uploaded_file($_FILES[$fileInputName]["tmp_name"], $targetFile)) {
        $result['success'] = true;
        $result['message'] = "File uploaded successfully.";
        $result['file_path'] = $targetFile;
        $result['file_name'] = $fileName;
    } else {
        $result['message'] = "Sorry, there was an error uploading your file.";
    }
    
    return $result;
}

function deleteOldImage($filePath) {
    if (!empty($filePath) && file_exists($filePath) && is_file($filePath)) {
        unlink($filePath);
        return true;
    }
    return false;
}


function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireAdmin() {
    if (!isLoggedIn() || !isAdmin()) {
        $_SESSION['error'] = "Access denied. Admin privileges required.";
        header("Location: login.php");
        exit;
    }
}

function redirect($url) {
    header("Location: $url");
    exit;
}
?>