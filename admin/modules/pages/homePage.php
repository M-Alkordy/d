<?php

require_once realpath(__DIR__ . '/../../../models/Page.php');

$time = time();
$pageId = $_GET['pageId'];
$pages = Page::getPageArrayByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($pageId)]);
$homePage = $pages[0];
if (isset($homePage['rows']) && is_object($homePage['rows'])) {

    $homePage['rows'] = (array) $homePage['rows'];
}
if (isset($homePage['rows']) && is_array($homePage['rows']) && empty($homePage['rows'])) {
    $defaultRow = [
        '_id' => new MongoDB\BSON\ObjectId(),
        'type' => 'main_slider',
        'main_slider' => [],
        'index' => 1,
    ];
    $homePage['rows'][] = $defaultRow;
    Page::updateData($mongoDBConnection, ['_id' => $homePage['_id']], $homePage);
    echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&pageId=' . $_GET['pageId'] . '&success=1" />';
    die;
}

if (isset($_POST['add'])) {
    try {
        $homePage = $pages[0];
        if (empty($homePage['rows'])) {
            $defaultRow = [
                '_id' => new MongoDB\BSON\ObjectId(),
                'type' => 'main_slider',
                'main_slider' => [[]],
                'index' => 1,
            ];

            $homePage['rows'][] = $defaultRow;
        }

        $newId = new MongoDB\BSON\ObjectId();
        $newPackageItem = [
            '_id' => $newId,
            'type' => $_POST['page'],
            'index' => count($homePage['rows']) + 1,
        ];

        $homePage['rows'][] = $newPackageItem;

        Page::updateData($mongoDBConnection, ['_id' => $homePage['_id']], $homePage);

        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&pageId=' . $_GET['pageId'] . '&success=1" />';
        die;
    } catch (Exception $e) {
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&error=1" />';
        die;
    }
}

if (isset($_GET['del'])) {
    $rowId = $_GET['del'];
    $homePage = $pages[0];
    $rows = (array) $homePage['rows'];
    $homePage['rows'] = array_values(array_filter($rows, function ($row) use ($rowId) {
        return (string) $row['_id'] !== $rowId;
    }));

    foreach ($homePage['rows'] as $index => &$row) {
        $row['index'] = $index + 1; // Update the index starting from 1
    }
    $updateResult = Page::updateData($mongoDBConnection, ['_id' => $homePage['_id']], $homePage);
    echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&pageId=' . $_GET['pageId'] . '&success=2" />';
    die;
}

?>

<script>
    $(document).ready(function () {
        $('#empTable').DataTable({
            autoWidth: false,
            dom: '<"datatable-header"fl><"datatable-scroll"t><"datatable-footer"ip>',
            language: {
                url: 'assets/js/main/ar.json'
            },
            processing: true,
            serverSide: true,
            serverMethod: 'post',
            ajax: {
                url: 'modules/ajax/pages/homePage.php',
                data: {
                    cmd: '<?php echo $_GET["cmd"]; ?>',
                    pageId: '<?php echo $_GET["pageId"]; ?>'
                }
            },
            columns: [
                { data: 'type' },
                { data: 'index' },
                { data: 'actions' },
                {
                    data: null,
                    render: function (data, type, row, meta) {
                        var settings = $('#empTable').DataTable().settings()[0];
                        var page = settings._iDisplayStart / settings._iDisplayLength; // Get the current page index
                        var isFirstRow = (meta.row === 0) && (page === 0); // Check if it's the first row on the current page
                        var isSecondRow = (meta.row === 1) && (page === 0); // Check if it's the second row on the current page

                        return `
                        <a href="#" class="btn btn-sm btn-primary move-up ${isFirstRow || isSecondRow ? 'disabled' : ''}" data-id="${row._id}">
                            <i class="icon-circle-up2"></i>
                        </a>
                        <a href="#" class="btn btn-sm btn-primary move-down ${isFirstRow ? 'disabled' : ''}" data-id="${row._id}">
                            <i class="icon-circle-down2"></i>
                        </a>
                    `;
                    },
                    orderable: false,
                    searchable: false,
                    className: 'dt-body-center'
                }
            ],
            columnDefs: [
                {
                    targets: [2, 3], // Disable sorting for actions and move buttons columns
                    searchable: false,
                    orderable: false,
                    className: 'dt-body-center'
                }
            ]
        });

        // Handle row move up/down
        $(document).on('click', '.move-up:not(.disabled), .move-down:not(.disabled)', function (e) {
            e.preventDefault();
            const rowId = $(this).data('id');
            const direction = $(this).hasClass('move-up') ? 'up' : 'down';

            $.ajax({
                url: 'modules/ajax/pages/moveRow.php',
                method: 'POST',
                data: {
                    pageId: '<?php echo $_GET["pageId"]; ?>',
                    rowId: rowId,
                    direction: direction
                },
                success: function (response) {
                    $('#empTable').DataTable().ajax.reload();
                }
            });
        });
    });


</script>

<div class="page-header">
    <div class="page-header-content header-elements-lg-inline">
        <div class="page-title d-flex">
            <?php if ($pages[0]['type'] == 'homePage') { ?>
                <a href="index.php?cmd=pages">
                    <i class="icon-arrow-right6 mr-2"></i>
                </a>
                <span class="font-weight-semibold">الصفحة الرئيسية</span>
            <?php } ?>


            <?php if ($pages[0]['type'] == 'category') { ?>
                <a href="index.php?cmd=pages">
                    <i class="icon-arrow-right6 mr-2"></i>
                </a>
                <span class="font-weight-semibold">صفحة صنف</span>
            <?php } ?>


            <a href="#" class="header-elements-toggle text-body d-lg-none"><i class="icon-more"></i></a>
        </div>

        <div class="header-elements d-none mb-3 mb-lg-0">
            <div class="d-flex justify-content-center">
                <a href="#" data-toggle="modal" data-target="#add_popup" class="btn btn-link btn-float text-body"><i
                        class="icon-add"></i> <span>إضافة</span></a>
            </div>
        </div>
    </div>
</div>

<div class="content pt-0">
    <div class="card" style="padding: 10px;">
        <table id='empTable' class='display dataTable table datatable-basic table-bordered table-striped table-hover'
            style="width: 100%;">
            <thead>
                <tr>
                    <th>النوع</th>
                    <th>الترتيب</th>
                    <th>Actions</th>
                    <th>ترتيب</th> <!-- New column for order buttons -->
                </tr>
            </thead>
        </table>
    </div>
</div>

<div id="add_popup" class="modal fade" data-keyboard="false" data-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">اضافة</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal ">
                <div class="modal-body">
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">النوع</label>
                        <div class="col-sm-9">
                            <select name="page" class="form-control">
                                <option value="">اختر ...</option>
                                <option value="package"> سلايدر الباكج والاعلانات</option>
                                <option value="ads">سلايدر الاعلانات</option>
                                <option value="productSlider">سلايدر المنتجات</option>
                                <option value="offerSlider">سلايدر العروض</option>
                                <option value="brandSlider">سلايدر العلامات التجارية</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-dismiss="modal">اغلاق</button>
                    <button type="submit" name="add" value="1" class="btn btn-primary">إضافة</button>
                </div>
            </form>
        </div>
    </div>
</div>