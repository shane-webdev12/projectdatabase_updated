<?php
/**
 * Current session user (for welcome message and client state).
 */
require_once __DIR__ . "/../includes/require_auth_json.php";

header("Content-Type: application/json");

echo json_encode([
    "success" => true,
    "user" => [
        "id" => (int) $_SESSION["user_id"],
        "username" => $_SESSION["username"] ?? "",
    ],
]);
