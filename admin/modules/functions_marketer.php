<?php
require_once '../models/CmsModule.php';
require_once '../models/User.php';
require_once '../includes/MongoDBConnection.php';
$mongoDBConnection = new MongoDBConnection();

$id = new MongoDB\BSON\ObjectID($_SESSION['user_id']);
$user = User::getUserByCondition($mongoDBConnection, ['_id' => $id]);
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

if (empty($_GET['cmd'])) {
	$_GET['cmd'] = $modules[0]['links'];
}

if (!empty($_GET['cmd'])) {
	$cmd = trim($_GET['cmd']);
	if (1) {

		foreach ($modules as $module) {
			if ($module['links'] == $cmd) {
				if ($module['show'] != 1) {
					define('PAGE_INCLUDE', "modules/unauth.php");
					define('PAGE_TITLE', "unauth");
				} else {
					$link = 'modules/' . $module['links'] . '/' . $module['links'] . '.php';
					$name = $module['name'];
					define('PAGE_INCLUDE', $link);
					define('PAGE_TITLE', $name);
				}
				break;
			}

			if (isset($module['sub_module'])) {
				foreach ($module['sub_module'] as $subModule) {
					if ($subModule['links'] == $cmd) {
						if ($subModule['show'] != 1) {
							define('PAGE_INCLUDE', "modules/unauth.php");
							define('PAGE_TITLE', "unauth");
						} else {
							$link = 'modules/' . $module['links'] . '/' . $subModule['links'] . '.php';
							$name = $subModule['name'];
							define('PAGE_INCLUDE', $link);
							define('PAGE_TITLE', $name);
						}
						break 2;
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
