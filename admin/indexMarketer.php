<?php
require("../includes/sessMarketer.php");
require("modules/functions_marketer.php");
require("modules/upload.php");
require_once '../models/User.php';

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
	<!-- <link href="assets/css/all.min.css" rel="stylesheet" type="text/css"> -->
	<!-- <link id="themeStyle" href="assets/css/light.css" rel="stylesheet" type="text/css"> -->

	<!-- <link id="themeStyle" rel="stylesheet" href="assets/css/light.css"> -->

	<link href="assets/css/custom.css" rel="stylesheet" type="text/css">
	<script src="assets/js/main/jquery.min.js"></script>
	<!-- ssss -->
	<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

	<!-- <link href="assets/DataTables/datatables.min.css" rel="stylesheet"> -->
	<!-- <script src="assets/DataTables/datatables.min.js"></script> -->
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
	<script src="assets/js/plugins/editors/summernote/summernote.min.js"></script>
	<link href="assets/summernote/summernote.css" rel="stylesheet">
	<script src="assets/summernote/summernote.js"></script>
	<script src="assets/js/plugins/forms/validation/validate.min.js"></script>

	<!-- <script src="assets/js/plugins/uploaders/fileinput/plugins/sortable.min.js"></script> -->
	<script src="assets/js/plugins/uploaders/fileinput/fileinput.min.js"></script>


	<script src="assets/js/demo_pages/uploader_bootstrap.js"></script>

	<!-- google maps -->
	<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyBXZtXZeyYHIcqTL0AV7XDKlcOzSuIVwx8"></script>

	<script src="assets/js/tokenfield.min.js"></script>
	<script src="assets/js/demo_pages/form_floating_labels.js"></script>


	<script src="assets/js/plugins/forms/selects/select2.min.js"></script>
	<script src="assets/js/app.js"></script>
	<script src="assets/js/demo_pages/form_floating_labels.js"></script>
	<!-- /theme JS files -->
	<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>



	<script src="assets/js/demo_charts/echarts/dark/pies/pie_basic.js"></script>


	<script type="text/javascript">
		$(document).ready(function () {
			$('.summernote').summernote({
				height: 300,
				placeholder: 'اكتب النص هنا...',
				toolbar: [
					['style', ['bold', 'italic', 'underline', 'clear']],
					['font', ['strikethrough', 'superscript', 'subscript']],
					['fontsize', ['fontsize']],
					['color', ['color']],
					['para', ['ul', 'ol', 'paragraph']],
					['height', ['height']],
					['insert', ['picture', 'video', 'link', 'hr']],
					['misc', ['fullscreen', 'codeview', 'help']]
				],
				callbacks: {
					onImageUpload: function (files) {
						let editor = $(this);
						uploadImage(files[0], editor);
					},
					onMediaDelete: function (target) {
						deleteImage(target[0].src);
					}
				}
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
				data: {
					'id': x
				},
				url: "modules/ajax/categories/ajax_categories.php",
				success: function (response) {
					if (response.length === 0) {
						return; // Do not append anything if response is empty
					}

					var options = '';
					for (var i = 0; i < response.length; i++) {
						var id = response[i]._id.$oid;
						var name = response[i].name.AR;
						options += '<option value="' + id + '">' + name + '</option>';
					}

					// Create a new dropdown for the next category depth
					var newDropdownHtml = '<div id="categories_' + (y + 1) + '">\
					<div class="form-group row">\
						<label class="d-block col-sm-3">صنف</label>\
						<div class="col-sm-9">\
							<select class="form-control form-control-select2" name="category_id[]" onchange="AppendCategory(this.value,' + (y + 1) + ')">\
								<option value="">اختر صنف</option>' + options + '\
							</select>\
						</div>\
					</div>\
				</div>';

					$("#categories_" + y).append(newDropdownHtml);

					// Reinitialize select2 on the newly added dropdown
					var newSelectElement = $('#categories_' + (y + 1)).find('.form-control-select2');
					if ($.fn.select2) {
						newSelectElement.select2({
							dropdownParent: $('#add_popup'), // Ensure dropdown appears correctly within the modal
							width: '100%' // Adjust width to fit container
						});
					} else {
						console.log('Select2 is not available.');
					}
				}
			});
		}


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
		<a class="navbar-brand d-flex align-items-center" href="#">
				<img src="../images/system/logo.png" alt="Logo" class="mr-2" style="width: 80px; height: 20px;">
				
			</a>
		<div class="collapse navbar-collapse order-2 order-lg-1" id="navbar-mobile">
			<?php
			$id = new MongoDB\BSON\ObjectID($_SESSION['user_id']);
			$user = User::getUserByCondition($mongoDBConnection, ['_id' => $id]);
			$user = $user[0];
			?>
		</div>

		<ul class="navbar-nav flex-row order-1 order-lg-2 flex-1 flex-lg-0 justify-content-end align-items-center">
			<li class="nav-item dropdown dropdown-user h-100">
				<a href="#" class="navbar-nav-link dropdown-toggle d-inline-flex align-items-center h-100 px-2"
					data-toggle="dropdown" aria-expanded="false">
				
					<span
						class="d-none d-lg-inline-block ml-2 font-weight-semibold"><?php echo htmlspecialchars($user->name); ?></span>
				</a>

				<div class="dropdown-menu dropdown-menu-right shadow-sm">

					<a href="#" id="darkModeToggle" class="dropdown-item">
						<i id="darkModeIcon" class="icon-contrast mr-2"></i> تغيير الوضع
					</a>

					<a href="logout_influencer.php" class="dropdown-item">
						<i class="icon-switch2 mr-2"></i> تسجيل الخروج
					</a>
				</div>
			</li>
		</ul>
	</div>


	<!-- /main navbar -->

	<!-- Page content -->
	<div class="page-content">

		<!-- Main sidebar -->
		<!-- <div class="sidebar sidebar-light sidebar-main sidebar-expand-lg">

			<div class="sidebar-content">
				<div class="sidebar-section sidebar-user my-1">
					<div class="sidebar-section-body">
						<div class="media">




							<div class="media-body">
								<div class="font-weight-semibold"><a href="indexMarketer.php"
										class="text-body"><?php print $user->name; ?></a></div>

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
					<ul class="nav nav-sidebar" data-nav-type="accordion">
						<?php
						$modules =
							[
								[
									"edit" => 1,
									"add" => 1,
									"update" => 1,
									"delete" => 1,
									"name" => "حسابي",
									"links" => "dashboard_influencer",
									"show" => "1",
									"icon" => "icon-grid5",
									"status" => 1
								]
							];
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
										<a href="indexMarketer.php?cmd=<?php echo $moduleLink; ?>"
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
														<a href="indexMarketer.php?cmd=<?php echo $subModuleLink; ?>"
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

		</div> -->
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


</body>

</html>