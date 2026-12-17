<?php
require_once __DIR__ . '/bootstrap.php';
$database = getenv('STUDENT_TRACK_DB_NAME');
$username = getenv('STUDENT_TRACK_DB_USER');
if (!$database || !$username) {
    if (PHP_SAPI === 'cli') throw new RuntimeException('Database environment is not configured.');
    http_response_code(503);
    exit('Student Track is not configured yet. Please contact the site owner.');
}
if (getenv('STUDENT_TRACK_DB_DRIVER') === 'pgsql') {
    require_once __DIR__ . '/lib/Postgres.php';
    $conn = new StudentTrackPgConnection(student_track_pg_connect());
} else {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = new mysqli(getenv('STUDENT_TRACK_DB_HOST') ?: '127.0.0.1', $username, getenv('STUDENT_TRACK_DB_PASSWORD') ?: '', $database, (int)(getenv('STUDENT_TRACK_DB_PORT') ?: 3306));
    $conn->set_charset('utf8mb4');
}
require_once __DIR__ . '/lib/Documents.php';
