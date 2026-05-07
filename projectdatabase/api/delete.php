<?php
/**
 * Delete a schedule row (only if it belongs to the logged-in user).
 */
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../includes/require_auth_json.php";

header("Content-Type: application/json");

$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

if ($id < 1) {
    echo json_encode(["success" => false, "message" => "Invalid ID."]);
    exit;
}

$stmt = $pdo->prepare("DELETE FROM `schedule` WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $_SESSION["user_id"]]);

if ($stmt->rowCount() < 1) {
    echo json_encode(["success" => false, "message" => "Not found or not yours to delete."]);
    exit;
}

echo json_encode(["success" => true, "message" => "Deleted."]);
