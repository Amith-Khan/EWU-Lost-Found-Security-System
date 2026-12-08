<?php
require 'db.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid = trim($_POST['user_id']);
    $pwd = trim($_POST['password']);
    $role = $_POST['role'];

    // Parameterized Query (Prevents SQL Injection)
    if ($role === 'admin') {
        $stmt = $pdo->prepare("SELECT * FROM SECURITY_OFFICER WHERE officer_id = ? AND password_hash = ?");
        $stmt->execute([$uid, $pwd]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            $_SESSION['user_id'] = $user['officer_id'];
            $_SESSION['name'] = $user['full_name'];
            $_SESSION['role'] = 'Security Admin';
            header("Location: dashboard.php");
            exit;
        }
    } else {
        $stmt = $pdo->prepare("SELECT * FROM CAMPUS_USER WHERE user_id = ? AND password_hash = ?");
        $stmt->execute([$uid, $pwd]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['name'] = $user['full_name'];
            $_SESSION['role'] = $user['user_type'];
            header("Location: dashboard.php");
            exit;
        }
    }
    $error = "Invalid User ID or Password! Please verify your role and try again.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EWU Lost & Found | Campus Security Clearance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f6f9;
        }
        .ewu-navbar {
            background-color: #0b2545;
            border-bottom: 3px solid #d4af37;
            padding: 13px 28px;
            z-index: 10;
        }
        .brand-title {
            font-weight: 700;
            letter-spacing: 0.6px;
            font-size: 1.08rem;
            color: #ffffff;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .split-container {
            flex: 1;
            display: flex;
            width: 100%;
        }
        /* Left Side: EWU Campus Image Showcase */
        .left-image-panel {
            flex: 1.35;
            background: linear-gradient(135deg, rgba(11, 37, 69, 0.78), rgba(11, 37, 69, 0.55)),
                        url('ewu_campus.jpg') center center / cover no-repeat;
            color: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            padding: 50px;
            position: relative;
        }
        .campus-badge {
            display: inline-block;
            background-color: #d4af37;
            color: #0b2545;
            font-weight: 700;
            font-size: 0.78rem;
            padding: 5px 12px;
            border-radius: 20px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 14px;
            width: fit-content;
        }
        .left-image-panel h1 {
            font-size: 2.3rem;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 14px;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.4);
        }
        .left-image-panel p {
            font-size: 1.02rem;
            max-width: 540px;
            opacity: 0.92;
            line-height: 1.6;
        }
        .feature-pills {
            display: flex;
            gap: 15px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        .feature-pill {
            background: rgba(255, 255, 255, 0.14);
            backdrop-filter: blur(6px);
            border: 1px solid rgba(255, 255, 255, 0.25);
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 0.86rem;
            display: flex;
            align-items: center;
            gap: 7px;
        }
        /* Right Side: Login Form Area */
        .right-form-panel {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 35px 25px;
            background: linear-gradient(180deg, #f8fafc 0%, #e9eff7 100%);
        }
        .login-card {
            width: 100%;
            max-width: 430px;
            border: none;
            border-radius: 14px;
            box-shadow: 0 12px 32px rgba(11, 37, 69, 0.12);
            overflow: hidden;
            background: #ffffff;
        }
        .card-top-header {
            background-color: #0b2545;
            color: #ffffff;
            padding: 22px 20px;
            text-align: center;
        }
        .card-top-header i {
            font-size: 2.1rem;
            color: #d4af37;
        }
        .btn-ewu {
            background-color: #0b2545;
            border: none;
            color: #ffffff;
            font-weight: 600;
            padding: 11px;
            border-radius: 8px;
            transition: 0.2s;
        }
        .btn-ewu:hover {
            background-color: #163d6e;
            color: #ffffff;
        }
        .form-control, .form-select {
            border-radius: 8px;
            padding: 10px 12px;
        }
        .demo-hint {
            background-color: #f8f9fa;
            border-top: 1px solid #e9ecef;
            font-size: 0.81rem;
            color: #555;
        }
        @media (max-width: 900px) {
            .left-image-panel {
                display: none;
            }
        }
    </style>
</head>
<body>

<nav class="ewu-navbar shadow-sm">
    <a href="index.php" class="brand-title">
        <i class="bi bi-shield-lock-fill text-warning fs-4"></i>
        <span>EWU LOST &amp; FOUND CAMPUS SECURITY CLEARANCE</span>
    </a>
</nav>

<div class="split-container">
    <!-- Left Side: EWU Campus Photo & Info -->
    <div class="left-image-panel">
        <span class="campus-badge">East West University • Aftabnagar, Dhaka</span>
        <h1>Centralized Campus Security &amp; Lost-Found Portal</h1>
        <p>Report misplaced belongings, verify ownership claims with campus security officers, and manage authorized visitor gate passes in real time.</p>
        <div class="feature-pills">
            <div class="feature-pill"><i class="bi bi-search text-warning"></i> Lost &amp; Found Tracking</div>
            <div class="feature-pill"><i class="bi bi-check2-circle text-warning"></i> Verified Claim Handover</div>
            <div class="feature-pill"><i class="bi bi-person-vcard text-warning"></i> Visitor Gate Clearance</div>
        </div>
    </div>

    <!-- Right Side: Login Box -->
    <div class="right-form-panel">
        <div class="login-card">
            <div class="card-top-header">
                <i class="bi bi-person-badge"></i>
                <h4 class="mt-2 mb-1 fw-bold">Portal Login</h4>
                <small class="text-light opacity-75">Sign in with your EWU Credentials</small>
            </div>

            <div class="p-4">
                <?php if ($error): ?>
                    <div class="alert alert-danger d-flex align-items-center py-2" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <div><?= htmlspecialchars($error) ?></div>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Select Role</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-people-fill text-primary"></i></span>
                            <select name="role" class="form-select">
                                <option value="user">Campus User (Student / Faculty / Staff)</option>
                                <option value="admin">Security Officer (Admin)</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">EWU ID / Officer ID</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-card-text text-primary"></i></span>
                            <input type="text" name="user_id" class="form-control" placeholder="e.g., 2023-1-60-011 or SEC-01" required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-key-fill text-primary"></i></span>
                            <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-ewu w-100">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Sign In to Portal
                    </button>
                </form>
            </div>

            <div class="demo-hint px-4 py-2 text-center">
                <strong>Demo Credentials:</strong><br>
                User: <code>2023-1-60-011</code> / <code>pass123</code> &nbsp;|&nbsp; Admin: <code>SEC-01</code> / <code>admin123</code>
            </div>
        </div>
    </div>
</div>

</body>
</html>