<?php
// reset_password.php

require_once 'config/session.php';
require_once 'config/db.php';

$token = $_GET['token'] ?? null;
$password_err = $password_success = "";
$show_form = false;

if ($token === null) {
    die("No token provided.");
}

$token_hash = hash("sha256", $token);

$sql = "SELECT id, reset_token_expires_at FROM users WHERE reset_token_hash = ?";
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("s", $token_hash);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user === null) {
        die("Token not found.");
    }

    if (strtotime($user['reset_token_expires_at']) <= time()) {
        die("Token has expired.");
    }
    
    $show_form = true;
    $user_id = $user['id'];
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['user_id'])) {
    $user_id_from_post = $_POST['user_id'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($new_password) || empty($confirm_password)) {
        $password_err = "Please fill in both password fields.";
    } elseif ($new_password !== $confirm_password) {
        $password_err = "Passwords do not match.";
    } elseif (strlen($new_password) < 8) {
        $password_err = "Password must have at least 8 characters.";
    } else {
        $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $sql_update = "UPDATE users SET password_hash = ?, reset_token_hash = NULL, reset_token_expires_at = NULL WHERE id = ?";
        
        if ($stmt_update = $conn->prepare($sql_update)) {
            $stmt_update->bind_param("si", $new_hashed_password, $user_id_from_post);
            if ($stmt_update->execute()) {
                $password_success = "Your password has been reset successfully. You can now log in.";
                $show_form = false; 
            } else {
                $password_err = "Oops! Something went wrong. Please try again later.";
            }
            $stmt_update->close();
        }
    }
}

$page_title = "Reset Password";
require_once 'includes/header.php';
?>

<main>
    <div class="login-container d-flex align-items-center vh-100">
        <div class="login-rightContent position-relative">
            <div class="login-image">
                <img src="assets/images/login-bg.jpg" alt="Login Image" />
            </div>
            <div class="login-text position-absolute text-center top-50 start-50 translate-middle text-white">
                <h2>Welcome to Task Tracker</h2>
                <p>Track your tasks efficiently and stay organized.</p>
            </div>
        </div>
        <div class="login-leftContent">
            <div class="login-form">
                <h1 class="title text-gradient text-center">Reset Your Password</h1>
                
                <?php
                if (!empty($password_err)) echo '<div class="alert alert-danger mt-4">' . htmlspecialchars($password_err) . '</div>';
                if (!empty($password_success)) echo '<div class="alert alert-success mt-4">' . htmlspecialchars($password_success) . '</div>';
                ?>

                <?php if ($show_form): ?>
                    <p class="text-center">Please enter your new password below.</p>
                    <form action="<?php echo htmlspecialchars($_SERVER["REQUEST_URI"]); ?>" method="POST" class="mt-5">
                        <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user_id); ?>">
                        <div class="form-input mb-4">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" required class="form-control" />
                        </div>
                        <div class="form-input mb-4">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required class="form-control" />
                        </div>
                        <button type="submit" class="btn btn-primary">Reset Password</button>
                    </form>
                <?php else: ?>
                    <div class="register text-center mt-4">
                        <p class="mb-0"><a href="login.php">Click here to Login</a></p>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</main>

<?php 
$conn->close();
require_once 'includes/footer.php'; 
?>
