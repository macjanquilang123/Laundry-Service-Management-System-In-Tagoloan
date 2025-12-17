<?php
// FILE: auth.php
// Nag-u-unify ng Database Connection at Session Start/Security Check.

// ----------------------------------------------------
// PART 1: SESSION MANAGEMENT
// ----------------------------------------------------
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// ----------------------------------------------------
// PART 2: DATABASE CONNECTION (Palitan ang credentials kung kinakailangan)
// ----------------------------------------------------
$host = 'localhost'; 
$db   = 'lsms';     // Database name mo base sa lsms.sql
$user = 'root';     // DEFAULT. Palitan kung iba.
$pass = '';         // DEFAULT. Palitan kung may password.
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     // KUNG MAY ERROR SA CONNECTION
     die("
        <div style='background: #fee2e2; border: 1px solid #f87171; color: #b91c1c; padding: 20px; margin: 30px auto; max-width: 600px; font-family: sans-serif; border-radius: 8px;'>
            <h3 style='margin-top: 0;'>❌ DATABASE CONNECTION FAILED!</h3>
            <p><strong>Database:</strong> $db | <strong>User:</strong> $user</p>
            <p><strong>Dahilan:</strong> Tiyakin na naka-ON ang iyong XAMPP/WAMP MySQL server at tama ang credentials.</p>
            <p style='font-size: 10px; color: #666;'><em>Error Details: " . $e->getMessage() . "</em></p>
        </div>
     ");
}


// ----------------------------------------------------
// PART 3: PROTECTED PAGE CHECKER FUNCTION
// ----------------------------------------------------
function check_authentication() {
    // Check kung naka-login
    if (!isset($_SESSION['user_id'])) {
        // Hindi naka-login, i-redirect sa login page
        header("Location: login.php");
        exit();
    }
}
?>