<?php
require_once __DIR__ . '/includes/app.php';
if (me()) log_act('Logout');
$_SESSION = [];
session_destroy();
redirect('login.php');
