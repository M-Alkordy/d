<?php
require_once realpath(__DIR__ . '/../../../../models/Coupon.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
$mongoDBConnection = new MongoDBConnection();

$response = array('status' => 'error', 'message' => 'Unknown error');

$title_coupon = isset($_POST['title_coupon']) ? trim($_POST['title_coupon']) : '';
$code_coupon = isset($_POST['code_coupon']) ? trim($_POST['code_coupon']) : '';

if (empty($title_coupon) || empty($code_coupon)) {
    $response['message'] = 'Missing required fields.';
    echo json_encode($response);
    exit;
}

try {
    $existingCoupon = Coupon::getCouponByCode($mongoDBConnection, $code_coupon);

    if ($existingCoupon) {
        $response['message'] = 'عذراً، الكوبون برمز "' . htmlspecialchars($code_coupon) . '" موجود بالفعل. يرجى استخدام رمز مختلف.';
    } else {
        $response['status'] = 'success';
        $response['message'] = 'الكوبون برمز "' . htmlspecialchars($code_coupon) . '" متاح للاستخدام.';
    }
} catch (Exception $e) {
    $response['message'] = 'An error occurred while checking the coupon code: ' . $e->getMessage();
}

echo json_encode($response);