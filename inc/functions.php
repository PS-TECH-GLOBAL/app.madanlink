<?php
function ps_normalize_path($path) {
	return str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
}

function ps_join_paths() {
	$segments = func_get_args();
	$filtered = [];

	foreach ($segments as $index => $segment) {
		if ($segment === null || $segment === '') {
			continue;
		}

		$segment = ps_normalize_path($segment);
		if ($index === 0) {
			$filtered[] = rtrim($segment, DIRECTORY_SEPARATOR);
			continue;
		}

		$filtered[] = trim($segment, DIRECTORY_SEPARATOR);
	}

	return implode(DIRECTORY_SEPARATOR, $filtered);
}

function ps_ensure_directory($path) {
	if ($path === '') {
		return false;
	}

	if (is_dir($path)) {
		return true;
	}

	return @mkdir($path, 0755, true) || is_dir($path);
}

function ps_asset_exists_in_media($relativePath) {
	$relativePath = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath), DIRECTORY_SEPARATOR);
	return is_file(ps_join_paths(MEDIA_ROOT, $relativePath));
}

function ps_media_upload_path($relativePath) {
	$relativePath = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath), DIRECTORY_SEPARATOR);
	$fullPath = ps_join_paths(MEDIA_ROOT, $relativePath);
	ps_ensure_directory(dirname($fullPath));

	return $fullPath;
}

function ps_file_exists_case_insensitive($filepath) {
	if (file_exists($filepath)) {
		return $filepath;
	}

	static $dirCache = [];
	$dir = dirname($filepath);
	$filename = basename($filepath);

	if (!is_dir($dir)) {
		return false;
	}

	if (!isset($dirCache[$dir])) {
		$files = scandir($dir);
		$dirCache[$dir] = [];
		if (is_array($files)) {
			foreach ($files as $file) {
				if ($file !== '.' && $file !== '..') {
					$dirCache[$dir][strtolower($file)] = $file;
				}
			}
		}
	}

	$lowerFilename = strtolower($filename);
	if (isset($dirCache[$dir][$lowerFilename])) {
		return $dir . DIRECTORY_SEPARATOR . $dirCache[$dir][$lowerFilename];
	}

	return false;
}

function ps_get_category_image_url($img) {
	$siteUrl = defined('SITE_URL') ? rtrim(SITE_URL, '/') : '';
	if (!empty($img) && $img !== 'default.png') {
		$localPath = APP_ROOT . '/assets/img/category-img/' . $img;
		$persistentPath = MEDIA_ROOT . '/assets/img/category-img/' . $img;

		if ($resolved = ps_file_exists_case_insensitive($persistentPath)) {
			return $siteUrl . '/assets/img/category-img/' . basename($resolved);
		}
		if ($resolved = ps_file_exists_case_insensitive($localPath)) {
			return $siteUrl . '/assets/img/category-img/' . basename($resolved);
		}
	}
	return $siteUrl . '/assets/img/default.png';
}

function ps_get_product_image_url($img, $skipImage = false) {
	if ($skipImage) {
		return '';
	}
	$siteUrl = defined('SITE_URL') ? rtrim(SITE_URL, '/') : '';
	if (!empty($img) && $img !== 'default.png') {
		$localPath = APP_ROOT . '/assets/img/product-img/' . $img;
		$persistentPath = MEDIA_ROOT . '/assets/img/product-img/' . $img;

		if ($resolved = ps_file_exists_case_insensitive($persistentPath)) {
			return $siteUrl . '/assets/img/product-img/' . basename($resolved);
		}
		if ($resolved = ps_file_exists_case_insensitive($localPath)) {
			return $siteUrl . '/assets/img/product-img/' . basename($resolved);
		}
	}
	return $siteUrl . '/assets/img/no-image.jpg';
}

function ps_is_authenticated() {
	return !empty($_SESSION['auth_user']) && !empty($_SESSION['auth_user']['id']);
}

function ps_get_auth_user() {
	return $_SESSION['auth_user'] ?? null;
}

function ps_is_public_route($scriptName) {
	$publicRoutes = [
		'login.php',
		'logout.php',
		'forgot-password.php',
		'reset-password.php',
		'setup-check.php',
	];

	return in_array($scriptName, $publicRoutes, true);
}

