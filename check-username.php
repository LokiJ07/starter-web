<?php
// check-username.php
require_once 'init.php';

header('Content-Type: application/json');

if (isset($_GET['username'])) {
    $username = $_GET['username'];
    $available = !usernameExists($username);
    echo json_encode(['available' => $available]);
} else {
    echo json_encode(['available' => false]);
}
?>