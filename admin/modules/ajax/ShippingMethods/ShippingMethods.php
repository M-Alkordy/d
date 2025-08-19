<?php

require_once realpath(__DIR__ . '/../../../../models/ShippingMethod.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
$mongoDBConnection = new MongoDBConnection();

## Read value
$draw = $_POST['draw'];
$row = $_POST['start'];
$rowperpage = $_POST['length'];
$columnIndex = $_POST['order'][0]['column']; // Column index
$columnName = $_POST['columns'][$columnIndex]['data']; // Column name
$columnSortOrder = $_POST['order'][0]['dir']; // asc or desc
$searchValue = $_POST['search']['value']; // Search value

// Search 
$searchQuery = [];
if ($searchValue != "") {
    $searchQuery = [
        '$or' => [
            ['name.AR' => ['$regex' => $searchValue, '$options' => 'i']],
            ['name.EN' => ['$regex' => $searchValue, '$options' => 'i']]
        ]
    ];
}

$records = count(ShippingMethod::getShippingMethodByCondition($mongoDBConnection, []));
$filteredCount = count(ShippingMethod::getShippingMethodByCondition($mongoDBConnection, $searchQuery));
## Fetch records
$col = ShippingMethod::getShippingMethodByCondition($mongoDBConnection, $searchQuery, $row, $rowperpage, 'created_at', 'desc');

$dataForDatatable = array();
$result = array();

foreach ($col as $data) {
    $edit = '<button type="button" class="dropdown-item" data-toggle="modal" data-target="#edit_popup" data-id="' . $data['_id']->__toString() . '"><i class="icon-pencil7"></i>تعديل</button>';
    $result['actions'] = '
    <td class="text-center">
        <div class="list-icons">
            <div class="dropdown">
                <a href="#" class="list-icons-item" data-toggle="dropdown">
                    <i class="icon-menu9"></i>
                </a>

                <div class="dropdown-menu dropdown-menu-right">
                    ' . $edit . '
                </div>

                <div id="modal_default' . $data['_id'] . '" class="modal fade" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">تأكيد عملية الحذف</h5>
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                            </div>

                            <div class="modal-body">
                                <h6 class="font-weight-semibold">هل انت متأكد من عملية الحذف</h6>
                            </div>

                            <div class="modal-footer">
                                <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                                <a href="index.php?cmd=' . $_POST["cmd"] . '&del=' . $data['_id'] . '" class="btn btn-primary">حذف</a>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </td>';
    $result['name'] = $data['name'];
    $result['type'] = isset($data['type']) ?
        ($data['type'] === 'fixed' ? 'سعر ثابت' : 'حسب الكيلو') :
        'غير محدد';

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