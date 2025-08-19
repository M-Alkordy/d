<?php
require '../vendor/autoload.php';
require '../models/Admin.php';
require '../includes/MongoDBConnection.php';

use Firebase\JWT\JWT;

$mongoDBConnection = new MongoDBConnection();
$alertMessage = '';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'], $_POST['password'])) {
	$email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
	$password = trim($_POST['password']);

	if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
		
		$admin = Admin::getAdminByCondition($mongoDBConnection, ['email' => $email]);
		
		if ($admin && $admin->status == 1) {
			if (password_verify($password, $admin->password)) {
				$payload = [
					"id" => (string) $admin->_id,
					"email" => $admin->email,
					"name" => $admin->name,
					"name_store" => $admin->name_store,
					"is_basic" => $admin->is_basic,
					"exp" => time() + 36000
				];
				$jwt = JWT::encode($payload, $secret_key, 'HS256');

				$_SESSION['token'] = $jwt;
				$_SESSION['admin_id'] = (string) $admin->_id;
				$_SESSION['admin_name'] = $admin->name;
				session_regenerate_id(true);

				header("Location: index.php");
				exit;
			} else {
				$alertMessage = "كلمة المرور غير صحيحة.";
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
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
	<title>login</title>

	<!-- Global stylesheets -->
	<link href="https://fonts.googleapis.com/css?family=Roboto:400,300,100,500,700,900" rel="stylesheet"
		type="text/css">
	<link href="assets/css/icons/icomoon/styles.min.css" rel="stylesheet" type="text/css">
	<link href="assets/css/all.min.css" rel="stylesheet" type="text/css">
	<!-- /global stylesheets -->

	<!-- /core JS files -->
</head>

<body>
	<!DOCTYPE html>
	<html lang="ar">

	<head>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<title>تسجيل الدخول - TikMool</title>
		<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
		<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700&display=swap" rel="stylesheet">
		<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.0/font/bootstrap-icons.min.css"
			rel="stylesheet">
		<style>
			body {
				background-color: #f0f2f5;
				font-family: 'Tajawal', sans-serif;
			}

			.login-card {
				width: 100%;
				max-width: 500px;
				padding: 20px;
				border: none;
				border-radius: 20px;
				box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
				background-color: #fff;
			}

			.logo {
				width: 120px;
				margin-bottom: 20px;
			}

			.input-group-text {
				background-color: #007bff;
				color: #fff;
				border: none;
				border-radius: 0.5rem 0 0 0.5rem;
				font-size: 1.0rem;
			}

			.form-control {
				border-radius: 0 0.5rem 0.5rem 0;
				font-size: 1.1rem;
			}

			.btn-primary {
				border-radius: 25px;
				font-size: 1.1rem;
				padding: 10px;
				background-color: #007bff;
				border: none;
				transition: background-color 0.3s;
			}

			.btn-primary:hover {
				background-color: #0056b3;
			}

			.btn-secondary {
				border-radius: 25px;
				font-size: 1.1rem;
				padding: 10px;
				background-color: #6c757d;
				border: none;
				transition: background-color 0.3s;
			}

			.btn-secondary:hover {
				background-color: #5a6268;
			}

			.card-body {
				padding: 2.5rem;
			}

			.alert {
				font-size: 1rem;
			}
		</style>
	</head>

	<body>

		<div class="d-flex justify-content-center align-items-center vh-100">
			<form method="post" name="login_form" enctype="multipart/form-data" action="login.php">
				<div class="card login-card">
					<div class="card-body text-center">
						<img src="assets/images/logo.png" alt="لوغو الموقع" class="logo">

						<div class="mb-4">
							<h4 class="mb-0">تسجيل الدخول</h4>
						</div>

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
							<div class="alert alert-danger text-center" role="alert">
								<?php echo $alertMessage; ?>
							</div>
						<?php endif; ?>

						<div class="d-grid mb-3">
							<button type="submit" class="btn btn-primary">تسجيل الدخول</button>
						</div>

						<div class="d-grid">
							<a href="marketer_login.php" class="btn btn-secondary">تسجيل الدخول كمسوق</a>
						</div>


						<div class="text-center mt-4">
							<span class="form-text text-muted">
								<script>document.write(new Date().getFullYear())</script> &copy; TikMool DashBoard
							</span>
						</div>
					</div>
				</div>
			</form>
		</div>

		<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
	</body>

	</html>

</body>

</html>