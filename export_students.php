<?php
require_once __DIR__ . '/bootstrap.php';
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get filter parameters
$filter_type = $_GET['filter_type'] ?? 'all'; // all, year, course, status
$filter_value = $_GET['filter_value'] ?? '';
$export_format = $_GET['format'] ?? 'csv'; // csv, excel, pdf
if (!in_array($filter_type, ['all','year','course','status'], true) || !is_string($filter_value) || !in_array($export_format, ['csv','excel','pdf'], true)) {
    http_response_code(400);
    exit('Invalid export options.');
}

// Build query based on filters
$query = "SELECT student_no, fullname, email, birthdate, age, sex, civil_status, nationality, address, contact_no, course, year, status FROM students WHERE user_id = ?";
$params = [$_SESSION['user_id']];
$types = "i";

if ($filter_type !== 'all' && !empty($filter_value)) {
    switch ($filter_type) {
        case 'year':
            $query .= " AND year = ?";
            $params[] = sanitize_input($filter_value);
            $types .= "s";
            break;
        case 'course':
            $query .= " AND course = ?";
            $params[] = sanitize_input($filter_value);
            $types .= "s";
            break;
        case 'status':
            $query .= " AND status = ?";
            $params[] = sanitize_input($filter_value);
            $types .= "s";
            break;
    }
}

$query .= " ORDER BY student_no ASC";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$students = [];
while ($row = $result->fetch_assoc()) {
    $students[] = $row;
}
$stmt->close();

// Export based on format
if ($export_format === 'csv') {
    exportCSV($students, $filter_type, $filter_value);
} elseif ($export_format === 'excel') {
    exportExcel($students, $filter_type, $filter_value);
} elseif ($export_format === 'pdf') {
    exportPDF($students, $filter_type, $filter_value);
}

function exportCSV($students, $filter_type, $filter_value) {
    $filename = 'students_export_' . date('Y-m-d_H-i-s') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);

    $output = fopen('php://output', 'w');

    // Add BOM for UTF-8
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    // Add filter info as comment
    if ($filter_type !== 'all') {
        fputcsv($output, [csv_cell('Filter: ' . ucfirst($filter_type) . ' = ' . $filter_value)]);
        fputcsv($output, []);
    }

    // Header row
    fputcsv($output, ['Student ID', 'Full Name', 'Email', 'Birthdate', 'Age', 'Sex', 'Civil Status', 'Nationality', 'Address', 'Contact', 'Course', 'Year', 'Status']);

    // Data rows
    foreach ($students as $student) {
        fputcsv($output, array_map('csv_cell', [
            $student['student_no'],
            $student['fullname'],
            $student['email'],
            $student['birthdate'],
            $student['age'],
            $student['sex'],
            $student['civil_status'],
            $student['nationality'],
            $student['address'],
            $student['contact_no'],
            $student['course'],
            $student['year'],
            $student['status']
        ]));
    }

    fclose($output);
    exit();
}

