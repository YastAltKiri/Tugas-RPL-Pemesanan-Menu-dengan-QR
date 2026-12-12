<?php
session_start();
session_destroy();
header('Location: /cerita-coffee/login.php');
exit;
