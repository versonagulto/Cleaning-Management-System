<?php
session_start();
session_destroy();
header("Location: task-login.php");
exit;
?>
