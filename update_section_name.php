<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../db.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$old_name = trim($data['old_name'] ?? '');
$new_name = trim($data['new_name'] ?? '');

if (!$old_name || !$new_name) {
    echo json_encode(['success' => false, 'message' => 'Both names are required.']);
    exit;
}

$stmt = $conn->prepare("UPDATE users SET section = ? WHERE section = ? AND role = 'section_user'");
$stmt->bind_param("ss", $new_name, $old_name);
if ($stmt->execute()) {
    // Also update section_requests
    $stmt2 = $conn->prepare("UPDATE section_requests SET section = ? WHERE section = ?");
    $stmt2->bind_param("ss", $new_name, $old_name);
    $stmt2->execute();
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error.']);
}
