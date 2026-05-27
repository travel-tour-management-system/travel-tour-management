<?php
session_start();

// If already logged in, redirect by role
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    $role = $_SESSION['role'];
    if ($role === 'admin') {
        header('Location: dashboard_admin.php');
        exit;
    } elseif ($role === 'accountant') {
        header('Location: dashboard_accountant.php');
        exit;
    } elseif ($role === 'hr') {
        header('Location: dashboard_hr.php');
        exit;
    } elseif ($role === 'tour manager') {
        header('Location: dashboard_tour.php');
        exit;
}
}

// Database connection
require_once __DIR__ . '/includes/dbconnect.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = isset($_POST['identifier']) ? trim($_POST['identifier']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if ($identifier === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } else {
        // Include 'status' in the select query
        $sql = 'SELECT user_id, username, role, password, status 
                FROM users 
                WHERE username = ? 
                LIMIT 1';

        if ($stmt = $mysqli->prepare($sql)) {
            $stmt->bind_param('s', $identifier);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result ? $result->fetch_assoc() : null;
            $stmt->close();

            // Verify user existence and account status
            if ($user) {
                // Check if account is active (numeric or text)
                if ($user['status'] == 1 || strtolower($user['status']) === 'active') {
                    // Plaintext password check (since you requested no hashing)
                    if ($password === $user['password']) {
                        
                        $_SESSION['user_id'] = $user['user_id'];
                        $_SESSION['role'] = $user['role'];
                        $_SESSION['username'] = $user['username'];

                        // Redirect based on role
                        if ($user['role'] === 'admin') {
                            header('Location: dashboard_admin.php');
                            exit;
                        }
                    } else {
                        $error = 'Invalid username or password.';
                    }
                } else {
                    $error = 'Your account is not active. Please contact admin.';
                }
            } else {
                $error = 'Invalid username or password.';
            }
        } else {
            $error = 'Login error. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Travel Tour Management System - Login</title>
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body>
    <div class="wrapper">
        <div class="container" role="main" aria-labelledby="loginTitle">
            <div class="brand">
                <div class="logo" title="TTMS">TT</div>
                <div class="title">Travel Tour Management System</div>
            </div>
            <h1 id="loginTitle">Login to your account</h1>

            <?php if ($error !== ''): ?>
                <div class="error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <form method="post" action="index.php" autocomplete="off" novalidate>
                <div class="field">
                    <label for="identifier">Username</label>
                    <div class="input">
                        <input type="text" id="identifier" name="identifier" 
                               required placeholder="Enter your username" autocomplete="username">
                    </div>
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <div class="input">
                        <input type="password" id="password" name="password" 
                               required placeholder="••••••••" autocomplete="current-password">
                        <button type="button" class="toggle-pass" aria-label="Toggle password visibility"
                            onclick="
                                const p=document.getElementById('password');
                                const show=this.textContent==='Show';
                                p.type=show?'text':'password';
                                this.textContent=show?'Hide':'Show';
                            ">Show</button>
                    </div>
                </div>

                <div class="row">
                    <label class="checkbox"><input type="checkbox" disabled> Remember me (managed by IT)</label>
                </div>

                <button type="submit" class="btn">Login</button>
                <div class="hint">Use your internal account. Contact admin if you cannot log in.</div>
                <div class="footer-note">© <?php echo date('Y'); ?> Travel Tour Management System</div>
            </form>
        </div>
    </div>
</body>
</html>
