<?php
require_once __DIR__ . '/bootstrap.php';
require 'db.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit(); }

// Search Logic - by ID or Name
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$student_id = isset($_GET['id']) ? $_GET['id'] : null;

if ($search) {
    // Search by student_no or fullname
    $stmt = $conn->prepare("SELECT * FROM students WHERE (student_no = ? OR fullname LIKE ?) AND user_id = ?");
    $search_param = "%$search%";
    $stmt->bind_param("ssi", $search, $search_param, $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $student = $result->fetch_assoc();
    $stmt->close();
} elseif ($student_id) {
    // View by specific ID
    $stmt = $conn->prepare("SELECT * FROM students WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $student_id, $_SESSION['user_id']);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    $stmt->close();
} else {
    // Default: show latest student
    $stmt = $conn->prepare("SELECT * FROM students WHERE user_id = ? ORDER BY id DESC LIMIT 1");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Update Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_student'])) {
    $id = (int)$_POST['student_id'];

    // Sanitize all inputs
    $fullname = sanitize_input($_POST['fullname'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $birthdate = $_POST['birthdate'] ?? '';
    $age = (int)($_POST['age'] ?? 0);
    $sex = sanitize_input($_POST['sex'] ?? '');
    $civil_status = sanitize_input($_POST['civil_status'] ?? '');
    $nationality = sanitize_input($_POST['nationality'] ?? '');
    $address = sanitize_input($_POST['address'] ?? '');
    $contact_no = preg_replace('/[^0-9]/', '', $_POST['contact_no'] ?? '');
    $course = sanitize_input($_POST['course'] ?? '');
    $year = sanitize_input($_POST['year'] ?? '');
    $status = sanitize_input($_POST['status'] ?? '');
    $bio = sanitize_input($_POST['bio'] ?? '');

    // Validate age
    if (!validate_age($age)) {
        echo "<script>alert('Invalid age. Please enter a value between 1 and 119.');</script>";
        exit();
    }

    // Validate contact number
    if (!validate_contact_number($contact_no)) {
        echo "<script>alert('Invalid contact number format.');</script>";
        exit();
    }

    // Validate email
    if (!validate_email($email)) {
        echo "<script>alert('Invalid email format.');</script>";
        exit();
    }

    // Handle course (Others option)
    if ($course === 'Others' && !empty($_POST['course_manual'])) {
        $course = sanitize_input($_POST['course_manual']);
    }

    // Verify ownership before updating
    $verify_stmt = $conn->prepare("SELECT id FROM students WHERE id = ? AND user_id = ?");
    $verify_stmt->bind_param("ii", $id, $_SESSION['user_id']);
    $verify_stmt->execute();
    if ($verify_stmt->get_result()->num_rows === 0) {
        http_response_code(403); echo "Access denied";
        exit();
    }
    $verify_stmt->close();

    $stmt = $conn->prepare("UPDATE students SET
        fullname=?, email=?, birthdate=?, age=?, sex=?, civil_status=?,
        nationality=?, address=?, contact_no=?, course=?, year=?, status=?, bio=?
        WHERE id=? AND user_id=?");
    $stmt->bind_param("sssisssssssssii",
        $fullname, $email, $birthdate, $age,
        $sex, $civil_status, $nationality, $address,
        $contact_no, $course, $year, $status, $bio, $id, $_SESSION['user_id']
    );
    if ($stmt->execute()) {
        echo "<script>alert('Student information updated successfully!');</script>";
        header("Location: profile.php?id=" . $id);
        exit();
    } else {
        echo "<script>alert('Error updating student.');</script>";
    }
    $stmt->close();
}

// Delete Logic
if (isset($_POST['delete_student'])) {
    $id = (int)$_POST['student_id'];

    // Verify ownership before deleting
    $verify_stmt = $conn->prepare("SELECT id FROM students WHERE id = ? AND user_id = ?");
    $verify_stmt->bind_param("ii", $id, $_SESSION['user_id']);
    $verify_stmt->execute();
    if ($verify_stmt->get_result()->num_rows === 0) {
        http_response_code(403); echo "Access denied";
        exit();
    }
    $verify_stmt->close();

    $stmt = $conn->prepare("DELETE FROM students WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $id, $_SESSION['user_id']);
    if ($stmt->execute()) {
        echo "<script>alert('Student deleted successfully!');</script>";
        header("Location: profile.php");
        exit();
    } else {
        echo "<script>alert('Error deleting student.');</script>";
    }
    $stmt->close();
}

// Document Upload Logic
if (isset($_FILES['document']) && isset($_POST['student_id'])) {
    $student_id = (int)$_POST['student_id'];

    // Verify ownership
    $verify_stmt = $conn->prepare("SELECT id FROM students WHERE id = ? AND user_id = ?");
    $verify_stmt->bind_param("ii", $student_id, $_SESSION['user_id']);
    $verify_stmt->execute();
    if ($verify_stmt->get_result()->num_rows === 0) {
        http_response_code(403); echo "Access denied";
        exit();
    }
    $verify_stmt->close();

    $file = $_FILES['document'];
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        http_response_code(400);
        exit('The document could not be uploaded. Please try again.');
    }
    $allowed_ext = ['pdf', 'doc', 'docx', 'xls', 'xlsx'];
    $max_size = 5 * 1024 * 1024; // 5MB

    // Validate file
    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($file_ext, $allowed_ext)) {
        echo "<script>alert('Invalid file type. Only PDF, DOC, DOCX, XLS, XLSX allowed.');</script>";
    } elseif (!in_array((new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']), ['application/pdf', 'application/msword', 'application/vnd.ms-excel', 'application/zip', 'application/x-ole-storage', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'], true)) {
        echo "<script>alert('The document content does not match an accepted document type.');</script>";
    } elseif ($file['size'] > $max_size) {
        echo "<script>alert('File size exceeds 5MB limit.');</script>";
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        echo "<script>alert('Upload error. Please try again.');</script>";
    } else {
        // Create upload directory if not exists
        $upload_dir = private_documents_path($student_id);

        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        // Generate unique filename
        $filename = bin2hex(random_bytes(12)) . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($file['name']));
        $filepath = $upload_dir . '/' . $filename;

        // Move uploaded file
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            echo "<script>alert('Document uploaded successfully!'); window.location.href='profile.php?id=" . $student_id . "';</script>";
            exit();
        } else {
            echo "<script>alert('Error uploading file.');</script>";
        }
    }
}

// Document Delete Logic
if (isset($_POST['delete_doc']) && isset($_POST['student_id'])) {
    $student_id = (int)$_POST['student_id'];
    $doc_name = basename($_POST['doc_name']);

    // Verify ownership
    $verify_stmt = $conn->prepare("SELECT id FROM students WHERE id = ? AND user_id = ?");
    $verify_stmt->bind_param("ii", $student_id, $_SESSION['user_id']);
    $verify_stmt->execute();
    if ($verify_stmt->get_result()->num_rows === 0) {
        http_response_code(403); echo "Access denied";
        exit();
    }
    $verify_stmt->close();

    $filepath = private_documents_path($student_id) . '/' . $doc_name;

    if (file_exists($filepath) && unlink($filepath)) {
        echo "<script>alert('Document deleted successfully!'); window.location.href='profile.php?id=" . $student_id . "';</script>";
        exit();
    } else {
        echo "<script>alert('Error deleting document.');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Profile</title>
    <link rel="stylesheet" href="style.css">
    <style>
        :root { --primary: #4f46e5; --bg: #f8fafc; --card: #ffffff; --text: #1e293b; --text-light: #64748b; --border: #e2e8f0; }

        .main-content { padding: 2rem; }

        /* The "Flashcard" Card */
        .profile-container {
            background: var(--card);
            border-radius: 20px;
            border: 1px solid var(--border);
            padding: 2.5rem;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.05);
            max-width: 900px;
            margin: 0 auto;
        }

        /* Header & Search */
        .profile-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; }
        .search-box { display: flex; gap: 0.5rem; }
        .search-box input { padding: 0.6rem 1rem; border-radius: 8px; border: 1px solid var(--border); }

        /* Avatar & Title */
        .profile-hero { display: flex; align-items: center; gap: 1.5rem; margin-bottom: 2rem; }
        .avatar { width: 80px; height: 80px; background: #e0e7ff; color: var(--primary); font-size: 2rem; font-weight: bold; display: grid; place-items: center; border-radius: 16px; }

        /* Grid Layout */
        .data-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1.5rem; }
        .data-item { display: flex; flex-direction: column; gap: 0.3rem; }
        .data-label { color: var(--text-light); font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 600; }
        .data-value { font-size: 1rem; color: var(--text); font-weight: 500; }

        /* Buttons */
        .btn-action { padding: 0.8rem 1.5rem; border-radius: 8px; border: none; cursor: pointer; font-weight: 600; transition: 0.2s; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-secondary { background: var(--border); color: var(--text); }

        /* Form Inputs */
        input, textarea, select { width: 100%; padding: 0.8rem; border: 1px solid var(--border); border-radius: 8px; box-sizing: border-box; }

        /* Documents Section */
        .documents-section { margin-top: 2.5rem; border-top: 2px solid var(--border); padding-top: 2rem; }
        .docs-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .docs-header h3 { margin: 0; color: var(--text); }

        .upload-area { background: #f5f7ff; border: 2px dashed var(--primary); border-radius: 12px; padding: 1.5rem; text-align: center; cursor: pointer; transition: all 0.3s; }
        .upload-area:hover { background: #eeefff; border-color: #2d3dd9; }
        .upload-area input[type="file"] { display: none; }
        .upload-area p { margin: 0.5rem 0; color: var(--text-light); font-size: 0.9rem; }

        .docs-list { margin-top: 1.5rem; }
        .doc-item { display: flex; justify-content: space-between; align-items: center; padding: 1rem; background: #f8f9fa; border-radius: 8px; border: 1px solid var(--border); margin-bottom: 0.8rem; }
        .doc-info { flex: 1; }
        .doc-name { font-weight: 600; color: var(--text); }
        .doc-meta { font-size: 0.8rem; color: var(--text-light); margin-top: 0.3rem; }
        .doc-actions { display: flex; gap: 0.5rem; }
        .btn-small { padding: 0.4rem 0.8rem; font-size: 0.8rem; border-radius: 6px; border: none; cursor: pointer; transition: 0.2s; }
        .btn-download { background: #3498db; color: white; }
        .btn-download:hover { background: #2980b9; }
        .btn-delete { background: #e74c3c; color: white; }
        .btn-delete:hover { background: #c0392b; }
        .no-docs { text-align: center; padding: 2rem; color: var(--text-light); }

        .form-row { display: flex; gap: 1rem; }
        .form-row > div { flex: 1; }
    </style>
<link rel="stylesheet" href="assets/app.css">
<script src="assets/app.js" defer></script>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <main class="main-content"><?php if (getenv('STUDENT_TRACK_DEMO') === '1'): ?><p class="demo-notice">Portfolio demo — fictional records only. Changes are saved in this isolated demo.</p><?php endif; ?>
        <div class="profile-container">
            <div class="profile-header">
                <h2>Student Profile</h2>
                <form method="GET" class="search-box">
                    <input type="text" name="search" placeholder="Search ID or Name..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn-action btn-primary">Search</button>
                    <?php if ($search): ?>
                        <button type="button" class="btn-action btn-secondary" onclick="window.location.href='profile.php'">Clear</button>
                    <?php endif; ?>
                </form>
            </div>

            <?php if (!$student): ?>
                <div style="text-align:center; padding: 2rem;">
                    <p style="color: var(--text-light);">No student found.</p>
                    <p>Search by Student ID or Name to view a profile.</p>
                </div>
            <?php else: ?>
                <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">

                <div id="view-mode">
                    <div class="profile-hero">
                        <div class="avatar"><?php echo strtoupper(substr($student['fullname'], 0, 1)); ?></div>
                        <div>
                            <h2 style="margin:0"><?php echo htmlspecialchars($student['fullname']); ?></h2>
                            <p style="color:var(--text-light); margin:0"><?php echo htmlspecialchars($student['course']); ?> · <?php echo htmlspecialchars($student['year']); ?> Year</p>
                        </div>
                    </div>

                    <div class="data-grid">
                        <div class="data-item"><span class="data-label">Student No</span><span class="data-value"><?php echo htmlspecialchars($student['student_no']); ?></span></div>
                        <div class="data-item"><span class="data-label">Email</span><span class="data-value"><?php echo htmlspecialchars($student['email']); ?></span></div>
                        <div class="data-item"><span class="data-label">Birthdate</span><span class="data-value"><?php echo htmlspecialchars($student['birthdate']); ?></span></div>
                        <div class="data-item"><span class="data-label">Age</span><span class="data-value"><?php echo htmlspecialchars($student['age']); ?></span></div>
                        <div class="data-item"><span class="data-label">Sex</span><span class="data-value"><?php echo htmlspecialchars($student['sex']); ?></span></div>
                        <div class="data-item"><span class="data-label">Civil Status</span><span class="data-value"><?php echo htmlspecialchars($student['civil_status']); ?></span></div>
                        <div class="data-item"><span class="data-label">Contact</span><span class="data-value"><?php echo htmlspecialchars($student['contact_no']); ?></span></div>
                        <div class="data-item"><span class="data-label">Nationality</span><span class="data-value"><?php echo htmlspecialchars($student['nationality']); ?></span></div>
                        <div class="data-item"><span class="data-label">Status</span><span class="data-value"><?php echo htmlspecialchars($student['status']); ?></span></div>
                        <div class="data-item" style="grid-column: span 2;"><span class="data-label">Address</span><span class="data-value"><?php echo nl2br(htmlspecialchars($student['address'])); ?></span></div>
                        <?php if ($student['bio']): ?>
                        <div class="data-item" style="grid-column: span 2;"><span class="data-label">Bio</span><span class="data-value"><?php echo nl2br(htmlspecialchars($student['bio'])); ?></span></div>
                        <?php endif; ?>
                    </div>

                    <div style="margin-top:2rem">
                        <button class="btn-action btn-primary" onclick="toggleEdit()">Edit Information</button>
                    </div>
                </div>

                <form id="edit-mode" method="POST" style="display:none;"><?php echo csrf_field(); ?>
                    <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                    <div class="data-grid">
                        <div class="data-item">
                            <label class="data-label">Full Name</label>
                            <input type="text" name="fullname" value="<?php echo htmlspecialchars($student['fullname']); ?>">
                        </div>
                        <div class="data-item">
                            <label class="data-label">Email</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($student['email']); ?>">
                        </div>
                        <div class="data-item">
                            <label class="data-label">Birthdate</label>
                            <input type="date" name="birthdate" id="edit_birthdate" value="<?php echo htmlspecialchars($student['birthdate']); ?>" onchange="calcAge('edit')">
                        </div>
                        <div class="data-item">
                            <label class="data-label">Age</label>
                            <input type="number" name="age" id="edit_age" value="<?php echo htmlspecialchars($student['age']); ?>">
                        </div>
                        <div class="data-item">
                            <label class="data-label">Sex</label>
                            <select name="sex">
                                <option value="Male" <?php echo $student['sex']=='Male'?'selected':''; ?>>Male</option>
                                <option value="Female" <?php echo $student['sex']=='Female'?'selected':''; ?>>Female</option>
                            </select>
                        </div>
                        <div class="data-item">
                            <label class="data-label">Civil Status</label>
                            <select name="civil_status">
                                <option value="Single" <?php echo $student['civil_status']=='Single'?'selected':''; ?>>Single</option>
                                <option value="Married" <?php echo $student['civil_status']=='Married'?'selected':''; ?>>Married</option>
                                <option value="Widowed" <?php echo $student['civil_status']=='Widowed'?'selected':''; ?>>Widowed</option>
                                <option value="Separated" <?php echo $student['civil_status']=='Separated'?'selected':''; ?>>Separated</option>
                                <option value="Divorced" <?php echo $student['civil_status']=='Divorced'?'selected':''; ?>>Divorced</option>
                                <option value="Annulled" <?php echo $student['civil_status']=='Annulled'?'selected':''; ?>>Annulled</option>
                            </select>
                        </div>
                        <div class="data-item">
                            <label class="data-label">Contact</label>
                            <input type="text" name="contact_no" value="<?php echo htmlspecialchars($student['contact_no']); ?>">
                        </div>
                        <div class="data-item">
                            <label class="data-label">Nationality</label>
                            <input type="text" name="nationality" value="<?php echo htmlspecialchars($student['nationality']); ?>">
                        </div>
                        <div class="data-item">
                            <label class="data-label">Course</label>
                            <select name="course" id="edit_course" onchange="toggleCourseInput('edit')">
                                <option value="">Select Course</option>
                                <option value="BSA" <?php echo $student['course']=='BSA'?'selected':''; ?>>BSA</option>
                                <option value="BSIT" <?php echo $student['course']=='BSIT'?'selected':''; ?>>BSIT</option>
                                <option value="CBM" <?php echo $student['course']=='CBM'?'selected':''; ?>>CBM</option>
                                <option value="BSCE" <?php echo $student['course']=='BSCE'?'selected':''; ?>>BSCE</option>
                                <option value="BSED" <?php echo $student['course']=='BSED'?'selected':''; ?>>BSED</option>
                                <option value="CAS" <?php echo $student['course']=='CAS'?'selected':''; ?>>CAS</option>
                                <option value="Others" <?php echo !in_array($student['course'],['BSA','BSIT','CBM','BSCE','BSED','CAS'])?'selected':''; ?>>Others</option>
                            </select>
                            <?php $isOther = !in_array($student['course'],['BSA','BSIT','CBM','BSCE','BSED','CAS']); ?>
                            <input type="text" name="course_manual" id="edit_course_manual" placeholder="Enter course"
                                style="display:<?php echo $isOther?'block':'none'; ?>; margin-top:5px;"
                                value="<?php echo $isOther?htmlspecialchars($student['course']):''; ?>">
                        </div>
                        <div class="data-item">
                            <label class="data-label">Year</label>
                            <select name="year">
                                <option value="1st" <?php echo $student['year']=='1st'?'selected':''; ?>>1st Year</option>
                                <option value="2nd" <?php echo $student['year']=='2nd'?'selected':''; ?>>2nd Year</option>
                                <option value="3rd" <?php echo $student['year']=='3rd'?'selected':''; ?>>3rd Year</option>
                                <option value="4th" <?php echo $student['year']=='4th'?'selected':''; ?>>4th Year</option>
                            </select>
                        </div>
                        <div class="data-item">
                            <label class="data-label">Status</label>
                            <select name="status">
                                <option value="Enrolled" <?php echo $student['status']=='Enrolled'?'selected':''; ?>>Enrolled</option>
                                <option value="In-Progress" <?php echo $student['status']=='In-Progress'?'selected':''; ?>>In-Progress</option>
                                <option value="Dropped" <?php echo $student['status']=='Dropped'?'selected':''; ?>>Dropped</option>
                            </select>
                        </div>
                        <div class="data-item" style="grid-column: span 2;">
                            <label class="data-label">Address</label>
                            <textarea name="address"><?php echo htmlspecialchars($student['address']); ?></textarea>
                        </div>
                        <div class="data-item" style="grid-column: span 2;">
                            <label class="data-label">Bio</label>
                            <textarea name="bio" rows="3"><?php echo htmlspecialchars($student['bio']); ?></textarea>
                        </div>
                    </div>
                    <div style="margin-top:2rem; display:flex; gap:10px;">
                        <button type="submit" name="update_student" class="btn-action btn-primary">Save Changes</button>
                        <button type="button" class="btn-action btn-secondary" onclick="toggleEdit()">Cancel</button>
                    </div>
                </form>

                <!-- Documents Section -->
                <div class="documents-section">
                    <div class="docs-header">
                        <h3>📄 Student Documents</h3>
                    </div>

                    <form method="POST" enctype="multipart/form-data" id="uploadForm"><?php echo csrf_field(); ?>
                        <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                        <div class="upload-area" onclick="document.getElementById('docInput').click();">
                            <p><strong>📤 Click or drag documents here</strong></p>
                            <p>Supported: PDF, DOC, DOCX, XLS, XLSX (Max 5MB)</p>
                            <input type="file" id="docInput" name="document" accept=".pdf,.doc,.docx,.xls,.xlsx" onchange="handleFileSelect()">
                        </div>
                    </form>

                    <div class="docs-list" id="docsList">
                        <?php
                            // List uploaded documents for this student
                            $student_docs_dir = private_documents_path((int)$student['id']);
                            $doc_files = [];

                            if (is_dir($student_docs_dir)) {
                                $files = scandir($student_docs_dir);
                                foreach ($files as $file) {
                                    if ($file !== '.' && $file !== '..') {
                                        $doc_files[] = [
                                            'name' => $file,
                                            'size' => filesize($student_docs_dir . '/' . $file),
                                            'date' => date('M d, Y', filemtime($student_docs_dir . '/' . $file))
                                        ];
                                    }
                                }
                            }

                            if (empty($doc_files)):
                        ?>
                            <div class="no-docs">
                                <p>No documents uploaded yet. Upload your first document!</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($doc_files as $doc): ?>
                            <div class="doc-item">
                                <div class="doc-info">
                                    <div class="doc-name">📎 <?php echo htmlspecialchars($doc['name']); ?></div>
                                    <div class="doc-meta"><?php echo round($doc['size'] / 1024, 2); ?> KB · Uploaded <?php echo $doc['date']; ?></div>
                                </div>
                                <div class="doc-actions">
                                    <a href="download_document.php?student_id=<?php echo $student['id']; ?>&file=<?php echo urlencode($doc['name']); ?>" class="btn-small btn-download">Download</a>
                                    <button type="button" class="btn-small btn-delete" onclick="deleteDocument(<?php echo $student['id']; ?>, '<?php echo addslashes($doc['name']); ?>')">Delete</button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <form method="POST" onsubmit="return confirm('Are you sure you want to delete this student?');" style="margin-top:2rem;"><?php echo csrf_field(); ?>
                    <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                    <button type="submit" name="delete_student" class="btn-action" style="background:#ef4444; color:white;">Delete Student</button>
                </form>
            <?php endif; ?>
        </div>
    </main>

    <script>
        function toggleEdit() {
            const v = document.getElementById('view-mode');
            const e = document.getElementById('edit-mode');
            v.style.display = (v.style.display === 'none') ? 'block' : 'none';
            e.style.display = (e.style.display === 'none') ? 'block' : 'none';
        }

        function calcAge(prefix) {
            const birthdate = document.getElementById(prefix + '_birthdate').value;
            if (birthdate) {
                const birth = new Date(birthdate);
                const today = new Date();
                let age = today.getFullYear() - birth.getFullYear();
                const m = today.getMonth() - birth.getMonth();
                if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) {
                    age--;
                }
                document.getElementById(prefix + '_age').value = age;
            }
        }

        function toggleCourseInput(prefix) {
            const select = document.getElementById(prefix + '_course');
            const manual = document.getElementById(prefix + '_course_manual');
            if (select.value === 'Others') {
                manual.style.display = 'block';
            } else {
                manual.style.display = 'none';
            }
        }

        function handleFileSelect() {
            const fileInput = document.getElementById('docInput');
            const file = fileInput.files[0];

            if (!file) return;

            // Validate file size (5MB max)
            const maxSize = 5 * 1024 * 1024;
            if (file.size > maxSize) {
                alert('File size exceeds 5MB limit');
                fileInput.value = '';
                return;
            }

            // Validate file type
            const allowedTypes = ['application/pdf', 'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-excel',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];

            if (!allowedTypes.includes(file.type)) {
                alert('Only PDF, DOC, DOCX, XLS, XLSX files are allowed');
                fileInput.value = '';
                return;
            }

            // Submit the form
            document.getElementById('uploadForm').submit();
        }

        function deleteDocument(studentId, fileName) {
            if (confirm('Delete this document?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                const csrf = document.querySelector('input[name="csrf_token"]').cloneNode();
                form.appendChild(csrf);
                form.insertAdjacentHTML('beforeend', '<input type="hidden" name="student_id" value="' + studentId + '">' +
                                '<input type="hidden" name="delete_doc" value="1">' +
                                '<input type="hidden" name="doc_name" value="' + fileName.replace(/"/g, '&quot;') + '">');
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
