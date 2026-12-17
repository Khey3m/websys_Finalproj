<?php
require_once __DIR__ . '/bootstrap.php';
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Auto-generate student ID (starts at 001, increments)
$idQuery = $conn->prepare("SELECT student_no FROM students WHERE user_id = ? ORDER BY id DESC LIMIT 1");
$idQuery->bind_param("i", $user_id); $idQuery->execute(); $result = $idQuery->get_result();
if ($result && $row = $result->fetch_assoc()) {
    $last_num = (int)substr($row['student_no'], -3);
    $next_num = str_pad($last_num + 1, 3, '0', STR_PAD_LEFT);
} else {
    $next_num = '001';
}
$auto_student_no = $next_num;

// Handle Form Submission
if (isset($_POST['add_student'])) {
    // Validate all required fields
    $required_fields = ['lastname', 'firstname', 'birthdate', 'age', 'sex', 'civil_status', 'nationality', 'address', 'contact_no', 'course', 'year', 'status'];
    foreach ($required_fields as $field) {
        if ($field === 'course') {
            $course_val = $_POST['course'] ?? '';
            $course_manual = $_POST['course_manual'] ?? '';
            if (empty($course_val) && empty($course_manual)) {
                echo "<script>alert('Please fill up all fields!');</script>";
                exit();
            }
        } elseif (empty($_POST[$field])) {
            echo "<script>alert('Please fill up all fields!');</script>";
            exit();
        }
    }

    // Assign and sanitize inputs
    $student_no   = sanitize_input($_POST['student_no']);
    $lastname     = sanitize_input($_POST['lastname']);
    $firstname    = sanitize_input($_POST['firstname']);
    $middle_initial = sanitize_input($_POST['middle_initial'] ?? '');
    $fullname     = $lastname . ', ' . $firstname . ($middle_initial ? ' ' . $middle_initial : '');
    $email        = sanitize_input($_POST['email']);
    $birthdate    = $_POST['birthdate'];
    $age          = (int)$_POST['age'];
    $sex          = sanitize_input($_POST['sex']);
    $civil_status = sanitize_input($_POST['civil_status']);
    $nationality  = sanitize_input($_POST['nationality']);
    $address      = sanitize_input($_POST['address']);
    $contact_no   = preg_replace('/[^0-9]/', '', $_POST['contact_no']);
    $course       = sanitize_input($_POST['course']);
    $year         = sanitize_input($_POST['year']);
    $status       = sanitize_input($_POST['status']);
    $bio          = sanitize_input($_POST['bio'] ?? '');

    // Validate age
    if (!validate_age($age)) {
        echo "<script>alert('Please enter a valid age (1-119).');</script>";
        exit();
    }

    // Validate contact number
    if (!validate_contact_number($contact_no)) {
        echo "<script>alert('Please enter a valid contact number.');</script>";
        exit();
    }

    // Handle "Others" course option
    if ($course === 'Others' && !empty($_POST['course_manual'])) {
        $course = sanitize_input($_POST['course_manual']);
    }

    // Validate email format
    if (!validate_email($email)) {
        echo "<script>alert('Please enter a valid email address');</script>";
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO students (user_id, student_no, lastname, firstname, middle_initial, fullname, email, birthdate, age, sex, civil_status, nationality, address, contact_no, course, year, status, bio) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    // Pass the variables, not the raw POST expressions
    $stmt->bind_param("isssssssisssssssss",
        $user_id, $student_no, $lastname, $firstname, $middle_initial, $fullname, $email, $birthdate, $age, $sex, $civil_status, $nationality, $address, $contact_no, $course, $year, $status, $bio
    );

    if ($stmt->execute()) {
        echo "<script>alert('Student added successfully!'); window.location.href='dashboard.php';</script>";
    } else {
        echo "<script>alert('Unable to save this record. Check for a duplicate student number and try again.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Student - Student Track</title>
    <link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="assets/app.css">
<script src="assets/app.js" defer></script>
</head>
<style>
    /* Modern Card Design */
    .card {
        background: #ffffff;
        max-width: 900px;
        margin: 20px auto;
        padding: 50px; /* Increased padding for a spacious feel */
        border-radius: 24px; /* Super smooth rounded corners */

        /* Multi-layered "Soft" Shadow */
        box-shadow:
            0 1px 2px rgba(0,0,0,0.06),
            0 4px 12px rgba(0,0,0,0.04),
            0 12px 24px rgba(0,0,0,0.04);

        border: 1px solid rgba(226, 232, 240, 0.8);
    }

    /* Typography & Headers */
    .form-header h2 {
        color: #0f172a; /* Deep Navy/Black */
        font-size: 28px;
        font-weight: 800;
        letter-spacing: -0.5px;
        margin-bottom: 10px;
    }

    .section-title {
        grid-column: span 2;
        font-size: 12px;
        font-weight: 700;
        color: #6366f1; /* Modern Indigo */
        text-transform: uppercase;
        letter-spacing: 1.5px;
        margin-top: 30px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    /* Line after section title for modern look */
    .section-title::after {
        content: "";
        flex: 1;
        height: 1px;
        background: #f1f5f9;
    }

    /* Input Styling - "Floating" feel */
    .form-group label {
        font-weight: 600;
        color: #475569;
        font-size: 13px;
        margin-left: 4px;
    }

    .form-group input,
    .form-group select,
    .form-group textarea {
        background: #f8fafc;
        border: 1.5px solid #f1f5f9;
        padding: 14px 18px;
        border-radius: 14px;
        font-size: 15px;
        color: #1e293b;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    }

    /* Interactive Focus States */
    .form-group input:focus,
    .form-group select:focus {
        background: #ffffff;
        border-color: #6366f1;
        box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
        transform: translateY(-1px); /* Subtle lift on focus */
        outline: none;
    }

    /* Buttons */
    .btn-submit {
        background: linear-gradient(135deg, #122477 0%, #3e4ce5 100%);
        color: white;
        padding: 16px 45px;
        border: none;
        border-radius: 12px;
        font-weight: 700;
        font-size: 15px;
        cursor: pointer;
        transition: all 0.3s ease;
        box-shadow: 0 4px 12px rgba(62, 76, 229, 0.25);
    }

    .btn-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 16px rgba(62, 76, 229, 0.35);
        filter: brightness(1.1);
    }

    .btn-cancel {
        color: #94a3b8;
        font-weight: 600;
        text-decoration: none;
        padding: 16px 25px;
        transition: color 0.2s;
    }

    .btn-cancel:hover {
        color: #475569;
    }

    /* Custom Scrollbar for Textarea */
    textarea {
        resize: none;
    }

    textarea::-webkit-scrollbar {
        width: 6px;
    }
    textarea::-webkit-scrollbar-thumb {
        background: #e2e8f0;
        border-radius: 10px;
    }
</style>
<body>
    <?php include 'sidebar.php'; ?>
    <main class="main-content"><?php if (getenv('STUDENT_TRACK_DEMO') === '1'): ?><p class="demo-notice">Portfolio demo — fictional records only. Changes are saved in this isolated demo.</p><?php endif; ?>
        <div class="card">
            <h2>Student Registration</h2>
            <form method="POST" id="studentForm"><?php echo csrf_field(); ?>
                <div class="form-grid">
                    <div class="form-group"><label for="student-student_no">Student ID.</label><input type="text" name="student_no" id="student-student_no" value="<?php echo htmlspecialchars($auto_student_no); ?>" readonly></div>
                    <div class="form-group"><label for="student-lastname">Last Name</label><input type="text" name="lastname" required id="student-lastname"></div>
                    <div class="form-group"><label for="student-firstname">First Name</label><input type="text" name="firstname" required id="student-firstname"></div>
                    <div class="form-group"><label for="student-middle_initial">Middle Initial</label><input type="text" name="middle_initial" placeholder="Leave blank if none" id="student-middle_initial"></div>
                    <div class="form-group"><label for="student-email">Email</label><input type="email" name="email" placeholder="name@example.com" required id="student-email"></div>
                    <div class="form-group"><label for="birthdate">Birthdate</label><input type="date" name="birthdate" id="birthdate" required></div>
                    <div class="form-group"><label for="age">Age</label><input type="number" name="age" id="age" required readonly></div>
                    <div class="form-group"><label for="student-sex">Sex</label><select name="sex" required id="student-sex">
                            <option value="">Select Sex</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>
                    <div class="form-group form-full"><label for="student-address">Address</label><input type="text" name="address" required id="student-address"></div>
                    <div class="form-group"><label for="student-civil_status">Civil Status</label><select name="civil_status" required id="student-civil_status">
                            <option value="">Select Status</option>
                            <option value="Single">Single</option>
                            <option value="Married">Married</option>
                            <option value="Widowed">Widowed</option>
                            <option value="Separated">Separated</option>
                            <option value="Divorced">Divorced</option>
                            <option value="Annulled">Annulled</option>
                        </select>
                    </div>
                    <div class="form-group"><label for="student-nationality">Nationality</label><input type="text" name="nationality" required id="student-nationality"></div>
                    <div class="form-group"><label for="student-contact_no">Contact No.</label><input type="text" name="contact_no" required id="student-contact_no"></div>
                    <div class="form-group"><label for="courseSelect">Course</label><select name="course" id="courseSelect" onchange="toggleCourseInput()" required>
                            <option value="">Select Course</option>
                            <option value="BSA">BSA</option>
                            <option value="BSIT">BSIT</option>
                            <option value="CBM">CBM</option>
                            <option value="BSCE">BSCE</option>
                            <option value="BSED">BSED</option>
                            <option value="CAS">CAS</option>
                            <option value="Others">Others</option>
                        </select>
                        <input type="text" name="course_manual" id="courseManual" placeholder="Enter course" style="display:none; margin-top:5px;">
                    </div>
                    <div class="form-group"><label for="student-year">Year</label><select name="year" required id="student-year">
                            <option value="">Select Year</option>
                            <option value="1st">1st Year</option>
                            <option value="2nd">2nd Year</option>
                            <option value="3rd">3rd Year</option>
                            <option value="4th">4th Year</option>
                        </select>
                    </div>
                    <div class="form-group form-full"><label for="student-status">Status</label><select name="status" required id="student-status">
                            <option value="">Select Status</option>
                            <option value="Enrolled">Enrolled</option>
                            <option value="In-Progress">In-Progress</option>
                            <option value="Dropped">Dropped</option>
                        </select>
                    </div>
                    <div class="form-group form-full"><label for="student-bio">Bio</label><textarea name="bio" rows="3" id="student-bio"></textarea></div>
                </div>
                <button type="submit" name="add_student" class="btn-submit">Add Student</button>
            </form>
        </div>
    </main>

    <script>
        // Auto-calculate age from birthdate
        document.getElementById('birthdate').addEventListener('change', function() {
            var birthdate = new Date(this.value);
            var today = new Date();
            var age = today.getFullYear() - birthdate.getFullYear();
            var m = today.getMonth() - birthdate.getMonth();
            if (m < 0 || (m === 0 && today.getDate() < birthdate.getDate())) {
                age--;
            }
            document.getElementById('age').value = age;
        });

        // Toggle manual course input
        function toggleCourseInput() {
            var select = document.getElementById('courseSelect');
            var manualInput = document.getElementById('courseManual');
            if (select.value === 'Others') {
                manualInput.style.display = 'block';
                manualInput.required = true;
                select.required = false;
            } else {
                manualInput.style.display = 'none';
                manualInput.required = false;
                select.required = true;
            }
        }

        // Form validation before submit
        document.getElementById('studentForm').addEventListener('submit', function(e) {
            var courseSelect = document.getElementById('courseSelect');
            var courseManual = document.getElementById('courseManual');

            // If "Others" is selected, use the manual input value
            if (courseSelect.value === 'Others') {
                if (courseManual.value.trim() === '') {
                    e.preventDefault();
                    alert('Please enter the course name');
                    return;
                }
            }
        });
    </script>
</body>
</html>
