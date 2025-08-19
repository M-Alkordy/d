<?php
require '../vendor/autoload.php';
require '../models/User.php';
require '../includes/MongoDBConnection.php';

use Firebase\JWT\JWT;

$mongoDBConnection = new MongoDBConnection();

// Define variables for alert message
$alertMessage = '';

// Check if the email and password are set and not empty
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'], $_POST['password'])) {
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $password = trim($_POST['password']);

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $user = User::getUserByCondition($mongoDBConnection, ['email' => $email]);
        if ($user) {
            $user = $user[0];
            if ($user && $user->status == 1) {
                if (password_verify($password, $user->password)) {
                    
                    if (isset($user->isInfluencer) && $user->isInfluencer == 1) {

                        $payload = [
                            "id" => (string) $user->_id,
                            "email" => $user->email,
                            "name" => $user->name,
                            "exp" => time() + 3600
                        ];
                        $jwt = JWT::encode($payload, $secret_key, 'HS256');

                        $_SESSION['token'] = $jwt;
                        $_SESSION['user_id'] = (string) $user->_id;
                        session_regenerate_id(true);
                        header("Location: indexMarketer.php");
                        exit;

                    } else {
                        $alertMessage = "انت لست مسوق";
                        // die;
                    }
                } else {
                    $alertMessage = "كلمة المرور غير صحيحة.";
                    // die;
                }
            }
        } else {
            $alertMessage = "الحساب غير موجود أو محظور.";
        }
    } else {
        $alertMessage = "البريد الإلكتروني غير صالح.";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول كمسوق - TikMool</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.0/font/bootstrap-icons.min.css"
        rel="stylesheet">
    <style>
        body {
            background: linear-gradient(to right, #202124, #7A30EB);
            font-family: 'Tajawal', sans-serif;
            color: #F5F5F5;
        }

        .login-card {
            width: 100%;
            max-width: 400px;
            padding: 40px;
            border: none;
            border-radius: 25px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            background-color: #303134;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .login-card:hover {
            transform: scale(1.05);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.3);
        }

        .logo {
            width: 160px;
            margin-bottom: 30px;
        }

        h4 {
            font-weight: 700;
            font-size: 2rem;
            color: #FFFFFF;
            margin-bottom: 20px;
        }

        .input-group-text {
            background-color: #7A30EB;
            color: #FFFFFF;
            border: none;
            border-radius: 0.5rem 0 0 0.5rem;
            font-size: 1.2rem;
        }

        .form-control {
            border-radius: 0 0.5rem 0.5rem 0;
            font-size: 1.1rem;
            border: 1px solid #414447;
            background-color: #303134;
            color: #B3B3B3;
        }

        .form-control:focus {
            border-color: #7A30EB;
            box-shadow: 0 0 5px rgba(122, 48, 235, 0.5);
        }

        .btn-primary {
            border-radius: 25px;
            font-size: 1.1rem;
            padding: 12px;
            background-color: #211969;
            color: #FFFFFF;
            border: none;
            transition: background-color 0.3s, transform 0.2s;
        }

        .btn-primary:hover {
            background-color: #3B2BB3;
            transform: scale(1.05);
        }

        .alert {
            font-size: 1rem;
            color: #FFFFFF;
            background-color: #7A30EB;
            border: none;
        }

        .footer-text {
            color: #B3B3B3;
            font-size: 0.9rem;
        }

        /* تأثير الحقل عند التفاعل */
        .form-control:focus {
            border-color: #7A30EB;
            box-shadow: 0 0 5px rgba(122, 48, 235, 0.5);
        }
    </style>
</head>

<body>

    <div class="d-flex justify-content-center align-items-center vh-100">
        <form method="post" name="login_form" enctype="multipart/form-data" action="marketer_login.php">
            <div class="card login-card">
                <div class="card-body text-center">
                    <img src="assets/images/logo.png" alt="لوغو الموقع" class="logo">
                    <h4>تسجيل الدخول كمسوق</h4>

                    <div class="mb-4">
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope-fill"></i></span>
                            <input name="email" type="email" class="form-control" placeholder="البريد الإلكتروني"
                                required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                            <input name="password" type="password" class="form-control" placeholder="كلمة المرور"
                                required>
                        </div>
                    </div>

                    <?php if (!empty($alertMessage)): ?>
                        <div class="alert text-center" role="alert">
                            <?php echo $alertMessage; ?>
                        </div>
                    <?php endif; ?>

                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-primary">تسجيل الدخول</button>
                    </div>

                    <div class="text-center mt-4">
                        <span class="footer-text">
                            <script>document.write(new Date().getFullYear())</script> &copy; TikMool
                        </span>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>