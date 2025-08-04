<?php
function isAuthorized() {
    $headers = apache_request_headers();
    return isset($headers['Authorization']) && $headers['Authorization'] === 'Bearer mysecrettoken';
}
?>
