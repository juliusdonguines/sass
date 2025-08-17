<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['username'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// BOOKING DATA - Only show accepted bookings
$sql = "SELECT 
            b.*, r.name AS resource_name, r.type, u.username 
        FROM 
            bookings b
        JOIN 
            resources r ON b.resource_id = r.id
        JOIN 
            users u ON b.user_id = u.id
        WHERE 
            b.status = 'accepted'
        ORDER BY 
            b.start_date ASC";
$result = $conn->query($sql);

$bookings_by_date = [];
while ($row = $result->fetch_assoc()) {
    $period = new DatePeriod(
        new DateTime($row['start_date']),
        new DateInterval('P1D'),
        (new DateTime($row['end_date']))->modify('+1 day')
    );
    foreach ($period as $date) {
        $day = $date->format('Y-m-d');
        $bookings_by_date[$day][] = ['type' => 'booking', 'data' => $row];
    }
}

// RESERVATION DATA - Only show accepted reservations
$sql2 = "SELECT 
            res.*, r.name AS resource_name, r.type, u.username 
        FROM 
            reservations res
        JOIN 
            resources r ON res.resource_id = r.id
        JOIN 
            users u ON res.user_id = u.id
        WHERE 
            res.status = 'accepted'
        ORDER BY 
            res.reserve_start ASC";
$result2 = $conn->query($sql2);

while ($row = $result2->fetch_assoc()) {
    $start = new DateTime($row['reserve_start']);
    $end = new DateTime($row['reserve_end']);
    $period = new DatePeriod($start, new DateInterval('P1D'), $end->modify('+1 day'));
    foreach ($period as $date) {
        $day = $date->format('Y-m-d');
        $bookings_by_date[$day][] = ['type' => 'reservation', 'data' => $row];
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Booking Calendar</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #f4f6f9;
            padding: 30px;
            margin: 0;
        }
        h1 {
            text-align: center;
            margin-bottom: 15px;
            color: #333;
        }
        .month-nav {
            text-align: center;
            margin-bottom: 25px;
        }
        .month-nav a {
            text-decoration: none;
            padding: 10px 16px;
            background: #2c3e50;
            color: white;
            border-radius: 5px;
            margin: 0 8px;
        }
        .calendar {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 10px;
            max-width: 1300px;
            margin: auto;
        }
        .day {
            background: #fff;
            border: 1px solid #ddd;
            padding: 10px;
            border-radius: 8px;
            min-height: 160px;
            overflow-y: auto;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        .day.has-booking {
            background-color: #fefefe;
        }
        .day h4 {
            margin: 0 0 8px;
            font-size: 14px;
            color: #444;
        }
        .entry {
            font-size: 13px;
            padding: 6px 8px;
            margin-bottom: 6px;
            border-left: 4px solid;
            border-radius: 4px;
        }
        .booking-entry {
            background: #ffcdd2;
            border-color: #d32f2f;
        }
        .reservation-entry {
            background: #bbdefb;
            border-color: #1976d2;
        }
        .entry strong {
            display: block;
            font-weight: bold;
            margin-bottom: 3px;
        }
        .no-booking {
            font-size: 13px;
            color: #aaa;
        }
    </style>
</head>
<body>

<h1>Admin Booking & Reservation Calendar</h1>

<div class="month-nav">
    <?php
    $currentMonth = $_GET['month'] ?? date('Y-m');
    $timestamp = strtotime($currentMonth . "-01");
    $prev = date("Y-m", strtotime("-1 month", $timestamp));
    $next = date("Y-m", strtotime("+1 month", $timestamp));
    ?>
    <a href="?month=<?php echo $prev; ?>">&laquo; Previous</a>
    <strong style="font-size: 18px;"><?php echo date("F Y", $timestamp); ?></strong>
    <a href="?month=<?php echo $next; ?>">Next &raquo;</a>
</div>

<div class="calendar">
    <?php
    $first_day = date('N', $timestamp); // 1 (Mon) to 7 (Sun)
    $days_in_month = date('t', $timestamp);
    $month_year = date('Y-m', $timestamp);

    for ($i = 1; $i < $first_day; $i++) {
        echo "<div class='day'></div>";
    }

    for ($day = 1; $day <= $days_in_month; $day++) {
        $date_key = $month_year . '-' . str_pad($day, 2, '0', STR_PAD_LEFT);
        $entries = $bookings_by_date[$date_key] ?? [];

        echo "<div class='day " . (!empty($entries) ? 'has-booking' : '') . "'>";
        echo "<h4>$date_key</h4>";

        if ($entries) {
            foreach ($entries as $entry) {
                $type = $entry['type'];
                $data = $entry['data'];
                $cssClass = $type === 'booking' ? 'booking-entry' : 'reservation-entry';

                echo "<div class='entry $cssClass'>";
                echo "<strong>{$data['username']} ({$type})</strong>";
                echo "{$data['type']} - {$data['resource_name']}<br>";

                if ($type === 'booking') {
                    echo "🕓 {$data['check_in']} - {$data['check_out']}";
                } else {
                    echo "📅 " . date('g:i A', strtotime($data['time_in'])) . " - " . date('g:i A', strtotime($data['time_out']));
                }

                echo "</div>";
            }
        } else {
            echo "<div class='no-booking'>No bookings</div>";
        }

        echo "</div>";
    }
    ?>
</div>

</body>
</html>
