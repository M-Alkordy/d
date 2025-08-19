<?php
include '../includes/conf.php';
## Read value
$draw = $_POST['draw'];
$row = $_POST['start'];
$rowperpage = $_POST['length']; // Rows display per page
$columnIndex = $_POST['order'][0]['column']; // Column index
$columnName = $_POST['columns'][$columnIndex]['data']; // Column name
$columnSortOrder = $_POST['order'][0]['dir']; // asc or desc
$searchValue = ($_POST['search']['value']); // Search value

## Search 
$searchQuery = "";
if($searchValue != ""){
    $searchQuery =" and (emp_name like '%".$searchValue."%' or email like '%".$searchValue."%' or city like'%".$searchValue."%' ) ";
}

## Total number of records without filtering
// $sel = mysqli_query($con,"select count(*) as allcount from employee");
// $records = mysqli_fetch_assoc($sel);
//$totalRecords = $records["allcount"];

## Total number of records with filtering
// $sel = mysqli_query($con,"select count(*) as allcount from employee WHERE 1 ".$searchQuery);
// $records = mysqli_fetch_assoc($sel);
$records=$db->select("SELECT count(*) as allcount from employee");
$recordsdisplay=$db->select("SELECT count(*) as allcount from employee WHERE 1 ".$searchQuery);
//$totalRecordwithFilter = $records["allcount"];

## Fetch records
$data = array();
$data= $db->select("SELECT * FROM `employee` WHERE 1 ".$searchQuery." order by ".$columnName." ".$columnSortOrder." limit ".$row.",".$rowperpage);
for ($i=0; $i <count($data) ; $i++) 
{ 
    $data[$i]['emp_name']="<a href='url'>".$data[$i]['emp_name']."</a>";
    $data[$i]['actions']='
    <td class="text-center">
        <div class="list-icons">
            <div class="dropdown">
                <a href="datatable_basic.html#" class="list-icons-item" data-toggle="dropdown">
                    <i class="icon-menu9"></i>
                </a>

                <div class="dropdown-menu dropdown-menu-right">
                    <a href="datatable_basic.html#" class="dropdown-item"><i class="icon-file-pdf"></i> Export to .pdf</a>
                    <a href="datatable_basic.html#" class="dropdown-item"><i class="icon-file-excel"></i> Export to .csv</a>
                    <a href="datatable_basic.html#" class="dropdown-item"><i class="icon-file-word"></i> Export to .doc</a>
                </div>
            </div>
        </div>
    </td>';
}
## Response
$response = array(
    "draw" => intval($draw),
    "iTotalRecords" => $records[0]['allcount'],
    "iTotalDisplayRecords" => $recordsdisplay[0]['allcount'],
    "aaData" => $data,
    "test"=>$_POST['test']
);

echo json_encode($response);
?>