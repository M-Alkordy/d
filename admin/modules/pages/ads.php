<?php
require_once realpath(__DIR__ . '/../../../models/Page.php');
require_once realpath(__DIR__ . '/../../../models/Product.php');
require_once realpath(__DIR__ . '/../../../models/Category.php');

$rowId = $_GET['rowId'] ?? null;
$pageId = $_GET['pageId'] ?? null;
$pages = Page::getPageArrayByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($pageId)]);
$countryId = (string) $pages[0]['Country_sale_id'];

if (isset($_POST['del'])) {
    $image = isset($_POST['image']) ? $_POST['image'] : '';
    if (!empty($image)) {
        $homePage = $pages[0];
        foreach ($homePage['rows'] as &$row) {
            if ((string) $row['_id'] === (string) $rowId) {

                if (isset($row['ads'])) {
                    $mainSliderArray = $row['ads'] instanceof MongoDB\Model\BSONArray
                        ? $row['ads']->getArrayCopy()
                        : (array) $row['ads'];

                    $updatedSlider = array_filter($mainSliderArray, function ($item) use ($image) {
                        return $item['image'] !== $image;
                    });

                    $updatedSlider = array_values($updatedSlider);
                    $row['ads'] = $updatedSlider;
                    Page::updateData($mongoDBConnection, ['_id' => $homePage['_id']], $homePage);
                    echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&pageId=' . $_GET['pageId'] . '&rowId=' . $_GET['rowId'] . '&success=1" />';
                }
            }
        }
    }
}

if (isset($_POST['add'])) { 
    $productJson = $_POST['product'] ?? null;

    if (!empty($pages)) {
        $homePage = $pages[0];
        $product = json_decode($productJson, true);
        $ads = [];
        if (!empty($_FILES['image']['name'])) {
            $time = time();
            $img = upload_images('image', '../images/pages/', $time . rand(0, 9) . '_main');
            $ads['image'] = 'pages/' . $img;
        } else {
            $ads['image'] = null;
        }
        if (isset($_POST['redirectUrl']) && !empty($_POST['redirectUrl'])) {
            $ads['redirectUrl'] = $_POST['redirectUrl'];
        }
        if ($product && isset($product[0]['id'])) {
            $ads['product'] = [
                '_id' => new MongoDB\BSON\ObjectId($product[0]['id']),
            ];
        } else {
            $ads['product'] = null;
        }


        $rowFound = false;
        foreach ($homePage['rows'] as &$row) {
            if ((string) $row['_id'] === (string) $rowId) {
                if (!isset($row['ads'])) {
                    $row['ads'] = [];
                }
                $row['ads'][] = $ads;
                $rowFound = true;
                break;
            }
        }
        if ($rowFound) {
            Page::updateData($mongoDBConnection, ['_id' => $homePage['_id']], $homePage);
            echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&pageId=' . $_GET['pageId'] . '&rowId=' . $_GET['rowId'] . '&success=1" />';
            die;
        } else {
            echo "Row with the specified ID not found!";
        }
    } else {
        echo "Home page document not found!";
    }
}

if (!empty($pages)) {
    $homePage = $pages[0];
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

        <div class="page-title d-flex">
            <h4>
                <a href="index.php?cmd=homePage&pageId=<?php echo urlencode($_GET['pageId']); ?>">
                    <i class="icon-arrow-right6 mr-2"></i>
                </a>
                <span class="font-weight-semibold">الاعلانات</span>
            </h4>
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
        <table class="table datatable-basic table-bordered table-striped table-hover">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($rowMainSlider['ads']) && count($rowMainSlider['ads']) > 0): ?>
                            <?php foreach ($rowMainSlider['ads'] as $item): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($item['product'])): ?>
                                            <div class="image-container">
                                                <a href="index.php?cmd=product&id=<?php echo htmlspecialchars($item['product']['_id'], ENT_QUOTES, 'UTF-8'); ?>"
                                                    class="product-link">

                                                    <img src="../images/<?php echo htmlspecialchars($item['image'], ENT_QUOTES, 'UTF-8'); ?>"
                                                        alt="Slider Image"
                                                        style="width: 100%; height: auto; max-width: 600px; max-height: 400px;">
                                                </a>
                                                <div class="product-label">منتج</div>
                                            </div>
                                        <?php else: ?>
                                            <div class="image-container">
                                                <img src="../images/<?php echo htmlspecialchars($item['image'], ENT_QUOTES, 'UTF-8'); ?>"
                                                    alt="Slider Image" style="width:75%; height:auto;">
                                            </div>
                                            <?php if (!empty($item['redirectUrl'])): ?>
                                                <div class="mt-2">
                                                    <a href="<?php echo htmlspecialchars($item['redirectUrl'], ENT_QUOTES, 'UTF-8'); ?>"
                                                        target="_blank" class="btn btn-link text-decoration-none">
                                                        <?php echo htmlspecialchars($item['redirectUrl'], ENT_QUOTES, 'UTF-8'); ?>
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" action="#"
                                            onsubmit="return confirm('Are you sure you want to delete this image?');">
                                            <input type="hidden" name="image"
                                                value="<?php echo htmlspecialchars($item['image'], ENT_QUOTES, 'UTF-8'); ?>">

                                            <button type="submit" name="del" class="btn btn-danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>

                            <tr>
                                <td colspan="2">No images found in the slider.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </table>
    </div>
</div>

<div id="add_popup" class="modal fade" data-keyboard="false" data-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">إضافة</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal ">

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
                                style="display: none; max-width: 100%; height: auto;">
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
            
            </form>
        </div>
    </div>
</div>


<script>
    $('#add_product_modal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var id = button.data('id');
        var modal = $(this);
        modal.find('#add_product_id').val(id);
    })

</script>
