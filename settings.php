<?php
session_start();
require 'db.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$message = '';
$message_type = ''; // 'success' or 'error'

// Load current user
$user = null;
$u = $conn->prepare('SELECT id, username, email, password FROM users WHERE id = ?');
$u->bind_param('i', $_SESSION['user_id']);
if ($u->execute()) {
    $user = $u->get_result()->fetch_assoc();
}
$u->close();

// Save settings (username, email)
if (isset($_POST['save_settings'])) {
    $new_user = sanitize_input($_POST['username'] ?? '');
    $new_email = sanitize_input($_POST['email'] ?? '');
    if ($new_user === '' || $new_email === '') {
        $message = 'Username and email cannot be empty.';
        $message_type = 'error';
    } elseif (!validate_email($new_email)) {
        $message = 'Please enter a valid email address.';
        $message_type = 'error';
    } elseif (strlen($new_user) < 3) {
        $message = 'Username must be at least 3 characters.';
        $message_type = 'error';
    } else {
        $q = $conn->prepare('UPDATE users SET username = ?, email = ? WHERE id = ?');
        $q->bind_param('ssi', $new_user, $new_email, $_SESSION['user_id']);
        if ($q->execute()) {
            $message = 'Settings saved successfully.';
            $message_type = 'success';
            $_SESSION['username'] = $new_user; // update session
            $user['username'] = $new_user;
            $user['email'] = $new_email;
        } else {
            $message = 'Error saving settings.';
            $message_type = 'error';
        }
        $q->close();
    }
}

// Change password
if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate current password
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $message = 'All password fields are required.';
        $message_type = 'error';
    } elseif (!password_verify($current_password, $user['password'])) {
        $message = 'Current password is incorrect.';
        $message_type = 'error';
    } elseif (strlen($new_password) < 8) {
        $message = 'New password must be at least 8 characters.';
        $message_type = 'error';
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $new_password)) {
        $message = 'Password must contain uppercase, lowercase, number, and special character (!@#$%^&*).';
        $message_type = 'error';
    } elseif ($new_password !== $confirm_password) {
        $message = 'New password and confirm password do not match.';
        $message_type = 'error';
    } else {
        // Update password
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $q = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
        $q->bind_param('si', $hashed_password, $_SESSION['user_id']);
        if ($q->execute()) {
            $message = 'Password changed successfully.';
            $message_type = 'success';
        } else {
            $message = 'Error changing password.';
            $message_type = 'error';
        }
        $q->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Track - Settings</title>
    <link rel="stylesheet" href="style.css">
    <style>
        :root {
            --bg-start: #a7d8ff;
            --bg-middle: #d7edff;
            --bg-end: #ffffff;
            --card-bg: rgba(255, 255, 255, 0.95);
            --card-border: rgba(0, 0, 0, 0.09);
            --text-dark: #111827;
            --text-muted: #5d657d;
            --accent: #3e4ce5;
            --accent-soft: rgba(62, 76, 229, 0.14);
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

        .search-box {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            border-radius: 999px;
            background: #f5f7ff;
            padding: 12px 18px;
            min-width: 280px;
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.08);
        }

        .search-box input {
            border: none;
            background: transparent;
            outline: none;
            width: 180px;
            color: var(--text-dark);
            font-size: 0.95rem;
        }

        .search-box button {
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

        .profile-card .view-button {
            margin-top: 16px;
            width: 100%;
            border: none;
            border-radius: 999px;
            padding: 14px 0;
            background: linear-gradient(135deg, #1b8f4b, #2de64c);
            color: white;
            font-weight: 700;
            cursor: pointer;
        }

        .form-panel {
            background: linear-gradient(180deg, rgba(255,255,255,0.95), rgba(238,242,255,0.96));
            border: 1px solid rgba(17, 44, 112, 0.08);
            border-radius: 32px;
            padding: 32px;
            box-shadow: 0 18px 36px rgba(17, 44, 112, 0.07);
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

        @media (max-width: 1100px) {
            .page-shell {
                grid-template-columns: 1fr;
            }
            .dashboard-grid,
            .form-row,
            .form-row.small {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <link rel="stylesheet" href="assets/css/common.css">
</head>
<body>
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <section class="topbar">
                <div class="topbar-left">
                    <h2>Settings</h2>
                    <p>Update your account and preferences.</p>
                </div>
                <!-- topbar controls -->
                    <div class="search-box">
                        <input type="search" placeholder="Search options">
                        <button type="button">🔍</button>
                    </div>
                </div>
            </section>

            <section class="form-panel">
                <h2 class="panel-title">Settings</h2>
                <?php if($message): ?>
                    <div style="padding:12px 16px;border-radius:8px;margin:8px 0;<?php echo $message_type==='success'?'background:#d1fae5;color:#065f46;':'background:#fee2e2;color:#991b1b;'; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                <form method="POST" class="form-grid" style="max-width:760px">
                    <div class="form-row single">
                        <div>
                            <label class="form-label" for="settings-email">Email</label>
                            <input id="settings-email" name="email" class="form-input" type="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-row small">
                        <div>
                            <label class="form-label" for="settings-username">Username</label>
                            <input id="settings-username" name="username" class="form-input" type="text" value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-row single">
                        <div>
                            <label class="form-label" for="settings-notes">Admin Notes</label>
                            <textarea id="settings-notes" class="form-textarea" placeholder="Add notes or preferences"></textarea>
                        </div>
                    </div>
                    <div style="margin-top:12px">
                        <button class="button-primary" type="submit" name="save_settings">Save Settings</button>
                    </div>
                </form>
            </section>

            <!-- Password Change Section -->
            <section class="form-panel" style="margin-top:24px">
                <h2 class="panel-title">Change Password</h2>
                <form method="POST" class="form-grid" style="max-width:760px">
                    <div class="form-row single">
                        <div>
                            <label class="form-label" for="current-password">Current Password</label>
                            <input id="current-password" name="current_password" class="form-input" type="password" placeholder="Enter current password" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div>
                            <label class="form-label" for="new-password">New Password</label>
                            <input id="new-password" name="new_password" class="form-input" type="password" placeholder="Enter new password (min 6 characters)" required>
                        </div>
                        <div>
                            <label class="form-label" for="confirm-password">Confirm Password</label>
                            <input id="confirm-password" name="confirm_password" class="form-input" type="password" placeholder="Re-enter new password" required>
                        </div>
                    </div>
                    <div style="margin-top:12px">
                        <button class="button-primary" type="submit" name="change_password">Change Password</button>
                    </div>
                </form>
            </section>
        </main>
    </div>
</body>
</html>
