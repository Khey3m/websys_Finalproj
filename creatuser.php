<?php
require_once __DIR__ . '/bootstrap.php';
// PHP Logic to handle the form submission (Server-side)
require 'db.php'; // Make sure db.php connects successfully
if (getenv('STUDENT_TRACK_PUBLIC_DEMO') === '1') {
    http_response_code(403);
    exit('This fictional demo uses the reviewer accounts shown on the sign-in page. Public account creation is disabled.');
}

if (isset($_POST['create_user'])) {
    $username = sanitize_input($_POST['username'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $password_plain = $_POST['password'] ?? '';

    // Validate inputs
    if (empty($username) || empty($email) || empty($password_plain)) {
        echo "<script>alert('All fields are required.');</script>";
    } elseif (strlen($username) < 3) {
        echo "<script>alert('Username must be at least 3 characters long.');</script>";
    } elseif (!validate_email($email)) {
        echo "<script>alert('Please enter a valid email address.');</script>";
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $password_plain)) {
        echo "<script>alert('Password must be at least 8 characters with uppercase, lowercase, number, and special character (!@#$%^&*).');</script>";
    } else {
        $password = password_hash($password_plain, PASSWORD_DEFAULT);

        // Check if username/email already exist
        $stmt_check = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt_check->bind_param("ss", $username, $email);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows > 0) {
            echo "<script>alert('Username or Email already exists!');</script>";
        } else {
            $stmt_insert = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            $stmt_insert->bind_param("sss", $username, $email, $password);

            if ($stmt_insert->execute()) {
                echo "<script>alert('Account created successfully!'); window.location.href='login.php';</script>";
            } else {
                echo "<script>alert('Error creating account. Please try again.');</script>";
            }
            $stmt_insert->close();
        }
        $stmt_check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Track - Create Account</title>

    <style>
        :root {
            --primary-blue: #1c39b9; /* Sidebar start */
            --mid-blue: #3e5dfd;     /* Sidebar end */
            --accent-blue: #304ffe;   /* Accent */
            --input-focus: #dee7ff;
            --font-family: 'Segoe UI', Roboto, 'Helvetica Neue', sans-serif;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: var(--font-family);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            /* Gradient background matching the image */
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

        .brand-logo {
            margin-bottom: 25px;
        }

        .brand-logo h1 {
            color: var(--primary-blue);
            font-size: 32px;
            line-height: 1;
            font-weight: 800;
        }

        .brand-logo h1 .track-part {
            color: var(--primary-blue);
            opacity: 0.8;
            font-size: 30px;
            display: block;
        }

        .auth-card p {
            color: #616161;
            font-size: 15px;
            margin-bottom: 30px;
            line-height: 1.5;
        }

        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
            font-size: 14px;
        }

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

        .btn-primary:hover {
            background-color: var(--primary-blue);
        }

        .btn-primary:active {
            transform: translateY(1px);
        }

        .actions {
            margin-top: 25px;
        }

        .secondary-link {
            font-size: 14px;
            color: var(--accent-blue);
            text-decoration: none;
            font-weight: 600;
        }

        .secondary-link:hover {
            text-decoration: underline;
        }

        .footer-note {
            margin-top: 35px;
            font-size: 12px;
            color: #9e9e9e;
        }
    </style>
        <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="assets/app.css">
<script src="assets/app.js" defer></script>
</head>
    <body>
    <main>
        <section class="auth-card">
            <div class="brand-logo">
                <h1>Student<br><span class="track-part">Track</span></h1>
            </div>

            <p>Create your account and start tracking progress quickly.</p>

            <form method="POST" action="creatuser.php"><?php echo csrf_field(); ?>
                <div class="form-group">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-input" type="email" id="email" name="email" placeholder="e.g. @gmail.com" required autocomplete="email">
                </div>

                <div class="form-group">
                    <label class="form-label" for="username">Username</label>
                    <input class="form-input" type="text" id="username" name="username" placeholder="Choose a username" required autocomplete="username">
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-input" type="password" id="password" name="password" placeholder="At least 8 chars,Uppercase,number,special  " required autocomplete="new-password">
                </div>

                <div class="actions">
                    <button type="submit" name="create_user" class="btn-primary">Create Account</button>
                </div>

                <div class="actions">
                    <a href="login.php" class="secondary-link">Already have an account? Log in</a>
                </div>
            </form>

            <div class="footer-note">Secure local account storage for demo purposes.</div>
        </section>
    </main>
</body>
</html>
