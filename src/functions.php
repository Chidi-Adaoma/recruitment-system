<?php
// src/functions.php
require_once __DIR__ . '/db.php';


function log_audit(PDO $pdo, string $action, array $meta_data = [], ?int $user_id = null): bool {
    // Default to the logged-in user if available
    if ($user_id === null && isset($_SESSION['user_id'])) {
        $user_id = (int)$_SESSION['user_id'];
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, meta) VALUES (?, ?, ?)");
        $meta_json = json_encode($meta_data);
        return $stmt->execute([$user_id, $action, $meta_json]);
    } catch (PDOException $e) {
        error_log("AUDIT LOG FAILED: " . $e->getMessage());
        return false;
    }
}