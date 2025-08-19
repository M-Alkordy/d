<?php
session_start();

require_once realpath(__DIR__ . '/../../../../models/CategoryLog.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    $mongoDBConnection = new MongoDBConnection();
    
    // Get filter parameters
    $action = isset($_POST['action']) ? $_POST['action'] : null;
    $startDate = isset($_POST['start_date']) && !empty($_POST['start_date']) ? $_POST['start_date'] : null;
    $endDate = isset($_POST['end_date']) && !empty($_POST['end_date']) ? $_POST['end_date'] : null;
    
    // DataTables parameters
    $draw = isset($_POST['draw']) ? intval($_POST['draw']) : 1;
    $start = isset($_POST['start']) ? intval($_POST['start']) : 0;
    $length = isset($_POST['length']) ? intval($_POST['length']) : 10;
    
    // Prepare filter array
    $filters = [];
    if ($action) {
        $filters['action'] = $action;
    }
    
    // Handle date range filter
    if ($startDate || $endDate) {
        $dateFilter = [];
        if ($startDate) {
            $startDateTime = new DateTime($startDate);
            $startDateTime->setTime(0, 0, 0);
            $dateFilter['$gte'] = new MongoDB\BSON\UTCDateTime($startDateTime->getTimestamp() * 1000);
        }
        if ($endDate) {
            $endDateTime = new DateTime($endDate);
            $endDateTime->setTime(23, 59, 59);
            $dateFilter['$lte'] = new MongoDB\BSON\UTCDateTime($endDateTime->getTimestamp() * 1000);
        }
        if (!empty($dateFilter)) {
            $filters['timestamp'] = $dateFilter;
        }
    }
    
    // Get total records count
    $totalRecords = CategoryLog::countLogs($mongoDBConnection);
    
    // Get filtered records count
    $filteredRecords = empty($filters) ? $totalRecords : CategoryLog::countLogs($mongoDBConnection, $filters);
    
    // Get logs with pagination
    $logs = CategoryLog::getLogs($mongoDBConnection, $filters, [
        'skip' => $start,
        'limit' => $length,
        'sort' => ['timestamp' => -1]
    ]);
    
    // Prepare response data
    $data = [];
    foreach ($logs as $log) {
        $data[] = [
            'timestamp' => $log['timestamp'],
            'action' => $log['action'],
            'admin_name' => $log['admin_name'],
            'details' => $log['details']
        ];
    }
    
    // Send response
    echo json_encode([
        'draw' => $draw,
        'recordsTotal' => $totalRecords,
        'recordsFiltered' => $filteredRecords,
        'data' => $data
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Internal Server Error',
        'message' => $e->getMessage()
    ]);
}
?> 