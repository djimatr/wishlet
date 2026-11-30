<?php
// app/routes/logout.php — GET|POST /logout
session_destroy();
header('Location: ' . url('login'));
exit;