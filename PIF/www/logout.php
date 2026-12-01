<?php
require 'CommonCode.php';

// delete all session data and end the session
$_SESSION = [];
session_destroy();

header('Location: home.php');
exit;