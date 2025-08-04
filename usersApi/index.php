<?php
require 'db.php';
require 'auth.php';
require 'users.php';

if (!isAuthorized()) {
    http_response_code(401);
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$uri = $_SERVER['REQUEST_URI'];

if (strpos($uri, '/users') === 0) {
    handle_users($method);
} else {
    http_response_code(404);
    echo json_encode(["error" => "Not Found"]);
}
?>
