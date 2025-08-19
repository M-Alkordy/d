<?php

require_once realpath(__DIR__ . '/../../../models/Page.php');
require_once realpath(__DIR__ . '/../../../models/Country.php');
require_once realpath(__DIR__ . '/../../../models/Category.php');



if (isset($_POST['add'])) {

    try {
        $inserted_arr = [
            'rows' => [],
            'type' => $_POST['page'],
            'typeId' => '',
            'Country_sale_id' => new MongoDB\BSON\ObjectId($_POST['Country_sale_id']),
            'created_at' => date('Y-m-d H:i:s')
        ];
        if (is_array($_POST['category_id']) && count(array_filter($_POST['category_id']))) {
            $filteredCategoryIds = array_filter($_POST['category_id']);
            $lastCategoryId = end($filteredCategoryIds);
            $inserted_arr['typeId'] = $lastCategoryId;
        }
        Page::insertPage($mongoDBConnection, $inserted_arr);
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"]. '&success=1" />';

    } catch (Exception $e) {
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"]. '&error=1" />';
    }
}

$countries = Country::getCountryArrayByCondition($mongoDBConnection, []);
$categories = Category::getCategoryByCondition($mongoDBConnection, ['parent_id' => null]);
$countryName = isset($_GET['countryName']) ? htmlspecialchars(urldecode($_GET['countryName']), ENT_QUOTES, 'UTF-8') : '';


if (isset($_GET['del'])) {
    try {
        $id = $_GET['del'];
        $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
        Page::deletePage($mongoDBConnection, $condition);
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"]. '&success=2" />';
    } catch (Exception $e) {
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"]. '&error=2" />';
    }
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
            'processing': true,
            'serverSide': true,
            'serverMethod': 'post',
            'ajax': {
                'url': 'modules/ajax/pages/pages.php',
                'data': {
                    'cmd': '<?php echo $_GET['cmd']; ?>',
                    'country_sale': '<?php echo isset($_GET["country_sale"]) ? $_GET["country_sale"] : ''; ?>',
                    'pageType': '<?php echo isset($_GET["pageType"]) ? $_GET["pageType"] : ''; ?>',
                    'location': '<?php echo isset($_GET["location"]) ? $_GET["location"] : ''; ?>',
                }
            },
            'columns': [
                { data: 'image_country' },
                { data: 'country' },
                { data: 'name' },
                { data: 'category_name' },
                { data: 'actions' }
            ],
            'columnDefs': [
                {
                    'targets': [2], // index of the actions column
                    'searchable': false,
                    'orderable': false,
                    'className': 'dt-body-center'
                },
                {
                    'targets': [0], // index of the actions column
                    'searchable': false,
                    'orderable': false,
                    'className': 'dt-body-center'
                }
            ]
        });
    });
</script>


<div class="page-header page-header-light">
    <div class="page-header-content header-elements-lg-inline">
        <div class="page-title d-flex">
            <h4>
                <i class="icon-file-text2 mr-2"></i>
                <span class="font-weight-semibold">إدارة الصفحات</span>
                <?php if ($countryName): ?>
                    <span class="d-block text-muted font-size-sm">البلد المحدد: <?php echo $countryName; ?></span>
                <?php endif; ?>
            </h4>
        </div>

        <div class="header-elements d-none mb-3 mb-lg-0">
            <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#add_popup">
                <i class="icon-plus2 mr-2"></i>
                إضافة صفحة جديدة
            </button>
        </div>
    </div>

    <div class="breadcrumb-line breadcrumb-line-light header-elements-lg-inline">
        <div class="d-flex">
            <div class="breadcrumb">
                <a href="index.php" class="breadcrumb-item">
                    <i class="icon-home2 mr-2"></i> الرئيسية
                </a>
                <span class="breadcrumb-item active">إدارة الصفحات</span>
            </div>
        </div>
    </div>
</div>

