<?php
ob_start(); // Start output buffering

require("../includes/sess.php");
require("modules/functions.php");
require("modules/upload.php");
require_once '../models/Admin.php';
require_once '../models/Notification.php';

$mongoDBConnection = new MongoDBConnection();

?>
<!DOCTYPE html>

<html lang="en" dir="rtl">

<head>

	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
	<link rel="shortcut icon" href="../images/Asset_3.svg">
	<title><?php print PAGE_TITLE; ?> </title>
	<link href="https://fonts.googleapis.com/css?family=Roboto:400,300,100,500,700,900" rel="stylesheet"
		type="text/css">
	<link href="assets/css/icons/icomoon/styles.min.css" rel="stylesheet" type="text/css">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css">

	<link href="assets/css/custom.css" rel="stylesheet" type="text/css">
	<script src="assets/js/main/jquery.min.js"></script>
	<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
	<script src="assets/js/custom.js"></script>
	<script src="assets/js/main/bootstrap.bundle.min.js"></script>
	<script src="assets/js/plugins/extensions/jquery_ui/interactions.min.js"></script>
	<script src="assets/js/plugins/forms/selects/select2.min.js"></script>
	<script src="assets/js/app.js"></script>
	<script src="assets/js/demo_pages/form_select2.js"></script>
	<script src="assets/js/plugins/visualization/echarts/echarts.min.js"></script>
	<script src="assets/js/plugins/pickers/pickadate/picker.js"></script>
	<script src="assets/js/plugins/pickers/pickadate/picker.time.js"></script>
	<script src="assets/js/plugins/pickers/pickadate/picker.date.js"></script>
	<script src="assets/js/plugins/pickers/pickadate/legacy.js"></script>
	<script src="assets/js/demo_pages/picker_date.js"></script>
	<script src="assets/js/plugins/ui/moment/moment.min.js"></script>
	<script src="assets/js/plugins/tables/datatables/datatables.min.js"></script>
	<script src="assets/js/plugins/forms/selects/bootstrap_multiselect.js"></script>
	<script src="assets/js/plugins/sliders/ion_rangeslider.min.js"></script>
	<script src="assets/js/plugins/forms/validation/validate.min.js"></script>
	<script src="assets/js/validation.js"></script>

	<script src="assets/js/plugins/forms/validation/validate.min.js"></script>
	<script src="assets/js/plugins/uploaders/fileinput/fileinput.min.js"></script>
	<script src="assets/js/demo_pages/uploader_bootstrap.js"></script>
	<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyBXZtXZeyYHIcqTL0AV7XDKlcOzSuIVwx8"></script>

	<script src="assets/js/tokenfield.min.js"></script>
	<script src="assets/js/demo_pages/form_floating_labels.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>


	<script src="assets/js/plugins/forms/selects/select2.min.js"></script>
	<script src="assets/js/app.js"></script>
	<script src="assets/js/demo_pages/form_floating_labels.js"></script>
	<!-- /theme JS files -->
	<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
	<script src="assets/tinymce/tinymce.min.js"></script>

    <script>
        tinymce.init({
            selector: '.tinymce[name*="Ar"]',
            language: 'ar',
            directionality: 'rtl',
            height: 300,
            plugins: 'anchor autolink charmap codesample emoticons image link lists media searchreplace table visualblocks wordcount',
            toolbar: 'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough | link image media table | align lineheight | numlist bullist indent outdent | emoticons charmap | removeformat',
            content_style: `
                body { direction: rtl; }
                [dir="ltr"] { direction: ltr; text-align: left; }
                :is(p, h1, h2, h3, h4, h5, h6) span:only-child:matches(/^\\d+$/) { direction: ltr; unicode-bidi: embed; }
                .mce-content-body [data-mce-selected=inline-boundary] { background-color: transparent; }
            `,
            setup: function(editor) {
                editor.on('NodeChange', function(e) {
                    let node = e.element;
                    if (node.nodeType === 3 && /^\d+$/.test(node.nodeValue)) {
                        let span = editor.dom.create('span', { dir: 'ltr' }, node.nodeValue);
                        editor.dom.replace(span, node);
                    }
                });
            }
        });

        tinymce.init({
            selector: '.tinymce[name*="En"]',
            language: 'en',
            directionality: 'ltr',
            height: 300,
            plugins: 'anchor autolink charmap codesample emoticons image link lists media searchreplace table visualblocks wordcount',
            toolbar: 'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough | link image media table | align lineheight | numlist bullist indent outdent | emoticons charmap | removeformat',
            content_style: `
                body { direction: ltr; }
                [dir="rtl"] { direction: rtl; text-align: right; }
                :is(p, h1, h2, h3, h4, h5, h6) span:only-child:matches(/^\\d+$/) { direction: rtl; unicode-bidi: embed; }
                .mce-content-body [data-mce-selected=inline-boundary] { background-color: transparent; }
            `
        });
    </script>

	<script src="assets/js/demo_charts/echarts/dark/pies/pie_basic.js"></script>

	<!-- test -->
	<script src="assets/js/demo_pages/uploader_dropzone.js"></script>
	<script src="assets/js/plugins/uploaders/dropzone.min.js"></script>

	<script src="https://cdn.jsdelivr.net/npm/echarts@5.4.2/dist/echarts.min.js"></script>


	<script type="text/javascript">
		$(document).ready(function () {
			// تكوين عام لجميع محررات Summernote
			$.extend($.summernote.options, {
				styleTags: ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'],
				fontNames: ['Arial', 'Arial Black', 'Comic Sans MS', 'Courier New', 'Times New Roman'],
				fontNamesIgnoreCheck: ['Arial', 'Arial Black', 'Comic Sans MS', 'Courier New', 'Times New Roman'],
			});

			// تهيئة كل محرر Summernote
			$('.summernote').each(function() {
				$(this).summernote({
					height: 300,
					placeholder: 'اكتب النص هنا...',
					focus: false,
					disableDragAndDrop: true,
					shortcuts: false,
					codeviewFilter: true,
					codeviewIframeFilter: true,
					toolbar: [
						['style', ['style']],
						['font', ['bold', 'underline', 'italic', 'clear']],
						['fontsize', ['fontsize']],
						['color', ['color']],
						['para', ['ul', 'ol', 'paragraph', 'hr']],
						['table', ['table']],
					['insert', ['link']],
						['misc', ['fullscreen', 'codeview', 'undo', 'redo']],
						['direc // إضافة أزرار تغيير اتجاه النصtion', ['dirLTR', 'dirRTL']]
					],
					fontSizes: ['8', '9', '10', '11', '12', '14', '16', '18', '24', '36'],
					styleTags: ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'],
					buttons: {
						dirLTR: function(context) {
							return $.summernote.ui.button({
								contents: '<i class="note-icon-align-left"></i> LTR',
								tooltip: 'Left to Right',
								click: function() {
									const selected = context.invoke('createRange');
									if (selected.toString()) {
										context.invoke('editor.insertNode', $('<div style="direction: ltr; text-align: left;">' + selected + '</div>')[0]);
									} else {
										context.invoke('editor.insertNode', $('<div style="direction: ltr; text-align: left;"><p><br></p></div>')[0]);
									}
								}
							}).render();
						},
						dirRTL: function(context) {
							return $.summernote.ui.button({
								contents: '<i class="note-icon-align-right"></i> RTL',
								tooltip: 'Right to Left',
								click: function() {
									const selected = context.invoke('createRange');
									if (selected.toString()) {
										context.invoke('editor.insertNode', $('<div style="direction: rtl; text-align: right;">' + selected + '</div>')[0]);
									} else {
										context.invoke('editor.insertNode', $('<div style="direction: rtl; text-align: right;"><p><br></p></div>')[0]);
									}
								}
							}).render();
						}
					}
				});
			});
		});
	</script>

	<script>
		function AppendCategory(x, y) {
			lastSelectedCategoryId = x;
			var category_depth = y + 1;

			while ($("#categories_" + category_depth).length > 0) {
				$("#categories_" + category_depth).remove();
				category_depth++;
			}

			$.ajax({
				type: 'POST',
				dataType: "json",
				data: { 'id': x },
				url: "modules/ajax/categories/ajax_categories.php",
				success: function (response) {
					if (!response.data || response.data.length === 0) {
						console.log("No categories found.");
						return;
					}

					var options = '<option value="">اختر فئة</option>';
					for (var i = 0; i < response.data.length; i++) {
						var id = response.data[i].id;
						var name = response.data[i].name.AR;
						options += '<option value="' + id + '">' + name + '</option>';
					}

					var newDropdownHtml = $('<div>', {
						id: 'categories_' + (y + 1),
						html: '<div class="form-group row">\
						<label class="d-block col-sm-3">فئة</label>\
						<div class="col-sm-9">\
							<select class="form-control form-control-select2" name="category_id[]">' + options + '</select>\
						</div>\
					</div>'
					});
					
					$("#categories_" + y).append(newDropdownHtml);

					newDropdownHtml.find('.form-control-select2').on('change', function () {
						AppendCategory(this.value, y + 1);
					});

					if ($.fn.select2) {
						newDropdownHtml.find('.form-control-select2').select2({
							dropdownParent: $('#add_popup'),
							width: '100%'
						});
					} else {
						console.log('Select2 is not available.');
					}
				},
				error: function (xhr, status, error) {
					console.error("AJAX Error: ", status, error);
					alert("حدث خطأ أثناء جلب البيانات. يرجى المحاولة مرة أخرى.");
				}
			});
		}
	</script>

	<script>
		// setInterval(() => {
		// 	fetch('./modules/ajax/notifications/get_notifications.php')
		// 		.then(response => response.json())
		// 		.then(data => {
		// 			document.querySelector('.badge-warning').textContent = data.count;

		// 			const notificationsList = document.querySelector('.media-list');
		// 			notificationsList.innerHTML = '';
		// 			data.notifications.forEach(notification => {
		// 				const listItem = document.createElement('li');
		// 				listItem.classList.add('media');
		// 				listItem.innerHTML = `
		// 				<div class="media-body">
		// 					<div class="media-title">
		// 					<a href="${notification.from === 'seller' ? 'index.php?cmd=productSellerManage' : 'alpaca_advanced.html#'}">
		// 						<span class="font-weight-semibold">${notification.title.AR}</span>
		// 					</a>
		// 					</div>
		// 					<span class="text-muted">${notification.message.AR}</span>
		// 				</div>
		// 			`;
		// 				notificationsList.appendChild(listItem);
		// 			});
		// 		})
		// 		.catch(error => console.error('Error fetching notifications:', error));
		// }, 30000);

	</script>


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

		// Function to display image preview
		function displayImagePreview(blob) {
			const previewImage = document.getElementById('previewImage');

			if (previewImage) {
				previewImage.src = URL.createObjectURL(blob);
				previewImage.style.display = 'block';
				previewImage.style.maxWidth = '200px';
				previewImage.style.maxHeight = '200px';
			} else {
				console.error("Element with ID 'previewImage' not found.");
			}
		}


		var IonSlider = function () {
			var _componentIonSlider = function () {
				if (!$().ionRangeSlider) {
					console.warn('Warning - ion_rangeslider.min.js is not loaded.');
					return;
				}

				$('#ion-basic').ionRangeSlider({
					min: 0,
					max: 100,
					step: 10
				});

			};


			//
			// Return objects assigned to module
			//

			return {
				init: function () {
					_componentIonSlider();
				}
			}
		}();



		document.addEventListener('DOMContentLoaded', function () {
			IonSlider.init();
		});


		var BootstrapMultiselect = function () {
			var _componentMultiselect = function () {
				if (!$().multiselect) {
					console.warn('Warning - bootstrap-multiselect.js is not loaded.');
					return;
				}
				$('.multiselect-select-all').multiselect({
					includeSelectAllOption: true
				});
			};
			return {
				init: function () {
					_componentMultiselect();
				}
			}
		}();

		document.addEventListener('DOMContentLoaded', function () {
			BootstrapMultiselect.init();
		});


		var EchartsAreaZoomDark = function () {
			var _areaZoomDarkExample = function () {
				if (typeof echarts == 'undefined') {
					console.warn('Warning - echarts.min.js is not loaded.');
					return;
				}

				var area_zoom_element = document.getElementById('area_zoom');

				if (area_zoom_element) {

					var area_zoom = echarts.init(area_zoom_element);

					area_zoom.setOption({

						color: ['#b6a2de', '#26A69A', '#ffb980', '#d87a80'],

						textStyle: {
							fontFamily: 'Roboto, Arial, Verdana, sans-serif',
							fontSize: 13
						},

						animationDuration: 750,

						grid: {
							left: 0,
							right: 40,
							top: 35,
							bottom: 60,
							containLabel: true
						},

						legend: {
							data: ['Unique Visitors', 'Returned Visitors'],
							itemHeight: 8,
							itemGap: 20,
							textStyle: {
								color: '#fff'
							}
						},

						tooltip: {
							trigger: 'axis',
							backgroundColor: 'rgba(255,255,255,0.9)',
							padding: [10, 15],
							textStyle: {
								color: '#222',
								fontSize: 13,
								fontFamily: 'Roboto, sans-serif'
							}
						},

						xAxis: [{
							type: 'category',
							boundaryGap: false,
							axisLabel: {
								color: '#fff'
							},
							axisLine: {
								lineStyle: {
									color: 'rgba(255,255,255,0.25)'
								}
							},
							data: [12]
						}],

						yAxis: [{
							type: 'value',
							axisLabel: {
								formatter: '{value} ',
								color: '#fff'
							},
							axisLine: {
								lineStyle: {
									color: 'rgba(255,255,255,0.25)'
								}
							},
							splitLine: {
								lineStyle: {
									color: 'rgba(255,255,255,0.1)'
								}
							},
							splitArea: {
								show: true,
								areaStyle: {
									color: ['rgba(255,255,255,0.01)', 'rgba(0,0,0,0.01)']
								}
							}
						}],

						axisPointer: [{
							lineStyle: {
								color: 'rgba(255,255,255,0.25)'
							}
						}],

						dataZoom: [{
							type: 'inside',
							start: 30,
							end: 70
						},
						{
							show: true,
							type: 'slider',
							start: 30,
							end: 70,
							height: 40,
							bottom: 0,
							borderColor: 'rgba(255,255,255,0.1)',
							fillerColor: 'rgba(0,0,0,0.1)',
							handleStyle: {
								color: '#585f63'
							},
							textStyle: {
								color: '#fff'
							},
							handleStyle: {
								color: '#8893a9'
							},
							dataBackground: {
								areaStyle: {
									color: 'rgba(0,0,0,0.5)'
								}
							}
						}
						],

						series: [{
							name: 'Unique Visitors',
							type: 'line',
							smooth: true,
							symbol: 'circle',
							symbolSize: 6,
							areaStyle: {
								normal: {
									opacity: 0.25
								}
							},
							itemStyle: {
								normal: {
									borderWidth: 2
								}
							},
							data: [5]
						},
						{
							name: 'Returned Visitors',
							type: 'line',
							smooth: true,
							symbol: 'circle',
							symbolSize: 6,
							areaStyle: {
								normal: {
									opacity: 0.25
								}
							},
							itemStyle: {
								normal: {
									borderWidth: 2
								}
							},
							data: []
						}
						]
					});
				}

				var triggerChartResize = function () {
					area_zoom_element && area_zoom.resize();
				};

				var sidebarToggle = document.querySelectorAll('.sidebar-control');
				if (sidebarToggle) {
					sidebarToggle.forEach(function (togglers) {
						togglers.addEventListener('click', triggerChartResize);
					});
				}

				var resizeCharts;
				window.addEventListener('resize', function () {
					clearTimeout(resizeCharts);
					resizeCharts = setTimeout(function () {
						triggerChartResize();
					}, 200);
				});
			};

			return {
				init: function () {
					_areaZoomDarkExample();
				}
			}
		}();

		document.addEventListener('DOMContentLoaded', function () {
			EchartsAreaZoomDark.init();
		});
	</script>


	<script>
		const isDarkMode = localStorage.getItem('darkMode') === 'enabled';

		if (isDarkMode) {
			document.write('<link id="themeStyle" rel="stylesheet" href="assets/css/all.min.css">');
		} else {
			document.write('<link id="themeStyle" rel="stylesheet" href="assets/css/light.css">');
		}
	</script>

	<script src="assets/js/plugins/editors/summernote/summernote.min.js"></script>
	<link href="assets/summernote/summernote.css" rel="stylesheet">
	<script src="assets/summernote/summernote.js"></script>
