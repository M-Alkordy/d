<?php
require_once realpath(__DIR__ . '/../models/Country.php');
require_once realpath(__DIR__ . '/../models/Admin.php');

require '../includes/MongoDBConnection.php';
require 'modules/upload.php';

$mongoDBConnection = new MongoDBConnection();

$countries = Country::getCountryArrayByCondition($mongoDBConnection, []);
// if (isset($_POST['add'])) {
//     try {
//         $time = time();
//         $currentDateTime = date('Y-m-d H:i:s');

//         // Check if email already exists
//         $existingUser = Admin::getAdminByCondition($mongoDBConnection, ['email' => $_POST['email']]);
//         if ($existingUser) {
//             echo json_encode([
//                 "status" => "error",

//             ]);
//             exit;
//         }

//         $insert_arr = array(
//             'name' => $_POST['name'],
//             'phone' => $_POST['phone'],
//             'email' => $_POST['email'],
//             'country_sale_id' => new MongoDB\BSON\ObjectId($_POST['country_sale_id']),
//             'name_store' => $_POST['name_store'],
//             'commercial_registration_no' => $_POST['commercial_registration_no'],
//             'date_commercial_registry' => $_POST['date_commercial_registry'],
//             'gender' => $_POST['gender'],
//             'address' => $_POST['address'],
//             'is_basic' => 0,
//             'status' => 0,
//             'created_at' => $currentDateTime,
//             'updated_at' => $currentDateTime
//         );

//         if (!empty($_FILES['image']['name'])) {
//             $img = upload_images('image', '../images/sellers/', $time . rand(0, 9) . '_main');
//             $insert_arr['image'] = 'sellers/' . $img;
//         } else {
//             $insert_arr['image'] = null;
//         }

//         if (isset($_POST['password']) && (!empty($_POST['password']))) {
//             $password_jwt = password_hash($_POST['password'], PASSWORD_DEFAULT);
//             $insert_arr['password'] = $password_jwt;
//         }

//         $insert_arr['modules'] = [
//             [
//                 "edit" => 1,
//                 "add" => 1,
//                 "update" => 1,
//                 "delete" => 1,
//                 "name" => "منتجات",
//                 "links" => "products",
//                 "show" => 1,
//                 "icon" => "icon-copy",
//                 "status" => 1
//             ],
//             [
//                 "edit" => 1,
//                 "add" => 1,
//                 "update" => 1,
//                 "delete" => 1,
//                 "name" => "اضافة منتج",
//                 "links" => "addProduct",
//                 "show" => 1,
//                 "icon" => "icon-users",
//                 "status" => 0
//             ],
//             [
//                 "edit" => 1,
//                 "add" => 1,
//                 "update" => 1,
//                 "delete" => 1,
//                 "name" => "product",
//                 "links" => "product",
//                 "show" => 1,
//                 "icon" => "icon-users",
//                 "status" => 0
//             ],
//             [
//                 "edit" => 1,
//                 "add" => 1,
//                 "update" => 1,
//                 "delete" => 1,
//                 "name" => "ادارة منتجات البائعون",
//                 "links" => "productSellerManage",
//                 "show" => "1",
//                 "icon" => "icon-copy",
//                 "status" => 1
//             ],
//             [
//                 "edit" => 1,
//                 "add" => 1,
//                 "update" => 1,
//                 "delete" => 1,
//                 "name" => "سمات المنتج",
//                 "links" => "attributeProduct",
//                 "show" => "1",
//                 "icon" => "icon-copy",
//                 "status" => 0
//             ],
//             [
//                 "edit" => 1,
//                 "add" => 1,
//                 "update" => 1,
//                 "delete" => 1,
//                 "name" => "بروفايل",
//                 "links" => "profile",
//                 "show" => "1",
//                 "icon" => "icon-copy",
//                 "status" => 0
//             ],
//         ];

//         $inserted_id = Admin::insertAdmin($mongoDBConnection, $insert_arr);

//         echo json_encode([
//             "status" => "success",
//             "message" => "تم تسجيل طلبك وبانتظار موافقة الادمن"
//         ]);
//         exit;
//     } catch (Exception $e) {
//         echo json_encode([
//             "status" => "error",
//             "message" => "حدث خطأ أثناء التسجيل. يرجى المحاولة لاحقاً."
//         ]);
//         exit;
//     }
// }

