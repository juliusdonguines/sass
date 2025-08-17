<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Auto-move past reservations to bookings table
// This includes rescheduled reservations where the new date has already passed
$current_datetime = date('Y-m-d H:i:s');

// First, get all accepted or rescheduled reservations where the end date has passed
$move_stmt = $conn->prepare("
    SELECT res.*, r.price 
    FROM reservations res
    JOIN resources r ON r.id = res.resource_id
    WHERE res.user_id = ? 
    AND res.status IN ('accepted', 'rescheduled')
    AND res.reserve_end < ?
");
$move_stmt->bind_param("is", $user_id, $current_datetime);
$move_stmt->execute();
$past_reservations = $move_stmt->get_result();

// Move each past reservation to bookings table
while ($reservation = $past_reservations->fetch_assoc()) {
    // Insert into bookings table
    $insert_booking = $conn->prepare("
        INSERT INTO bookings (
            user_id, resource_id, start_date, end_date, 
            check_in, check_out, status, created_at, 
            admin_note, original_start_date, original_end_date, price
        ) VALUES (?, ?, ?, ?, ?, ?, 'accepted', ?, ?, ?, ?, ?)
    ");
    
    // Determine the status for the booking
    $booking_status = ($reservation['status'] === 'rescheduled') ? 'accepted' : 'accepted';
    
    // Convert reservation dates to booking format
    $start_date = date('Y-m-d', strtotime($reservation['reserve_start']));
    $end_date = date('Y-m-d', strtotime($reservation['reserve_end']));
    $check_in_time = date('H:i:s', strtotime($reservation['time_in'] ?: $reservation['reserve_start']));
    $check_out_time = date('H:i:s', strtotime($reservation['time_out'] ?: $reservation['reserve_end']));
    
    // Handle original dates for rescheduled reservations
    $original_start = null;
    $original_end = null;
    $admin_note = $reservation['admin_note'];
    
    if ($reservation['status'] === 'rescheduled') {
        // For rescheduled reservations, we need to get original dates if available
        // Since we don't have them in current structure, we'll note it was rescheduled
        if (empty($admin_note)) {
            $admin_note = "This booking was rescheduled from an earlier date.";
        } else {
            $admin_note = "RESCHEDULED: " . $admin_note;
        }
    }
    
    $insert_booking->bind_param("iisssssssssd", 
        $reservation['user_id'],
        $reservation['resource_id'],
        $start_date,
        $end_date,
        $check_in_time,
        $check_out_time,
        $reservation['created_at'],
        $admin_note,
        $original_start,
        $original_end,
        $reservation['price']
    );
    
    if ($insert_booking->execute()) {
        // Delete from reservations table after successful move
        $delete_reservation = $conn->prepare("DELETE FROM reservations WHERE id = ?");
        $delete_reservation->bind_param("i", $reservation['id']);
        $delete_reservation->execute();
        $delete_reservation->close();
    }
    
    $insert_booking->close();
}

$move_stmt->close();

// Now fetch remaining reservations (future ones and pending/rejected/cancelled ones)
$stmt = $conn->prepare("
    SELECT r.name AS resource_name, r.type, r.pax, r.images,
           res.reserve_start, res.reserve_end, res.time_in, res.time_out, res.status,
           res.admin_note, res.id, res.created_at,
           res.original_start, res.original_end
    FROM reservations res
    JOIN resources r ON r.id = res.resource_id
    WHERE res.user_id = ?
    ORDER BY res.reserve_start DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Reservations</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            padding: 40px;
        }

        h1 {
            text-align: center;
            margin-bottom: 30px;
        }

        .reservation-container {
            max-width: 1000px;
            margin: auto;
        }

        .info-banner {
            background: linear-gradient(135deg, #e3f2fd, #bbdefb);
            border-left: 4px solid #2196f3;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 25px;
            box-shadow: 0 2px 4px rgba(33, 150, 243, 0.1);
        }

        .info-banner .banner-header {
            display: flex;
            align-items: center;
            font-weight: bold;
            color: #1565c0;
            margin-bottom: 8px;
        }

        .info-banner .banner-emoji {
            font-size: 18px;
            margin-right: 8px;
        }

        .reservation-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            display: flex;
            gap: 20px;
        }

        /* Highlight rescheduled and cancelled reservations */
        .reservation-card.rescheduled {
            background: #fff8e1 !important;
            border-left: 4px solid #ff9800;
        }

        .reservation-card.cancelled {
            background: #fafafa !important;
            border-left: 4px solid #d32f2f;
            opacity: 0.8;
        }

        .reservation-card.rejected {
            background: #ffebee !important;
            border-left: 4px solid #d32f2f;
            opacity: 0.9;
        }

        .reservation-image {
            flex: 0 0 180px;
        }

        .reservation-image img {
            width: 180px;
            height: 120px;
            object-fit: cover;
            border-radius: 8px;
        }

        .reservation-details {
            flex: 1;
        }

        .reservation-details h3 {
            margin: 0 0 10px;
        }

        .reservation-details p {
            margin: 4px 0;
            font-size: 15px;
            color: #333;
        }

        .status-tag {
            display: inline-block;
            padding: 5px 12px;
            font-size: 13px;
            border-radius: 5px;
            margin-top: 8px;
            font-weight: bold;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-accepted {
            background: #d4edda;
            color: #155724;
        }

        .status-rejected {
            background: #f8d7da;
            color: #721c24;
        }

        .status-rescheduled {
            background: #fff3e0;
            color: #e65100;
        }

        .status-cancelled {
            background: #ffebee;
            color: #c62828;
        }

        /* Enhanced notification styles */
        .reschedule-notification {
            background: linear-gradient(135deg, #fff3e0, #ffe0b2);
            border-left: 4px solid #ff9800;
            border-radius: 6px;
            padding: 12px;
            margin: 12px 0;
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
            margin: 12px 0;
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

        .rejected-notification {
            background: linear-gradient(135deg, #ffebee, #ffcdd2);
            border-left: 4px solid #d32f2f;
            border-radius: 6px;
            padding: 12px;
            margin: 12px 0;
            box-shadow: 0 2px 4px rgba(211, 47, 47, 0.1);
            animation: slideIn 0.3s ease-out;
        }
        
        .rejected-notification .notification-header {
            display: flex;
            align-items: center;
            font-weight: bold;
            color: #c62828;
            margin-bottom: 8px;
        }
        
        .rejected-notification .notification-emoji {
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

        /* General admin message notification */
        .admin-message-notification {
            background: linear-gradient(135deg, #e3f2fd, #bbdefb);
            border-left: 4px solid #2196f3;
            border-radius: 6px;
            padding: 12px;
            margin: 12px 0;
            box-shadow: 0 2px 4px rgba(33, 150, 243, 0.1);
            animation: slideIn 0.3s ease-out;
        }
        
        .admin-message-notification .notification-header {
            display: flex;
            align-items: center;
            font-weight: bold;
            color: #1565c0;
            margin-bottom: 8px;
        }
        
        .admin-message-notification .notification-emoji {
            font-size: 18px;
            margin-right: 8px;
        }

        .date-warning {
            background: linear-gradient(135deg, #fff3e0, #ffe0b2);
            border-left: 4px solid #ff9800;
            border-radius: 6px;
            padding: 10px;
            margin-top: 10px;
            font-size: 13px;
            color: #e65100;
            font-weight: 500;
        }
        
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

        .back-btn {
            display: inline-block;
            margin-bottom: 20px;
            background: #555;
            color: white;
            padding: 8px 16px;
            text-decoration: none;
            border-radius: 5px;
        }

        .back-btn:hover {
            background: #333;
        }

        .see-bookings-link {
            display: inline-block;
            margin-left: 15px;
            background: #2e7d32;
            color: white;
            padding: 8px 16px;
            text-decoration: none;
            border-radius: 5px;
        }

        .see-bookings-link:hover {
            background: #1b5e20;
        }
    </style>
</head>
<body>

<div class="reservation-container">
    <a href="home.php" class="back-btn">← Back to Home</a>
    <a href="see_bookings.php" class="see-bookings-link">📋 View My Bookings</a>
    
    <h1>My Reservations</h1>
    
    <!-- Info Banner -->
    <div class="info-banner">
        <div class="banner-header">
            <span class="banner-emoji">ℹ️</span>
            <span>Reservation Information</span>
        </div>
        <div>
            <strong>📅 Future reservations</strong> are shown here. Once your reservation date passes, 
            it will automatically be moved to <strong>"My Bookings"</strong> where you can check-in, 
            check-out, and leave reviews.
        </div>
    </div>
    
    <?php if ($result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): 
            $imageList = array_filter(explode(",", $row['images']));
            $image = !empty($imageList) ? 'uploads/' . htmlspecialchars(trim($imageList[0])) : 'placeholder.jpg';

            // Get status and admin note info
            $status = strtolower($row['status'] ?? 'pending');
            $hasAdminNote = !empty($row['admin_note']) && trim($row['admin_note']) !== '';
            $isRescheduled = !empty($row['original_start']) && !empty($row['original_end']);

            // Check if reservation date is approaching (within 24 hours)
            $current_time = time();
            $reservation_start = strtotime($row['reserve_start']);
            $time_diff = $reservation_start - $current_time;
            $hours_until = $time_diff / 3600;
            $is_approaching = ($hours_until > 0 && $hours_until <= 24 && ($status === 'accepted' || $status === 'rescheduled'));

            // Determine status class
            $statusClass = 'status-tag ';
            switch($status) {
                case 'accepted':
                    $statusClass .= 'status-accepted';
                    break;
                case 'rejected':
                    $statusClass .= 'status-rejected';
                    break;
                case 'rescheduled':
                    $statusClass .= 'status-rescheduled';
                    break;
                case 'cancelled':
                    $statusClass .= 'status-cancelled';
                    break;
                default:
                    $statusClass .= 'status-pending';
            }

            // Determine card class
            $cardClass = 'reservation-card';
            if ($status === 'rescheduled') {
                $cardClass .= ' rescheduled';
            } elseif ($status === 'cancelled') {
                $cardClass .= ' cancelled';
            } elseif ($status === 'rejected') {
                $cardClass .= ' rejected';
            }
        ?>
            <div class="<?php echo $cardClass; ?>">
                <div class="reservation-image">
                    <img src="<?php echo $image; ?>" alt="Resource Image">
                </div>
                <div class="reservation-details">
                    <h3><?php echo htmlspecialchars($row['resource_name']); ?> (<?php echo htmlspecialchars($row['type']); ?>)</h3>
                    <p><strong>Max Pax:</strong> <?php echo $row['pax']; ?></p>
                    <p><strong>Start:</strong> <?php echo date('F d, Y h:i A', strtotime($row['reserve_start'])); ?></p>
                    <p><strong>End:</strong> <?php echo date('F d, Y h:i A', strtotime($row['reserve_end'])); ?></p>
                    <p><strong>Reserved On:</strong> <?php echo date('F d, Y h:i A', strtotime($row['created_at'])); ?></p>
                    <p><strong>Status:</strong> 
                        <span class="<?php echo $statusClass; ?>">
                            <?php 
                            switch($status) {
                                case 'accepted':
                                    echo '✅ Accepted';
                                    break;
                                case 'rejected':
                                    echo '❌ Rejected';
                                    break;
                                case 'rescheduled':
                                    echo '📅 Rescheduled';
                                    break;
                                case 'cancelled':
                                    echo '🚫 Cancelled';
                                    break;
                                default:
                                    echo '⏳ ' . ucfirst($status);
                            }
                            ?>
                        </span>
                    </p>

                    <!-- Date approaching warning for accepted/rescheduled reservations -->
                    <?php if ($is_approaching): ?>
                        <div class="date-warning">
                            ⏰ <strong>Reminder:</strong> Your reservation starts in <?php echo ceil($hours_until); ?> hour(s)! 
                            Once it begins, it will be moved to your bookings for check-in.
                        </div>
                    <?php endif; ?>

                    <!-- Admin notifications based on status -->
                    <?php if ($status === 'cancelled'): ?>
                        <div class="cancelled-notification">
                            <div class="notification-header">
                                <span class="notification-emoji">🚫</span>
                                <span>Reservation Cancelled</span>
                            </div>
                            <div>Your reservation has been cancelled by the admin.</div>
                            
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

                    <?php elseif ($status === 'rescheduled'): ?>
                        <div class="reschedule-notification">
                            <div class="notification-header">
                                <span class="notification-emoji">📅</span>
                                <span>Reservation Rescheduled!</span>
                            </div>
                            <div>Your reservation dates have been changed by the admin.</div>
                            
                            <?php if ($isRescheduled): ?>
                                <div class="date-comparison">
                                    <strong>📆 Date Changes:</strong><br>
                                    <span class="old-date">
                                        ❌ Original: <?php echo date('M d, Y h:i A', strtotime($row['original_start'])); ?> → <?php echo date('M d, Y h:i A', strtotime($row['original_end'])); ?>
                                    </span><br>
                                    <span class="new-date">
                                        ✅ New: <?php echo date('M d, Y h:i A', strtotime($row['reserve_start'])); ?> → <?php echo date('M d, Y h:i A', strtotime($row['reserve_end'])); ?>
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

                    <?php elseif ($status === 'rejected'): ?>
                        <div class="rejected-notification">
                            <div class="notification-header">
                                <span class="notification-emoji">❌</span>
                                <span>Reservation Rejected</span>
                            </div>
                            <div>Your reservation has been rejected by the admin.</div>
                            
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

                    <?php elseif ($hasAdminNote && !in_array($status, ['cancelled', 'rescheduled', 'rejected'])): ?>
                        <!-- General admin message for other statuses -->
                        <div class="admin-message-notification">
                            <div class="notification-header">
                                <span class="notification-emoji">📢</span>
                                <span>Message from Admin</span>
                            </div>
                            <div class="admin-note">
                                💬 <?php echo htmlspecialchars($row['admin_note']); ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p style="text-align:center;">📋 You have no current reservations.</p>
        <p style="text-align:center;">
            <a href="see_bookings.php" style="color: #2e7d32; text-decoration: none;">
                📋 Check your bookings instead →
            </a>
        </p>
    <?php endif; ?>
</div>

</body>
</html>