<?php
require_once 'config.php';


require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';
require 'PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$error = '';
$success = '';

if ($_POST && isset($_POST['email'])) {
    $email = trim($_POST['email']);
    
    if (empty($email)) {
        $error = "Please enter your email address!";
    } else {
       
        $query = "SELECT * FROM users WHERE email = :email";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() == 1) {
            $user = $stmt->fetch();
            
            
            $new_password = generateRandomPassword(8);
            
            
            $update_query = "UPDATE users SET password = :password WHERE id = :id";
            $update_stmt = $pdo->prepare($update_query);
            $update_stmt->bindParam(':password', $new_password);
            $update_stmt->bindParam(':id', $user['id']);
            
            if ($update_stmt->execute()) {
                
                $mail = new PHPMailer(true);
                
                try {
                    
                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = 'thinhlpgcc230168@fpt.edu.vn';
                    $mail->Password   = 'pywd dvnk lsex fpio';
                    $mail->SMTPSecure = 'tls';
                    $mail->Port       = 587;
                    
                    
                    $mail->setFrom('thinhlpgcc230168@fpt.edu.vn', 'Student Q&A System');
                    $mail->addAddress($email, $user['first_name'] . ' ' . $user['last_name']);
                    
                    
                    $mail->isHTML(true);
                    $mail->Subject = 'Your New Password - Student Q&A System';
                    
                    $email_body = "
                    <h2>Password Reset</h2>
                    <p>Hello " . htmlspecialchars($user['first_name']) . ",</p>
                    <p>Your password has been reset successfully. Here is your new password:</p>
                    
                    <div style='background: #f8f9fa; padding: 15px; border: 2px solid #007bff; border-radius: 5px; text-align: center; margin: 20px 0;'>
                        <h3 style='color: #007bff; margin: 0;'>Your New Password:</h3>
                        <p style='font-size: 24px; font-weight: bold; color: #28a745; margin: 10px 0;'>$new_password</p>
                    </div>
                    
                    <div style='background: #fff3cd; padding: 15px; border: 1px solid #ffeaa7; border-radius: 5px; margin: 15px 0;'>
                        <h4 style='color: #856404; margin-top: 0;'>⚠️ Important Security Notice:</h4>
                        <ul style='color: #856404;'>
                            <li>Please login and change your password immediately</li>
                            <li>Do not share this password with anyone</li>
                            <li>For security reasons, we recommend choosing a strong, unique password</li>
                        </ul>
                    </div>
                    
                    <p>You can login using this new password at: <a href='http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/login.php'>Login Page</a></p>
                    
                    <p>If you didn't request this password reset, please contact us immediately.</p>
                    
                    <br>
                    <p>Best regards,<br>Student Q&A System Team</p>
                    ";
                    
                    $mail->Body = $email_body;
                    
                    
                    $mail->AltBody = "Password Reset\n\nHello " . $user['first_name'] . ",\n\nYour password has been reset successfully. Here is your new password:\n\nNEW PASSWORD: $new_password\n\n⚠️ Important Security Notice:\n- Please login and change your password immediately\n- Do not share this password with anyone\n- For security reasons, we recommend choosing a strong, unique password\n\nYou can login using this new password at: http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/login.php\n\nIf you didn't request this password reset, please contact us immediately.\n\nBest regards,\nStudent Q&A System Team";
                    
                    $mail->send();
                    $success = "New password has been sent to your email! Please check your inbox (and spam folder).";
                    
                } catch (Exception $e) {
                    $error = "Failed to send email. Please try again later.";
                    error_log("Email Error: " . $mail->ErrorInfo);
                    
                    
                    $rollback_query = "UPDATE users SET password = :old_password WHERE id = :id";
                    $rollback_stmt = $pdo->prepare($rollback_query);
                    $rollback_stmt->bindParam(':old_password', $user['password']);
                    $rollback_stmt->bindParam(':id', $user['id']);
                    $rollback_stmt->execute();
                }
            } else {
                $error = "Error processing your request. Please try again.";
            }
        } else {
            $error = "No account found with that email address.";
        }
    }
}

function generateRandomPassword($length = 8) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%';
    $password = '';
    $chars_length = strlen($chars) - 1;
    
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[rand(0, $chars_length)];
    }
    
    return $password;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Student Q&A System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <?php include 'templates/header.html.php'; ?>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0"><i class="bi bi-key"></i> Forgot Password</h4>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger"><?= $error ?></div>
                        <?php endif; ?>
                        
                        <?php if (!empty($success)): ?>
                            <div class="alert alert-success"><?= $success ?></div>
                        <?php else: ?>
                            <p class="text-muted mb-4">Enter your email address and we'll send you a link to reset your password.</p>
                            
                            <form method="post">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" 
                                           required>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-send"></i> Send Reset Link
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                        
                        <div class="text-center mt-3">
                            <a href="login.php" class="text-decoration-none">
                                <i class="bi bi-arrow-left"></i> Back to Login
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'templates/footer.html.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>