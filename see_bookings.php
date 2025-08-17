<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle check-in submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkin_booking_id'])) {
    $booking_id = intval($_POST['checkin_booking_id']);
    
    $stmt = $conn->prepare("
        UPDATE bookings
        SET status = 'checked_in'
        WHERE id = ? AND user_id = ?
    ");
    $stmt->bind_param("ii", $booking_id, $user_id);
    $stmt->execute();
    $stmt->close();
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Handle check-out submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout_booking_id'])) {
    $booking_id = intval($_POST['checkout_booking_id']);
    
    $stmt = $conn->prepare("
        UPDATE bookings
        SET status = 'checked_out'
        WHERE id = ? AND user_id = ?
    ");
    $stmt->bind_param("ii", $booking_id, $user_id);
    $stmt->execute();
    $stmt->close();
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Handle submission for marking as done (with review)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['done_booking_id'])) {
    $booking_id = intval($_POST['done_booking_id']);
    $review = trim($_POST['review'] ?? '');
    $rating = intval($_POST['rating'] ?? 0);

    // Insert review if provided
    if (!empty($review) || $rating > 0) {
        $stmt = $conn->prepare("
            INSERT INTO reviews (booking_id, user_id, review, rating, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("iisi", $booking_id, $user_id, $review, $rating);
        $stmt->execute();
        $stmt->close();
    }

    // Update booking status to done
    $stmt = $conn->prepare("
        UPDATE bookings
        SET status = 'done'
        WHERE id = ? AND user_id = ?
    ");
    $stmt->bind_param("ii", $booking_id, $user_id);
    $stmt->execute();
    $stmt->close();
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// ✅ Corrected SQL: fetch extra fields
$stmt = $conn->prepare("
    SELECT b.id, r.name AS resource_name, r.images, r.price,
           b.start_date, b.end_date, b.check_in, b.check_out,
           b.created_at, b.status,
           b.admin_note, b.original_start_date, b.original_end_date
    FROM bookings b
    JOIN resources r ON b.resource_id = r.id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Bookings</title>
    <style>
        body {font-family: Arial, sans-serif;background: #f4f4f4;padding: 40px;}
        .container {max-width: 1200px;margin: auto;background: white;padding: 30px;border-radius: 12px;box-shadow: 0 0 12px rgba(0, 0, 0, 0.1);}
        h2 {text-align: center;margin-bottom: 25px;}
        table {width: 100%;border-collapse: collapse;}
        th, td {padding: 12px;border: 1px solid #ddd;text-align: center;}
        th {background-color: #2e7d32;color: white;}
        img {width: 100px;height: 70px;object-fit: cover;border-radius: 5px;}
        .done-btn {padding: 6px 12px;background-color: #0288d1;color: white;border: none;border-radius: 4px;cursor: pointer;margin: 2px;}
        .done-btn:hover {background-color: #0277bd;}
        .checkin-btn {padding: 6px 12px;background-color: #4caf50;color: white;border: none;border-radius: 4px;cursor: pointer;margin: 2px;}
        .checkin-btn:hover {background-color: #45a049;}
        .checkout-btn {padding: 6px 12px;background-color: #ff9800;color: white;border: none;border-radius: 4px;cursor: pointer;margin: 2px;}
        .checkout-btn:hover {background-color: #f57c00;}
        .review-section {display: none;margin-top: 8px;}
        textarea {width: 100%;height: 50px;border: 1px solid #ccc;border-radius: 4px;resize: vertical;}
        select {margin-top: 5px;padding: 4px;}
        .back-btn {display: inline-block;margin-bottom: 20px;background: #555;color: white;padding: 8px 16px;text-decoration: none;border-radius: 5px;}
        .back-btn:hover {background: #333;}
        .status-cancelled {color: #d32f2f;font-weight: bold;}
        .status-rescheduled {color: #ff9800;font-weight: bold;}
        .status-done {color: #2e7d32;font-weight: bold;}
        .status-accepted {color: #1976d2;font-weight: bold;}
        .status-checkedin {color: #4caf50;font-weight: bold;}
        .status-checkedout {color: #9c27b0;font-weight: bold;}
        .status-pending {color: #888;}
        
        /* Enhanced notification styles */
        .reschedule-notification {
            background: linear-gradient(135deg, #fff3e0, #ffe0b2);
            border-left: 4px solid #ff9800;
            border-radius: 6px;
            padding: 12px;
            margin: 8px 0;
            box-shadow: 0 2px 4px rgba(255, 152, 0, 0.1);
            animation: slideIn 0.3s ease-out;
        }
        
        .reschedule-notification .notification-header {
            display: flex;
            align-items: center;
            font-weight: bold;
            color: #e65100;
            margin-bottom: 8px;
        }
        
        .reschedule-notification .notification-emoji {
            font-size: 20px;
            margin-right: 8px;
            animation: bounce 1s infinite;
        }
        
        .cancelled-notification {
            background: linear-gradient(135deg, #ffebee, #ffcdd2);
            border-left: 4px solid #d32f2f;
            border-radius: 6px;
            padding: 12px;
            margin: 8px 0;
            box-shadow: 0 2px 4px rgba(211, 47, 47, 0.1);
            animation: slideIn 0.3s ease-out;
        }
        
        .cancelled-notification .notification-header {
            display: flex;
            align-items: center;
            font-weight: bold;
            color: #c62828;
            margin-bottom: 8px;
        }
        
        .cancelled-notification .notification-emoji {
            font-size: 18px;
            margin-right: 8px;
            animation: shake 0.5s infinite;
        }
        
        .date-comparison {
            background: #f5f5f5;
            padding: 8px;
            border-radius: 4px;
            margin: 6px 0;
            font-size: 12px;
        }
        
        .date-comparison .old-date {
            color: #d32f2f;
            text-decoration: line-through;
        }
        
        .date-comparison .new-date {
            color: #2e7d32;
            font-weight: bold;
        }
        
        .admin-note {
            background: #e3f2fd;
            border-left: 3px solid #2196f3;
            padding: 8px;
            margin-top: 8px;
            border-radius: 0 4px 4px 0;
            font-style: italic;
            color: #1565c0;
        }
        
        .action-buttons {display: flex;flex-direction: column;gap: 5px;align-items: center;}
        
        /* Animations */
        @keyframes slideIn {
            from { transform: translateX(-10px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-5px); }
            60% { transform: translateY(-3px); }
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-2px); }
            75% { transform: translateX(2px); }
        }
        
        /* Highlight rescheduled rows */
        .rescheduled-row {
            background: #fff8e1 !important;
        }
        
        .cancelled-row {
            background: #fafafa !important;
            opacity: 0.8;
        }

        .checked-in-row {
            background: #e8f5e8 !important;
        }

        .checked-out-row {
            background: #f3e5f5 !important;
        }
    </style>
    <script>
        function toggleReviewForm(id) {
            const section = document.getElementById("review-section-" + id);
            section.style.display = section.style.display === "block" ? "none" : "block";
        }
    </script>
</head>
<body>

<div class="container">
    <a href="home.php" class="back-btn">← Back to Dashboard</a>
    <h2>My Bookings</h2>

    <table>
        <tr>
            <th>Image</th>
            <th>Resource</th>
            <th>Start</th>
            <th>End</th>
            <th>Check-In</th>
            <th>Check-Out</th>
            <th>Price</th>
            <th>Booked On</th>
            <th>Status</th>
            <th>Action</th>
        </tr>

        <?php if ($result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <?php
                    $images = explode(',', $row['images']);
                    $img = !empty($images[0]) ? 'uploads/' . htmlspecialchars($images[0]) : 'placeholder.jpg';
                    $status = $row['status'] ?? 'pending';
                    $isRescheduled = !empty($row['original_start_date']) && !empty($row['original_end_date']);
                    $hasAdminNote = !empty($row['admin_note']) && trim($row['admin_note']) !== '';
                    
                    $current_date = date('Y-m-d');
                    $start_date = $row['start_date'];
                    $end_date = $row['end_date'];
                    
                    // Check if user can check in (on or after start date and booking is accepted)
                    $canCheckin = ($current_date >= $start_date && strtolower($status) === 'accepted');
                    
                    // Check if user can check out (after check-in and before/on end date)
                    $canCheckout = (strtolower($status) === 'checked_in');
                    
                    // Determine row class for styling
                    $rowClass = '';
                    switch(strtolower($status)) {
                        case 'rescheduled':
                            $rowClass = 'rescheduled-row';
                            break;
                        case 'cancelled':
                            $rowClass = 'cancelled-row';
                            break;
                        case 'checked_in':
                            $rowClass = 'checked-in-row';
                            break;
                        case 'checked_out':
                            $rowClass = 'checked-out-row';
                            break;
                    }
                ?>
                <tr class="<?php echo $rowClass; ?>">
                    <td><img src="<?php echo $img; ?>" alt="Image"></td>
                    <td><?php echo htmlspecialchars($row['resource_name']); ?></td>
                    <td>
                        <?php echo htmlspecialchars($row['start_date']); ?>
                    </td>
                    <td>
                        <?php echo htmlspecialchars($row['end_date']); ?>
                    </td>
                    <td><?php echo htmlspecialchars($row['check_in']); ?></td>
                    <td><?php echo htmlspecialchars($row['check_out']); ?></td>
                    <td>₱<?php echo number_format($row['price'], 2); ?></td>
                    <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                    <td>
                        <?php 
                        switch(strtolower($status)) {
                            case 'cancelled':
                                echo '<span class="status-cancelled">❌ Cancelled</span>';
                                break;
                            case 'rescheduled':
                                echo '<span class="status-rescheduled">📅 Rescheduled</span>';
                                break;
                            case 'done':
                                echo '<span class="status-done">✅ Completed</span>';
                                break;
                            case 'checked_in':
                                echo '<span class="status-checkedin">🏠 Checked In</span>';
                                break;
                            case 'checked_out':
                                echo '<span class="status-checkedout">✅ Checked Out</span>';
                                break;
                            case 'accepted':
                                echo '<span class="status-accepted">✅ Accepted</span>';
                                break;
                            default:
                                echo '<span class="status-pending">⏳ ' . ucfirst($status) . '</span>';
                        }
                        ?>
                    </td>
                    <td>
                        <div class="action-buttons">
                            <!-- Show admin note notification if exists -->
                            <?php if ($hasAdminNote && !in_array(strtolower($status), ['cancelled', 'rescheduled'])): ?>
                                <div class="reschedule-notification" style="margin-bottom: 10px;">
                                    <div class="notification-header">
                                        <span class="notification-emoji">📢</span>
                                        <span>Message from Admin</span>
                                    </div>
                                    <div class="admin-note">
                                        💬 <?php echo htmlspecialchars($row['admin_note']); ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Handle specific statuses -->
                            <?php if (strtolower($status) === 'cancelled'): ?>
                                <div class="cancelled-notification">
                                    <div class="notification-header">
                                        <span class="notification-emoji">🚫</span>
                                        <span>Booking Cancelled</span>
                                    </div>
                                    <div>Your booking has been cancelled by the admin.</div>
                                    
                                    <?php if ($hasAdminNote): ?>
                                        <div class="admin-note">
                                            💬 Admin Note: <?php echo htmlspecialchars($row['admin_note']); ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="admin-note">
                                            💬 Admin Note: <em>No specific reason provided. Contact support for details.</em>
                                        </div>
                                    <?php endif; ?>
                                </div>

                            <?php elseif (strtolower($status) === 'rescheduled'): ?>
                                <div class="reschedule-notification">
                                    <div class="notification-header">
                                        <span class="notification-emoji">📅</span>
                                        <span>Booking Rescheduled!</span>
                                    </div>
                                    <div>Your booking dates have been changed by the admin.</div>
                                    
                                    <?php if ($isRescheduled): ?>
                                        <div class="date-comparison">
                                            <strong>📆 Date Changes:</strong><br>
                                            <span class="old-date">
                                                ❌ Original: <?php echo htmlspecialchars($row['original_start_date']); ?> → <?php echo htmlspecialchars($row['original_end_date']); ?>
                                            </span><br>
                                            <span class="new-date">
                                                ✅ New: <?php echo htmlspecialchars($row['start_date']); ?> → <?php echo htmlspecialchars($row['end_date']); ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($hasAdminNote): ?>
                                        <div class="admin-note">
                                            💬 Admin Note: <?php echo htmlspecialchars($row['admin_note']); ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="admin-note">
                                            💬 Admin Note: <em>No specific reason provided for the reschedule.</em>
                                        </div>
                                    <?php endif; ?>
                                </div>

                            <?php elseif ($canCheckin): ?>
                                <!-- Check-in button -->
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="checkin_booking_id" value="<?php echo $row['id']; ?>">
                                    <button type="submit" class="checkin-btn" onclick="return confirm('Are you ready to check in to <?php echo htmlspecialchars($row['resource_name']); ?>?')">
                                        🏠 Check In
                                    </button>
                                </form>

                            <?php elseif ($canCheckout): ?>
                                <!-- Check-out button -->
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="checkout_booking_id" value="<?php echo $row['id']; ?>">
                                    <button type="submit" class="checkout-btn" onclick="return confirm('Are you ready to check out of <?php echo htmlspecialchars($row['resource_name']); ?>?')">
                                        🚪 Check Out
                                    </button>
                                </form>

                            <?php elseif (strtolower($status) === 'checked_out'): ?>
                                <!-- Mark as done with review option -->
                                <form id="done-form-<?php echo $row['id']; ?>" method="POST">
                                    <input type="hidden" name="done_booking_id" value="<?php echo $row['id']; ?>">
                                    <button type="button" class="done-btn" onclick="toggleReviewForm(<?php echo $row['id']; ?>)">✅ Mark as Done</button>
                                    <div id="review-section-<?php echo $row['id']; ?>" class="review-section">
                                        <textarea name="review" placeholder="Share your experience (optional)..."></textarea><br>
                                        <label>⭐ Star Rating:</label>
                                        <select name="rating">
                                            <option value="0">No Rating</option>
                                            <option value="1">⭐ (1 star)</option>
                                            <option value="2">⭐⭐ (2 stars)</option>
                                            <option value="3">⭐⭐⭐ (3 stars)</option>
                                            <option value="4">⭐⭐⭐⭐ (4 stars)</option>
                                            <option value="5">⭐⭐⭐⭐⭐ (5 stars)</option>
                                        </select><br><br>
                                        <button type="submit" class="done-btn">📝 Submit Review</button>
                                    </div>
                                </form>

                            <?php elseif (strtolower($status) === 'accepted'): ?>
                                <?php if ($current_date < $start_date): ?>
                                    <span class="status-pending">⏳ Wait for Booking Date</span>
                                    <div style="font-size: 12px; color: #666; margin-top: 5px;">
                                        Check-in available on: <strong><?php echo date('M d, Y', strtotime($start_date)); ?></strong>
                                    </div>
                                <?php else: ?>
                                    <span class="status-pending">⏳ Ready for Check-in</span>
                                <?php endif; ?>

                            <?php elseif (strtolower($status) === 'done'): ?>
                                <span class="status-done">✅ Completed</span>
                                <div style="font-size: 12px; color: #666; margin-top: 5px;">
                                    Thank you for your stay!
                                </div>

                            <?php else: ?>
                                <span class="status-pending">⏳ Wait for Approval</span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="10">📋 No bookings found.</td></tr>
        <?php endif; ?>
    </table>
</div>

</body>
</html>