<?php
/* logout.php — end the session and go back to the home page */
require 'config.php';
$_SESSION = [];
session_regenerate_id(true);
flash('You are logged out. See you soon!', 'تم تسجيل خروجك، نراك قريبًا!');
redirect('index.php');
