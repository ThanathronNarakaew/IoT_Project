<?php
session_start();

$host = "localhost";
$user = "root";
$pass = "";
$db = "testdb";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Email sender (use PHPMailer or similar in production)
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendResetEmail($toEmail, $token) {
    require 'vendor/autoload.php'; // if using Composer

    $mail = new PHPMailer(true);
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'firstkung44123gg@gmail.com';     // your Gmail address
        $mail->Password   = 'uhyq ykxk xrpg yhsd';  // your Gmail App Password
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;

        // Recipients
        $mail->setFrom('firstkung44123gg@gmail.com', 'WaterIoT');
        $mail->addAddress($toEmail);

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Password Reset';
        $resetLink = "http://localhost:3000/reset_password.php?token=$token";
        $mail->Body    = "Click this link to reset your password: <a href='$resetLink'>$resetLink</a>";

        $mail->send();
    } catch (Exception $e) {
        echo "Email failed. Error: {$mail->ErrorInfo}";
    }
}


?>