function ps_is_json_request() {
	$acceptHeader = $_SERVER['HTTP_ACCEPT'] ?? '';
	$requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
	$scriptName = basename($_SERVER['PHP_SELF'] ?? '');
	$scriptDir = trim(str_replace('\\', '/', dirname($_SERVER['PHP_SELF'] ?? '')), '/');

	if (stripos($acceptHeader, 'application/json') !== false) {
		return true;
	}

	if (strcasecmp($requestedWith, 'XMLHttpRequest') === 0) {
		return true;
	}

	if (basename($scriptDir) === 'inc') {
		return true;
	}

	return in_array($scriptName, ['bulk-delete.php'], true);
}

function ps_login_user($user) {
	session_regenerate_id(true);
	$_SESSION['auth_user'] = [
		'id' => (int) ($user['id'] ?? 0),
		'name' => $user['name'] ?? '',
		'email' => $user['email'] ?? '',
		'status' => (int) ($user['status'] ?? 0),
	];
}

function ps_update_auth_user($user) {
	if (!ps_is_authenticated()) {
		return;
	}

	$_SESSION['auth_user'] = [
		'id' => (int) ($user['id'] ?? 0),
		'name' => $user['name'] ?? '',
		'email' => $user['email'] ?? '',
		'status' => (int) ($user['status'] ?? 0),
	];
}

function ps_logout_user() {
	unset($_SESSION['auth_user']);
}

function ps_build_login_redirect() {
	$requestUri = $_SERVER['REQUEST_URI'] ?? 'index.php';
	return 'login.php?redirect=' . rawurlencode($requestUri);
}

function ps_sanitize_redirect_target($target) {
	$target = trim((string) $target);

	if ($target === '') {
		return 'index.php';
	}

	if (preg_match('/^[a-z][a-z0-9+\-.]*:/i', $target)) {
		return 'index.php';
	}

	if (strpos($target, '//') === 0) {
		return 'index.php';
	}

	if ($target[0] !== '/' && $target[0] !== '?') {
		$target = ltrim($target, './');
	}

	if (strpos($target, 'login.php') !== false || strpos($target, 'logout.php') !== false) {
		return 'index.php';
	}

	return $target;
}

function ps_require_login() {
	if (ps_is_authenticated()) {
		return;
	}

	if (ps_is_json_request()) {
		http_response_code(401);
		header('Content-Type: application/json');
		echo json_encode([
			'success' => false,
			'message' => 'Authentication required',
			'login_url' => ps_build_login_redirect()
		]);
		exit;
	}

	header('Location: ' . ps_build_login_redirect());
	exit;
}

//alertify...
function toast($side){
	if(isset($_SESSION['toast'])){
		if(!isset($_SESSION['toast']['duration'])){
			$_SESSION['toast']['duration'] = 10; //In seconds...
		}

		if(isset($_SESSION['toast']['type'])){
			$type = $_SESSION['toast']['type'];
		}else{
			$type = "";
		}

		if($_SESSION['toast']['msg'] != ""){
			if($side==1){
				if($type=='alert'){
					$toastMsg ="<script>ps_alertify('".$_SESSION['toast']['msg']."');</script>";
				}elseif($type=='success'){
					$toastMsg ="<script>alertify.success('".$_SESSION['toast']['msg']."',".$_SESSION['toast']['duration'].");</script>";
				}elseif($type=='error'){
					$toastMsg ="<script>alertify.error('".$_SESSION['toast']['msg']."',".$_SESSION['toast']['duration'].");</script>";
				}elseif($type=='warning'){
					$toastMsg ="<script>alertify.warning('".$_SESSION['toast']['msg']."',".$_SESSION['toast']['duration'].");</script>";
				}else{
					$toastMsg ="<script>alertify.message('".$_SESSION['toast']['msg']."',".$_SESSION['toast']['duration'].");</script>";
				}
			}else{
				$toastMsg = "<script> Materialize.toast('".$_SESSION['toast']['msg']."', 5000);</script>";
			}

			$_SESSION['toast']['msg'] = "";
			unset($_SESSION['toast']['type']);
			unset($_SESSION['toast']['duration']);
			return $toastMsg;
		}
	}
}

//page names...
function page_name($param){
	$arr = array(
		1=> 'Home',
		2=> 'About',
		3=> 'Contact',
		4=> 'Our Team',
		5=> 'FAQs',
		6=> 'Privacy & Policy',
		7=> 'Terms & Conditions',
		8=> 'Return Policy'
	);

	if($param==0){
		return $arr;
	}else{
		return $arr[$param];
	}
}

//Cms Pages
function cms_types($id){
	$cmsType = array(
		1=>'Alternate Sections - About Us',
		2=>'Counter Section - About Us',
	);

	if($id==0){
		return $cmsType;
	}else{
		return $cmsType[$id];
	}
}

