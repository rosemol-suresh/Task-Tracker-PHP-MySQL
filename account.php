<?php
// account.php

// 1. Initialize session and check for logged-in user
require_once 'config/session.php';
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

// 2. Include database connection
require_once 'config/db.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;


$user_id = $_SESSION['id'];
// Initialize all variables
$first_name = $last_name = $email = $phone = $profile_picture_path = "";
$update_details_err = $update_details_success = "";
$password_err = "";
$flash_message = ["type" => "", "message" => ""];

// Check for any flash messages and then clear them
if (isset($_SESSION['flash_message'])) {
    $flash_message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}

// 3. --- FORM PROCESSING ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // CSRF Token Validation
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die('CSRF token validation failed.');
    }

    // --- Handle Profile Details Update ---
    if (isset($_POST['update_details'])) {
        $first_name = trim($_POST['firstName']);
        $last_name = trim($_POST['lastName']);
        $phone = trim($_POST['phone']);

        if (empty($first_name) || empty($last_name)) {
            $update_details_err = "First and Last name cannot be empty.";
        } else {
            $sql = "UPDATE users SET first_name = ?, last_name = ?, phone = ? WHERE id = ?";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("sssi", $first_name, $last_name, $phone, $user_id);
                if ($stmt->execute()) {
                    $_SESSION['first_name'] = $first_name; // Update session variable
                    $_SESSION['flash_message'] = ["type" => "success", "message" => "Your details have been updated successfully."];
                    header("location: account.php");
                    exit();
                } else {
                    $update_details_err = "Oops! Something went wrong. Please try again later.";
                }
                $stmt->close();
            }
        }
    }

    // --- Handle Password Change ---
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $password_err = "Please fill in all password fields.";
        } elseif ($new_password !== $confirm_password) {
            $password_err = "New passwords do not match.";
        } elseif (strlen($new_password) < 8) {
            $password_err = "Password must have at least 8 characters.";
        } else {
            $sql = "SELECT password_hash FROM users WHERE id = ?";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $stmt->store_result();
                $stmt->bind_result($hashed_password);
                $stmt->fetch();

                if (password_verify($current_password, $hashed_password)) {
                    $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $sql_update = "UPDATE users SET password_hash = ? WHERE id = ?";
                    if ($stmt_update = $conn->prepare($sql_update)) {
                        $stmt_update->bind_param("si", $new_hashed_password, $user_id);
                        if ($stmt_update->execute()) {
                            // CHANGED: Use flash message for success and redirect
                            $_SESSION['flash_message'] = ["type" => "success", "message" => "Your password has been changed successfully."];
                            header("location: account.php");
                            exit();
                        } else {
                            $password_err = "Oops! Something went wrong.";
                        }
                        $stmt_update->close();
                    }
                } else {
                    $password_err = "The current password you entered is incorrect.";
                }
                $stmt->close();
            }
        }
    }

    // --- Handle "Send OTP" for Email Change ---
    if (isset($_POST['send_otp'])) {
        $new_email = trim($_POST['new_email']);

        if (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash_message'] = ["type" => "danger", "message" => "Invalid email format."];
        } else {
            $sql = "SELECT id FROM users WHERE email = ?";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("s", $new_email);
                $stmt->execute();
                $stmt->store_result();
                if ($stmt->num_rows > 0) {
                    $_SESSION['flash_message'] = ["type" => "danger", "message" => "This email is already taken by another account."];
                } else {
                    $otp = random_int(100000, 999999);
                    $_SESSION['otp_code'] = $otp;
                    $_SESSION['new_email'] = $new_email;
                    $_SESSION['otp_expires'] = time() + 300; // 5 minutes

                    $mail = new PHPMailer(true);
                    try {
                        //Server settings
                        $mail->isSMTP();
                        $mail->Host       = 'smtp.gmail.com';
                        $mail->SMTPAuth   = true;
                        $mail->Username   = 'rosemol724@gmail.com'; // <<<<<<< REPLACE
                        $mail->Password   = 'glbq oklg sfpa nxcy'; // <<<<<<< REPLACE
                        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                        $mail->Port       = 587;

                        //Recipients
                        $mail->setFrom('rosemol724@gmail.com', 'Task Tracker'); // <<<<<<< REPLACE
                        $mail->addAddress($new_email);

                        //Content
                        $mail->isHTML(true);
                        $mail->Subject = 'Your Verification Code for Task Tracker';
                        $mail->Body    = "Hello,<br><br>Your verification code is: <b>$otp</b><br><br>This code will expire in 5 minutes.<br><br>Thank you,<br>The Task Tracker Team";
                        $mail->AltBody = "Your verification code is: $otp";

                        $mail->send();
                        $_SESSION['flash_message'] = ["type" => "success", "message" => "A verification code has been sent to your new email."];
                    } catch (Exception $e) {
                        $_SESSION['flash_message'] = ["type" => "danger", "message" => "Message could not be sent. Mailer Error: {$mail->ErrorInfo}"];
                    }
                }
                $stmt->close();
            }
        }
        header("location: account.php");
        exit();
    }

    // --- Handle "Verify OTP" and Update Email ---
    if (isset($_POST['verify_otp'])) {
        $submitted_otp = trim($_POST['otp_code']);
        $new_email = $_POST['new_email_hidden'];

        if (empty($_SESSION['otp_code']) || empty($_SESSION['otp_expires']) || empty($_SESSION['new_email'])) {
            $_SESSION['flash_message'] = ["type" => "danger", "message" => "Verification process not started. Please try again."];
        } elseif ($_SESSION['otp_expires'] < time()) {
            $_SESSION['flash_message'] = ["type" => "danger", "message" => "Verification code has expired. Please try again."];
            unset($_SESSION['otp_code'], $_SESSION['otp_expires'], $_SESSION['new_email']);
        } elseif ($submitted_otp != $_SESSION['otp_code'] || $new_email != $_SESSION['new_email']) {
            $_SESSION['flash_message'] = ["type" => "danger", "message" => "Invalid verification code."];
        } else {
            $sql = "UPDATE users SET email = ? WHERE id = ?";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("si", $new_email, $user_id);
                if ($stmt->execute()) {
                    $_SESSION['flash_message'] = ["type" => "success", "message" => "Your email has been updated successfully."];
                } else {
                    $_SESSION['flash_message'] = ["type" => "danger", "message" => "Failed to update email. Please try again."];
                }
                $stmt->close();
            }
            unset($_SESSION['otp_code'], $_SESSION['otp_expires'], $_SESSION['new_email']);
        }
        header("location: account.php");
        exit();
    }

    // --- Handle Picture Deletion ---
    if (isset($_POST['delete_picture'])) {
        $sql_select = "SELECT profile_picture_path FROM users WHERE id = ?";
        if ($stmt_select = $conn->prepare($sql_select)) {
            $stmt_select->bind_param("i", $user_id);
            $stmt_select->execute();
            $stmt_select->store_result();
            if ($stmt_select->num_rows == 1) {
                $stmt_select->bind_result($current_path);
                $stmt_select->fetch();

                if (!empty($current_path) && file_exists($current_path)) {
                    unlink($current_path);
                }
            }
            $stmt_select->close();

            $sql_update = "UPDATE users SET profile_picture_path = NULL WHERE id = ?";
            if ($stmt_update = $conn->prepare($sql_update)) {
                $stmt_update->bind_param("i", $user_id);
                $stmt_update->execute();
                $stmt_update->close();
                $_SESSION['flash_message'] = ["type" => "success", "message" => "Your profile picture has been deleted."];
            } else {
                $_SESSION['flash_message'] = ["type" => "danger", "message" => "Could not update your profile."];
            }
        } else {
            $_SESSION['flash_message'] = ["type" => "danger", "message" => "Could not retrieve your profile information."];
        }

        header("location: account.php");
        exit();
    }

    // --- Handle Account Deletion ---
    if (isset($_POST['delete_account'])) {
        $sql = "UPDATE users SET status = 'deleted' WHERE id = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->close();

            // Log the user out completely
            $_SESSION = [];
            session_destroy();
            
            // Redirect to login page with a confirmation message
            header("location: login.php?account_deleted=true");
            exit();
        }
    }
}

