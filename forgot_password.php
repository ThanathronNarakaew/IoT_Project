<?php require 'config.php'; ?>
<!DOCTYPE html>
<html>
<head>
    <title>Forgot Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="card mx-auto" style="max-width: 500px;">
        <div class="card-body">
            <h3 class="card-title text-center">Forgot Password</h3>
            <?php
            if ($_SERVER['REQUEST_METHOD'] == 'POST') {
                $email = trim($_POST['email']);
                $token = bin2hex(random_bytes(32));
                $expiry = date("Y-m-d H:i:s", time() + 86400); // 24 hours


                $stmt = $conn->prepare("UPDATE users SET reset_token=?, reset_expiry=? WHERE email=?");
                $stmt->bind_param("sss", $token, $expiry, $email);
                $stmt->execute();

                if ($stmt->affected_rows > 0) {
                    sendResetEmail($email, $token);
                    echo "<div class='alert alert-success'>Reset link sent to email.</div>";
                } else {
                    echo "<div class='alert alert-danger'>Email not found.</div>";
                }
                $stmt->close();
            }
            ?>
            <form method="POST">
                <div class="mb-3">
                    <label>Email</label>
                    <input name="email" type="email" class="form-control" required>
                </div>
                <button class="btn btn-primary w-100">Send Reset Link</button>
                <!-- Below the forgot password form -->
<div class="mt-3 text-center">
    <a href="login.php">Back to Login</a> | <a href="register.php">Register</a>
</div>

            </form>
        </div>
    </div>
</div>
</body>
</html>