</head>

<body>
	<!-- Main navbar -->
	<div class="navbar navbar-expand-lg navbar-light navbar-static bg-light shadow-sm">
		<div class="d-flex flex-1 d-lg-none">
			<button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbar-mobile">
				<i class="icon-paragraph-justify3"></i>
			</button>
			<button class="navbar-toggler sidebar-mobile-main-toggle" type="button">
				<i class="icon-transmission"></i>
			</button>
		</div>

		<div class="navbar-brand text-center text-lg-left">
			<a href="index.php" class="d-inline-block">
				<img src="../images/system/logo.png" class="d-none d-sm-block" alt="Logo"
					style="width: 120px; height: auto;">
			</a>
		</div>

		<div class="collapse navbar-collapse order-2 order-lg-1" id="navbar-mobile">
			<?php
			$id = new MongoDB\BSON\ObjectID($_SESSION['admin_id']);
			$admin = Admin::getAdminByCondition($mongoDBConnection, ['_id' => $id]);
			$imagePath = isset($admin->image) && !empty($admin->image) ? "../images/{$admin->image}" : "assets/images/default-avatar.png";
			?>
		</div>

	
		<ul class="navbar-nav flex-row order-1 order-lg-2 flex-1 flex-lg-0 justify-content-end align-items-center">
			<!-- Notifications Dropdown -->
			<!-- <li class="nav-item nav-item-dropdown-lg dropdown">
				<a href="#" class="navbar-nav-link navbar-nav-link-toggler" data-toggle="dropdown"
					aria-expanded="false">
					<i class="icon-bubbles4"></i>
					<span id="notificationCount" class="badge badge-warning badge-pill ml-auto ml-lg-0">
						<?php print $count_notifications; ?>
					</span>
				</a>

				<div class="dropdown-menu dropdown-menu-right dropdown-content wmin-lg-350 shadow">
					<div class="dropdown-content-header d-flex justify-content-between align-items-center p-2">
						<span class="font-weight-semibold">الإشعارات</span>
						<button id="markAllRead" class="btn btn-sm btn-outline-primary">جعلها مقروءة</button>
					</div>

					<div class="dropdown-content-body dropdown-scrollable" style="max-height: 300px; overflow-y: auto;">
						<ul id="notificationList" class="media-list list-unstyled">
							<?php foreach ($notifications as $notification): ?>
								<li class="media p-2 border-bottom">
									<div class="media-body">
										<div class="media-title d-flex justify-content-between">
											<a href="#">
												<span
													class="font-weight-semibold"><?php print $notification['title']['AR']; ?></span>
											</a>
											<span
												class="text-muted small"><?php print date('h:i A', strtotime($notification['created_at'])); ?></span>
										</div>
										<span class="text-muted"><?php print $notification['message']['AR']; ?></span>
									</div>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>

					<div class="dropdown-content-footer border-top-0 p-2">
						<a href="#" class="btn btn-light btn-block rounded-top-0">عرض المزيد</a>
					</div>
				</div>
			</li> -->

			<!-- User Profile Dropdown -->
			<li class="nav-item dropdown dropdown-user h-100">
				<a href="#" class="navbar-nav-link dropdown-toggle d-inline-flex align-items-center h-100 px-2"
					data-toggle="dropdown" aria-expanded="false">
					<img src="<?php echo $imagePath; ?>" class="rounded-circle shadow-sm" height="34" width="34"
						alt="User Image">
					<span class="d-none d-lg-inline-block ml-2 font-weight-semibold">
						<?php echo htmlspecialchars($admin->name); ?>
					</span>
				</a>
				<div class="dropdown-menu dropdown-menu-right shadow-sm">
					<a href="index.php?cmd=profile" class="dropdown-item"><i class="icon-user-plus mr-2"></i>
						بروفايلي</a>
					<a href="#" id="darkModeToggle" class="dropdown-item"><i id="darkModeIcon"
							class="icon-contrast mr-2"></i> تغيير الوضع</a>
					<a href="logout.php" class="dropdown-item"><i class="icon-switch2 mr-2"></i> تسجيل الخروج</a>
				</div>
			</li>
		</ul>

	</div>

	<!-- /main navbar -->

	<!-- Page content -->
	<div class="page-content">

		<!-- Main sidebar -->
		<div class="sidebar sidebar-light sidebar-main sidebar-expand-lg">
			<!-- Sidebar content -->

			<div class="sidebar-content">
				<div class="sidebar-section sidebar-user my-1">
					<div class="sidebar-section-body">
						<div class="media">
							<a href="index.php" class="mr-3">
								<img src="../images/<?php print $admin->image ?>" class="rounded-circle" alt="">
							</a>



							<div class="media-body">
								<div class="font-weight-semibold"><a href="index.php"
										class="text-body"><?php print $admin->name; ?></a></div>
								<div class="font-size-sm line-height-sm opacity-50">
									<a href="index.php" class="text-body"><?php print $admin->name_store; ?></a>
								</div>
							</div>

							<div class="ml-3 align-self-center">
								<button type="button"
									class="btn btn-outline-light text-body border-transparent btn-icon rounded-pill btn-sm sidebar-control sidebar-main-resize d-none d-lg-inline-flex">
									<i class="icon-paragraph-justify3"></i>
								</button>

								<button type="button"
									class="btn btn-outline-light text-body border-transparent btn-icon rounded-pill btn-sm sidebar-mobile-main-toggle d-lg-none">
									<i class="icon-cross2"></i>
								</button>
							</div>
						</div>
					</div>
				</div>

				<div class="sidebar-section">
					<div class="sidebar-section-body">
						<div class="form-group">
							<div class="form-group-feedback form-group-feedback-left">
								<input type="text" class="form-control" id="sidebar-search" placeholder="بحث في القائمة...">
								<div class="form-control-feedback">
									<i class="icon-search4 text-muted"></i>
								</div>
							</div>
						</div>
					</div>
				</div>

				<div class="sidebar-section">
					<ul class="nav nav-sidebar" data-nav-type="accordion">
						<?php
						$modules = $admin->modules;

						foreach ($modules as $module):
							$moduleName = $module['name'];
							$moduleIcon = $module['icon'];
							$moduleLink = $module['links'];
							$moduleShow = $module['show'];
							$moduleStatus = $module['status'];
							$subModules = $module['sub_module'] ?? [];

							if ($moduleShow && $moduleStatus == 1):
								$isActiveParent = false;
								foreach ($subModules as $subModule) {
									if (isset($_GET['cmd']) && $_GET['cmd'] == $subModule['links']) {
										$isActiveParent = true;
										break;
									}
								}

								if (empty($subModules)): ?>
									<li class="nav-item">
										<a href="index.php?cmd=<?php echo $moduleLink; ?>"
											class="nav-link <?php echo (isset($_GET['cmd']) && $_GET['cmd'] == $moduleLink) ? 'active' : ''; ?>">
											<i class="<?php echo $moduleIcon; ?>"></i>
											<span><?php echo $moduleName; ?></span>
										</a>
									</li>
								<?php else: ?>
									<li class="nav-item nav-item-submenu <?php echo $isActiveParent ? 'nav-item-open' : ''; ?>">
										<a href="#" class="nav-link">
											<i class="<?php echo $moduleIcon; ?>"></i>
											<span><?php echo $moduleName; ?></span>
										</a>
										<ul class="nav nav-group-sub" data-submenu-title="<?php echo $moduleName; ?>"
											style="<?php echo $isActiveParent ? 'display: block;' : ''; ?>">
											<?php foreach ($subModules as $subModule):
												$subModuleName = $subModule['name'];
												$subModuleLink = $subModule['links'];
												$subModuleShow = $subModule['show'];
												$subModuleStatus = $subModule['status'];

												if ($subModuleShow && $subModuleStatus == 1): ?>
													<li class="nav-item">
														<a href="index.php?cmd=<?php echo $subModuleLink; ?>"
															class="nav-link <?php echo (isset($_GET['cmd']) && $_GET['cmd'] == $subModuleLink) ? 'active' : ''; ?>">
															<?php echo $subModuleName; ?>
														</a>
													</li>
												<?php endif; ?>
											<?php endforeach; ?>
										</ul>
									</li>
								<?php endif; ?>
							<?php endif; ?>
						<?php endforeach; ?>
					</ul>
				</div>

			</div>
			<!-- /sidebar content -->

		</div>
		<!-- /main sidebar -->


		<!-- Main content -->
		<div class="content-wrapper">
			<div class="content-inner">
				<?php include PAGE_INCLUDE; ?>
			</div>
			<div class="navbar navbar-expand-lg navbar-light">
				<div class="text-center d-lg-none w-100">
					<button type="button" class="navbar-toggler dropdown-toggle" data-toggle="collapse"
						data-target="#navbar-footer">
						<i class="icon-unfold mr-2"></i>
						Footer
					</button>
				</div>
				<div class="navbar-collapse collapse" id="navbar-footer">
					<span class="navbar-text">
						<script>
							document.write(new Date().getFullYear())
						</script> &copy; Dashboard Tikmool
					</span>

				</div>
			</div>
		</div>
		<!-- /main content -->

	</div>
	<script>
		const darkModeToggle = document.getElementById('darkModeToggle');
		const darkModeIcon = document.getElementById('darkModeIcon');

		function enableDarkMode() {
			darkModeIcon.classList.remove('icon-moon');
			darkModeIcon.classList.add('icon-sun');
			localStorage.setItem('darkMode', 'enabled');
		}

		function disableDarkMode() {
			darkModeIcon.classList.remove('icon-sun');
			darkModeIcon.classList.add('icon-moon');
			localStorage.setItem('darkMode', 'disabled');
		}

		darkModeToggle.addEventListener('click', () => {
			const isDarkMode = localStorage.getItem('darkMode') === 'enabled';
			if (isDarkMode) {
				disableDarkMode();
				window.location.reload();
			} else {
				enableDarkMode();
				window.location.reload();
			}
		});
	</script>

	<script>
		document.addEventListener('DOMContentLoaded', () => {
			document.getElementById('markAllRead').addEventListener('click', () => {
				fetch('./modules/ajax/notifications/mark_all_read.php', {
					method: 'POST',
				})
					.then(response => response.json())
					.then(data => {
						if (data.success) {
							document.getElementById('notificationCount').textContent = '0';

							const notificationList = document.getElementById('notificationList');
							notificationList.querySelectorAll('li').forEach(item => {
								item.classList.add('text-muted');
							});
						}
					
					})
					.catch(error => console.error('Error:', error));
			});
		});

	</script>

	<script>
		$(document).ready(function() {
			// Sidebar search functionality
			$('#sidebar-search').on('keyup', function() {
				var searchText = $(this).val().toLowerCase();
				
				// Hide all menu items first
				$('.nav-sidebar .nav-item').hide();
				
				if (searchText === '') {
					// If search is empty, show all items
					$('.nav-sidebar .nav-item').show();
					return;
				}
				
				// Show parent items that contain matching text
				$('.nav-sidebar .nav-item').each(function() {
					var $item = $(this);
					var itemText = $item.text().toLowerCase();
					
					if (itemText.indexOf(searchText) !== -1) {
						$item.show();
						// Show parent nav-item-submenu if exists
						$item.closest('.nav-item-submenu').show();
					}
				});
				
				// Show submenu items that contain matching text
				$('.nav-group-sub .nav-item').each(function() {
					var $item = $(this);
					var itemText = $item.text().toLowerCase();
					
					if (itemText.indexOf(searchText) !== -1) {
						$item.show();
						// Show parent nav-item-submenu
						$item.closest('.nav-item-submenu').show();
					}
				});
			});
		});
	</script>
</body>

</html>

