<?php
$db_password = "sample-password";
$conn = new PDO("sqlite:" . __DIR__ . "/site/shop.sqlite");
session_start();
