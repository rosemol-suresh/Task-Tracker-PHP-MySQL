<?php
// upload_picture.php

require_once 'config/session.php';
require_once 'config/db.php';

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["profile_picture"])) {

    $user_id = $_SESSION['id'];
    $target_dir = "uploads/profile_pictures/";
    $file_name = uniqid() . '_' . basename($_FILES["profile_picture"]["name"]);
    $target_file = $target_dir . $file_name;
    $uploadOk = 1;
    $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

    // Check if image file is an actual image or fake image
    $check = getimagesize($_FILES["profile_picture"]["tmp_name"]);
    if($check === false) {
        $_SESSION['flash_message'] = ["type" => "danger", "message" => "File is not an image."];
        $uploadOk = 0;
    }

    // Check file size (e.g., 2MB limit)
    if ($_FILES["profile_picture"]["size"] > 2000000) {
        $_SESSION['flash_message'] = ["type" => "danger", "message" => "Sorry, your file is too large."];
        $uploadOk = 0;
    }

    // Allow certain file formats
    if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" && $imageFileType != "gif" ) {
        $_SESSION['flash_message'] = ["type" => "danger", "message" => "Sorry, only JPG, JPEG, PNG & GIF files are allowed."];
        $uploadOk = 0;
    }

    if ($uploadOk == 0) {
        // if there was an error, redirect back
        header("location: account.php");
        exit();
    } else {
        // --- ADDED: Delete the old picture before uploading the new one ---
        $sql_select = "SELECT profile_picture_path FROM users WHERE id = ?";
        if ($stmt_select = $conn->prepare($sql_select)) {
            $stmt_select->bind_param("i", $user_id);
            $stmt_select->execute();
            $stmt_select->bind_result($current_path);
            $stmt_select->fetch();
            $stmt_select->close();
            if (!empty($current_path) && file_exists($current_path)) {
                unlink($current_path);
            }
        }
        // --- End of new code ---

        if (move_uploaded_file($_FILES["profile_picture"]["tmp_name"], $target_file)) {
            // File is uploaded, now update the database
            $sql = "UPDATE users SET profile_picture_path = ? WHERE id = ?";
            if($stmt = $conn->prepare($sql)){
                $stmt->bind_param("si", $target_file, $user_id);
                $stmt->execute();
                $stmt->close();
                $_SESSION['flash_message'] = ["type" => "success", "message" => "Your profile picture has been updated."];
            }
        } else {
            $_SESSION['flash_message'] = ["type" => "danger", "message" => "Sorry, there was an error uploading your file."];
        }
    }
    $conn->close();
    header("location: account.php");
    exit();
}
?>