// 4. --- DATA FETCHING ---
$sql = "SELECT first_name, last_name, email, phone, profile_picture_path FROM users WHERE id = ?";
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($db_first_name, $db_last_name, $db_email, $db_phone, $db_profile_picture_path);
    $stmt->fetch();

    // Use DB data unless a form was just submitted, in which case keep the submitted values to show in the form
    $first_name = $_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['firstName']) ? $first_name : $db_first_name;
    $last_name = $_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['lastName']) ? $last_name : $db_last_name;
    $email = $db_email;
    $phone = $_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['phone']) ? $phone : $db_phone;
    $profile_picture_path = $db_profile_picture_path;
    $stmt->close();
}

// CSRF Token Generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$page_title = "My Account";
require_once 'includes/header.php';
?>

<div aria-live="polite" aria-atomic="true" class="position-relative">
    <div class="toast-container top-0 end-0 p-3" style="z-index: 1100;">
        <?php if (!empty($flash_message['message'])) : ?>
            <div class="toast show align-items-center text-bg-<?php echo htmlspecialchars($flash_message['type']); ?> border-0" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body">
                        <?php echo htmlspecialchars($flash_message['message']); ?>
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<main>
    <div class="wrapper d-flex">
        <?php require_once 'includes/sidebar.php'; ?>
        <div class="main-content flex-grow-1">
            <?php require_once 'includes/navbar.php'; ?>
            <div class="content py-4 px-4">
                <div class="account mt-3">
                    <div class="row g-5">
                        <div class="col-md-3">
                            <div class="account-left d-flex flex-column align-items-center gap-3">
                                <div class="account-picture mx-auto">
                                    <?php if (!empty($profile_picture_path) && file_exists($profile_picture_path)) : ?>
                                        <img src="<?php echo htmlspecialchars($profile_picture_path); ?>" alt="Profile Picture" class="img-fluid rounded-circle" />
                                    <?php else : ?>
                                        <div class="label"><?php echo htmlspecialchars(strtoupper(substr($first_name, 0, 1))); ?></div>
                                    <?php endif; ?>
                                </div>
                                <button class="btn btn-link" data-bs-toggle="modal" data-bs-target="#changePictureModal">Change Picture</button>
                                <div class="account-btns d-flex flex-column gap-2 mt-2 w-100">
                                    <button class="btn btn-secondary" type="button" data-bs-toggle="modal" data-bs-target="#deletePictureModal">Delete picture</button>
                                    <button class="btn btn-secondary" type="button" data-bs-toggle="modal" data-bs-target="#changePasswordModal">Change password</button>
                                    <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#deleteAccountModal">Delete account</button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-9">
                            <div class="account-form">
                                <h3 class="fw-light fs-3">Edit Account</h3>
                                <?php
                                if (!empty($update_details_err)) echo '<div class="alert alert-danger mt-3">' . htmlspecialchars($update_details_err) . '</div>';
                                if (!empty($update_details_success)) echo '<div class="alert alert-success mt-3">' . htmlspecialchars($update_details_success) . '</div>';
                                ?>
                                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" class="mt-5">
                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                    <div class="row g-4">
                                        <div class="col-md-6">
                                            <div class="form-input">
                                                <label for="firstName" class="form-label">First Name</label>
                                                <input type="text" class="form-control" id="firstName" name="firstName" placeholder="Enter First Name" value="<?php echo htmlspecialchars($first_name); ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-input">
                                                <label for="lastName" class="form-label">Last Name</label>
                                                <input type="text" class="form-control" id="lastName" name="lastName" placeholder="Enter Last Name" value="<?php echo htmlspecialchars($last_name); ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <div class="form-input">
                                                <label for="email" class="">Email</label>
                                                <div class="input-group">
                                                    <input type="email" class="form-control" placeholder="Current Email Address" value="<?php echo htmlspecialchars($email); ?>" readonly disabled>
                                                    <button class="btn btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#changeEmailModal">Change</button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <div class="form-input">
                                                <label for="phone" class="form-label">Phone</label>
                                                <input type="tel" class="form-control" id="phone" name="phone" placeholder="Enter Phone number" value="<?php echo htmlspecialchars($phone); ?>">
                                            </div>
                                        </div>
                                        
                                    </div>
                                    <div class="form-actions d-flex justify-content-end gap-3 mt-4">
                                        <button type="submit" name="update_details" class="btn btn-primary">Save</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<div class="modal fade" id="changePictureModal" tabindex="-1" aria-labelledby="changePictureModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="upload_picture.php" method="POST" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title" id="changePictureModalLabel">Change Profile Picture</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="profile_picture" class="form-label">Select image to upload:</label>
                        <input type="file" class="form-control" name="profile_picture" id="profile_picture" required>
                        <div class="form-text">Allowed formats: JPG, PNG, GIF. Max size: 2MB.</div>
                    </div>
                    <div class="text-center">
                        <img id="imagePreview" src="#" alt="Image Preview" class="img-fluid rounded-circle" style="display:none; width: 150px; height: 150px; object-fit: cover;" />
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Upload Image</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="modal-header">
                    <h5 class="modal-title" id="changePasswordModalLabel">Change Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php if (!empty($password_err)) echo '<div class="alert alert-danger">' . htmlspecialchars($password_err) . '</div>'; ?>
                    <div class=" form-input mb-3">
                        <label for="current_password" class="form-label">Current Password</label>
                        <div class="password-wrapper">
                            <input type="password" class="form-control" id="current_password" name="current_password" required>
                            <i class="fa-solid fa-eye"></i>
                        </div>
                    </div>
                    <div class="form-input mb-3">
                        <label for="new_password" class="form-label">New Password</label>
                        <div class="password-wrapper">
                            <input type="password" class="form-control" id="new_password" name="new_password" required>
                            <i class="fa-solid fa-eye"></i>
                        </div>
                        <div class="form-text">Must be at least 8 characters long.</div>
                    </div>
                    <div class="form-input mb-3">
                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                        <div class="password-wrapper">
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                            <i class="fa-solid fa-eye"></i>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="change_password" class="btn btn-primary">Change Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="changeEmailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="modal-header">
                    <h5 class="modal-title">Change Email Address</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>A verification code will be sent to your new email address.</p>
                    <div class="mb-3">
                        <label for="new_email" class="form-label">New Email Address</label>
                        <input type="email" class="form-control" name="new_email" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="send_otp" class="btn btn-primary">Send Verification Code</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="verifyOtpModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="new_email_hidden" value="<?php echo isset($_SESSION['new_email']) ? htmlspecialchars($_SESSION['new_email']) : ''; ?>">
                <div class="modal-header">
                    <h5 class="modal-title">Verify Your New Email</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Please enter the 6-digit verification code sent to <strong><?php echo isset($_SESSION['new_email']) ? htmlspecialchars($_SESSION['new_email']) : ''; ?></strong>.</p>
                    <div class="mb-3">
                        <label for="otp_code" class="form-label">Verification Code</label>
                        <input type="text" class="form-control" name="otp_code" required maxlength="6">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="verify_otp" class="btn btn-primary">Verify & Update Email</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="deletePictureModal" tabindex="-1" aria-labelledby="deletePictureModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="modal-header">
                    <h5 class="modal-title" id="deletePictureModalLabel">Confirm Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete your profile picture? This action cannot be undone.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="delete_picture" class="btn btn-danger">Delete Picture</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="deleteAccountModal" tabindex="-1" aria-labelledby="deleteAccountModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteAccountModalLabel">Confirm Account Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete your account?</p>
                    <p><strong>This action is irreversible.</strong> You will be logged out immediately and will not be able to log back in.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="delete_account" class="btn btn-danger">Yes, Delete My Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$conn->close();
