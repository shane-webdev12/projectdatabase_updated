<?php
/**
 * Distinct room names that appear in schedules (for filters and room picker).
 */
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../includes/require_auth_json.php";

header("Content-Type: application/json");

$stmt = $pdo->query("SELECT DISTINCT room FROM `schedule` ORDER BY room ASC");
$rooms = $stmt->fetchAll(PDO::FETCH_COLUMN);

echo json_encode(["success" => true, "rooms" => $rooms]);
