<?php
// FILE: customer_logout.php
// PURPOSE: Logs out the customer and redirects to the customer login page.

// Start the session if it hasn't been started yet
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Unset all customer-specific session variables
unset($_SESSION['customer_id']);
unset($_SESSION['customer_name']);

// It is also good practice to destroy the whole session if this is the only one using it
// But for safety against staff sessions, we only unset customer variables.
// If you want to destroy ALL session data: session_destroy(); 

// Redirect the user to the customer login page
// IMPORTANT: Assuming your customer login file is named 'customer_login.php'
header("Location: customer_login.php");
exit(); 
?>