require_once 'includes/footer.php';
?>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Re-open password modal if there was a server-side validation error
        <?php if (!empty($password_err) && isset($_POST['change_password'])) : ?>
            var passwordModal = new bootstrap.Modal(document.getElementById('changePasswordModal'));
            passwordModal.show();
        <?php endif; ?>

        // Script for image preview in the upload modal
        const profilePictureInput = document.getElementById('profile_picture');
        const imagePreview = document.getElementById('imagePreview');
        if (profilePictureInput) {
            profilePictureInput.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        imagePreview.src = e.target.result;
                        imagePreview.style.display = 'block';
                    }
                    reader.readAsDataURL(this.files[0]);
                }
            });
        }

        // JavaScript to show toast notifications
        const toastEl = document.querySelector('.toast');
        if (toastEl) {
            const toast = new bootstrap.Toast(toastEl, {
                autohide: true,
                delay: 5000
            });
            toast.show();
        }

        // JavaScript to automatically open the OTP modal after OTP is "sent"
        <?php if (isset($_SESSION['otp_code'])) : ?>
            var otpModal = new bootstrap.Modal(document.getElementById('verifyOtpModal'));
            otpModal.show();
        <?php endif; ?>

        function togglePassword(icon) {
            const wrapper = icon.closest('.password-wrapper');
            const passwordInput = wrapper.querySelector('input[type="password"], input[type="text"]');
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            icon.classList.toggle('fa-eye');
            icon.classList.toggle('fa-eye-slash');
        }

        document.querySelectorAll('.password-wrapper i').forEach(function(toggle) {
            toggle.addEventListener('click', function() {
                togglePassword(this);
            });
        });
    });
</script>