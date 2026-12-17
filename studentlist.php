<?php
require_once __DIR__ . '/bootstrap.php';
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get sort parameter from URL
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'id';
$order = isset($_GET['order']) ? $_GET['order'] : 'DESC';

// Valid sort columns
$allowed_sorts = ['fullname', 'course', 'year', 'status', 'student_no', 'id'];
if (!in_array($sort, $allowed_sorts)) $sort = 'id';
if (!in_array($order, ['ASC', 'DESC'])) $order = 'DESC';

// Get search parameter from URL
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query based on search
if ($search) {
    $search_param = "%$search%";
    $stmt = $conn->prepare("SELECT id, student_no, fullname, course, year, `status` FROM students WHERE (student_no LIKE ? OR fullname LIKE ? OR course LIKE ?) AND user_id = ? ORDER BY $sort $order");
    $stmt->bind_param("sssi", $search_param, $search_param, $search_param, $_SESSION['user_id']);
    $stmt->execute();
    $res = $stmt->get_result();
} else {
    $stmt = $conn->prepare("SELECT id, student_no, fullname, course, year, `status` FROM students WHERE user_id = ? ORDER BY $sort $order");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $res = $stmt->get_result();
}

// Fetch Students
$students = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $students[] = $row;
    }
    $res->free();
}
if (isset($stmt)) {
    $stmt->close();
}

