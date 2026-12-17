<?php
require_once __DIR__ . '/bootstrap.php';
require 'db.php';

if (isset($_POST['login'])) {
    $username = sanitize_input($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validate inputs
    if (empty($username) || empty($password)) {
        echo "<script>alert('Username and password are required!');</script>";
    } else {
        $stmt = $conn->prepare("SELECT id, password FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $username;
                header("Location: dashboard.php");
                exit();
            } else {
                echo "<script>alert('Username or password is incorrect.');</script>";
            }
        } else {
            echo "<script>alert('Username or password is incorrect.');</script>";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Student Track</title>
    <style>
        :root {
            --primary-blue: #1c39b9;
            --mid-blue: #3e5dfd;
            --accent-blue: #304ffe;
            --input-focus: #dee7ff;
            --font-family: 'Segoe UI', Roboto, 'Helvetica Neue', sans-serif;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: var(--font-family);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: linear-gradient(135deg, var(--mid-blue) 0%, #ffffff 70%, #ffffff 100%);
            padding: 20px;
        }

        .auth-card {
            background-color: rgba(255, 255, 255, 0.95);
            width: 100%;
            max-width: 440px;
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .brand-logo { margin-bottom: 25px; }
        .brand-logo h1 { color: var(--primary-blue); font-size: 32px; line-height: 1; font-weight: 800; }
        .brand-logo h1 .track-part { color: var(--primary-blue); opacity: 0.8; font-size: 30px; display: block; }

        .auth-card p { color: #616161; font-size: 15px; margin-bottom: 30px; line-height: 1.5; }

        .form-group { margin-bottom: 20px; text-align: left; }
        .form-label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; font-size: 14px; }

        .form-input {
            width: 100%;
            padding: 12px 16px;
            font-size: 15px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            background-color: #f9f9f9;
            transition: all 0.2s ease;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--accent-blue);
            background-color: white;
            box-shadow: 0 0 0 4px var(--input-focus);
        }

        .btn-primary {
            width: 100%;
            background-color: var(--accent-blue);
            color: white;
            border: none;
            padding: 14px;
            font-size: 16px;
            font-weight: 700;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.2s ease;
            margin-top: 10px;
        }

        .btn-primary:hover { background-color: var(--primary-blue); }

        .actions { margin-top: 25px; }
        .secondary-link { font-size: 14px; color: var(--accent-blue); text-decoration: none; font-weight: 600; }
        .secondary-link:hover { text-decoration: underline; }
    </style>
<link rel="stylesheet" href="assets/app.css">
<script src="assets/app.js" defer></script>
</head>
<body>

    <div class="auth-card">
        <div class="brand-logo">
            <h1>Student<span class="track-part">Track</span></h1>
        </div>
        <p>Sign in to continue to your student tracking dashboard.</p>
        <?php if (getenv('STUDENT_TRACK_PUBLIC_DEMO') === '1'): ?>
        <p><strong>Fictional portfolio demo</strong><br>Username: <code>reviewer</code><br>Password: <code>PortfolioDemo!42</code><br>Use fictional records and sample documents only. This is a shared demo workspace.</p>
        <?php endif; ?>

        <form method="POST" action="login.php"><?php echo csrf_field(); ?>
            <div class="form-group">
                <label class="form-label" for="username">Username</label>
                <input type="text" id="username" name="username" class="form-input" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input type="password" id="password" name="password" class="form-input" required>
            </div>

            <button type="submit" name="login" class="btn-primary">Log In</button>
        </form>

        <div class="actions">
            <?php if (getenv('STUDENT_TRACK_PUBLIC_DEMO') !== '1'): ?>
            <a href="creatuser.php" class="secondary-link">Create an account</a>
            <?php else: ?>
            <p>Account settings are read-only in this demo.</p>
            <?php endif; ?>
        </div>
    </div>

</body>
</html>
