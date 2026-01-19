<?php
session_start();
session_unset();
session_destroy();
header('Location: /Rentify/auth/login.php');
exit();
