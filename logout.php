<?php
require_once 'config/config.php';
require_once 'classes/User.php';

$user = new User();
$result = $user->logout();

// Ana sayfaya yönlendir
redirect('index.php');
?>