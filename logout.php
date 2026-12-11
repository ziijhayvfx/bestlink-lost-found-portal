<?php
require_once __DIR__.'/config.php';
forget_remember($pdo);
session_destroy();
header("Location: index.php");
