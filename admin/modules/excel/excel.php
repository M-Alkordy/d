<?php
use PhpOffice\PhpSpreadsheet\IOFactory;
require_once realpath(__DIR__ . '/../../../models/Brand.php');
require_once realpath(__DIR__ . '/../../../models/Admin.php');
require_once realpath(__DIR__ . '/../../../models/Product.php');


// Handle the file upload via POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Check if the file is uploaded
    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['file']['tmp_name'];
        $fileName = $_FILES['file']['name'];
        $fileSize = $_FILES['file']['size'];
        $fileType = $_FILES['file']['type'];

        // Check if the uploaded file is an Excel file
        $allowedFileTypes = ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/vnd.ms-excel'];
        if (!in_array($fileType, $allowedFileTypes)) {
            die("Invalid file type. Please upload an Excel file.");
        }

        try {
            // MongoDB connection setup
            $mongoDBConnection = new MongoDBConnection();
            $categoriesCollection = $mongoDBConnection->selectCollection('categories');
            $productsCollection = $mongoDBConnection->selectCollection('products');

            // Read the Excel file
            $spreadsheet = IOFactory::load($fileTmpPath);
            $sheet = $spreadsheet->getSheetByName("الورقة2");
            $data = $sheet->toArray(null, true, true, true);

            // Define the target directory for images
            $targetDirectory = __DIR__ . '/uploads/images/';
            if (!is_dir($targetDirectory)) {
                mkdir($targetDirectory, 0777, true); // Create the directory if it doesn't exist
            }

            // Skip the header row if present
            $headerSkipped = false;
            foreach ($data as $row) {
                if (!$headerSkipped) {
                    $headerSkipped = true;
                    continue;
                }

                $categoryName = trim($row['C']);
                $productNameEN = trim($row['K']);
                $productNameAR = trim($row['L']);
                $brandNameEN = trim($row['M']);
                $brandNameAR = trim($row['N']);
                $descriptionAR = trim($row['T']);
                $descriptionEN = trim($row['U']);
                $mainImage = trim($row['AC']);
                $price = (float) $row['W'];
                $offerType = trim($row['Z']);
                $offerValue = trim($row['AA']);
                $seoTitle = trim($row['AG']);
                $seoDescription = trim($row['AH']);
                // Check if the category exists in MongoDB
                $category = $categoriesCollection->findOne(['name.AR' => $categoryName]);
                $brand = Brand::getBrandByCondition($mongoDBConnection, ['name.EN' => $brandNameEN]);
                // if (!$brand) {
                //     $brandData = [
                //         'name' => [
                //             'AR' => $brandNameAR,
                //             'EN' => $brandNameEN,
                //         ],
                //         'image' => ''
                //     ];
                //     $brand = Brand::insertBrand($mongoDBConnection, $brandData);
                // }


                if (!$category) {
                    // Insert new category if not exists
                    $categoryInsertResult = $categoriesCollection->insertOne([
                        'name' => ['AR' => $categoryName, 'EN' => $categoryName],
                        'sort_order' => 1,
                        'children' => [],
                        'image' => null
                    ]);
                    $categoryId = $categoryInsertResult->getInsertedId();
                } else {
                    $categoryId = $category['_id'];
                }
                // if ($_POST['seller'] == 'site') {
                //     $owner = [
                //         '_id' => $id,
                //         'name_store' => 'Tikmool',
                //         'name' => $admin->name
                //     ];
                // } else {
                //     $seller = Admin::getAdminByCondition($mongoDBConnection, ['_id' => $_POST['seller']]);
                //     $owner = [
                //         '_id' => $id,
                //         'name_store' => $seller->name_store,
                //         'name' => $seller->name
                //     ];
                // }
                // Check if the product exists in the category
                $existingProduct = $productsCollection->findOne([
                    'name' => $productNameEN,
                    'category_id' => $categoryId,
                ]);
                $currentDateTime = date('Y-m-d H:i:s');

                if (!$existingProduct) {
                    // Handle image upload
                    $sourceImagePath = __DIR__ . '/source_images/' . $mainImage; // Assuming images are in 'source_images'
                    $targetImagePath = $targetDirectory . $mainImage;

                    if (file_exists($sourceImagePath)) {
                        copy($sourceImagePath, $targetImagePath); // Copy the image to the target directory
                    } else {
                        $mainImage = null; // Set to null if the image doesn't exist
                    }
                    $costPrice = 0; // Example cost price
                    $profitValue = $price - $costPrice;
                    $profitPercentage = ($costPrice > 0) ? (($profitValue / $costPrice) * 100) : 0;

                    $data = [
                        'name' => [
                            'AR' => $productNameAR,
                            'EN' => $productNameEN
                        ],
                        'price' => $price,
                        'cost_price' => $costPrice,
                        'profit' => [
                            'profit_value' => number_format($profitValue, 2),
                            'profit_percentage' => number_format($profitPercentage, 2) . ' %'
                        ],
                        'quantity' => 0,
                        'sku' => Product::generateSKU($productNameEN, $brand['_id']),
                        'owner' => $owner,
                        // بلد المبيع
                        // العملة
                        // بلد المنشأ
                        'description' => [
                            'AR' => '$descriptionAR',
                            'EN' => '$descriptionEN'
                        ],
                        'seo' => [
                            'title' => $seoTitle,
                            'description' => $seoDescription,
                            'keywords' => '', // Example: add SEO keywords here
                            'seo_img' => '$mainImage'
                        ],
                        'brand' => $brand['_id'],
                        'points' => 0,
                        'status' => 1,
                        'main_image' => '$mainImage',
                        'category' => [
                            'categoryId' => $categoryId,
                            'name' => $category['name']
                        ],
                        // 'product_number' => 'product_number',
                        'created_at' => $currentDateTime,
                        'updated_at' => $currentDateTime
                    ];
                    // Insert new product if not exists
                    // $productsCollection->insertOne($data);
                    Product::insertProduct($mongoDBConnection, $data, $cat);
                }

            }

            echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';

        } catch (Exception $e) {
            echo "حدث خطأ أثناء المعالجة: " . $e->getMessage();
        }
    }
}