// Fetch Total Enrolled Count
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM students WHERE status = 'Enrolled' AND user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$enrolled_res = $stmt->get_result();
$enrolled_data = $enrolled_res->fetch_assoc();
$total_enrolled = $enrolled_data['total'];
$stmt->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Track - Student List</title>
    <link rel="stylesheet" href="style.css">
    <style>
        :root {
            --bg-start: #a7d8ff;
            --bg-middle: #d7edff;
            --bg-end: #ffffff;
            --sidebar-start: #122477;
            --sidebar-end: #5c6bdf;
            --card-bg: rgba(255, 255, 255, 0.95);
            --card-border: rgba(0, 0, 0, 0.09);
            --text-dark: #111827;
            --text-muted: #5d657d;
            --accent: #3e4ce5;
            --accent-soft: rgba(62, 76, 229, 0.14);
        }

        * {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            min-height: 100%;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: radial-gradient(circle at top center, var(--bg-start) 0%, var(--bg-middle) 35%, var(--bg-end) 100%);
            color: var(--text-dark);
        }

        .brand-card {
            text-align: center;
            margin-bottom: 24px;
            padding: 24px 12px 18px;
            border-radius: 24px;
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.2), rgba(255, 255, 255, 0.05));
            color: white;
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.35);
        }

        .brand-card h1 {
            margin: 0;
            font-size: 2rem;
            font-family: 'Brush Script MT', cursive;
            line-height: 1;
            letter-spacing: 0.02em;
        }

        .brand-card p {
            margin: 8px 0 0;
            font-size: 0.95rem;
            opacity: 0.9;
        }

        .main-content {
            display: flex;
            flex-direction: column;
            gap: 22px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 26px;
            border-radius: 24px;
            background: linear-gradient(90deg, #ffffff 0%, #d3d5ff 100%);
            box-shadow: 0 20px 40px rgba(17, 44, 112, 0.12);
        }

        .topbar-left h2 {
            margin: 0;
            font-size: 2rem;
        }

        .topbar-left p {
            margin: 6px 0 0;
            font-size: 0.95rem;
            color: var(--text-muted);
        }

        .topbar-right {
            display: flex;
            gap: 14px;
            align-items: center;
        }

        .topbar-right {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            border-radius: 999px;
            background: #f5f7ff;
            padding: 12px 18px;
            min-width: 280px;
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.08);
        }

        .topbar-right input {
            border: none;
            background: transparent;
            outline: none;
            width: 180px;
            color: var(--text-dark);
            font-size: 0.95rem;
        }

        .topbar-right button {
            border: none;
            background: transparent;
            cursor: pointer;
            color: var(--text-muted);
            font-size: 1rem;
        }

        .icon-button {
            width: 44px;
            height: 44px;
            border-radius: 16px;
            display: grid;
            place-items: center;
            background: rgba(255, 255, 255, 0.9);
            color: var(--accent);
            box-shadow: 0 12px 24px rgba(62, 76, 229, 0.09);
        }

        .card-row {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
        }

        .summary-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 24px;
            padding: 24px;
            text-align: center;
            box-shadow: 0 24px 50px rgba(17, 44, 112, 0.05);
        }

        .summary-card h3 {
            margin: 0 0 10px;
            font-size: 0.9rem;
            letter-spacing: 0.08em;
            color: var(--text-muted);
        }

        .summary-card strong {
            display: block;
            margin-top: 10px;
            font-size: 2.6rem;
            color: var(--text-dark);
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: 1.4fr 0.9fr;
            gap: 24px;
            align-items: start;
        }

        .panel {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 34px;
            padding: 28px;
            box-shadow: 0 20px 40px rgba(17, 44, 112, 0.08);
        }

        .panel-title {
            margin: 0 0 20px;
            font-size: 1rem;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--text-dark);
        }

        .table-wrap {
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 620px;
        }

        .data-table th,
        .data-table td {
            padding: 16px 14px;
            text-align: left;
            font-size: 0.95rem;
        }

        .data-table th {
            color: var(--text-muted);
            font-weight: 700;
            letter-spacing: 0.08em;
            cursor: pointer;
            user-select: none;
        }

        .data-table th:hover {
            color: var(--accent);
        }

        .data-table tbody tr {
            border-bottom: 1px solid rgba(17, 44, 112, 0.08);
        }

        .data-table tbody tr:last-child {
            border-bottom: none;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 12px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 0.8rem;
            letter-spacing: 0.04em;
            color: white;
            min-width: 90px;
        }

        .status-enrolled { background: #12c72d; }
        .status-progress { background: #f6b500; }
        .status-dropped { background: #f3381d; }

        .small-card {
            background: #eef0ff;
            border-radius: 24px;
            padding: 24px;
            text-align: center;
        }

        .small-card h3 {
            margin: 0;
            font-size: 0.82rem;
            color: var(--text-muted);
            letter-spacing: 0.12em;
        }

        .small-card strong {
            display: block;
            margin-top: 16px;
            font-size: 2rem;
            color: var(--text-dark);
        }

        .button-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            background: linear-gradient(135deg, #3e4ce5, #1d62ff);
            border: none;
            border-radius: 999px;
            color: white;
            padding: 14px 28px;
            font-size: 0.95rem;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .button-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 20px 30px rgba(62, 76, 229, 0.18);
        }


        .profile-card {
            background: linear-gradient(180deg, #e8e8ff 0%, #f8f9ff 100%);
            border-radius: 32px;
            padding: 24px;
            text-align: center;
            box-shadow: 0 18px 36px rgba(17, 44, 112, 0.07);
        }

        .profile-card .avatar {
            width: 108px;
            height: 108px;
            margin: 0 auto 18px;
            border-radius: 28px;
            background: #d7d0ff;
            display: grid;
            place-items: center;
            font-size: 3rem;
            color: #5747c5;
        }

        .profile-card h3 {
            margin: 0 0 8px;
            font-size: 1.1rem;
        }

        .profile-card p {
            margin: 6px 0;
            color: var(--text-muted);
            font-size: 0.95rem;
        }

        .profile-card .detail-row {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-top: 16px;
            flex-wrap: wrap;
        }

        .profile-card .detail-item {
            flex: 1;
            min-width: 120px;
            background: white;
            border-radius: 18px;
            padding: 12px 14px;
            font-size: 0.82rem;
            color: var(--text-muted);
            box-shadow: 0 8px 18px rgba(17, 44, 112, 0.05);
        }




        .form-grid {
            display: grid;
            gap: 20px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-row.small {
            grid-template-columns: 1.7fr 0.8fr;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-size: 0.78rem;
            letter-spacing: 0.08em;
            color: var(--text-muted);
            text-transform: uppercase;
        }

        .form-input,
        .form-textarea {
            width: 100%;
            border: 1px solid rgba(62, 76, 229, 0.15);
            border-radius: 18px;
            padding: 14px 16px;
            font-size: 0.95rem;
            color: var(--text-dark);
            background: white;
            outline: none;
        }

        .form-textarea {
            min-height: 140px;
            resize: vertical;
        }

        .form-row.single {
            grid-template-columns: 1fr;
        }

        .profile-panel {
            display: grid;
            gap: 18px;
            padding: 24px;
            background: linear-gradient(180deg, rgba(62, 76, 229, 0.12), rgba(255,255,255,0.75));
            border-radius: 32px;
        }

        .profile-panel .avatar-large {
            width: 140px;
            height: 140px;
            border-radius: 32px;
            background: #ddd7ff;
            display: grid;
            place-items: center;
            margin: 0 auto;
            font-size: 4rem;
            color: #4d3fc4;
        }

        .profile-panel h3 {
            margin: 0;
            text-align: center;
        }

        .profile-panel p {
            margin: 0;
            text-align: center;
            color: var(--text-muted);
        }

        .profile-panel .action-group {
            display: grid;
            gap: 12px;
        }

        .btn-secondary {
            border: none;
            border-radius: 999px;
            padding: 14px 0;
            cursor: pointer;
            font-weight: 700;
        }

        .btn-secondary.green {
            background: #2ed15d;
            color: white;
        }

        .btn-secondary.black {
            background: #111827;
            color: white;
        }

        .export-section {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 24px;
            padding: 20px 26px;
            box-shadow: 0 10px 25px rgba(17, 44, 112, 0.05);
            margin-bottom: 24px;
            display: flex;
            gap: 16px;
            align-items: center;
            flex-wrap: wrap;
        }

        .export-section label {
            font-weight: 600;
            color: var(--text-dark);
            font-size: 0.95rem;
        }

        .export-section select {
            padding: 10px 14px;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: white;
            cursor: pointer;
            font-size: 0.9rem;
        }

        .export-buttons {
            display: flex;
            gap: 10px;
            margin-left: auto;
        }

        @media (max-width: 1100px) {
            .page-shell {
                grid-template-columns: 1fr;
            }

            .export-section {
                flex-direction: column;
                align-items: stretch;
            }

            .export-buttons {
                margin-left: 0;
                flex-direction: column;
            }
        }

        /* Student List Layout */
        .student-layout {
            display: grid;
            grid-template-columns: 320px 1fr;
            gap: 20px;
            margin-top: 20px;
        }

        .profile-panel {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            height: fit-content;
            position: sticky;
            top: 20px;
        }

        .profile-header h3 {
            margin: 0 0 8px 0;
            color: #333;
            font-size: 18px;
        }

        .profile-subtitle {
            margin: 0 0 20px 0;
            color: #666;
            font-size: 14px;
        }

        .profile-avatar {
            text-align: center;
            margin-bottom: 20px;
        }

        .avatar-icon {
            font-size: 48px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            width: 80px;
            height: 80px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .profile-info {
            margin-bottom: 20px;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-item label {
            font-weight: 600;
            color: #555;
            font-size: 14px;
        }

        .info-item span {
            color: #333;
            font-size: 14px;
        }

        .profile-actions {
            text-align: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-primary:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }

        .list-panel {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .student-row:hover {
            background-color: #f8f9fa;
        }

        .student-row.selected {
            background-color: #e3f2fd;
            border-left: 4px solid #2196f3;
        }

        @media (max-width: 1024px) {
            .student-layout {
                grid-template-columns: 280px 1fr;
                gap: 15px;
            }
        }

        @media (max-width: 768px) {
            .student-layout {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .profile-panel {
                position: static;
                order: -1; /* Show profile first on mobile */
            }
        }
    </style>
<link rel="stylesheet" href="assets/app.css">
<script src="assets/app.js" defer></script>
</head>
<script>
let selectedStudentId = null;

function loadStudent(id) {
    selectedStudentId = id;

    // Remove selected class from all rows
    document.querySelectorAll('.student-row').forEach(row => {
        row.classList.remove('selected');
    });

    // Add selected class to clicked row
    const clickedRow = document.querySelector(`[data-student-id="${id}"]`);
    if (clickedRow) {
        clickedRow.classList.add('selected');
    }

    // Enable view profile button
    document.getElementById('viewProfileBtn').disabled = false;

    // 1. Fetch the data from the server
    fetch('get_student.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                alert('Error loading student.');
                return;
            }
            // 2. Update the HTML elements
            document.getElementById('display-name').innerText = data.fullname;
            document.getElementById('display-id').innerText = 'ID: ' + data.student_no;
            document.getElementById('display-course').innerText = data.course;
            document.getElementById('display-year').innerText = data.year;
            document.getElementById('display-status').innerText = 'Status: ' + data.status;
        })
        .catch(error => console.error('Error:', error));
}

function viewProfile() {
    if (selectedStudentId) {
        window.location.href = 'profile.php?id=' + selectedStudentId;
    }
}

function searchTable() {
    let input = document.getElementById("studentSearch").value.toLowerCase();
    let table = document.querySelector(".data-table");
    let rows = table.getElementsByTagName("tr");

    // Start at 1 to skip the header row
    for (let i = 1; i < rows.length; i++) {
        let nameCell = rows[i].getElementsByTagName("td")[1]; // Column 1 is Name
        if (nameCell) {
            let text = nameCell.textContent || nameCell.innerText;
            rows[i].style.display = text.toLowerCase().indexOf(input) > -1 ? "" : "none";
        }
    }
}

function doSearch() {
    let search = document.getElementById("studentSearch").value;
    let currentUrl = new URL(window.location.href);
    if (search) {
        currentUrl.searchParams.set('search', search);
    } else {
        currentUrl.searchParams.delete('search');
    }
    window.location.href = currentUrl.toString();
}

function doSort(column) {
    let currentUrl = new URL(window.location.href);
    let currentSort = currentUrl.searchParams.get('sort');
    let currentOrder = currentUrl.searchParams.get('order') || 'DESC';

    if (currentSort === column) {
        // Toggle order if same column
        currentUrl.searchParams.set('order', currentOrder === 'ASC' ? 'DESC' : 'ASC');
    } else {
        // Default to DESC for new column (most recent first)
        currentUrl.searchParams.set('sort', column);
        currentUrl.searchParams.set('order', 'DESC');
    }

    window.location.href = currentUrl.toString();
}
</script>
<body>
        <?php include 'sidebar.php'; ?>
        <main class="main-content"><?php if (getenv('STUDENT_TRACK_DEMO') === '1'): ?><p class="demo-notice">Portfolio demo — fictional records only. Changes are saved in this isolated demo.</p><?php endif; ?>
            <section class="topbar">
                <div class="topbar-left">
                    <h2>Student List</h2>
                    <p>Browse and manage all registered students.</p>
                </div>
                <div class="topbar-right">
                    <form onsubmit="event.preventDefault(); doSearch();" style="display:contents;">
                        <input type="search" id="studentSearch" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search ID or Name...">
                        <button type="submit">🔍</button>
                        <?php if ($search): ?>
                        <button type="button" onclick="document.getElementById('studentSearch').value=''; doSearch();" title="Clear">✕</button>
                        <?php endif; ?>
                    </form>
                </div>
            </section>

            <!-- Export Section -->
            <section class="export-section">
                <div style="display: flex; gap: 20px; align-items: center; flex-wrap: wrap; width: 100%;">
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <label for="filterType">Filter by:</label>
                        <select id="filterType" onchange="updateFilterOptions()">
                            <option value="all">All Students</option>
                            <option value="year">Year</option>
                            <option value="course">Course</option>
                            <option value="status">Status</option>
                        </select>
                        <select id="filterValue" style="display: none;">
                            <option value="">Select...</option>
                        </select>
                    </div>

                    <div class="export-buttons">
                        <button type="button" onclick="exportData('csv')">Export CSV</button>
                        <button type="button" onclick="exportData('excel')">Spreadsheet XML</button>
                        <button type="button" onclick="exportData('pdf')">Text report</button>
                    </div>
                </div>
            </section>

            <script>
                function updateFilterOptions() {
                    const filterType = document.getElementById('filterType').value;
                    const filterValue = document.getElementById('filterValue');

                    filterValue.style.display = filterType === 'all' ? 'none' : 'block';
                    filterValue.innerHTML = '<option value="">Select...</option>';

                    let options = [];
                    switch(filterType) {
                        case 'year':
                            options = ['1st', '2nd', '3rd', '4th'];
                            break;
                        case 'course':
                            options = ['BSA', 'BSIT', 'CBM', 'BSCE', 'BSED', 'CAS'];
                            break;
                        case 'status':
                            options = ['Enrolled', 'In-Progress', 'Dropped'];
                            break;
                    }

                    options.forEach(opt => {
                        const el = document.createElement('option');
                        el.value = opt;
                        el.textContent = opt;
                        filterValue.appendChild(el);
                    });
                }

                function exportData(format) {
                    const filterType = document.getElementById('filterType').value;
                    const filterValue = document.getElementById('filterValue').value;

                    let url = 'export_students.php?format=' + format;

                    if (filterType !== 'all') {
                        if (!filterValue) {
                            alert('Please select a ' + filterType);
                            return;
                        }
                        url += '&filter_type=' + filterType + '&filter_value=' + encodeURIComponent(filterValue);
                    }

                    window.location.href = url;
                }
            </script>

            <!-- Student List and Profile Layout -->
            <div class="student-layout">
                <!-- Student Profile Panel (Left Side) -->
                <div class="profile-panel">
                    <div class="profile-header">
                        <h3>Student Profile</h3>
                        <p class="profile-subtitle">Click on a student to view details</p>
                    </div>

                    <div class="profile-content" id="profileContent">
                        <div class="profile-avatar">
                            <span class="avatar-icon">👤</span>
                        </div>

                        <div class="profile-info">
                            <div class="info-item">
                                <label>Name:</label>
                                <span id="display-name">-</span>
                            </div>
                            <div class="info-item">
                                <label>Student ID:</label>
                                <span id="display-id">-</span>
                            </div>
                            <div class="info-item">
                                <label>Course:</label>
                                <span id="display-course">-</span>
                            </div>
                            <div class="info-item">
                                <label>Year:</label>
                                <span id="display-year">-</span>
                            </div>
                            <div class="info-item">
                                <label>Status:</label>
                                <span id="display-status">-</span>
                            </div>
                        </div>

                        <div class="profile-actions">
                            <button class="btn-primary" onclick="viewProfile()" id="viewProfileBtn" disabled>
                                View Full Profile
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Student List Table (Right Side) -->
                <div class="list-panel">
                    <div class="panel">
                        <h3 class="panel-title">Student List</h3>
                        <div class="table-wrap">
                            <table class="styled-table">
                                <thead>
                                    <tr>
                                        <th onclick="doSort('student_no')" style="cursor:pointer;">STUDENT NO <?php echo $sort==='student_no'?($order==='ASC'?'▲':'▼'):''; ?></th>
                                        <th onclick="doSort('fullname')" style="cursor:pointer;">NAME <?php echo $sort==='fullname'?($order==='ASC'?'▲':'▼'):''; ?></th>
                                        <th onclick="doSort('course')" style="cursor:pointer;">COURSE <?php echo $sort==='course'?($order==='ASC'?'▲':'▼'):''; ?></th>
                                        <th onclick="doSort('year')" style="cursor:pointer;">YEAR <?php echo $sort==='year'?($order==='ASC'?'▲':'▼'):''; ?></th>
                                        <th onclick="doSort('status')" style="cursor:pointer;">STATUS <?php echo $sort==='status'?($order==='ASC'?'▲':'▼'):''; ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($students)): ?>
                                        <tr><td colspan="5">No students found.</td></tr>
                                    <?php else: ?>
                                        <?php foreach($students as $s): ?>
                                        <tr onclick="loadStudent(<?php echo $s['id']; ?>)" style="cursor: pointer;" class="student-row" data-student-id="<?php echo $s['id']; ?>">
                                            <td><?php echo htmlspecialchars($s['student_no']); ?></td>
                                            <td><?php echo htmlspecialchars($s['fullname']); ?></td>
                                            <td><?php echo htmlspecialchars($s['course']); ?></td>
                                            <td><?php echo htmlspecialchars($s['year']); ?></td>
                                            <td>
                                                <?php
                                                    $st = strtolower($s['status']);
                                                    $class = 'status-pill ';
                                                    if (strpos($st, 'enrol') !== false) $class .= 'status-enrolled';
                                                    elseif (strpos($st, 'prog') !== false) $class .= 'status-progress';
                                                    else $class .= 'status-dropped';
                                                ?>
                                                <span class="<?php echo $class; ?>">
                                                    <?php echo htmlspecialchars($s['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            </section>
        </main>
    </div>
</body>
</html>
