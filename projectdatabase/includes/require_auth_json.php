<?php
/**
 * Use at the top of API scripts that need a logged-in user.
 * Sends JSON 401 if the session is not authenticated.
 */
session_start();

if (empty($_SESSION['user_id'])) {
    header("Content-Type: application/json");
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Please log in."]);
    exit;
}
