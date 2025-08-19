<?php
session_start();

require_once realpath(__DIR__ . '/../../../../models/ProductLog.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');

// Check if admin is logged in
if (!isset($_SESSION['admin_id']) || empty($_SESSION['admin_id'])) {
    echo json_encode([
        'draw' => isset($_POST['draw']) ? intval($_POST['draw']) : 1,
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
        'error' => 'Unauthorized access'
    ]);
    exit;
}

$mongoDBConnection = new MongoDBConnection();

// Get parameters from DataTables
$draw = isset($_POST['draw']) ? intval($_POST['draw']) : 1;
$start = isset($_POST['start']) ? intval($_POST['start']) : 0;
$length = isset($_POST['length']) ? intval($_POST['length']) : 10;

// Build the condition array for filtering
$condition = [];

// Add admin filter
$condition['admin_id'] = new MongoDB\BSON\ObjectId($_SESSION['admin_id']);

// Add action type filter
if (isset($_POST['action']) && !empty($_POST['action'])) {
    $condition['action'] = $_POST['action'];
}

// Add date range filter
if (!empty($_POST['start_date']) && !empty($_POST['end_date'])) {
    $startDate = new MongoDB\BSON\UTCDateTime(strtotime($_POST['start_date']) * 1000);
    $endDate = new MongoDB\BSON\UTCDateTime(strtotime($_POST['end_date'] . ' 23:59:59') * 1000);
    $condition['timestamp'] = [
        '$gte' => $startDate,
        '$lte' => $endDate
    ];
}

try {
    // Get total records count
    $totalRecords = ProductLog::countLogsByAdmin($mongoDBConnection, $_SESSION['admin_id']);

    // Get filtered records count
    $filteredRecords = ProductLog::countLogsByAdmin($mongoDBConnection, $_SESSION['admin_id'], [
        'action' => isset($_POST['action']) ? $_POST['action'] : null,
        'start_date' => isset($_POST['start_date']) ? $_POST['start_date'] : null,
        'end_date' => isset($_POST['end_date']) ? $_POST['end_date'] : null
    ]);

    // Get the logs
    $logs = ProductLog::getLogsByCondition($mongoDBConnection, $condition, $length, $start);

    // Prepare the response data
    $data = [];
    foreach ($logs as $log) {
        $data[] = [
            'timestamp' => $log['timestamp'],
            'action' => $log['action'],
            'user_name' => $log['admin_name'] ?? 'غير معروف',
            'details' => $log['details'],
            'DT_RowClass' => 'action-' . $log['action']
        ];
    }

    // Send success response
    echo json_encode([
        'draw' => $draw,
        'recordsTotal' => $totalRecords,
        'recordsFiltered' => $filteredRecords,
        'data' => $data
    ]);

} catch (Exception $e) {
    // Send error response
    echo json_encode([
        'draw' => $draw,
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
        'error' => 'Error retrieving logs: ' . $e->getMessage()
    ]);
} 