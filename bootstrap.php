<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    ob_start();
    ini_set('session.use_strict_mode', '1');
    session_name('student_track');
    session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite' => 'Lax', 'path' => '/']);
    session_start();
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store');
    $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!is_string($_POST['csrf_token'] ?? null) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']))) {
        http_response_code(403);
        exit('Your form expired or could not be verified. Reload the page and try again.');
    }
}

set_exception_handler(function (Throwable $error): void {
    error_log('Student Track request failed: ' . get_class($error) . ' code ' . $error->getCode());
    if (PHP_SAPI === 'cli') { fwrite(STDERR, "Operation failed. Review the configuration and try again.\n"); exit(1); }
    if (ob_get_level()) ob_clean();
    http_response_code($error instanceof mysqli_sql_exception && $error->getCode() === 1062 ? 409 : 500);
    echo 'The request could not be completed. A record may already exist, or storage may be unavailable. Refresh before retrying.';
});

function csrf_field(): string { return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') . '">'; }
function sanitize_input($value): string { return trim((string)$value); }
function validate_email($value): bool { return filter_var($value, FILTER_VALIDATE_EMAIL) !== false; }
function validate_age($value): bool { return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 119]]) !== false; }
function validate_contact_number($value): bool { return preg_match('/^[0-9+()\-\s]{7,20}$/', (string)$value) === 1; }
function private_documents_path(int $studentId): string {
    if ($studentId <= 0) throw new InvalidArgumentException('Invalid student.');
    return __DIR__ . '/.private/student_docs/student_' . $studentId;
}
