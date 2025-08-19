<?php
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
require_once realpath(__DIR__ . '/../../../../models/Product.php');
require_once realpath(__DIR__ . '/../../../enum/ProductStatusEnum.php');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$mongoDBConnection = new MongoDBConnection();

try {
    $seller = $_POST['seller'] ?? '';
    $is_basic = $_POST['is_basic'] ?? 0;
    $admin_id = $_POST['admin_id'] ?? '';

    // Base filter query
    $baseFilter = ['status' => ['$nin' => [ProductStatusEnum::ACTIVE->value, ProductStatusEnum::INACTIVE->value]]];

    // For basic admin (is_basic = 0), show only their own products
    if ($is_basic == 0 && !empty($admin_id)) {
        // Check if owner is direct ObjectId or nested object
        $baseFilter['$or'] = [
            ['owner._id' => new MongoDB\BSON\ObjectId($admin_id)],
            ['owner' => new MongoDB\BSON\ObjectId($admin_id)]
        ];
    } else if ($is_basic != 0 && !empty($seller)) {
        // Add seller filter only for non-basic admins
        $baseFilter['owner._id'] = new MongoDB\BSON\ObjectId($seller);
    }

    // Get counts for each status
    $counts = [];

    // All products count
    $counts['all'] = count(Product::getProductByCondition($mongoDBConnection, $baseFilter));

    // Pending products count (status = 2)
    $pendingFilter = array_merge($baseFilter, ['status' => 2]);
    $counts['pending'] = count(Product::getProductByCondition($mongoDBConnection, $pendingFilter));

    // Approved products count (status = 1)
    $approvedFilter = array_merge($baseFilter, ['status' => 1]);
    $counts['approved'] = count(Product::getProductByCondition($mongoDBConnection, $approvedFilter));

    // Rejected products count (status = 3)
    $rejectedFilter = array_merge($baseFilter, ['status' => 3]);
    $counts['rejected'] = count(Product::getProductByCondition($mongoDBConnection, $rejectedFilter));

    echo json_encode([
        'success' => true,
        'counts' => $counts
    ]);

} catch (Exception $e) {
    error_log('Error in get_status_counts.php: ' . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'حدث خطأ في جلب الإحصائيات',
        'counts' => [
            'all' => 0,
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0
        ]
    ]);
}
?> 