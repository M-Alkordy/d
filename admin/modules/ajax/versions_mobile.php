<?php

require_once realpath(__DIR__ . '/../../../models/VersionMobile.php');
require_once realpath(__DIR__ . '/../../../includes/MongoDBConnection.php');
require_once realpath(__DIR__ . '/../../enum/VersionStatus.php');

$mongoDBConnection = new MongoDBConnection();

## Read value
$draw = $_POST['draw'];
$row = $_POST['start'];
$rowperpage = $_POST['length'];
$columnIndex = $_POST['order'][0]['column']; // Column index
$columnName = $_POST['columns'][$columnIndex]['data']; // Column name
$columnSortOrder = $_POST['order'][0]['dir']; // asc or desc
$searchValue = ($_POST['search']['value']); // Search value


// Search 
$searchQuery = [];
if ($searchValue != "") {
    $searchQuery = [
        '$or' => [
            ['type' => ['$regex' => $searchValue, '$options' => 'i']],
            ['numVersions' => ['$regex' => $searchValue, '$options' => 'i']]
        ]
    ];
}

$records = count(VersionMobile::getVersionMobileByCondition($mongoDBConnection, []));
$filteredCount = count(VersionMobile::getVersionMobileByCondition($mongoDBConnection, $searchQuery));

## Fetch records
$col = VersionMobile::getVersionMobileByCondition($mongoDBConnection, $searchQuery, $row, $rowperpage, $columnName, $columnSortOrder);
$dataForDatatable = array();
$result = array();
foreach ($col as $data) {
    // Delete button
    $delete_modal = '<button type="button" class="dropdown-item" data-toggle="modal" data-target="#modal_default' . $data['_id']->__toString() . '"><i class="icon-trash"></i>حذف</button>';
    
    // Status button
    $status_button = '<button type="button" class="dropdown-item" onclick="openStatusModal(\'' . $data['_id']->__toString() . '\', ' . ($data['is_new'] ? 'true' : 'false') . ', ' . $data['status'] . ')"><i class="icon-pencil7"></i>تغيير الحالة</button>';
    
    // Edit URL button
    $edit_url_button = '<button type="button" class="dropdown-item" onclick="openEditUrlModal(\'' . $data['_id']->__toString() . '\', \'' . ($data['download_url'] ?? '') . '\')"><i class="icon-link"></i>تعديل رابط التحميل</button>';
    
    $result['actions'] = '
    <td class="text-center">
        <div class="list-icons">
            <div class="dropdown">
                <a href="#" class="list-icons-item" data-toggle="dropdown">
                    <i class="icon-menu9"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-right">
                    ' . $edit_url_button . '
                    ' . $status_button . '
                    ' . $delete_modal . '
                </div>
            </div>
        </div>
    </td>';

    // Delete confirmation modal
    $result['actions'] .= '
    <div id="modal_default' . $data['_id']->__toString() . '" class="modal fade" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">تأكيد الحذف</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <h6 class="font-weight-semibold">هل أنت متأكد من عملية الحذف؟</h6>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                    <a href="index.php?cmd=' . $_POST["cmd"] . '&del=' . $data['_id']->__toString() . '" class="btn btn-primary">حذف</a>
                </div>
            </div>
        </div>
    </div>';

    $result['type'] = $data['type'];
    $result['numVersions'] = $data['numVersions'];
    $result['is_new'] = $data['is_new'];
    $result['download_url'] = $data['download_url'] ?? '';
    $result['created_at'] = $data['created_at'];

    // Display status based on is_new and status value
    if ($data['is_new']) {
        switch($data['status']) {
            case 0:
                $statusDisplay = '<span class="badge badge-info">إصدار جديد - لا يتطلب تحديث</span>';
                break;
            case 1:
                $statusDisplay = '<span class="badge badge-warning">إصدار جديد - يتطلب تحديث</span>';
                break;
            case 2:
                $statusDisplay = '<span class="badge badge-danger">إصدار جديد - معطل</span>';
                break;
            default:
                $statusDisplay = '<span class="badge badge-secondary">حالة غير معروفة</span>';
        }
    } else {
        switch($data['status']) {
            case 0:
                $statusDisplay = '<span class="badge badge-success">التطبيق يعمل</span>';
                break;
            case 1:
                $statusDisplay = '<span class="badge badge-danger">التطبيق معطل</span>';
                break;
            default:
                $statusDisplay = '<span class="badge badge-secondary">حالة غير معروفة</span>';
        }
    }

    $result['status'] = $statusDisplay;

    $dataForDatatable[] = $result;

}
## Response
$response = array(
    "draw" => intval($draw),
    "iTotalRecords" => $records,
    "iTotalDisplayRecords" => $filteredCount,
    "aaData" => $dataForDatatable
);

echo json_encode($response);
?>