<?php
// forgot_password.php

require_once 'config/session.php';
require_once 'config/db.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/phpmailer/Exception.php';
require 'vendor/phpmailer/PHPMailer.php';
require 'vendor/phpmailer/SMTP.php';

$email = "";
$email_err = "";
$email_sent_msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"]);

    if (empty($email)) {
        $email_err = "Please enter your email address.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email_err = "Invalid email format.";
    } else {
        $sql = "SELECT id FROM users WHERE email = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows == 1) {
                $stmt->bind_result($user_id);
                $stmt->fetch();

                // Generate a secure token
                $token = bin2hex(random_bytes(50));
                $token_hash = hash("sha256", $token);
                $expiry = date("Y-m-d H:i:s", time() + 60 * 30); // 30 minutes expiry

                $sql_update = "UPDATE users SET reset_token_hash = ?, reset_token_expires_at = ? WHERE id = ?";
                if ($stmt_update = $conn->prepare($sql_update)) {
                    $stmt_update->bind_param("ssi", $token_hash, $expiry, $user_id);
                    $stmt_update->execute();

                    // Construct the reset link
                    // IMPORTANT: Replace 'http://localhost/task-tracker' with your actual domain
                    $reset_link = "http://localhost/task-tracke-ssr/reset_password.php?token=" . $token;

                    // Send the email
                    $mail = new PHPMailer(true);
                    try {
                        $mail->isSMTP();
                        $mail->Host       = 'smtp.gmail.com';
                        $mail->SMTPAuth   = true;
                        $mail->Username   = 'rosemol724@gmail.com'; // <<<<<<< REPLACE WITH YOUR SMTP USERNAME
                        $mail->Password   = 'glbq oklg sfpa nxcy';      // <<<<<<< REPLACE WITH YOUR SMTP PASSWORD
                        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                        $mail->Port       = 587;

                        $mail->setFrom('rosemol724@gmail.com', 'Task Tracker'); // <<<<<<< REPLACE
                        $mail->addAddress($email);

                        $mail->isHTML(true);
                        $mail->Subject = 'Password Reset Request';
                        $mail->Body    = "Hello,<br><br>Please click on the link below to reset your password:<br><a href='" . $reset_link . "'>" . $reset_link . "</a><br><br>This link will expire in 30 minutes.<br><br>If you did not request a password reset, please ignore this email.<br><br>Thank you,<br>The Task Tracker Team";

                        $mail->send();
                        $email_sent_msg = "If an account with that email exists, a password reset link has been sent.";
                    } catch (Exception $e) {
                        $email_err = "Could not send the email. Please try again later.";
                    }
                }
            } else {
                // To prevent user enumeration, show the same message whether the email exists or not
                $email_sent_msg = "If an account with that email exists, a password reset link has been sent.";
            }
            $stmt->close();
        }
    }
    $conn->close();
}

$page_title = "Forgot Password";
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
                <h1 class="title text-gradient text-center">Forgot Password</h1>
                <p class="text-center">Enter your email to receive a reset link.</p>
                <?php
                if (!empty($email_err)) echo '<div class="alert alert-danger mt-4">' . htmlspecialchars($email_err) . '</div>';
                if (!empty($email_sent_msg)) echo '<div class="alert alert-success mt-4">' . htmlspecialchars($email_sent_msg) . '</div>';
                ?>
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" class="mt-5">
                    <div class="form-input mb-4">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required class="form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($email); ?>" placeholder="Enter your email" />
                        <div class="invalid-feedback"><?php echo $email_err; ?></div>
                    </div>
                    <button type="submit" class="btn btn-primary">Send Reset Link</button>
                    <div class="register text-center mt-4">
                        <p class="mb-0">Remember your password? <a href="login.php">Login</a></p>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>
