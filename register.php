<?php
// register.php

// 1. Start session
require_once 'config/session.php';
require_once 'config/db.php';

// Define variables and initialize with empty values
$fname = $lname = $email = "";
$fname_err = $lname_err = $email_err = $password_err = "";

// Processing form data when form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {

  // Validate first name
  if (empty(trim($_POST["fname"]))) {
    $fname_err = "Please enter your first name.";
  } else {
    $fname = trim($_POST["fname"]);
  }

  // Validate last name
  if (empty(trim($_POST["lname"]))) {
    $lname_err = "Please enter your last name.";
  } else {
    $lname = trim($_POST["lname"]);
  }

  // Validate email
  if (empty(trim($_POST["email"]))) {
    $email_err = "Please enter an email.";
  } elseif (!filter_var(trim($_POST["email"]), FILTER_VALIDATE_EMAIL)) {
    $email_err = "Invalid email format.";
  } else {
    // Prepare a select statement to check if email exists
    $sql = "SELECT id FROM users WHERE email = ?";
    if ($stmt = $conn->prepare($sql)) {
      $stmt->bind_param("s", $param_email);
      $param_email = trim($_POST["email"]);

      if ($stmt->execute()) {
        $stmt->store_result();
        if ($stmt->num_rows == 1) {
          $email_err = "This email is already taken.";
        } else {
          $email = trim($_POST["email"]);
        }
      } else {
        echo "Oops! Something went wrong. Please try again later.";
      }
      $stmt->close();
    }
  }

  // Validate password
  if (empty(trim($_POST["password"]))) {
    $password_err = "Please enter a password.";
  } elseif (strlen(trim($_POST["password"])) < 8) {
    $password_err = "Password must have at least 8 characters.";
  } else {
    $password = trim($_POST["password"]);
  }

  // Check input errors before inserting in database
  if (empty($fname_err) && empty($lname_err) && empty($email_err) && empty($password_err)) {

    $sql = "INSERT INTO users (first_name, last_name, email, password_hash) VALUES (?, ?, ?, ?)";

    if ($stmt = $conn->prepare($sql)) {
      $stmt->bind_param("ssss", $param_fname, $param_lname, $param_email, $param_password);

      $param_fname = $fname;
      $param_lname = $lname;
      $param_email = $email;
      $param_password = password_hash($password, PASSWORD_DEFAULT); // Creates a password hash

      if ($stmt->execute()) {
        // Redirect to login page upon successful registration
        header("location: login.php");
        exit();
      } else {
        echo "Oops! Something went wrong. Please try again later.";
      }
      $stmt->close();
    }
  }
  $conn->close();
}

$page_title = "Register";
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
    <div
      class="login-leftContent ">
      <div class="login-form">
        <h1 class="title text-gradient text-center">Boost Productivity</h1>
        <p class="text-center">Sign up to get started!!!</p>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="mt-5" id="registerForm" method="POST" novalidate>
          <div class="form-input mb-4">
            <label for="fname">First Name <span>*</span></label>
            <input type="text" id="fname" name="fname" required class="form-control <?php echo (!empty($fname_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($fname); ?>" />
            <div class="invalid-feedback"><?php echo $fname_err; ?></div>
          </div>
          <div class="form-input mb-3">
            <label for="lname">Last Name <span>*</span></label>
            <input type="text" id="lname" name="lname" required class="form-control <?php echo (!empty($lname_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($lname); ?>" />
            <div class="invalid-feedback"><?php echo $lname_err; ?></div>
          </div>
          <div class="form-input mb-3">
            <label for="email">Email <span>*</span></label>
            <input type="email" id="email" name="email" required class="form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($email); ?>" />
            <div class="invalid-feedback"><?php echo $email_err; ?></div>
          </div>
          <div class="form-input mb-4">
            <label for="password">Password <span>*</span></label>
            <input type="password" id="password" name="password" required class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>" />
            <div class="invalid-feedback"><?php echo $password_err; ?></div>
            <p class="form-text mt-1">Password must be at least 8 characters long.</p>
          </div>
          <button type="submit" class="btn btn-primary">Create my account</button>
          <div class="register text-center mt-4">
            <p class="mb-0">Already have an account? <a href="login.php">Login</a></p>
          </div>
        </form>
      </div>
    </div>
  </div>
</main>


<?php require_once 'includes/footer.php'; ?>