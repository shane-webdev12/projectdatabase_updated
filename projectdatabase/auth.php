
<?php
session_start();
require_once __DIR__ . "/config/db.php";

/* ---------------- SAFE PAGE HANDLING ---------------- */
$page = $_GET["page"] ?? $_POST["page"] ?? "login";
$page = in_array($page, ["login", "register", "logout"], true) ? $page : "login";

$error = "";
$success = "";

/* ---------------- REDIRECT IF LOGGED IN ---------------- */
if (!empty($_SESSION["user_id"]) && ($page === "login" || $page === "register")) {
    header("Location: index.php");
    exit;
}

/* ---------------- LOGOUT ---------------- */
if ($page === "logout") {
    session_unset();
    session_destroy();

    header("Location: auth.php?page=login");
    exit;
}

/* ---------------- REGISTER ---------------- */
if ($page === "register" && isset($_POST["register"])) {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {
        $error = "Please fill in all fields.";
    } else {

        $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $check->execute([$username]);

        if ($check->fetch()) {
            $error = "Username already exists.";
        } else {

            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("
                INSERT INTO users (username, password)
                VALUES (?, ?)
            ");

            if ($stmt->execute([$username, $hash])) {
                $success = "Account created! You can now log in.";
                $page = "login";
            } else {
                $error = "Registration failed.";
            }
        }
    }
}

/* ---------------- LOGIN ---------------- */
if ($page === "login" && isset($_POST["login"])) {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {
        $error = "Please enter username and password.";
    } else {

        $stmt = $pdo->prepare("
            SELECT id, username, password
            FROM users
            WHERE username = ?
            LIMIT 1
        ");

        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user["password"])) {

            session_regenerate_id(true);

            $_SESSION["user_id"] = (int)$user["id"];
            $_SESSION["username"] = $user["username"];

            header("Location: index.php");
            exit;

        } else {
            $error = "Invalid username or password.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Room Schedule — Sign in</title>

    <link rel="stylesheet" href="assets/css/auth.css">
</head>

<body class="auth-body">

<div class="auth-shell">

    <div class="auth-card card-pop">

        <div class="auth-mascot">📚</div>

        <h1 class="auth-title">Room Scheduler</h1>

        <p class="auth-sub">
            ITE 16 — book rooms, avoid conflicts, stay organized.
        </p>

        <?php if ($error): ?>
            <div class="alert alert-err">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-ok">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <!-- ================= REGISTER ================= -->
        <?php if ($page === "register"): ?>

            <form method="POST" class="auth-form">

                <label class="lbl">Username</label>
                <input name="username" class="inp" required>

                <label class="lbl">Password</label>
                <input type="password" name="password" class="inp" required>

                <button type="submit" name="register" class="btn btn-primary btn-fat">
                    Create account
                </button>

            </form>

            <p class="auth-switch">
                Already have an account?
                <a href="auth.php?page=login">Sign in</a>
            </p>

        <!-- ================= LOGIN ================= -->
        <?php else: ?>

            <form method="POST" class="auth-form">

                <label class="lbl">Username</label>
                <input name="username" class="inp" required>

                <label class="lbl">Password</label>
                <input type="password" name="password" class="inp" required>

                <button type="submit" name="login" class="btn btn-primary btn-fat">
                    Sign in
                </button>

            </form>

            <p class="auth-switch">
                <a href="auth.php?page=register">Create account</a>
            </p>

        <?php endif; ?>

    </div>

</div>

</body>
</html>