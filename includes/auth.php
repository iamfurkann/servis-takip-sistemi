<?php

require_once __DIR__ . '/functions.php';

if (empty($_SESSION['yonetici_id'])) {
    header('Location: login.php');
    exit;
}
