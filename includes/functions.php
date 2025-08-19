<?php
if (!empty($_GET['cmd'])) {
	$cmd = $_GET['cmd'];
} else {
	$cmd = 'home';
}
chk_security($cmd);
function chk_security($cmd)
{

	switch ($cmd) {
		case "products":
			define('PAGE_INCLUDE', "products.php");
			define('PAGE_TITLE', "Products");
			break;
		case "categories":
			define('PAGE_INCLUDE', "categories.php");
			define('PAGE_TITLE', "Categories");
			break;

		case "emplyees":
			define('PAGE_INCLUDE', "emplyees.php");
			define('PAGE_TITLE', "الموظفين");
			break;

		case "test":
			die();
			define('PAGE_INCLUDE', "home_test.php");
			define('PAGE_TITLE', "test");
			break;

		default:
			define('PAGE_INCLUDE', "index.php");
			define('PAGE_TITLE', "Index");
	}
}
function br2nl($string)
{
	return preg_replace('/\<br(\s*)?\/?\>/i', "", $string);
}
?>