<div class="content">
    <div class="card">
        <div class="card-header">
            <h5 class="card-title">خيارات الفلترة</h5>
        </div>
        <div class="card-body">
            <form id="filterForm" class="form-horizontal">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>البلد:</label>
                            <select name="country_sale" id="country_select" class="form-control select2">
                                <option value="">كل البلدان</option>
                                <?php foreach ($countries as $country): ?>
                                    <option value="<?php echo $country['_id']; ?>" 
                                            <?php echo (isset($_GET['country_sale']) && $_GET['country_sale'] == $country['_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($country['name']['AR']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>نوع الصفحة:</label>
                            <select name="pageType" id="pageSelectFilter" class="form-control select2">
                                <option value="">كل الأنواع</option>
                                <option value="homePage" <?php echo (isset($_GET['pageType']) && $_GET['pageType'] == 'homePage') ? 'selected' : ''; ?>>
                                    صفحة رئيسية
                                </option>
                                <option value="category" <?php echo (isset($_GET['pageType']) && $_GET['pageType'] == 'category') ? 'selected' : ''; ?>>
                                    صنف
                                </option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="d-block">&nbsp;</label>
                            <button type="button" id="filter_button" class="btn btn-primary btn-block">
                                <i class="icon-filter3 mr-2"></i>
                                تطبيق الفلتر
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <table id="pagesTable" class="table datatable-basic table-bordered table-striped table-hover">
                <thead>
                    <tr>
                        <th width="60">صورة البلد</th>
                        <th>اسم البلد</th>
                        <th>اسم الصفحة</th>
                        <th>اسم الصنف</th>
                        <th width="100">الإجراءات</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<div id="add_popup" class="modal fade" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" class="form-horizontal">
                <div class="modal-header bg-primary">
                    <h5 class="modal-title">إضافة صفحة جديدة</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>

                <div class="modal-body">
                    <div class="form-group row">
                        <label class="col-form-label col-lg-3">البلد</label>
                        <div class="col-lg-9">
                            <select name="Country_sale_id" class="form-control select2" required>
                                <option value="">اختر البلد...</option>
                                <?php foreach ($countries as $country): ?>
                                    <option value="<?php echo $country['_id']; ?>">
                                        <?php echo htmlspecialchars($country['name']['AR']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-lg-3">نوع الصفحة</label>
                        <div class="col-lg-9">
                            <select name="page" id="pageSelect" class="form-control select2" required>
                                <option value="">اختر النوع...</option>
                                <option value="homePage">صفحة رئيسية</option>
                                <option value="category">صنف</option>
                            </select>
                        </div>
                    </div>

                    <div id="categoryContainer" style="display: none;">
                        <div id="categories_1">
                            <div class="form-group row">
                                <label class="col-form-label col-lg-3">الصنف</label>
                                <div class="col-lg-9">
                                    <select name="category_id[]" class="form-control select2" onchange="AppendCategory(this.value, 1)">
                                        <option value="">اختر الصنف...</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['_id']; ?>">
                                                <?php echo htmlspecialchars($category['name']['AR']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-dismiss="modal">إلغاء</button>
                    <button type="submit" name="add" class="btn btn-primary">إضافة</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('.select2').select2({
        width: '100%'
    });

    const table = $('#pagesTable').DataTable({
        autoWidth: false,
        dom: '<"datatable-header"fl><"datatable-scroll"t><"datatable-footer"ip>',
        language: {
            url: 'assets/js/main/ar.json'
        },
        processing: true,
        serverSide: true,
        ajax: {
            url: 'modules/ajax/pages/pages.php',
            type: 'POST',
            data: function(d) {
                d.cmd = '<?php echo $_GET['cmd']; ?>';
                d.country_sale = '<?php echo isset($_GET["country_sale"]) ? $_GET["country_sale"] : ''; ?>';
                d.pageType = '<?php echo isset($_GET["pageType"]) ? $_GET["pageType"] : ''; ?>';
            }
        },
        columns: [
            { 
                data: 'image_country',
                orderable: false,
                searchable: false
            },
            { data: 'country' },
            { data: 'name' },
            { data: 'category_name' },
            { 
                data: 'actions',
                orderable: false,
                searchable: false
            }
        ]
    });
});

$('#pageSelect').on('change', function() {
    const categoryContainer = $('#categoryContainer');
    if (this.value === 'category') {
        categoryContainer.slideDown();
        categoryContainer.find('select').prop('required', true);
    } else {
        categoryContainer.slideUp();
        categoryContainer.find('select').prop('required', false);
    }
});

$('#filter_button').on('click', function() {
    const countryId = $('#country_select').val();
    const countryName = $('#country_select option:selected').text();
    const pageType = $('#pageSelectFilter').val();

    const url = new URL(window.location.href);
    url.searchParams.set('cmd', 'pages');
    if (countryId) url.searchParams.set('country_sale', countryId);
    if (countryName) url.searchParams.set('countryName', countryName);
    if (pageType) url.searchParams.set('pageType', pageType);

    window.location.href = url.toString();
});

async function AppendCategory(selectedId, level) {
    if (!selectedId) return;

    const nextLevel = level + 1;
    
    while ($(`#categories_${nextLevel}`).length) {
        $(`#categories_${nextLevel}`).remove();
    }

    try {
        const response = await $.ajax({
            type: 'POST',
            url: 'modules/ajax/categories/ajax_categories.php',
            data: { id: selectedId },
            dataType: 'json'
        });

        if (!response.length) return;

        const options = response.map(item => 
            `<option value="${item._id.$oid}">${item.name.AR}</option>`
        ).join('');

        const newSelect = `
            <div id="categories_${nextLevel}">
                <div class="form-group row">
                    <label class="col-form-label col-lg-3">صنف فرعي</label>
                    <div class="col-lg-9">
                        <select name="category_id[]" class="form-control select2" 
                                onchange="AppendCategory(this.value, ${nextLevel})">
                            <option value="">اختر الصنف...</option>
                            ${options}
                        </select>
                    </div>
                </div>
            </div>
        `;

        $(`#categories_${level}`).after(newSelect);
        $(`#categories_${nextLevel} .select2`).select2({
            width: '100%'
        });
    } catch (error) {
        console.error('Error fetching categories:', error);
    }
}
</script>