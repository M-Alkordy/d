<?php
require_once realpath(__DIR__ . '/../../../models/Page.php');
require_once realpath(__DIR__ . '/../../../models/Product.php');
require_once realpath(__DIR__ . '/../../../models/Category.php');

$rowId = $_GET['rowId'] ?? null;
$pageId = $_GET['pageId'] ?? null;
$pages = Page::getPageArrayByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($pageId)]);
$countryId = (string) $pages[0]['Country_sale_id'];
$homePage = $pages[0];

if (isset($_POST['del'])) {
    $image = $_POST['image'] ?? '';
    $row = Page::findRowById((array) $homePage['rows'], $rowId);
    if ($row && isset($row['main_slider'])) {
        $rowUpdated = updateMainSliderListForDelete($row, $image, $mongoDBConnection);
        if ($rowUpdated) {
            foreach ($row['main_slider'] as $slider) {
                foreach ($slider['list'] as $item) {
                    if (isset($item['image']) && $item['image'] === $image && isset($item['product'])) {
                        $productId = (string) $item['product']['_id'];
                        break 2;
                    }
                }
            }
        }
        Page::updateData($mongoDBConnection, ['_id' => $homePage['_id']], $homePage);
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&pageId=' . $_GET['pageId'] . '&rowId=' . $_GET['rowId'] . '&success=1" />';
    }
}


if (isset($_POST['add'])) {
    if (!$rowId || !$pageId) {
        echo "Missing required parameters.";
        return;
    }
    $main_slider = prepareMainSliderData();


    $row = Page::findRowById((array) $homePage['rows'], $rowId);
    if ($row) {
        updateRowWithMainSlider($row, $main_slider, $_POST['type_main_slider']);
        Page::updateData($mongoDBConnection, ['_id' => $homePage['_id']], $homePage);

        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&pageId=' . $_GET['pageId'] . '&rowId=' . $_GET['rowId'] . '&success=1" />';
        die;
    } else {
        echo "Row with the specified ID not found!";
    }
}

function updateMainSliderListForDelete(array &$row, string $image, $mongoDBConnection): bool
{
    $rowUpdated = false;
    foreach ($row['main_slider'] as &$slider) {
        if (isset($slider['list'])) {
            $sliderList = $slider['list'] instanceof MongoDB\Model\BSONArray
                ? $slider['list']->getArrayCopy()
                : (array) $slider['list'];

            $updatedList = array_values(array_filter($sliderList, function ($item) use ($image) {
                return $item['image'] !== $image;
            }));

            if (count($updatedList) !== count($sliderList)) {
                foreach ($sliderList as $item) {
                    if (isset($item['product']) && isset($item['product']['_id'])) {
                        $productId = (string) $item['product']['_id'];
                    }
                }
                $slider['list'] = $updatedList;
                $rowUpdated = true;
            }
        }
    }

    return $rowUpdated;
}

function updateRowWithMainSlider(array &$row, array $main_slider, string $type_main_slider): void
{
    if (!isset($row['main_slider'])) {
        $row['main_slider'] = [];
    }

    $typeFound = false;
    foreach ($row['main_slider'] as &$existingSlider) {
        if ($existingSlider['type_main_slider'] === $type_main_slider) {
            $existingSlider['list'][] = [
                'image' => $main_slider['image'],
                'redirectUrl' => $main_slider['redirectUrl'],
            ];
            $typeFound = true;
            break;
        }
    }

    if (!$typeFound) {
        $row['main_slider'][] = [
            'type_main_slider' => $type_main_slider,
            'list' => [
                [
                    'image' => $main_slider['image']
                ]
            ],
        ];
    }
}

function prepareMainSliderData(): array
{
    $main_slider = [];

    if (isset($_POST['type_main_slider'])) {
        $main_slider['type_main_slider'] = $_POST['type_main_slider'];
    }
    if (isset($_POST['redirectUrl'])) {
        $main_slider['redirectUrl'] = $_POST['redirectUrl'];
    }
    if (!empty($_FILES['image']['name'])) {
        $time = time();
        $img = upload_images('image', '../images/pages/', $time . rand(0, 9) . '_main');
        $main_slider['image'] = 'pages/' . $img;
    } else {
        $main_slider['image'] = null;
    }

    return $main_slider;
}



if (!empty($pages)) {
    foreach ($homePage['rows'] as $row) {
        if ((string) $row['_id'] === (string) $rowId) {
            $rowMainSlider = $row ?? [];
            break;
        }
    }
}

?>