//banner location...
function banner_location($location){
	$arr = array(
		1=> 'Home Page Slider Banner',
	);

	if($location ==0){
		return $arr;
	}else{
		return $arr[$location];
	}
}

//order status...
function ps_order_status($orderId){
	$arr = array(
		1 => 'Cancelled',
		2 => 'Ordered',
		3 => 'Packed',
		4 => 'Shipped',
		5 => 'Delivered',
	);
	if($orderId ==0){
		return $arr;
	}else{
		return $arr[$orderId];
	}
}

function ps_star_rating($rating) {
	$rating = round($rating * 2) / 2; // Round to the nearest 0.5
    $rating = min(round($rating * 2) / 2, 5); // Ensure the rating is capped at 5
    
    $fullStar = '<i class="fa fa-star"></i>';
    $halfStar = '<i class="fa fa-star-half-stroke"></i>';
    $emptyStar = '<i class="fa-regular fa-star empty-star"></i>';

    $stars = '';

    // Add full stars
    for ($i = 0; $i < floor($rating); $i++) {
        $stars .= $fullStar;
    }

    // Add half star if applicable
    if ($rating - floor($rating) >= 0.5) {
        $stars .= $halfStar;
    }

    // Add remaining empty stars
    for ($i = ceil($rating); $i < 5; $i++) {
        $stars .= $emptyStar;
    }

    return $stars;
}

function ps_generate_invoice_number($orderId, $prefix){
	$invoiceId = str_pad($orderId, 7, '0', STR_PAD_LEFT);
    $invoiceNum = $prefix.$invoiceId;

    return $invoiceNum;
}


/*ps secure functions*/
function ps_secure_number($param){
	//remove vulnerable params...
	$param = str_replace('"', "\"", str_replace("'", '\'', str_replace('</script>', '', str_replace('<script>', '', $param))));

	if(is_numeric($param)==true){
		return true;
	}else{
		return false;
	}
}


function ps_secure_string($param){
	//remove vulnerable params...
	$param = str_replace('"', "\"", str_replace("'", '`', str_replace('</script>', '', str_replace('<script>', '', $param))));

	return $param;
}

function ps_show_string($param){
	//remove vulnerable params...
	$param = str_replace("`", "'", (string) ($param ?? ""));

	return $param;
}

function ps_nullable_phone_sql($phone) {
	$digits = preg_replace("/\\D+/", "", trim((string) ($phone ?? "")));
	return $digits !== "" ? "'" . $digits . "'" : "NULL";
}


function ps_url_encode($param){
	$param = preg_replace("/[^a-zA-Z0-9 ]+/", "", $param);//it will return alpha numeric string with whitespace...
	$param = preg_replace("/\s+/", " ", $param); //remove multiple whitespace...
	$param = trim(strtolower($param));
	$url = str_replace(" ", "-", $param);

	return $url;
}

function ps_send_sms($phone, $txt){
	if($_SESSION['general']['sms_gateway']==1){
		//datagenit
		$senderId = $_SESSION['general']['senderid_2'];
		$auth= $_SESSION['general']['apikey_2'];
		$hostUrl = 'https://global.datagenit.com/API/sms-api.php?auth='.$auth.'&msisdn='.$phone.'&senderid='.$senderId.'&message='.$txt.'';  // API URL

		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $hostUrl);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
		curl_setopt($ch, CURLOPT_POST, 0);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
		curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_ANY);
		//curl_setopt($ch, CURLOPT_USERPWD, "$username:$password");
		$response = curl_exec($ch);
		curl_close($ch);
	}else{
		$apiKey = urlencode($_SESSION['general']['apikey_1']);
		$sender = urlencode($_SESSION['general']['senderid_1']);
		$message = rawurlencode($txt);
		 
		$data = array('apikey' => $apiKey, 'numbers' => $phone, 'sender' => $sender, 'message' => $message);

		$ch = curl_init('https://api.textlocal.in/send/');
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		$response = curl_exec($ch);
		curl_close($ch);
	}

	return $response;
}

function ps_str_clean($str, $num=0) {
	$str = trim($str);
	$str = str_replace(' ', '', $str);
	$str = preg_replace('/[^A-Za-z\-]/', '', $str);
	$str = strtolower($str);

	if($num != 0){
		$str = substr($str, 0, $num);
	}

	return $str;
}

