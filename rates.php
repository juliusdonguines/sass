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
    <title>Rates - Bato Spring</title>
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

        .center-box {
            background-color: rgba(255, 255, 255, 0.7);
            margin: 100px auto;
            padding: 40px 30px;
            border-radius: 20px;
            max-width: 600px;
            text-align: center;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }

        .center-box h1 {
            font-size: 32px;
            margin-bottom: 30px;
            letter-spacing: 2px;
        }

        .fee-section {
            display: flex;
            justify-content: space-around;
            font-size: 20px;
            font-weight: bold;
        }

        .fee-section div {
            flex: 1;
        }

        .fee-price {
            font-size: 30px;
            margin: 10px 0;
        }

        .fee-note {
            margin-top: 30px;
            font-size: 15px;
            color: #333;
        }

        .fee-note b {
            font-weight: bold;
        }
    </style>
</head>
<body>

<div class="topbar">BATO<span style="font-weight: 400;">SPRING</span></div>

<div class="center-box">
    <h1>ENTRANCE FEE</h1>
    <div class="fee-section">
        <div>
            Day Tour
            <div class="fee-price">P200</div>
        </div>
        <div>
            Overnight
            <div class="fee-price">P300</div>
        </div>
    </div>
    <div class="fee-note">
        Individual entry per person for <b>adults</b> and <b>children</b> over three years old
    </div>
</div>

</body>
</html>
