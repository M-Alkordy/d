<?php

require_once realpath(__DIR__ . '/../../../models/Admin.php');
require_once realpath(__DIR__ . '/../../../models/Country.php');
require_once realpath(__DIR__ . '/../../../includes/MongoDBConnection.php');
$mongoDBConnection = new MongoDBConnection();

## Read value
$draw = $_POST['draw'];
$row = $_POST['start'];
$rowperpage = $_POST['length'];
$columnIndex = $_POST['order'][0]['column'];
$columnName = $_POST['columns'][$columnIndex]['data'];
$columnSortOrder = $_POST['order'][0]['dir'];
$searchValue = preg_quote($_POST['search']['value'], '/');

$sortColumn = 'created_at';

$searchQuery = [];
if ($searchValue != "") {
    $searchQuery = [
        '$or' => [
            ['email' => ['$regex' => $searchValue, '$options' => 'i']],
            ['name' => ['$regex' => $searchValue, '$options' => 'i']],
            ['phone' => ['$regex' => $searchValue, '$options' => 'i']]
        ]
    ];
}

$sortColumn = isset($columnMapping[$columnName]) ? $columnMapping[$columnName] : '_id';

$level = ['is_basic' => 1];
$filterQuery = array_merge($level, $searchQuery);

$records = count(Admin::getAdminArrayByCondition($mongoDBConnection, $level));
$filteredCount = count(Admin::getAdminArrayByCondition($mongoDBConnection, $filterQuery));

## Fetch records
$col = Admin::getAdminArrayByCondition($mongoDBConnection, $filterQuery, $row, $rowperpage, $sortColumn, $columnSortOrder);
$dataForDatatable = array();
$result = array();
foreach ($col as $data) {
    $delete_modal = '<button type="button" class="dropdown-item" data-toggle="modal" data-target="#modal_default' . $data['_id']->__toString() . '"><i class="icon-trash "></i>حذف</button>';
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

                <div id="modal_default' . $data['_id']->__toString() . '" class="modal fade" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">تأكيد الحذف</h5>
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                            </div>

                            <div class="modal-body">
                                <h6 class="font-weight-semibold">هل انت متأكد من عملية الحذف</h6>
                            </div>

                            <div class="modal-footer">
                                <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                                <a href="index.php?cmd=' . $_POST["cmd"] . '&del=' . $data['_id']->__toString() . '" class="btn btn-primary">حذف</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </td>';

    $result['email'] = $data['email'];
    $result['name'] = $data['name'];
    $result['phone'] = $data['phone'];

    if (isset($data['Country_sale_id'])){
        $country = Country::getCountryByCondition($mongoDBConnection, ['_id' => $data['Country_sale_id']]);
        $result['country'] = $country[0]['name']['AR'];
    }
    else {
        $result['country'] = '----';
    }

    $result['gender'] = $data['gender'] == 1 ? 'ذكر' : 'أثنى';

    $result['status'] = "
    <div class='custom-control custom-switch'>
        <input type='checkbox' class='custom-control-input employee-status' id='statusSwitch" . $data['_id']->__toString() . "' data-id='" . $data['_id']->__toString() . "' " . ($data['status'] == 1 ? 'checked' : '') . ">
        <label class='custom-control-label' for='statusSwitch" . $data['_id']->__toString() . "'></label>
    </div>";
    $result['image'] = "<img src='../images/" . $data['image'] . "' width='100' class='img-thumbnail' />";
    $result['created_at'] = $data['created_at'];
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