//export csv function...
function ps_create_csv($arr, $download=0){
	$fileName = rand(11111,99999).time().'.csv';
	$fileNameWithPath = '../media/files/export-data/'.$fileName;
	
    if (count($arr)>0){
	    $df = fopen($fileNameWithPath, 'w');
	    foreach ($arr as $row) {
	       fputcsv($df, $row, ',', '"', '\\');
	    }

	    if($download==1){
	       header ("Content-Type: ".filetype($fileNameWithPath));
	       header ("Content-Length: ".filesize($fileNameWithPath));
	       header ("Content-Disposition: attachment; filename=".$fileName);
	       readfile($fileNameWithPath);
	    }
	    fclose($df);
   		return true;
    }else{
    	return false;
    }
}


//deal type...
function ps_deal_type($type){
	$arr = array(
		1 => 'Rent',
		2 => 'Buy',
		3 => 'Managed'
	);

	if($type == 0){
		return $arr;
	}else{
		return $arr[$type];
	}
}

//deal type...
function ps_furnishing_type($type){
	$arr = array(
		1 => 'Fully Furnished',
		2 => 'Semi Furnished',
		3 => 'Bare shell',
		4 => 'Warm shell',
		5 => 'Built to Suit',
	);

	if($type == 0){
		return $arr;
	}else{
		return $arr[$type];
	}
}


function ps_indian_num_format($number) {
    // Convert the number to string if it's not already
    $number = (string)$number;

    // Split the number into two parts: before and after the decimal point
    if (strpos($number, '.') !== false) {
        list($integerPart, $decimalPart) = explode('.', $number, 2);
    } else {
        $integerPart = $number;
        $decimalPart = '';
    }

    // Format the integer part in Indian number format
    $lastThreeDigits = substr($integerPart, -3);
    $remainingDigits = substr($integerPart, 0, -3);
    if (strlen($remainingDigits) > 0) {
        $remainingDigits = preg_replace("/\B(?=(\d{2})+(?!\d))/", ",", $remainingDigits);
        $formattedNumber = $remainingDigits . ',' . $lastThreeDigits;
    } else {
        $formattedNumber = $lastThreeDigits;
    }

    // Add the decimal part back if it exists
    if ($decimalPart !== '') {
        $formattedNumber .= '.' . $decimalPart;
    }

    return $formattedNumber;
}

function generateSKU($prefix = '') {
    // Characters allowed in SKU
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $sku = '';
    
    // Generate 8 random characters
    for ($i = 0; $i < 8; $i++) {
        $sku .= $characters[random_int(0, strlen($characters) - 1)];
    }

    // Optionally add a prefix (like "PRD-" or "SKU-")
    return strtoupper($prefix . $sku);
}

function ps_parse_csv_lines($lines) {
	return array_map(function ($line) {
		return str_getcsv((string) $line, ',', '"', '\\');
	}, $lines);
}

function ps_ensure_invoice_schema($conn, $tblPrefix = 'ps_') {
	static $checked = false;
	if ($checked || !$conn) {
		return;
	}
	$checked = true;

	$table = $tblPrefix . 'invoices';
	$columns = [
		'packing_amount' => "DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `discount_amount`",
		'bc_sc_amount' => "DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `packing_amount`",
	];

	foreach ($columns as $col => $definition) {
		$safeCol = mysqli_real_escape_string($conn, $col);
		$checkRes = mysqli_query($conn, "SHOW COLUMNS FROM `$table` LIKE '$safeCol'");
		if ($checkRes && mysqli_num_rows($checkRes) === 0) {
			mysqli_query($conn, "ALTER TABLE `$table` ADD COLUMN `$col` $definition");
		}
	}
}

function ps_format_print_num($value) {
	$num = floatval($value);
	$formatted = number_format($num, 2, '.', '');
	if (strpos($formatted, '.') !== false) {
		$formatted = rtrim(rtrim($formatted, '0'), '.');
	}
	return $formatted === '-0' ? '0' : $formatted;
}

function ps_ensure_password_reset_schema($conn, $tblPrefix = 'ps_') {
	static $checked = false;
	if ($checked || !$conn) {
		return;
	}
	$checked = true;

	$table = $tblPrefix . 'password_resets';
	$sql = "CREATE TABLE IF NOT EXISTS `$table` (
		`id` INT NOT NULL AUTO_INCREMENT,
		`user_id` INT NOT NULL,
		`token_hash` VARCHAR(64) NOT NULL,
		`expires_at` DATETIME NOT NULL,
		`used_at` DATETIME NULL DEFAULT NULL,
		`created_at` DATETIME NOT NULL,
		PRIMARY KEY (`id`),
		KEY `idx_token_hash` (`token_hash`),
		KEY `idx_user_id` (`user_id`)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
	mysqli_query($conn, $sql);
}