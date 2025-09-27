<?php
// login.php

// 1. Start the session securely
require_once 'config/session.php';

// 2. If user is already logged in, redirect to dashboard
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
  header("location: dashboard.php");
  exit;
}

// 3. Include database connection
require_once 'config/db.php';

$email = "";
$login_err = "";
$account_deleted_msg = "";

// NEW: Check for account deletion confirmation message
if (isset($_GET['account_deleted']) && $_GET['account_deleted'] == 'true') {
  $account_deleted_msg = "Your account has been successfully deleted.";
}


// 4. Process form data when form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {

  // Check if email is empty
  if (empty(trim($_POST["email"]))) {
    $login_err = "Please enter your email.";
  } else {
    $email = trim($_POST["email"]);
  }

  // Check if password is empty
  if (empty(trim($_POST["password"]))) {
    $login_err = "Please enter your password.";
  } else {
    $password = trim($_POST["password"]);
  }

  // Validate credentials if there are no errors
  if (empty($login_err)) {
    // UPDATED: Query now checks for active status
    $sql = "SELECT id, first_name, password_hash FROM users WHERE email = ? AND status = 'active'";

    if ($stmt = $conn->prepare($sql)) {
      $stmt->bind_param("s", $param_email);
      $param_email = $email;

      if ($stmt->execute()) {
        $stmt->store_result();

        // Check if email exists and account is active
        if ($stmt->num_rows == 1) {
          $stmt->bind_result($id, $first_name, $hashed_password);
          if ($stmt->fetch()) {
            if (password_verify($password, $hashed_password)) {
              // Password is correct, start a new session
              session_regenerate_id(true);

              // Store data in session variables
              $_SESSION["loggedin"] = true;
              $_SESSION["id"] = $id;
              $_SESSION["first_name"] = $first_name;

              // Redirect user to dashboard
              header("location: dashboard.php");
              exit();
            } else {
              $login_err = "Invalid email or password.";
            }
          }
        } else {
          // Email doesn't exist or account is not active
          $login_err = "Invalid email or password.";
        }
      } else {
        $login_err = "Oops! Something went wrong. Please try again later.";
      }
      $stmt->close();
    }
  }
  $conn->close();
}

$page_title = "Login";
require_once 'includes/header.php';
?>



<main>
  <div class="login-container d-flex align-items-center vh-100">
    <div class="login-rightContent position-relative">
      <div class="login-image">
        <img src="assets/images/login-bg.jpg" alt="Login Image" class="" />
      </div>
      <div
        class="login-text position-absolute text-center top-50 start-50 translate-middle text-white">
        <h2>Welcome to Task Tracker</h2>
        <p>Track your tasks efficiently and stay organized.</p>
      </div>
    </div>
    <div class="login-leftContent">
      <div class="login-form">
        <h1 class="title text-gradient text-center">User Login</h1>
        <?php
        if (!empty($login_err)) echo '<div class="alert alert-danger mt-4">' . htmlspecialchars($login_err) . '</div>';
        if (!empty($account_deleted_msg)) echo '<div class="alert alert-success mt-4">' . htmlspecialchars($account_deleted_msg) . '</div>';
        ?>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" class="mt-5" id="signInForm">
          <div class="form-input mb-4">
            <label for="email">Username</label>
            <input
              type="email"
              id="email"
              name="email"
              required
              class="form-control"
              placeholder="Enter your email" />
          </div>
          <div class="form-input mb-3">
            <label for="password">Password</label>
            <input
              type="password"
              id="password"
              name="password"
              required
              class="form-control"
              placeholder="Enter your password" />
          </div>
          <div class="forgot-password text-end mb-4">
            <a href="forgot_password.php" class="text-decoration-none fs-14">Forgot your Password?</a>
          </div>
          <button type="submit" class="btn btn-primary">Sign In</button>
          <div class="register text-center mt-4">
            <p class="mb-0">
              Don't have an account? <a href="register.php">Register</a>
            </p>
          </div>
        </form>
      </div>
    </div>
  </div>
</main>
<?php require_once 'includes/footer.php'; ?>