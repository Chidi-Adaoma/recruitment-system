<?php

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}


function get_user_role() {
    return $_SESSION['user_role'] ?? null;
}


function require_login($redirect_to = '/login.php') {
    if (!is_logged_in()) {
        header("Location: " . $redirect_to);
        exit();
    }
}

function require_role($required_roles, $redirect_to = '/index.php') {
    if (!is_logged_in()) {
        require_login();
    }

    $current_role = get_user_role();
    if (is_string($required_roles)) {
        $required_roles = [$required_roles];
    }

    if (!in_array($current_role, $required_roles)) {
        // Log unauthorized attempt here if needed
        header("Location: " . $redirect_to . "?error=unauthorized");
        exit();
    }
}


function logout() {
    session_start();
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    header("Location: /login.php?logged_out=true");
    exit();
}