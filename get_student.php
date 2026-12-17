<?php
require_once __DIR__ . '/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
if (!isset($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['error' => 'Sign in required']); exit; }
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) { http_response_code(400); echo json_encode(['error' => 'A valid student ID is required']); exit; }
require __DIR__ . '/db.php';
$stmt = $conn->prepare('SELECT id,student_no,fullname,course,year,status FROM students WHERE id = ? AND user_id = ?');
$stmt->bind_param('ii', $id, $_SESSION['user_id']); $stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
if (!$student) { http_response_code(404); echo json_encode(['error' => 'Student not found']); exit; }
echo json_encode($student, JSON_THROW_ON_ERROR);
