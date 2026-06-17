<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$db_host = '127.0.0.1';
$db_user = 'root';
$db_pass = '';
$db_name = 'smart_expense_tracker';

try {
    // Attempt to connect to the database
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    // If the database does not exist or connection fails, we'll try to connect to the server without a database name.
    // This allows the setup script (db_setup.php) to create the database.
    try {
        $pdo_raw = new PDO("mysql:host=$db_host;charset=utf8mb4", $db_user, $db_pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        
        // If we are not already on db_setup.php, redirect
        $current_script = basename($_SERVER['PHP_SELF']);
        if ($current_script !== 'db_setup.php' && $current_script !== 'style.css' && $current_script !== 'main.js' && strpos($_SERVER['PHP_SELF'], 'database/db_setup.php') === false) {
            header("Location: /smart-expense-tracker/database/db_setup.php");
            exit;
        }
    } catch (PDOException $ex) {
        // Absolute connection failure
        die("<h3>Database Connection Error</h3><p>Could not connect to MySQL server. Please make sure XAMPP/WAMP/MySQL server is running.</p><p>Error: " . htmlspecialchars($ex->getMessage()) . "</p>");
    }
}
?>