$sellers = Admin::getAdminArrayByCondition($mongoDBConnection, ['is_basic' => 0]);
?>

<div class="container mt-5">
    <h1>تحميل ملف المنتجات (Excel)</h1>
    <div class="card">
        <div class="card-header">
            <h5 class="card-title">ملف واحد</h5>
        </div>
        <div class="card-body">
            <p class="mb-3">قم بتحميل ملف Excel هنا:</p>
            <!-- Dropdown to select seller or site -->
            <div class="form-group">
                <label for="sellerSelect">اختر الوجهة:</label>
                <select class="form-control" id="sellerSelect" name="seller">
                    <option value="site">للموقع</option>
                    <?php foreach ($sellers as $seller): ?>
                        <option value="<?php echo $seller['_id']; ?>"><?php echo $seller['name_store']; ?></option>
                    <?php endforeach; ?>

                    <!-- Add more sellers as needed -->
                </select>
            </div>
            <form action="#" class="dropzone" id="dropzone_single" method="POST" enctype="multipart/form-data">
                <input type="hidden" id="sellerInput" name="seller">

            </form>
            <button type="submit" name="add" value="1" id="submitBtn" class="btn btn-primary mt-3">إرسال</button>
        </div>
    </div>
</div>
<script>

    Dropzone.options.dropzoneSingle = {
        maxFiles: 1,
        maxFilesize: 5, // max file size in MB
        acceptedFiles: ".xlsx,.xls",
        dictDefaultMessage: "Drag and drop an Excel file here or click to select one",
        init: function () {
            this.on("success", function (file, response) {
                alert("File uploaded successfully!");
            });
            this.on("error", function (file, errorMessage) {
                alert("There was an error uploading the file: " + errorMessage);
            });
        }
    };

    // Add an event listener to the submit button to trigger the form submission
    document.getElementById('submitBtn').addEventListener('click', function () {
        // Set the value of the hidden seller input field
        var selectedSeller = document.getElementById('sellerSelect').value;
        document.getElementById('sellerInput').value = selectedSeller;

        // Trigger the Dropzone form submission
        var form = document.getElementById('dropzone_single');
        form.submit(); // Submit the form with the selected seller
    });

</script>