function exportExcel($students, $filter_type, $filter_value) {
    $filename = 'students_export_' . date('Y-m-d_H-i-s') . '.xml';
    header('Content-Type: application/xml; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);

    // Create XML for Excel
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<?mso-application progid="Excel.Sheet"?>' . "\n";
    $xml .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet" xmlns:html="http://www.w3.org/TR/REC-html40">' . "\n";
    $xml .= '<Worksheet ss:Name="Students">' . "\n";
    $xml .= '<Table>' . "\n";

    $row = 1;

    // Add filter info
    if ($filter_type !== 'all') {
        $xml .= '<Row ss:Index="' . $row . '"><Cell><Data ss:Type="String">Filter: ' . ucfirst($filter_type) . ' = ' . htmlspecialchars($filter_value, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</Data></Cell></Row>' . "\n";
        $row++;
        $xml .= '<Row ss:Index="' . $row . '"></Row>' . "\n";
        $row++;
    }

    // Headers
    $xml .= '<Row ss:Index="' . $row . '">' . "\n";
    $headers = ['Student ID', 'Full Name', 'Email', 'Birthdate', 'Age', 'Sex', 'Civil Status', 'Nationality', 'Address', 'Contact', 'Course', 'Year', 'Status'];
    foreach ($headers as $header) {
        $xml .= '<Cell><Data ss:Type="String">' . htmlspecialchars($header) . '</Data></Cell>' . "\n";
    }
    $xml .= '</Row>' . "\n";
    $row++;

    // Data rows
    foreach ($students as $student) {
        $xml .= '<Row ss:Index="' . $row . '">' . "\n";
        $xml .= '<Cell><Data ss:Type="String">' . htmlspecialchars($student['student_no']) . '</Data></Cell>' . "\n";
        $xml .= '<Cell><Data ss:Type="String">' . htmlspecialchars($student['fullname']) . '</Data></Cell>' . "\n";
        $xml .= '<Cell><Data ss:Type="String">' . htmlspecialchars($student['email']) . '</Data></Cell>' . "\n";
        $xml .= '<Cell><Data ss:Type="String">' . htmlspecialchars($student['birthdate']) . '</Data></Cell>' . "\n";
        $xml .= '<Cell><Data ss:Type="Number">' . $student['age'] . '</Data></Cell>' . "\n";
        $xml .= '<Cell><Data ss:Type="String">' . htmlspecialchars($student['sex']) . '</Data></Cell>' . "\n";
        $xml .= '<Cell><Data ss:Type="String">' . htmlspecialchars($student['civil_status']) . '</Data></Cell>' . "\n";
        $xml .= '<Cell><Data ss:Type="String">' . htmlspecialchars($student['nationality']) . '</Data></Cell>' . "\n";
        $xml .= '<Cell><Data ss:Type="String">' . htmlspecialchars($student['address']) . '</Data></Cell>' . "\n";
        $xml .= '<Cell><Data ss:Type="String">' . htmlspecialchars($student['contact_no']) . '</Data></Cell>' . "\n";
        $xml .= '<Cell><Data ss:Type="String">' . htmlspecialchars($student['course']) . '</Data></Cell>' . "\n";
        $xml .= '<Cell><Data ss:Type="String">' . htmlspecialchars($student['year']) . '</Data></Cell>' . "\n";
        $xml .= '<Cell><Data ss:Type="String">' . htmlspecialchars($student['status']) . '</Data></Cell>' . "\n";
        $xml .= '</Row>' . "\n";
        $row++;
    }

    $xml .= '</Table>' . "\n";
    $xml .= '</Worksheet>' . "\n";
    $xml .= '</Workbook>';

    echo $xml;
    exit();
}

function exportPDF($students, $filter_type, $filter_value) {
    // Since TCPDF might not be installed, we'll generate a simple HTML/text format
    $filename = 'students_export_' . date('Y-m-d_H-i-s') . '.txt';
    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);

    $content = "STUDENT EXPORT REPORT\n";
    $content .= "Generated: " . date('Y-m-d H:i:s') . "\n";
    $content .= str_repeat("=", 100) . "\n\n";

    if ($filter_type !== 'all') {
        $content .= "Filter: " . ucfirst($filter_type) . " = " . $filter_value . "\n";
        $content .= str_repeat("-", 100) . "\n\n";
    }

    $content .= sprintf("%-12s %-30s %-30s %-12s %-3s %-15s %-15s\n",
        'Student ID', 'Name', 'Email', 'Birthdate', 'Age', 'Course', 'Status');
    $content .= str_repeat("-", 100) . "\n";

    foreach ($students as $student) {
        $content .= sprintf("%-12s %-30s %-30s %-12s %-3s %-15s %-15s\n",
            substr($student['student_no'], 0, 12),
            substr($student['fullname'], 0, 30),
            substr($student['email'], 0, 30),
            $student['birthdate'],
            $student['age'],
            substr($student['course'], 0, 15),
            substr($student['status'], 0, 15)
        );
    }

    $content .= "\n" . str_repeat("=", 100) . "\n";
    $content .= "Total Records: " . count($students) . "\n";

    echo $content;
    exit();
}
?>

<?php function csv_cell($value) { $value = (string)$value; return preg_match('/^[\s]*[=+@\-]/u', $value) ? "'" . $value : $value; } ?>
