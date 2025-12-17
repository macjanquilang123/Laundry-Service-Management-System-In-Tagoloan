<?php
// Start the session if it hasn't been started yet (needed to access session variables)
session_start();

// Unset all session variables
$_SESSION = array();

// Destroy the session (clears the session data from the server)
session_destroy();

// Redirect the user to the login page
// IMPORTANT: Adjust 'login.php' if your login page has a different name
header("Location: login.php");
exit(); 
?>