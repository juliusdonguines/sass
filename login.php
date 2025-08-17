<?php 
session_start(); 
include 'db.php'; // Connect to your database  

if ($_SERVER['REQUEST_METHOD'] === 'POST') {     
    $username = trim($_POST['username'] ?? '');     
    $password = $_POST['password'] ?? '';      

    if (empty($username) || empty($password)) {         
        $error = "Please enter both email or username and password.";     
    } else {         
        // Check both username or gmail         
        $stmt = $conn->prepare("SELECT id, username, gmail, password FROM users WHERE username = ? OR gmail = ?");         
        $stmt->bind_param("ss", $username, $username);         
        $stmt->execute();         
        $stmt->store_result();          

        if ($stmt->num_rows === 1) {             
            $stmt->bind_result($id, $db_username, $db_gmail, $db_password);             
            $stmt->fetch();              

            // Check if password is hashed or plain text
            if (password_verify($password, $db_password)) {
                // Password is hashed - use password_verify
                $password_match = true;
            } elseif ($password === trim($db_password)) {
                // Password is plain text - direct comparison
                $password_match = true;
            } else {
                $password_match = false;
            }
            
            if ($password_match) {                 
                $_SESSION['user_id'] = $id;                 
                $_SESSION['username'] = $db_username;                  

                // Admin check using Gmail                 
                if ($db_gmail === 'admin@gmail.com') {                     
                    header("Location: admin_dashboard.php");                 
                } else {                     
                    header("Location: home.php");                 
                }                 
                exit();             
            } else {                 
                $error = "Incorrect password.";             
            }         
        } else {             
            $error = "Account not found.";         
        }         
        $stmt->close();     
    } 
} 
?> 

<!DOCTYPE html> 
<html> 
<head>     
    <title>Login</title>     
    <style>         
        body { font-family: Arial; background: #f4f4f4; padding: 50px; }         
        form { background: #fff; padding: 20px; border-radius: 8px; max-width: 400px; margin: auto; }         
        input[type="text"], input[type="password"] { width: 100%; padding: 10px; margin-bottom: 15px; }         
        input[type="submit"] { padding: 10px 20px; background: #333; color: white; border: none; cursor: pointer; }         
        .error { color: red; margin-bottom: 15px; }         
        .register-link { margin-top: 10px; display: block; text-align: center; }     
    </style> 
</head> 
<body>  

<h2 style="text-align:center;">Login</h2>  

<form method="POST" action="">     
    <?php if (isset($error)) echo "<div class='error'>$error</div>"; ?>      

    <label>Email or Username:</label>     
    <input type="text" name="username" required>      

    <label>Password:</label>     
    <input type="password" name="password" required>      

    <input type="submit" value="Login">      

    <a class="register-link" href="register.php">Don't have an account? Register here</a> 
</form>  

</body> 
</html>