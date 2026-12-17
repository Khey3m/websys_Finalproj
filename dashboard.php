<?php
require_once __DIR__ . '/bootstrap.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once "db.php";

// 1. Fetch student stats (filtered by user_id)
$total = $enrolled = $inprogress = $dropped = 0;
$stmt = $conn->prepare("SELECT status, COUNT(*) as cnt FROM students WHERE user_id = ? GROUP BY status");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    while ($row = $result->fetch_assoc()) {
        switch (strtolower($row['status'])) {
            case 'enrolled': $enrolled = $row['cnt']; break;
            case 'in-progress': $inprogress = $row['cnt']; break;
            case 'dropped': $dropped = $row['cnt']; break;
        }
        $total += $row['cnt'];
    }
}
$stmt->close();

// 2. Fetch the student list (filtered by user_id with prepared statement)
$recent_students = [];
$stmt = $conn->prepare("SELECT id, student_no, fullname, course, year, status FROM students WHERE user_id = ? ORDER BY id DESC");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$res = $stmt->get_result();
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $recent_students[] = $row;
    }
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Track - Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <style>

        /* Essential layout styles to ensure sidebar works */
        body { margin: 0; display: flex; min-height: 100vh; background-color: #e3f2fd; font-family: 'Segoe UI', sans-serif; }
        .main-content { flex: 1; padding: 30px; }

        .top-bar { background: linear-gradient(90deg, #ffffff 0%, #d1d9ff 100%); padding: 20px; border-radius: 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .stats-container { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin: 30px 0; }
        .stat-card { background: #ffffff; padding: 20px; border-radius: 20px; text-align: center; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .register-card { background: #d4fce1; border: 2px solid #a8e6cf; }

        .table-container { background: #ffffff; padding: 25px; border-radius: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { text-align: left; padding: 15px; color: #777; border-bottom: 2px solid #f0f0f0; }
        td { padding: 15px; border-bottom: 1px solid #f0f0f0; }

        .status-pill { padding: 5px 12px; border-radius: 20px; color: white; font-size: 12px; font-weight: bold; }
        .status-enrolled { background: #2ecc71; }
        .status-progress { background: #f1c40f; }
        .status-dropped { background: #e74c3c; }

        .btn-logout { display: flex; align-items: center; gap: 8px; background: #e74c3c; color: white; padding: 10px 16px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; text-decoration: none; transition: all 0.3s ease; }
        .btn-logout:hover { background: #c0392b; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(231, 76, 60, 0.3); }
        .btn-logout svg { width: 18px; height: 18px; }
    </style>
<link rel="stylesheet" href="assets/app.css">
<script src="assets/app.js" defer></script>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <main class="main-content"><?php if (getenv('STUDENT_TRACK_DEMO') === '1'): ?><p class="demo-notice">Portfolio demo — fictional records only. Changes are saved in this isolated demo.</p><?php endif; ?>
        <header class="top-bar">
            <div>
                <h2>Hello <?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></h2>
                <p>An overview of your student records and enrollment status.</p>
            </div>
            <form method="post" action="logout.php"><?php echo csrf_field(); ?><button type="submit" class="btn-logout">Sign out</button></form>
        </header>

        <section class="stats-container">
            <div class="stat-card"><h3>Total Students</h3><strong><?php echo $total; ?></strong></div>
            <div class="stat-card"><h3>Enrolled</h3><strong><?php echo $enrolled; ?></strong></div>
            <div class="stat-card"><h3>In Progress</h3><strong><?php echo $inprogress; ?></strong></div>
            <div class="stat-card"><h3>Dropped</h3><strong><?php echo $dropped; ?></strong></div>
            </section>

        <section class="table-container">
            <h3>Recent student records</h3><p><a href="register.php">Add a student</a> · <a href="studentlist.php">Browse all records</a></p>
            <table>
                <thead>
                    <tr><th>ID</th><th>NAME</th><th>COURSE</th><th>YEAR</th><th>STATUS</th></tr>
                </thead>
                <tbody>
                <?php if (empty($recent_students)): ?>
                    <tr><td colspan="5" style="text-align:center;">No students yet.</td></tr>
                <?php else: ?>
                    <?php foreach($recent_students as $s): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($s['student_no'] ?? $s['id']); ?></td>
                        <td><?php echo htmlspecialchars($s['fullname']); ?></td>
                        <td><?php echo htmlspecialchars($s['course']); ?></td>
                        <td><?php echo htmlspecialchars($s['year']); ?></td>
                        <td>
                            <?php
                                $st = strtolower($s['status']);
                                if (strpos($st,'enrol') !== false) $cls='status-enrolled';
                                elseif (strpos($st,'prog') !== false) $cls='status-progress';
                                else $cls='status-dropped';
                            ?>
                            <span class="status-pill <?php echo $cls; ?>"><?php echo strtoupper(htmlspecialchars($s['status'])); ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>
