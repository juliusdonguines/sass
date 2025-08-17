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
    <title>About Us - Bato Spring</title>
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

        .about-box {
            background-color: rgba(255, 255, 255, 0.7);
            margin: 100px auto;
            padding: 40px;
            border-radius: 20px;
            max-width: 800px;
            text-align: center;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }

        .about-box h1 {
            font-size: 32px;
            margin-bottom: 25px;
            letter-spacing: 1px;
        }

        .about-box p {
            font-size: 18px;
            color: #222;
            line-height: 1.6;
            text-align: justify;
        }
    </style>
</head>
<body>

<div class="topbar">BATO<span style="font-weight: 400;">SPRING</span></div>

<div class="about-box">
    <h1>About Us</h1>
    <p>
        Bato Spring is a nature-themed resort in San Pablo City, Laguna, offering a cool escape with its refreshing spring water and surrounding greenery.
        It features a variety of amenities, including cottages, pools, and waterfalls, making it a popular destination for day trips and overnight stays.
        The resort is known for its clean facilities, including the bathrooms, and the opportunity to swim in naturally flowing, cold water.
    </p>
    <p>
    Let’s Chill at Bato Spring!
    </p>
</div>

</body>
</html>
