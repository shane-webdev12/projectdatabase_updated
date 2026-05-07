<?php
/**
 * Use at the top of full HTML pages that need a logged-in user.
 */
session_start();

if (empty($_SESSION['user_id'])) {
    header("Location: auth.php?page=login");
    exit;
}
