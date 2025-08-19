<?php
require_once '../models/CmsModule.php';
require_once '../models/Admin.php';
require_once '../includes/MongoDBConnection.php';
$mongoDBConnection = new MongoDBConnection();

$id = new MongoDB\BSON\ObjectID($_SESSION['admin_id']);
$section = Admin::getAdminByCondition($mongoDBConnection, ['_id' => $id]);
if (empty($_GET['cmd'])) {
	$_GET['cmd'] = $section['modules'][0]['links'];
}

if (!empty($_GET['cmd'])) {
	$cmd = trim($_GET['cmd']);
	if (1) {

		foreach ($section->modules as $module) {
			// تحقق من الرابط الأساسي
			if ($module['links'] == $cmd) {
				if ($module['show'] != 1) {
					define('PAGE_INCLUDE', "modules/unauth.php");
					define('PAGE_TITLE', "unauth");
				} else {
					// إذا كان الرابط يطابق الرابط الأساسي (مثل pages)
					$link = 'modules/' . $module['links'] . '/' . $module['links'] . '.php';
					$name = $module['name'];
					define('PAGE_INCLUDE', $link);
					define('PAGE_TITLE', $name);
				}
				break;
			}
			if (isset($module['sub_link']) && $module['sub_link'] == $cmd) {
				if ($module['show'] != 1) {
					define('PAGE_INCLUDE', "modules/unauth.php");
					define('PAGE_TITLE', "unauth");
				} else {
					$link = 'modules/' . $module['links'] . '/' . $module['sub_link'] . '.php';
					$name = $module['name'];
					define('PAGE_INCLUDE', $link);
					define('PAGE_TITLE', $name);
				}
				break;
			}
			// تحقق من وجود sub_module والتعامل معها
			if (isset($module['sub_module'])) {
				foreach ($module['sub_module'] as $subModule) {
					if ($subModule['links'] == $cmd) {
						if ($subModule['show'] != 1) {
							define('PAGE_INCLUDE', "modules/unauth.php");
							define('PAGE_TITLE', "unauth");
						} else {
							// إذا كان الرابط يطابق sub_link (مثل ads.php)
							$link = 'modules/' . $module['links'] . '/' . $subModule['links'] . '.php';
							$name = $subModule['name'];
							define('PAGE_INCLUDE', $link);
							define('PAGE_TITLE', $name);
						}
						break 2; // الخروج من كلا الحلقات
					}
				}
			}



			// if (!isset($_POST['edit'])) {
			// 	if ($module->edit != 1) {
			// 		define('PAGE_INCLUDE', "modules/unauth.php");
			// 		define('PAGE_TITLE', "unauth");
			// 	}
			// }
			// if (!isset($_POST['add'])) {
			// 	if ($module->add != 1) {
			// 		define('PAGE_INCLUDE', "modules/unauth.php");
			// 		define('PAGE_TITLE', "unauth");
			// 	}
			// }
			// if (!isset($_POST['delete'])) {
			// 	if ($module->delete != 1) {
			// 		define('PAGE_INCLUDE', "modules/unauth.php");
			// 		define('PAGE_TITLE', "unauth");
			// 	}
			// }
		}
	}
}
// else {

// 	define('PAGE_INCLUDE', "modules/categories/categories.php");
// 	define('PAGE_TITLE', "لوحة التحكم");
// }
function br2nl_custom($string)
{
	return preg_replace('/\<br(\s*)?\/?\>/i', "", $string);
}
