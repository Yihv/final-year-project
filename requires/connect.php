<?php
require_once __DIR__ . "/env.php";

loadEnv(__DIR__ . '/../.env');
if (!getenv('DB_HOST')) {
  loadEnv(__DIR__ . '/../.env.example');
}
$host = getenv('DB_HOST');
$user = getenv('DB_USER');
$pass = getenv('DB_PASS');
$db   = getenv('DB_NAME');
if (!$host || !$user) {
  die("Database credentials are not configured. Copy .env.example to .env and set DB_HOST, DB_USER, DB_PASSWORD, DB_NAME.");
}

$mysqli = new mysqli("127.0.0.1", "root", "root", "finalyearprojectdb");

if ($mysqli->connect_error) {
  die("Connection failed: " . $mysqli->connect_error);
}
