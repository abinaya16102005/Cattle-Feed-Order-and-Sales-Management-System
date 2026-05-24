<?php
// Start the session (necessary to access session data)
session_start();

// Destroy all session variables
session_unset();

// Destroy the session
session_destroy();

// Redirect the user to the homepage
header("Location: index.php");
exit();
?>