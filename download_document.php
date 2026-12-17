<?php
require_once __DIR__ . '/bootstrap.php';
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if (!isset($_GET['student_id']) || !isset($_GET['file'])) {
    http_response_code(400);
    exit('Invalid request');
}

$student_id = (int)$_GET['student_id'];
$filename = basename($_GET['file']);

// Verify ownership
$verify_stmt = $conn->prepare("SELECT id FROM students WHERE id = ? AND user_id = ?");
$verify_stmt->bind_param("ii", $student_id, $_SESSION['user_id']);
$verify_stmt->execute();
if ($verify_stmt->get_result()->num_rows === 0) {
    http_response_code(403);
    exit('Access denied');
}
$verify_stmt->close();

$filepath = private_documents_path($student_id) . '/' . $filename;

// Check if file exists
if (!file_exists($filepath) || !is_file($filepath)) {
    http_response_code(404);
    exit('File not found');
}

// Security: verify file is within allowed directory
$realpath = realpath($filepath);
$allowed_dir = realpath(private_documents_path($student_id));
if ($realpath === false || $allowed_dir === false || !str_starts_with($realpath, $allowed_dir . DIRECTORY_SEPARATOR)) {
    http_response_code(403);
    exit('Access denied');
}

// Serve the file
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
header('Content-Length: ' . filesize($filepath));
header('Cache-Control: no-cache, must-revalidate');

readfile($filepath);
exit();
?>
