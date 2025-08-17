<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$resource_id = $_GET['resource_id'] ?? null;

if (!$resource_id) {
    echo "Invalid request.";
    exit();
}

// Fetch resource info
$stmt = $conn->prepare("SELECT name, pax FROM resources WHERE id = ?");
$stmt->bind_param("i", $resource_id);
$stmt->execute();
$stmt->bind_result($name, $pax);
$stmt->fetch();
$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Book <?php echo htmlspecialchars($name); ?></title>
    <style>
        body {
            font-family: Arial;
            background: #f2f2f2;
            padding: 50px;
        }

        .form-container {
            max-width: 500px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.2);
        }

        h2 { margin-bottom: 20px; text-align: center; }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .flex {
            display: flex;
            gap: 10px;
        }

        .flex input[type="date"],
        .flex input[type="time"] {
            flex: 1;
        }

        input[type="date"],
        input[type="time"] {
            width: 100%;
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }

        input[type="submit"] {
            background-color: #2e7d32;
            color: white;
            padding: 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            width: 100%;
            font-size: 16px;
        }

        input[type="submit"]:hover {
            background-color: #388e3c;
        }
    </style>
</head>
<body>

<div class="form-container">
    <h2>Book "<?php echo htmlspecialchars($name); ?>"</h2>
    <p>Capacity: <?php echo (int)$pax; ?> pax</p>

    <form action="book_process.php" method="POST">
        <input type="hidden" name="resource_id" value="<?php echo $resource_id; ?>">

        <label>Booking Date Range:</label>
        <div class="flex">
            <input type="date" name="start_date" required>
            <input type="date" name="end_date" required>
        </div>

        <label>Booking Time (Check-in to Check-out):</label>
        <div class="flex">
            <input type="time" name="check_in" required>
            <input type="time" name="check_out" required>
        </div>

        <input type="submit" value="Confirm Booking">
    </form>
</div>

</body>
</html>
