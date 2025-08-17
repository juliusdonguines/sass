<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$resource_id = isset($_GET['resource_id']) ? intval($_GET['resource_id']) : 0;

// Fetch resource details
$stmt = $conn->prepare("SELECT * FROM resources WHERE id = ?");
$stmt->bind_param("i", $resource_id);
$stmt->execute();
$result = $stmt->get_result();
$resource = $result->fetch_assoc();

if (!$resource) {
    echo "<h2>Resource not found.</h2>";
    exit();
}

// Handle reservation submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reserve_start_date = $_POST['reserve_start_date'];
    $reserve_start_time = $_POST['reserve_start_time'];
    $reserve_end_date   = $_POST['reserve_end_date'];
    $reserve_end_time   = $_POST['reserve_end_time'];

    // time_in and time_out will be NULL initially
    $time_in = NULL;
    $time_out = NULL;

    // Combine date + time for datetime format
    $reserve_start = $reserve_start_date . ' ' . $reserve_start_time . ':00';
    $reserve_end   = $reserve_end_date   . ' ' . $reserve_end_time   . ':00';

    // Validate reserve_end > reserve_start
    if (strtotime($reserve_end) <= strtotime($reserve_start)) {
        echo "<script>alert('End date/time must be after start date/time.');</script>";
    } else {
        // Insert reservation
        $stmt = $conn->prepare("INSERT INTO reservations (user_id, resource_id, reserve_start, reserve_end, time_in, time_out) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iissss", $user_id, $resource_id, $reserve_start, $reserve_end, $time_in, $time_out);
        if ($stmt->execute()) {
            echo "<script>alert('Reservation successful!'); window.location.href='my_reservations.php';</script>";
            exit();
        } else {
            echo "<script>alert('Failed to reserve. Please try again.');</script>";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reserve <?php echo htmlspecialchars($resource['name']); ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f4f4;
            padding: 40px;
        }

        .container {
            max-width: 500px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.2);
        }

        h2 {
            text-align: center;
        }

        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }

        input[type="date"],
        input[type="time"],
        input[type="submit"] {
            width: 100%;
            padding: 12px;
            margin-top: 8px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }

        input[type="submit"] {
            background: #2e7d32;
            color: white;
            cursor: pointer;
            font-size: 16px;
        }

        input[type="submit"]:hover {
            background: #388e3c;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Reserve: <?php echo htmlspecialchars($resource['name']); ?></h2>
        <form method="POST">
            <label for="reserve_start_date">Reservation Start Date</label>
            <input type="date" name="reserve_start_date" required min="<?php echo date('Y-m-d'); ?>">

            <label for="reserve_start_time">Reservation Start Time</label>
            <input type="time" name="reserve_start_time" required>

            <label for="reserve_end_date">Reservation End Date</label>
            <input type="date" name="reserve_end_date" required min="<?php echo date('Y-m-d'); ?>">

            <label for="reserve_end_time">Reservation End Time</label>
            <input type="time" name="reserve_end_time" required>

            <input type="submit" value="Confirm Reservation">
        </form>
    </div>
</body>
</html>
