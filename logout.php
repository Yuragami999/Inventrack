<?php
// logout.php
require_once 'includes/config.php';
session_destroy();
header('Location: login.php?success=' . urlencode('You have been logged out successfully.'));
exit();
?>
