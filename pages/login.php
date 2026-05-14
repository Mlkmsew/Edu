```php
<?php
require_once '../includes/db.php';
$pdo = getDB();
session_start();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (!empty($username) && !empty($password)) {

        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['dept_id'] = $user['dept_id'];

            header("Location: dashboard.php");
            exit;

        } else {
            $error = "Invalid username or password!";
        }

    } else {
        $error = "Please fill in all fields.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>EduFlow DBU | Login</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="../assets/dbuicon.png">

    <style>

        :root{
            --dbu-primary:#0f172a;
            --dbu-secondary:#1e293b;
            --dbu-accent:#2563eb;
            --dbu-light:#f8fafc;
            --dbu-border:#e2e8f0;
            --dbu-text:#334155;
        }

        *{
            font-family: 'Inter', sans-serif;
        }

        body{
            min-height:100vh;
            background:
                linear-gradient(
                    rgba(15,23,42,0.85),
                    rgba(15,23,42,0.92)
                ),
                url('../assets/images/login.png');
            background-size:cover;
            background-position:center;
            background-repeat:no-repeat;
            display:flex;
            align-items:center;
            justify-content:center;
            padding:24px;
            overflow:hidden;
        }

        .login-wrapper{
            width:100%;
            max-width:1100px;
        }

        .login-card{
            border:none;
            border-radius:28px;
            overflow:hidden;
            backdrop-filter:blur(12px);
            background:rgba(255,255,255,0.97);
            box-shadow:0 25px 60px rgba(0,0,0,0.25);
        }

        .left-panel{
            background:linear-gradient(
                180deg,
                rgba(15,23,42,0.97),
                rgba(30,41,59,0.97)
            );
            color:white;
            position:relative;
            padding:60px;
        }

        .left-panel::before{
            content:'';
            position:absolute;
            inset:0;
            background:
                radial-gradient(circle at top right, rgba(37,99,235,0.25), transparent 40%);
        }

        .brand-content{
            position:relative;
            z-index:2;
        }

        .logo-box{
            width:90px;
            height:90px;
            border-radius:24px;
            background:rgba(255,255,255,0.08);
            border:1px solid rgba(255,255,255,0.12);
            display:flex;
            align-items:center;
            justify-content:center;
            margin-bottom:28px;
            backdrop-filter:blur(10px);
        }

        .logo-box img{
            width:60px;
            height:60px;
            object-fit:contain;
        }

        .brand-title{
            font-size:42px;
            font-weight:900;
            letter-spacing:-2px;
            margin-bottom:10px;
        }

        .brand-subtitle{
            font-size:14px;
            color:rgba(255,255,255,0.72);
            line-height:1.8;
            max-width:400px;
        }

        .feature-list{
            margin-top:45px;
        }

        .feature-item{
            display:flex;
            align-items:center;
            gap:14px;
            margin-bottom:18px;
            color:rgba(255,255,255,0.86);
            font-size:14px;
            font-weight:500;
        }

        .feature-icon{
            width:40px;
            height:40px;
            border-radius:12px;
            background:rgba(255,255,255,0.08);
            display:flex;
            align-items:center;
            justify-content:center;
            color:white;
            font-size:18px;
        }

        .right-panel{
            padding:60px;
            background:white;
        }

        .login-title{
            font-size:32px;
            font-weight:800;
            color:var(--dbu-primary);
            margin-bottom:8px;
        }

        .login-subtitle{
            color:#64748b;
            margin-bottom:35px;
            font-size:14px;
        }

        .form-label{
            font-size:12px;
            font-weight:700;
            text-transform:uppercase;
            letter-spacing:1px;
            color:var(--dbu-text);
            margin-bottom:10px;
        }

        .input-group{
            border:1px solid var(--dbu-border);
            border-radius:16px;
            overflow:hidden;
            background:#f8fafc;
            transition:all .3s ease;
        }

        .input-group:focus-within{
            border-color:var(--dbu-accent);
            box-shadow:0 0 0 4px rgba(37,99,235,0.10);
            background:white;
        }

        .input-group-text{
            border:none;
            background:transparent;
            color:#64748b;
            padding-left:18px;
        }

        .form-control{
            border:none;
            background:transparent;
            padding:16px 14px;
            font-size:14px;
            box-shadow:none !important;
        }

        .toggle-password{
            border:none;
            background:transparent;
            width:60px;
            color:#64748b;
        }

        .login-btn{
            background:linear-gradient(
                135deg,
                var(--dbu-primary),
                var(--dbu-secondary)
            );
            border:none;
            border-radius:16px;
            padding:16px;
            color:white;
            font-weight:700;
            text-transform:uppercase;
            letter-spacing:1px;
            transition:all .3s ease;
            box-shadow:0 10px 25px rgba(15,23,42,0.18);
        }

        .login-btn:hover{
            transform:translateY(-2px);
            opacity:.96;
        }

        .alert{
            border-radius:16px;
            border:none;
            font-size:14px;
        }

        .footer-text{
            color:#94a3b8;
            font-size:12px;
            text-align:center;
            margin-top:28px;
        }

        @media(max-width:991px){

            .left-panel{
                display:none;
            }

            .right-panel{
                padding:40px 28px;
            }

            .login-title{
                font-size:28px;
            }
        }

    </style>
</head>

<body>

<div class="login-wrapper">

    <div class="card login-card">

        <div class="row g-0">

            <!-- Left Branding Panel -->
            <div class="col-lg-6 left-panel">

                <div class="brand-content">

                    <div class="logo-box">
                        <img src="../assets/dbuicon.png" alt="DBU Logo">
                    </div>

                    <h1 class="brand-title">
                        EduFlow DBU
                    </h1>

                    <p class="brand-subtitle">
                        Academic scheduling and management platform for
                        Debre Berhan University Computing College.
                        Manage timetables, exams, departments, lecturers,
                        and student workflows efficiently.
                    </p>

                    <div class="feature-list">

                        <div class="feature-item">
                            <div class="feature-icon">
                                <i class="bi bi-calendar-week"></i>
                            </div>
                            Smart Class Scheduling
                        </div>

                        <div class="feature-item">
                            <div class="feature-icon">
                                <i class="bi bi-journal-check"></i>
                            </div>
                            Mid & Final Exam Management
                        </div>

                        <div class="feature-item">
                            <div class="feature-icon">
                                <i class="bi bi-diagram-3"></i>
                            </div>
                            Department Workflow System
                        </div>

                        <div class="feature-item">
                            <div class="feature-icon">
                                <i class="bi bi-people"></i>
                            </div>
                            Lecturer & Student Coordination
                        </div>

                    </div>

                </div>

            </div>

            <!-- Right Login Form -->
            <div class="col-lg-6 right-panel">

                <div class="mb-4">

                    <h2 class="login-title">
                        Welcome Back
                    </h2>

                    <p class="login-subtitle">
                        Sign in to continue to EduFlow DBU dashboard
                    </p>

                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger d-flex align-items-center mb-4">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form action="login.php" method="POST">

                    <div class="mb-4">

                        <label class="form-label">
                            Username
                        </label>

                        <div class="input-group">

                            <span class="input-group-text">
                                <i class="bi bi-person"></i>
                            </span>

                            <input
                                type="text"
                                name="username"
                                class="form-control"
                                placeholder="Enter your username"
                                required
                            >

                        </div>

                    </div>

                    <div class="mb-4">

                        <label class="form-label">
                            Password
                        </label>

                        <div class="input-group">

                            <span class="input-group-text">
                                <i class="bi bi-lock"></i>
                            </span>

                            <input
                                type="password"
                                name="password"
                                id="password"
                                class="form-control"
                                placeholder="Enter your password"
                                required
                            >

                            <button
                                type="button"
                                class="toggle-password"
                                id="togglePassword"
                            >
                                <i class="bi bi-eye" id="eyeIcon"></i>
                            </button>

                        </div>

                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-4">

                        <div class="form-check">

                            <input
                                class="form-check-input"
                                type="checkbox"
                                id="remember"
                            >

                            <label class="form-check-label text-secondary small" for="remember">
                                Remember me
                            </label>

                        </div>

                    </div>

                    <button type="submit" class="btn login-btn w-100">
                        <i class="bi bi-box-arrow-in-right me-2"></i>
                        Sign In
                    </button>

                </form>

                <div class="footer-text">
                    © 2026 EduFlow DBU • Debre Berhan University
                </div>

            </div>

        </div>

    </div>

</div>

<script>

    const passwordInput = document.getElementById('password');
    const togglePassword = document.getElementById('togglePassword');
    const eyeIcon = document.getElementById('eyeIcon');

    togglePassword.addEventListener('click', function () {

        if(passwordInput.type === 'password'){

            passwordInput.type = 'text';
            eyeIcon.classList.remove('bi-eye');
            eyeIcon.classList.add('bi-eye-slash');

        }else{

            passwordInput.type = 'password';
            eyeIcon.classList.remove('bi-eye-slash');
            eyeIcon.classList.add('bi-eye');

        }

    });

</script>

</body>
</html>
```
