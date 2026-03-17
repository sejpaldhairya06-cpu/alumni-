<?php
require_once 'db.php';
session_destroy();
header('Location: admin_login.php');
exit();
?>
