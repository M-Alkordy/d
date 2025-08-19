<?php
require_once realpath(__DIR__ . '/../../../../models/DeliveryMan.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');

$mongoDBConnection = new MongoDBConnection();

## Read value
$draw = $_POST['draw'];
$row = $_POST['start'];
$rowperpage = $_POST['length'];
$columnIndex = $_POST['order'][0]['column']; // Column index
$columnName = $_POST['columns'][$columnIndex]['data']; // Column name
$columnSortOrder = $_POST['order'][0]['dir']; // asc or desc
$searchValue = preg_quote($_POST['search']['value'], '/');

// Search 
$searchQuery = [];
if ($searchValue != "") {
    $searchQuery['$or'] = [
        ['name' => ['$regex' => $searchValue, '$options' => 'i']],
        ['phone' => ['$regex' => $searchValue, '$options' => 'i']]
    ];
}

$records = count(DeliveryMan::getDeliveryManByCondition($mongoDBConnection, []));
$filteredCount = count(DeliveryMan::getDeliveryManByCondition($mongoDBConnection, $searchQuery));

## Fetch records
$col = DeliveryMan::getDeliveryManByCondition($mongoDBConnection, $searchQuery, $row, $rowperpage, $columnName, $columnSortOrder);
$dataForDatatable = array();
$result = array();
foreach ($col as $data) {

    $result['name'] = $data['name'];
    $result['address'] = $data['address'];
    $result['phone'] = $data['phone'];
    $delete_modal = '<button type="button" class="dropdown-item" data-toggle="modal" data-target="#modal_default' . $data['_id'] . '"><i class="icon-trash "></i>حذف</button>';
    $edit = '<button type="button" class="dropdown-item" data-toggle="modal" data-target="#edit_popup" data-id="' . $data['_id']->__toString() . '"><i class="icon-pencil7"></i>تعديل</button>';

    $result['actions'] = '
    <td class="text-center">
        <div class="list-icons">
            <div class="dropdown">
                <a href="#" class="list-icons-item" data-toggle="dropdown">
                    <i class="icon-menu9"></i>
                </a>

                <div class="dropdown-menu dropdown-menu-right">
                    ' . $edit . $delete_modal . '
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
    if ($data['image'] != null) {
        $result['image'] = "
    <h3>
        <img src='../images/" . $data['image'] . "' width='100' />
    </h3>";
    } else {
        $result['image'] = "
        <h3> 
            _______
        </h3>";
    }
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