<div class="page-header">
    <div class="page-header-content header-elements-lg-inline">

        <div class="page-title d-flex justify-content-between">
            <div class="d-flex align-items-center">
                <h4 class="mb-0">
                    <a href="index.php?cmd=homePage&pageId=<?php echo urlencode(string: $_GET['pageId']); ?>">
                        <i class="icon-arrow-right6 mr-2"></i>
                    </a>
                    <span class="font-weight-semibold">السلايد الرئيسي</span>
                </h4>
            </div>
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
    <div class="card">
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover">
                <thead>
                    <tr>
                        <th>Image</th>
                            <th>النوع</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                        <?php if (!empty($rowMainSlider['main_slider']) && count($rowMainSlider['main_slider']) > 0): ?>
                            <?php foreach ($rowMainSlider['main_slider'] as $sliderItem): ?>
                                <?php if (!empty($sliderItem['list']) && count($sliderItem['list']) > 0): ?>
                                    <?php foreach ($sliderItem['list'] as $listItem): ?>
                                        <tr>
                                            <td>
                                                <div class="image-container position-relative">
                                                    <?php if (!empty($listItem['product'])): ?>
                                                        <a href="index.php?cmd=product&id=<?php echo htmlspecialchars($listItem['product']['_id'], ENT_QUOTES, 'UTF-8'); ?>"
                                                            class="product-link">
                                                            <img src="../images/<?php echo htmlspecialchars($listItem['image'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                alt="Slider Image" class="img-fluid"
                                                                style="max-width: 300px; max-height: 200px; object-fit: contain; border: 2px solid #28a745;">
                                                            <span class="badge bg-success position-absolute top-0 start-0 m-2">مرتبط
                                                                بمنتج</span>
                                                        </a>
                                                    <?php else: ?>
                                                        <img src="../images/<?php echo htmlspecialchars($listItem['image'], ENT_QUOTES, 'UTF-8'); ?>"
                                                            alt="Slider Image" class="img-fluid"
                                                            style="max-width: 300px; max-height: 200px; object-fit: contain;">
                                                        <?php if (!empty($listItem['redirectUrl'])): ?>
                                                            <div class="mt-2">
                                                                <a href="<?php echo htmlspecialchars($listItem['redirectUrl'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                    target="_blank" class="btn btn-link text-decoration-none">
                                                                    <?php echo htmlspecialchars($listItem['redirectUrl'], ENT_QUOTES, 'UTF-8'); ?>
                                                                </a>
                                                            </div>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                </div>
                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars($sliderItem['type_main_slider'], ENT_QUOTES, 'UTF-8'); ?>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <form method="POST" action="#"
                                                        onsubmit="return confirm('Are you sure you want to delete this image?');">
                                                        <input type="hidden" name="image"
                                                            value="<?php echo htmlspecialchars($listItem['image'], ENT_QUOTES, 'UTF-8'); ?>">
                                                        <button type="submit" name="del" class="btn btn-danger btn-sm">
                                                            <i class="bi bi-trash"></i> حذف الصورة
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>

                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3">No images found in the slider.</td>
                            </tr>
                        <?php endif; ?>
                    
                </tbody>
            </table>
        </div>
    </div>
</div>


<div id="add_popup" class="modal fade" data-keyboard="false" data-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">إضافة</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal">

                <div class="modal-body">
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الصورة</label>
                        <div class="col-sm-9">
                            <label class="custom-file">
                                <input type="file" name="image" class="custom-file-input" required
                                    onchange="handleFileChange(this)">
                                <span class="custom-file-label">اختر صورة</span>
                            </label>
                            <img id="previewImage" src="#" alt="Preview Image"
                                style="display: none; max-width: 100%; height: auto; margin-top: 10px;">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">النوع</label>
                        <div class="col-sm-9">
                            <select class="custom-select" name="type_main_slider" required>
                                <option value="" selected>اختر النوع</option>
                                <option value="1">السلايدر الاعلى</option>
                                <option value="2">السلايدر اليسار</option>
                                <option value="3">السلايد اليمين</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">رابط التوجيه</label>
                        <div class="col-sm-9">
                            <input type="text" name="redirectUrl" class="form-control" placeholder="رابط التوجيه">
                        </div>
                    </div>
                            
                    <div class="modal-footer">
                        <button type="button" class="btn btn-link" data-dismiss="modal">اغلاق</button>
                        <button type="submit" name="add" value="1" class="btn btn-primary">إضافة</button>
                    </div>

                </div>
            </form>
        </div>
    </div>
</div>