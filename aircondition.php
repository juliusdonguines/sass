<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$type = 'Aircondition';

$stmt = $conn->prepare("
    SELECT r.id, r.name, r.pax, r.images, r.is_available, r.price,
           COALESCE(AVG(rv.rating), 0) AS avg_rating,
           COUNT(rv.id) AS review_count
    FROM resources r
    LEFT JOIN bookings b ON b.resource_id = r.id
    LEFT JOIN reviews rv ON rv.booking_id = b.id
    WHERE r.type = ?
    GROUP BY r.id
");
$stmt->bind_param("s", $type);
$stmt->execute();
$result = $stmt->get_result();

if (!function_exists('renderStars')) {
    function renderStars($rating) {
        $stars = '';
        for ($i = 1; $i <= 5; $i++) {
            $stars .= ($i <= round($rating)) ? '★' : '☆';
        }
        return "<span style='color: gold; font-size: 18px;'>$stars</span>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>All Airconditioned Rooms</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f8f8f8;
            padding: 40px;
        }

        h1 {
            text-align: center;
            margin-bottom: 30px;
        }

        .container {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 30px;
        }

        .card {
            background: #fff;
            border-radius: 10px;
            width: 320px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            overflow: hidden;
            text-align: center;
            padding: 15px;
            position: relative;
        }

        .card.unavailable {
            opacity: 0.6;
        }

        .image-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            gap: 8px;
            margin-bottom: 12px;
        }

        .image-grid img {
            width: 100%;
            height: 100px;
            object-fit: cover;
            border-radius: 6px;
            cursor: pointer;
            transition: transform 0.2s;
        }

        .image-grid img:hover {
            transform: scale(1.05);
        }

        .card h3 {
            margin: 10px 0 5px;
        }

        .card p {
            color: #555;
            margin: 6px 0;
        }

        .price-tag {
            font-size: 16px;
            font-weight: bold;
            color: #333;
        }

        .book-btn, .reserve-btn {
            margin-top: 10px;
            display: inline-block;
            background: #2e7d32;
            color: white;
            padding: 10px 16px;
            text-decoration: none;
            border-radius: 6px;
            margin-right: 6px;
        }

        .book-btn:hover, .reserve-btn:hover {
            background: #388e3c;
        }

        .book-btn.disabled, .reserve-btn.disabled {
            background: gray;
            pointer-events: none;
            cursor: not-allowed;
        }

        .rating {
            margin-top: 8px;
            font-size: 14px;
        }

        .status {
            font-size: 13px;
            font-weight: bold;
            color: red;
            margin-top: 5px;
        }

        .lightbox {
            display: none;
            position: fixed;
            z-index: 999;
            top: 0; left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.85);
            justify-content: center;
            align-items: center;
        }

        .lightbox img {
            max-width: 90%;
            max-height: 90%;
            border-radius: 10px;
        }

        .lightbox:target {
            display: flex;
        }
    </style>
</head>
<body>

<h1>All Airconditioned Rooms</h1>
<div class="container">

<?php while ($row = $result->fetch_assoc()): ?>
    <?php
        $images = array_filter(explode(",", $row['images']));
        $resourceId = $row['id'];
        $avgRating = $row['avg_rating'];
        $reviewCount = $row['review_count'];
        $available = $row['is_available'];
        $price = $row['price'];
    ?>
    <div class="card <?php echo !$available ? 'unavailable' : ''; ?>">
        <div class="image-grid">
            <?php foreach ($images as $index => $img): ?>
                <a href="#lightbox-<?php echo $resourceId . '-' . $index; ?>">
                    <img src="uploads/<?php echo htmlspecialchars(trim($img)); ?>" alt="Aircondition Image">
                </a>
                <div class="lightbox" id="lightbox-<?php echo $resourceId . '-' . $index; ?>">
                    <a href="#"><img src="uploads/<?php echo htmlspecialchars(trim($img)); ?>" alt="Full Image"></a>
                </div>
            <?php endforeach; ?>
            <?php if (empty($images)): ?>
                <img src="placeholder.jpg" alt="No Image">
            <?php endif; ?>
        </div>
        <h3><?php echo htmlspecialchars($row['name']); ?></h3>
        <p>Max Pax: <?php echo (int)$row['pax']; ?></p>
        <p class="price-tag">₱<?php echo number_format($price, 2); ?></p>
        <div class="rating">
            <?php echo renderStars($avgRating); ?>
            <div style="font-size: 13px; color: #666;">
                <?php echo number_format($avgRating, 1); ?> / 5.0 (<?php echo $reviewCount; ?> reviews)
            </div>
        </div>

        <?php if ($available): ?>
            <a href="book.php?resource_id=<?php echo $row['id']; ?>" class="book-btn">Book Now</a>
            <a href="reserve.php?resource_id=<?php echo $row['id']; ?>" class="reserve-btn">Reserve</a>
        <?php else: ?>
            <div class="status">Currently Unavailable</div>
            <a class="book-btn disabled">Book Now</a>
            <a class="reserve-btn disabled">Reserve</a>
        <?php endif; ?>
    </div>
<?php endwhile; ?>

</div>
</body>
</html>
