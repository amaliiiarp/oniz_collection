<?php
session_start();

$_SESSION = [];
session_unset();
session_destroy();

header("Location: /Tugasproject-Web/auth/login.php");
exit;
