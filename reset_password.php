<?php
require 'config.php';

$token = $_GET['token'] ?? '';
if (!$token) {
    echo "<div class='alert alert-danger'>No token provided.</div>";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Validate token
    $stmt = $conn->prepare("SELECT id FROM users WHERE reset_token=? AND reset_expiry >= NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $stmt->bind_result($uid);

    if ($stmt->fetch()) {
        $stmt->close();
        $stmt = $conn->prepare("UPDATE users SET password=?, reset_token=NULL, reset_expiry=NULL WHERE id=?");
        $stmt->bind_param("si", $password, $uid);
        $stmt->execute();
        echo "<div class='alert alert-success'>Password reset successful. <a href='login.php'>Login</a></div>";
    } else {
        echo "<div class='alert alert-danger'>Invalid or expired token.</div>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reset Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="card mx-auto" style="max-width: 500px;">
        <div class="card-body">
            <h3 class="card-title text-center">Reset Password</h3>
            <?php
            if (!$token) {
                echo "<div class='alert alert-danger'>Invalid token.</div>";
            } else if ($_SERVER['REQUEST_METHOD'] == 'POST') {
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $stmt = $conn->prepare("SELECT id FROM users WHERE reset_token=? AND reset_expiry >= NOW()");
                $stmt->bind_param("s", $token);
                $stmt->execute();
                $stmt->bind_result($uid);
                if ($stmt->fetch()) {
                    $stmt->close();
                    $stmt = $conn->prepare("UPDATE users SET password=?, reset_token=NULL, reset_expiry=NULL WHERE id=?");
                    $stmt->bind_param("si", $password, $uid);
                    $stmt->execute();
                    echo "<div class='alert alert-success'>Password changed. <a href='login.php'>Login</a></div>";
                } 
            }
            ?>
            <form method="POST">
                <div class="mb-3">
                    <label>New Password</label>
                    <input name="password" type="password" class="form-control" required>
                </div>
                <button class="btn btn-success w-100">Reset Password</button>
                <!-- Below the reset form -->
<div class="mt-3 text-center">
    <a href="login.php">Back to Login</a>
</div>

            </form>
        </div>
    </div>
</div>
</body>
</html>
