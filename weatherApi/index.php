<?php
require 'db.php';
require 'auth.php';
require 'weather.php';

if (!isAuthorized()) {
    http_response_code(401);
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$uri = $_SERVER['REQUEST_URI'];

if (strpos($uri, '/weather') === 0) {
    handle_weather($method);
} else {
    http_response_code(404);
    echo json_encode(["error" => "Not Found"]);
}
?>
