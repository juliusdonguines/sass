<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Contact Us - Bato Spring</title>
    <style>
        body {
            margin: 0;
            font-family: 'Arial', sans-serif;
            background: url('waterfall.jpg') no-repeat center center fixed;
            background-size: cover;
        }

        .topbar {
            background-color: #2e7d32;
            color: white;
            padding: 15px 30px;
            font-size: 26px;
            font-weight: bold;
            font-family: 'Georgia', serif;
        }

        .contact-box {
            background-color: rgba(255, 255, 255, 0.7);
            margin: 100px auto;
            padding: 40px;
            border-radius: 20px;
            max-width: 700px;
            text-align: center;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }

        .contact-box h1 {
            font-size: 32px;
            margin-bottom: 30px;
            letter-spacing: 1px;
        }

        .contact-item {
            margin: 25px 0;
            font-size: 22px;
        }

        .contact-item i {
            font-size: 28px;
            vertical-align: middle;
            margin-right: 15px;
        }

        .contact-sub {
            font-size: 14px;
            color: #333;
            margin-top: 5px;
        }

        /* Simple icon styling using Unicode */
        .icon-phone::before {
            content: "📞";
        }

        .icon-email::before {
            content: "✉️";
        }
    </style>
</head>
<body>

<div class="topbar">BATO<span style="font-weight: 400;">SPRING</span></div>

<div class="contact-box">
    <h1>Contact us!</h1>

    <div class="contact-item">
        <i class="icon-phone"></i>
        <span><b>+63 926-582-2822</b></span>
        <div class="contact-sub">Mobile</div>
    </div>

    <div class="contact-item">
        <i class="icon-email"></i>
        <span><b>batospringsresort@gmail.com</b></span>
        <div class="contact-sub">Email</div>
    </div>
</div>

</body>
</html>
