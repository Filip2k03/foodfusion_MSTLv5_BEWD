<?php
// logout.php
// Destroys the secure session and sends the user back to the homepage
session_start();
session_unset();
session_destroy();
header("Location: index.php");
exit();
?>