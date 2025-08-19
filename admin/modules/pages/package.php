<?php
require_once realpath(__DIR__ . '/../../../models/Page.php');
require_once realpath(__DIR__ . '/../../../models/Package.php');
require_once realpath(__DIR__ . '/../../../models/Product.php');

$rowId = $_GET['rowId'] ?? null;
$pageId = $_GET['pageId'] ?? null;
$page = null;
$rowPackage = [];

if (isset($pageId) && $pageId != null) {
    $page = Page::getPageArrayByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($pageId)])[0];
    if (!empty($page)) {
        foreach ($page['rows'] as $row) {
            if ((string) $row['_id'] === (string) $rowId) {
                $rowPackage = $row['package'] ?? [];
                break;
            }
        }
    }
}

if (isset($_POST['add'])) {
    $id = $_POST['selected_package'] ?? null;
    $newSliderPackage = [];

    if ($id) {
        $package = Package::getPackageByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($id)])[0];
        $newSliderPackage = [
            'type' => 'package',
            'package' => $package['_id']
        ];
    } else {
        $newSliderPackage['type'] = 'adv';
    }
    $newSliderPackage['row_id'] = uniqid('slider_', true);

    if (!empty($page)) {
        if (!empty($_FILES['image']['name'])) {
            $time = time();
            $img = upload_images('image', '../images/pages/', $time . rand(0, 9) . '_main');
            $newSliderPackage['image'] = 'pages/' . $img;
        } else {
            $newSliderPackage['image'] = null;
        }

        $maxIndex = 0;
        foreach ($page['rows'] as &$row) {
            if ((string) $row['_id'] === (string) $rowId) {
                if (!empty($row['package'])) {
                    foreach ($row['package'] as $package) {
                        if (isset($package['index']) && $package['index'] > $maxIndex) {
                            $maxIndex = $package['index'];
                        }
                    }
                }
                $newSliderPackage['index'] = $maxIndex + 1;
                $row['package'][] = $newSliderPackage;
                break;
            }
        }
        Page::updateData($mongoDBConnection, ['_id' => $page['_id']], $page);
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&pageId=' . $_GET['pageId'] . '&rowId=' . $_GET['rowId'] . '&success=1" />';
    } else {
        echo "Home page document not found!";
    }
}

if (isset($_POST['delete'])) {
    $idToDelete = $_POST['delete'];

    if ($rowPackage && !empty($rowPackage)) {
        $rowPackage = iterator_to_array($rowPackage);

        foreach ($page['rows'] as $rowIndex => &$row) {
            if ((string) $row['_id'] === (string) $rowId) {
                $rowPackage = $row['package'] ?? [];

                foreach ($rowPackage as $key => $item) {
                    if ($item['row_id'] === $idToDelete) {
                        unset($rowPackage[$key]);
                        break;
                    }
                }
                $row['package'] = array_values(iterator_to_array($rowPackage));
                break;
            }
        }
        Page::updateData($mongoDBConnection, ['_id' => $page['_id']], $page);
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&pageId=' . $_GET['pageId'] . '&rowId=' . $_GET['rowId'] . '&success=1" />';
    } else {
        echo "Home page document or package not found!";
    }
}

$sliderItems = [];
$packages = Package::getPackageByCondition($mongoDBConnection, []);
?>

<div class="page-header">
    <div class="page-header-content header-elements-lg-inline">
        <div class="page-title d-flex">
            <h4>
                <a href="index.php?cmd=homePage&pageId=<?php echo urlencode($_GET['pageId']); ?>">
                    <i class="icon-arrow-right6 mr-2"></i>
                </a>
                <span class="font-weight-semibold">package</span>
            </h4>
        </div>
        <?php if (isset($rowPackage) && (count($rowPackage) < 4) || !isset($rowPackage)) { ?>
            <div class="header-elements d-none mb-3 mb-lg-0">
                <div class="d-flex justify-content-center">
                    <a href="#" data-toggle="modal" data-target="#add_popup" class="btn btn-link btn-float text-body"><i
                            class="icon-add"></i> <span>إضافة</span></a>
                </div>
            </div>
        <?php } ?>
    </div>
