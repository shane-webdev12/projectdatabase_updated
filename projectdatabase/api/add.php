<?php
/**
 * Legacy: same behavior as save.php when creating a new row (no id).
 */
$_POST["id"] = $_POST["id"] ?? "";
require __DIR__ . "/save.php";