?>
<!DOCTYPE html>
<html lang="en" dir="rtl">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>انشاء حساب المتجر</title>

    <!-- Global stylesheets -->
    <link href="https://fonts.googleapis.com/css?family=Roboto:400,300,100,500,700,900" rel="stylesheet"
        type="text/css">
    <link href="assets/css/icons/icomoon/styles.min.css" rel="stylesheet" type="text/css">
    <link href="assets/css/light.css" rel="stylesheet" type="text/css">
    <!-- /global stylesheets -->

    <!-- Core JS files -->
    <script src="assets/js/main/jquery.min.js"></script>
    <script src="assets/js/main/bootstrap.bundle.min.js"></script>
    <!-- /core JS files -->

    <!-- Theme JS files -->
    <script src="assets/js/app.js"></script>
    <!-- /theme JS files -->

</head>

<body>
    <div class="navbar navbar-expand-lg navbar-dark navbar-static">
        <div class="navbar-brand ml-2 ml-lg-0">
            <a href="login.php" class="d-inline-block">
                <img src="assets/images/logo.png" alt="">
            </a>
        </div>
        <div class="d-flex justify-content-end align-items-center ml-auto">
            <ul class="navbar-nav flex-row">
                <li class="nav-item">
                    <a href="login.php" class="navbar-nav-link">
                        <i class="icon-user-lock"></i>
                        <span class="d-none d-lg-inline-block ml-2">Login</span>
                    </a>
                </li>
            </ul>
        </div>
    </div>
    <div class="page-content">
        <div class="content-wrapper">
            <div class="content-inner">
                <div class="content d-flex justify-content-center align-items-center">
                    <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="flex-fill">
                        <div class="row">
                            <div class="col-lg-6 offset-lg-3">
                                <div class="card mb-0">
                                    <div class="card-body">
                                        <div class="text-center mb-3">
                                            <i
                                                class="icon-plus3 icon-2x text-success border-success border-3 rounded-pill p-3 mb-3 mt-1"></i>
                                            <h5 class="mb-0">انشاء حساب البائع</h5>
                                        </div>
                                        <div id="message" style="display:none;" class="alert"></div>

                                        <div class="form-group form-group-feedback form-group-feedback-right">
                                            <input type="email" name="email" class="form-control"
                                                placeholder="البريد الالكتروني">
                                            <div class="form-control-feedback">
                                                <i class="icon-mention text-muted"></i>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-lg-6">
                                                <div class="form-group form-group-feedback form-group-feedback-right">
                                                    <input type="password" name="password" class="form-control"
                                                        placeholder="كلمة المرور">
                                                    <div class="form-control-feedback">
                                                        <i class="icon-user-lock text-muted"></i>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-lg-6">
                                                <div class="form-group form-group-feedback form-group-feedback-right">
                                                    <input type="password" class="form-control"
                                                        placeholder="تأكيد كلمة المرور">
                                                    <div class="form-control-feedback">
                                                        <i class="icon-user-lock text-muted"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-lg-6">
                                                <div class="form-group form-group-feedback form-group-feedback-right">
                                                    <input type="text" name="name" class="form-control"
                                                        placeholder="اسم البائع">
                                                    <div class="form-control-feedback">
                                                        <i class="icon-user text-muted"></i>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-lg-6">
                                                <div class="form-group form-group-feedback form-group-feedback-right">
                                                    <input type="text" name="name_store" class="form-control"
                                                        placeholder="اسم المتجر">
                                                    <div class="form-control-feedback">
                                                        <i class="icon-store text-muted"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-lg-6">
                                                <div class="form-group form-group-feedback form-group-feedback-right">
                                                    <input type="text" name="commercial_registration_no"
                                                        class="form-control" placeholder="رقم السجل التجاري">
                                                    <div class="form-control-feedback">
                                                        <i class="icon-file-text text-muted"></i>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-lg-6">
                                                <div class="form-group form-group-feedback form-group-feedback-right">
                                                    <input type="date" name="date_commercial_registry"
                                                        class="form-control" placeholder="تاريخ السجل التجاري">
                                                    <div class="form-control-feedback">
                                                        <i class="icon-calendar text-muted"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-lg-6">
                                                <div class="form-group form-group-feedback form-group-feedback-right">
                                                    <input type="text" name="address" class="form-control"
                                                        placeholder="عنوان المتجر">
                                                    <div class="form-control-feedback">
                                                        <i class="icon-location3 text-muted"></i>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-lg-6">
                                                <div class="form-group form-group-feedback form-group-feedback-right">
                                                    <input type="text" name="phone" class="form-control"
                                                        placeholder="رقم الهاتف">
                                                    <div class="form-control-feedback">
                                                        <i class="icon-phone text-muted"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-lg-6">
                                                <div class="form-group form-group-feedback form-group-feedback-right">
                                                    <select name="country_sale_id" class="form-control">
                                                        <option value="" disabled selected>اختر بلد المبيع</option>
                                                        <?php foreach ($countries as $country): ?>
                                                            <option value="<?php echo $country['_id']; ?>">
                                                                <?php echo $country['name']['AR']; ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <div class="form-control-feedback">
                                                        <i class="icon-earth text-muted"></i>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-lg-6">
                                                <div class="form-group form-group-feedback form-group-feedback-right">
                                                    <select name="gender" class="form-control">
                                                        <option value="" disabled selected>اختر الجنس</option>
                                                        <option value="male">ذكر</option>
                                                        <option value="female">أنثى</option>
                                                    </select>
                                                    <div class="form-control-feedback">
                                                        <i class="icon-man-woman text-muted"></i>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-lg-12">
                                                <label class="custom-file">
                                                    <input type="file" name="image" id="edit_image"
                                                        class="custom-file-input" required
                                                        onchange="handleFileChange(this)">
                                                    <span class="custom-file-label">اختر صورة</span>
                                                </label>
                                                <img id="previewImage" src="#" alt="Preview Image"
                                                    style="display: none; max-width: 100%; height: auto;">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-footer bg-transparent text-right">
                                        <button type="submit" name="add" value="1"
                                            class="btn btn-teal btn-labeled btn-labeled-right"><b><i
                                                    class="icon-plus3"></i></b>انشاء المتجر</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
    <script>
        function convertToWebP(file) {
            return new Promise((resolve, reject) => {
                const img = new Image();
                img.onload = function () {
                    const canvas = document.createElement('canvas');
                    canvas.width = this.width;
                    canvas.height = this.height;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(this, 0, 0);
                    canvas.toBlob(function (blob) {
                        resolve({ blob, size: blob.size }); // Resolve with the blob and its size
                    }, 'image/webp', 0.75); // 0.75 is the quality parameter
                };
                img.onerror = function () {
                    reject(new Error('Failed to load image'));
                };
                img.src = URL.createObjectURL(file);
            });
        }

        async function handleFileChange(input) {
            const files = input.files;

            if (files && files.length > 0) {
                const convertedFiles = []; // Store converted files

                for (const file of files) {
                    try {
                        const { blob, size } = await convertToWebP(file);

                        // Push the converted file to the array
                        const newFileName = file.name.replace(/\.[^/.]+$/, "") + '_converted.webp';
                        convertedFiles.push(new File([blob], newFileName, { type: 'image/webp' }));

                        // Display the image preview
                        displayImagePreview(blob);
                    } catch (error) {
                        console.error('Conversion to WebP failed:', error);
                    }
                }

                // After processing all files, set input.files to convertedFiles
                const fileList = new DataTransfer();
                for (const convertedFile of convertedFiles) {
                    fileList.items.add(convertedFile);
                }
                input.files = fileList.files;

                console.log(input.files);
            } else {
                console.error("No file selected.");
            }
        }




    </script>

    <script>
        $(document).ready(function () {
            $('form[name="CMS_FORM"]').on('submit', function (event) {
                event.preventDefault();
                let formData = new FormData(this);
                $.ajax({
                    url: 'modules/ajax/sellers/add_seller.php',
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function (response) {
                        const data = JSON.parse(response);
                        if (data.status === 'success') {
                            $('#message').removeClass('alert-danger').addClass('alert-success').text('طلبك تم تسجيله');
                        } else if (data.status === 'error' && data.message === "البريد الالكتروني مسجل مسبقاً") {
                            $('#message').removeClass('alert-success').addClass('alert-danger').text(data.message);
                        } else {
                            $('#message').removeClass('alert-success').addClass('alert-danger').text('حدث خطأ غير معروف');
                        }

                        $('#message').show();
                    },
                    error: function () {
                        $('#message').removeClass('alert-success').addClass('alert-danger').text('حدث خطأ أثناء إرسال البيانات');
                        $('#message').show();
                    }
                });
            });
        });

    </script>
</body>

</html>