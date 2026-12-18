<?php
require __DIR__ . '/inc/boot.php';
if (is_post()) { check_csrf(); $_SESSION = []; session_regenerate_id(true); }
go('index.php');
