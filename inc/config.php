<?php
$configOverrides = [];
$configOverrideFile = __DIR__ . '/config.local.php';
if (is_file($configOverrideFile)) {
	$configOverrides = require $configOverrideFile;
	if (!is_array($configOverrides)) {
		$configOverrides = [];
	}
}

function config_value($key, $default = null)
{
	global $configOverrides;

	$envValue = getenv($key);
	if ($envValue !== false && $envValue !== '') {
		return $envValue;
	}

	if (array_key_exists($key, $configOverrides)) {
		return $configOverrides[$key];
	}

	return $default;
}

function config_bool($key, $default = false){
    
	$value = config_value($key, null);
	if ($value === null) {
		return $default;
	}

	return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $default;
}

$appDebug = config_bool('APP_DEBUG', false);
ini_set('display_errors', $appDebug ? '1' : '0');
ini_set('display_startup_errors', $appDebug ? '1' : '0');
error_reporting($appDebug ? E_ALL : (E_ALL & ~E_NOTICE & ~E_DEPRECATED));

$appTimezone = config_value('APP_TIMEZONE', 'Asia/Kolkata');
date_default_timezone_set($appTimezone);
$now = date('Y-m-d H:i:s');
$today = date('Y-m-d');
$tblPrefix = config_value('DB_TABLE_PREFIX', 'ps_');
$menu = 'home';

if (!headers_sent()) {
	header('Content-type: text/html; charset=UTF-8');
	header('X-Content-Type-Options: nosniff');
	header('X-Frame-Options: SAMEORIGIN');
	header('Referrer-Policy: strict-origin-when-cross-origin');
}

$linkPrefix = "";
if (isset($_SERVER['PHP_SELF']) && strpos($_SERVER['PHP_SELF'], 'user') !== false) {
	$linkPrefix = "../";
}

define('HASH_KEY', config_value('APP_HASH_KEY', 'change-this-secret-key'));
define('APP_ROOT', dirname(__DIR__));

function detect_scheme()
{
	if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
		$forwarded = strtolower(trim(explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'])[0]));
		if (in_array($forwarded, ['http', 'https'], true)) {
			return $forwarded;
		}
	}

	if (
		(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
		(isset($_SERVER['SERVER_PORT']) && (string) $_SERVER['SERVER_PORT'] === '443')
	) {
		return 'https';
	}

	return 'http';
}

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
	ini_set('session.use_strict_mode', '1');
	ini_set('session.use_only_cookies', '1');
	session_set_cookie_params([
		'lifetime' => 0,
		'path' => '/',
		'secure' => (detect_scheme() === 'https'),
		'httponly' => true,
		'samesite' => 'Lax',
	]);
	session_start();
} elseif (PHP_SAPI === 'cli' && session_status() === PHP_SESSION_NONE) {
	@session_start();
}

function detect_base_path()
{
	if (PHP_SAPI === 'cli' || empty($_SERVER['SCRIPT_NAME'])) {
		return '';
	}

	$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
	if ($scriptDir === '/' || $scriptDir === '\\' || $scriptDir === '.') {
		return '';
	}

	// Remove common subdirectories where API or asset scripts might reside
	$scriptDir = preg_replace('/\/(inc|src|api)(\/.*)?$/i', '', $scriptDir);

	if ($scriptDir === '/' || $scriptDir === '\\' || $scriptDir === '') {
		return '';
	}

	return rtrim($scriptDir, '/');
}

function detect_app_url()
{
	$configuredUrl = config_value('APP_URL', '');
	if ($configuredUrl !== '') {
		return rtrim($configuredUrl, '/');
	}

	$host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
	return detect_scheme() . '://' . $host . detect_base_path();
}

define('SITE_URL', detect_app_url());

$defaultMediaRoot = APP_ROOT;
$mediaRoot = config_value('MLI_MEDIA_PATH', $defaultMediaRoot);
$mediaRoot = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $mediaRoot), DIRECTORY_SEPARATOR);
define('MEDIA_ROOT', $mediaRoot);

require_once __DIR__ . '/functions.php';

// Ensure upload directories exist before any media operation runs.
ps_ensure_directory(MEDIA_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img');
ps_ensure_directory(MEDIA_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'category-img');
ps_ensure_directory(MEDIA_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'product-img');


function ps_is_local_environment()
{
	$configuredEnv = strtolower((string) config_value('APP_ENV', ''));
	if ($configuredEnv === 'local') {
		return true;
	}
	if ($configuredEnv === 'production') {
		return false;
	}

	if (PHP_SAPI === 'cli') {
		return true;
	}

	$rawHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''));
	$host = preg_replace('/:\d+$/', '', trim($rawHost));
	if ($host === '' || in_array($host, ['localhost', '127.0.0.1', '::1', '[::1]'], true)) {
		return true;
	}

	return (bool) preg_match('/\.(local|test|localhost)$/i', $host);
}

$isLocalEnv = ps_is_local_environment();

if ($isLocalEnv) {
	$DBhostName = config_value('DB_HOST', '127.0.0.1');
	$DBuserName = config_value('DB_USER', 'root');
	$DBpassword = config_value('DB_PASS', '');
	$DBdatabase = config_value('DB_NAME', 'mli_soft_live');
	$dbPort = (int) config_value('DB_PORT', 3306);
} else {
	$DBhostName = config_value('DB_HOST', 'localhost');
	$DBuserName = config_value('DB_USER', '');
	$DBpassword = config_value('DB_PASS', '');
	$DBdatabase = config_value('DB_NAME', '');
	$dbPort = (int) config_value('DB_PORT', 3306);
}

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @mysqli_connect($DBhostName, $DBuserName, $DBpassword, $DBdatabase, $dbPort);

if ($conn === false) {
	$dbError = mysqli_connect_error();
	error_log('MLI Soft DB connection failed (' . ($isLocalEnv ? 'local' : 'production') . '): ' . $dbError);

	if (PHP_SAPI !== 'cli') {
		http_response_code(503);
		if (ps_is_json_request()) {
			if (!headers_sent()) {
				header('Content-Type: application/json; charset=UTF-8');
			}
			echo json_encode([
				'success' => false,
				'message' => $appDebug ? ('Database connection failed: ' . $dbError) : 'Database service unavailable. Please check database configuration.'
			]);
		} else {
			echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Database Error</title></head>'
				. '<body style="font-family:system-ui,sans-serif;background:#0f172a;color:#e2e8f0;padding:2rem;">'
				. '<h2>Database connection error</h2>'
				. '<p>' . htmlspecialchars($appDebug ? $dbError : 'Unable to connect to the database. Please check server database configuration.') . '</p>'
				. '</body></html>';
		}
		exit();
	}
} else {
	mysqli_set_charset($conn, 'utf8mb4');
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$currentScript = basename($_SERVER['PHP_SELF'] ?? '');
if (PHP_SAPI !== 'cli' && $conn && !ps_is_public_route($currentScript)) {
	ps_require_login();
}
