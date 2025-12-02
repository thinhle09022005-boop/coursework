<?php
require_once 'config.php';

echo "<h1>Resetting All Passwords to Plain Text</h1>";

try {
    
    $pdo = new PDO($dsn, $username, $password, $options);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    
    $users_passwords = [
        1 => 'password123', 
        2 => 'password123', 
        3 => 'admin123',    
        4 => 'thinh123'     
    ];

    foreach ($users_passwords as $user_id => $plain_password) {
        $query = "UPDATE users SET password = :password WHERE id = :id";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':password', $plain_password);
        $stmt->bindParam(':id', $user_id);
        
        if ($stmt->execute()) {
            echo "<p>✅ Reset password for user ID $user_id to: <strong>$plain_password</strong></p>";
        } else {
            echo "<p>❌ Failed to reset password for user ID $user_id</p>";
        }
    }

    
    echo "<h2>Current Users in Database:</h2>";
    $stmt = $pdo->query("SELECT id, username, email, password FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Password (Plain Text)</th></tr>";
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>{$user['id']}</td>";
        echo "<td>{$user['username']}</td>";
        echo "<td>{$user['email']}</td>";
        echo "<td><strong>{$user['password']}</strong></td>";
        echo "</tr>";
    }
    echo "</table>";

    echo "<h2>Test Logins (Now with Plain Text):</h2>";
    echo "<ul>";
    echo "<li>john@student.com / <strong>password123</strong></li>";
    echo "<li>jane@student.com / <strong>password123</strong></li>";
    echo "<li>admin@university.com / <strong>admin123</strong></li>";
    echo "<li>thinhle09022005@gmail.com / <strong>thinh123</strong></li>";
    echo "</ul>";

    echo "<p><a href='login.php'>Go to Login Page</a></p>";

} catch (PDOException $e) {
    echo "<p style='color: red;'>Database Error: " . $e->getMessage() . "</p>";
}
?>