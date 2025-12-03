<?php
// Start session
session_start();

// Redirect if no reset session
if (!isset($_SESSION['reset_employee_no'])) {
    header("Location: ForgotPassword.php");
    exit();
}

// Database configuration
$host = 'localhost';
$dbname = 'employee_managements';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'reset_password') {
        handleResetPassword($pdo);
    }
}

function handleResetPassword($pdo) {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $employee_number = $_SESSION['reset_employee_no'] ?? '';

    // Validate inputs
    if (empty($new_password)) {
        $_SESSION['reset_error'] = 'New password is required';
        return;
    }

    if (strlen($new_password) < 6) {
        $_SESSION['reset_error'] = 'Password must be at least 6 characters';
        return;
    }

    if ($new_password !== $confirm_password) {
        $_SESSION['reset_error'] = 'Passwords do not match';
        return;
    }

    // Update password
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

    try {
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE employee_no = ?");
        $stmt->execute([$hashed_password, $employee_number]);

        if ($stmt->rowCount() > 0) {
            unset($_SESSION['reset_employee_no']);
            $_SESSION['reset_success'] = 'Password reset successfully! You can now login with your new password.';
            header("Location: Login.php");
            exit();
        } else {
            $_SESSION['reset_error'] = 'Failed to update password. Please try again.';
        }
    } catch(PDOException $e) {
        $_SESSION['reset_error'] = 'Error updating password: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        /* Page background: dark navy gradient (inverted as requested) */
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(180deg, #07132a 0%, #0b2140 100%);
            color: #0b2140;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        /* Form container: light background (swapped) */
        .reset-container {
            width: 100%;
            max-width: 420px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 36px 0;
        }

        .reset-form {
            background: linear-gradient(135deg, #f0f4f8 0%, #d9e2ec 100%);
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(2,6,23,0.35);
            padding: 36px 28px;
            width: 100%;
            color: #0f172a; /* dark text for light form */
        }

        .logo-section { text-align: center; margin-bottom: 18px; }
        .reset-title { font-size: 22px; font-weight: 700; color: #0f172a; margin-bottom: 6px; }
        .reset-subtitle { color: #475569; font-size: 14px; margin-bottom: 16px; }

        .form-group { margin-bottom: 18px; }
        .form-label { display:block; font-size:14px; font-weight:600; color:#0f172a; margin-bottom:8px; }

        .input-wrapper { position: relative; }
        .input-icon { position:absolute; left:12px; top:50%; transform:translateY(-50%); width:18px; height:18px; color:#94a3b8; }

        .textbox { width:100%; padding:12px 14px 12px 42px; border:1px solid #d1d5db; border-radius:10px; font-size:15px; background: #ffffff; color:#0f172a; }
        .textbox:focus { outline:none; box-shadow: 0 8px 20px rgba(2,6,23,0.08); transform: translateY(-1px); border-color:#94a3b8; }

        .error-message { color:#ef4444; font-size:13px; margin-top:6px; display:none; }

        .global-error { background:#fef3f2; border:1px solid #fecaca; border-radius:8px; padding:12px; margin-bottom:12px; color:#dc2626; }
        .success-message { background:#ecfdf5; border:1px solid #bbf7d0; border-radius:8px; padding:12px; margin-bottom:12px; color:#065f46; }

        .reset-btn { width:100%; background: linear-gradient(135deg, #2563eb 0%, #3b82f6 100%); color:white; font-weight:700; padding:12px; border:none; border-radius:10px; cursor:pointer; font-size:15px; box-shadow: 0 12px 30px rgba(37,99,235,0.28); }
        .reset-btn:hover { transform: translateY(-2px); }

        .back-to-forgot { text-align:center; margin-top:12px; }
        .back-to-forgot a { color:#2563eb; text-decoration:none; font-weight:600; }

        @media (max-width:480px) {
            .reset-form { padding: 24px; border-radius:12px; }
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <div class="reset-form">
            <div class="logo-section">
                <h1 class="reset-title">Reset Password</h1>
                <p class="reset-subtitle">Enter and confirm your new password</p>
            </div>

            <?php if (isset($_SESSION['reset_error'])): ?>
                <div class="global-error">
                    <?php echo htmlspecialchars($_SESSION['reset_error']); unset($_SESSION['reset_error']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['reset_success'])): ?>
                <div class="success-message">
                    <?php echo htmlspecialchars($_SESSION['reset_success']); unset($_SESSION['reset_success']); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="action" value="reset_password">

                <div class="form-group">
                    <label for="new_password" class="form-label">New Password</label>
                    <div class="input-wrapper">
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><circle cx="12" cy="16" r="1"/></svg>
                        <input type="password" id="new_password" name="new_password" class="textbox" placeholder="Enter new password" required minlength="6">
                    </div>
                    <div id="password-error" class="error-message"></div>
                </div>

                <div class="form-group">
                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                    <div class="input-wrapper">
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><circle cx="12" cy="16" r="1"/></svg>
                        <input type="password" id="confirm_password" name="confirm_password" class="textbox" placeholder="Confirm new password" required minlength="6">
                    </div>
                    <div id="confirm-error" class="error-message"></div>
                </div>

                <button type="submit" class="reset-btn">Reset Password</button>
            </form>

            <div class="back-to-forgot">
                <a href="ForgotPassword.php">Back</a>
            </div>
        </div>

        <div style="text-align:center;margin-top:12px;color:#94a3b8;font-size:13px;">© 2024 Yazaki Torres. All rights reserved.</div>
    </div>
</body>
</html>