</div>

<div id="add_popup" class="modal fade" data-keyboard="false" data-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">اضافة package</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>

            <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal">
                <div class="modal-body">
                    <div class="form-group row">
                        <label class="col-form-label col-lg-2">باكج أو اعلان</label>
                        <div class="col-sm-10">
                            <div class="border p-3 rounded">
                                <div class="custom-control custom-radio custom-control-inline">
                                    <input type="radio" class="custom-control-input" id="radio1" name="textOnly"
                                        value="package" checked onchange="toggleForm()">
                                    <label class="custom-control-label" for="radio1">باكج</label>
                                </div>
                                <div class="custom-control custom-radio custom-control-inline">
                                    <input type="radio" class="custom-control-input" id="radio2" name="textOnly"
                                        value="adv" onchange="toggleForm()">
                                    <label class="custom-control-label" for="radio2">اعلان</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="packageFields">
                        <div class="form-group row">
                            <label class="col-form-label col-sm-3">اختر باكج</label>
                            <div class="col-sm-9">
                                <select name="selected_package" class="form-control">
                                    <option value="">اختر ...</option>
                                    <?php foreach ($packages as $package): ?>
                                        <option
                                            value="<?php echo htmlspecialchars($package['_id'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <?php echo htmlspecialchars($package['name']['AR'], ENT_QUOTES, 'UTF-8'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div id="advFields" style="display: none;">
                        <div class="form-group row">
                            <label class="col-form-label col-sm-3">الصورة</label>
                            <div class="col-sm-9">
                                <label class="custom-file">
                                    <input type="file" name="image" class="custom-file-input"
                                        onchange="handleFileChange(this)" id="image_input">
                                    <span class="custom-file-label">اختر صورة</span>
                                </label>
                                <img id="previewImage" src="#" alt="Preview Image"
                                    style="display: none; max-width: 100%; height: auto;">
                            </div>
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

<div class="table-responsive">
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>الصورة</th>
                <th>اسم الباكج</th>
                <th>الترتيب</th>
                <th>النوع</th>
                <th>الحذف</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($rowPackage)): ?>
                <?php foreach ($rowPackage as $row): ?>
                    <tr>
                        <td>
                            <?php if (isset($row['image']) && !empty($row['image'])): ?>
                                <img src="../images/<?php echo htmlspecialchars($row['image']); ?>" alt="Package Image"
                                    style="max-width: 100px;">
                            <?php else: ?>
                                ----------
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($row['type'] === 'package'): ?>
                                <?php
                                $package = Package::getPackageByCondition($mongoDBConnection, ['_id' => $row['package']])[0];
                                $packageName = $package['name']['AR'] ?? 'Unknown Package';
                                ?>
                                <a href="index.php?cmd=packageDetail&id=<?php echo htmlspecialchars((string)$row['package'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php echo htmlspecialchars($packageName, ENT_QUOTES, 'UTF-8'); ?>
                                </a>
                            <?php else: ?>
                                اعلان
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php echo htmlspecialchars($row['index']); ?>
                        </td>
                        <td>
                            <?php echo htmlspecialchars($row['type']); ?>
                        </td>
                        <td>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="delete" value="<?php echo htmlspecialchars($row['row_id']); ?>">
                                <button type="submit" class="btn btn-danger"
                                    onclick="return confirm('هل أنت متأكد من أنك تريد حذف هذا العنصر؟')">حذف</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6">No packages found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
    function toggleForm() {
        var packageFields = document.getElementById('packageFields');
        var advFields = document.getElementById('advFields');
        var imageInput = document.getElementById('image_input');
        var packageSelect = document.querySelector('select[name="selected_package"]');
        var radioValue = document.querySelector('input[name="textOnly"]:checked').value;

        if (radioValue === 'package') {
            packageFields.style.display = 'block';
            advFields.style.display = 'none';
            imageInput.removeAttribute('required');
            packageSelect.setAttribute('required', 'required');
        } else if (radioValue === 'adv') {
            packageFields.style.display = 'none';
            advFields.style.display = 'block';
            packageSelect.removeAttribute('required');
            imageInput.setAttribute('required', 'required');
        }
    }
</script>