<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

$i18n = [
	'pl' => [
		'method_not_allowed' => 'Niedozwolona metoda. Uzyj POST.',
		'missing_payload' => 'Brak payload JSON.',
		'invalid_payload' => 'Niepoprawny payload JSON.',
		'required_fields' => 'Wymagane sa pola blueprint, destination i db_name.',
		'invalid_db_name' => 'Niepoprawna nazwa bazy danych. Dozwolone: litery, cyfry, _ oraz -.',
		'invalid_url' => 'Niepoprawny URL strony.',
		'missing_db_defaults' => 'Brak domyslnych danych DB w .env (DB_USER, DB_PASS, DB_HOST).',
		'blueprint_not_found' => 'Nie znaleziono pliku blueprint.',
		'outside_root' => 'Sciezka blueprint jest poza katalogiem projektu.',
		'wp_not_found' => 'Nie znaleziono komendy wp w systemie.',
		'wp_command_failed' => 'Komenda wp blueprint install nie powiodla sie.',
		'installed_to' => 'Blueprint zainstalowany do ',
		'installed_at_url' => 'Blueprint zainstalowany pod adresem ',
	],
	'en' => [
		'method_not_allowed' => 'Method not allowed. Use POST.',
		'missing_payload' => 'Missing JSON payload.',
		'invalid_payload' => 'Invalid JSON payload.',
		'required_fields' => 'blueprint, destination and db_name are required.',
		'invalid_db_name' => 'Invalid database name. Allowed: letters, numbers, _ and -.',
		'invalid_url' => 'Invalid site URL.',
		'missing_db_defaults' => 'Missing default DB credentials in .env (DB_USER, DB_PASS, DB_HOST).',
		'blueprint_not_found' => 'Blueprint file not found.',
		'outside_root' => 'Blueprint path is outside the project root.',
		'wp_not_found' => 'wp command not found in the system.',
		'wp_command_failed' => 'wp blueprint install command failed.',
		'installed_to' => 'Blueprint installed to ',
		'installed_at_url' => 'Blueprint installed at ',
	],
];

$raw = file_get_contents('php://input');
$data = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : null;
$lang = is_array($data) && (($data['lang'] ?? '') === 'en') ? 'en' : 'pl';

/**
 * Resolve translated server message.
 */
function tr(array $i18n, string $lang, string $key): string
{
	return $i18n[$lang][$key] ?? $i18n['en'][$key] ?? $key;
}

/**
 * Send a JSON response and stop execution.
 */
function json_response(int $statusCode, array $payload): never
{
	http_response_code($statusCode);
	echo json_encode($payload, JSON_UNESCAPED_SLASHES);
	exit;
}

/**
 * Lightweight .env parser for KEY=VALUE lines.
 */
function load_env_file(string $filePath): array
{
	if (!is_file($filePath) || !is_readable($filePath)) {
		return [];
	}

	$lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
	if (!is_array($lines)) {
		return [];
	}

	$result = [];
	foreach ($lines as $line) {
		$trimmed = trim($line);
		if ($trimmed === '' || str_starts_with($trimmed, '#')) {
			continue;
		}

		$parts = explode('=', $trimmed, 2);
		if (count($parts) !== 2) {
			continue;
		}

		$key = trim($parts[0]);
		$value = trim($parts[1]);
		$value = trim($value, " \t\n\r\0\x0B\"'");

		if ($key !== '') {
			$result[$key] = $value;
		}
	}

	return $result;
}

/**
 * Resolve environment variable from process env first, then .env map.
 */
function env_value(array $envMap, string $key, string $default = ''): string
{
	$processValue = getenv($key);
	if ($processValue !== false) {
		return trim((string) $processValue);
	}

	if (isset($envMap[$key])) {
		return trim((string) $envMap[$key]);
	}

	return $default;
}

/**
 * Convert an absolute filesystem path under project root to a public URL.
 */
function path_to_public_url(string $projectRoot, string $absolutePath): ?string
{
	$normalize = static function (string $path): string {
		return str_replace('\\', '/', $path);
	};

	$root = rtrim($normalize($projectRoot), '/');
	$absolute = rtrim($normalize($absolutePath), '/');

	if (strpos($absolute, $root . '/') !== 0 && $absolute !== $root) {
		return null;
	}

	$relative = ltrim(substr($absolute, strlen($root)), '/');
	$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
	$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

	$scriptName = $_SERVER['SCRIPT_NAME'] ?? '/install.php';
	$baseDir = str_replace('\\', '/', dirname($scriptName));
	$baseDir = ($baseDir === '/' || $baseDir === '.') ? '' : '/' . trim($baseDir, '/');

	$urlPath = $baseDir . '/' . $relative;
	$urlPath = '/' . ltrim($urlPath, '/');

	return $scheme . '://' . $host . $urlPath;
}

/**
 * Compose default site URL from request domain and destination input path.
 */
function compose_default_site_url(string $destinationInput): string
{
	$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
	$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
	$path = ltrim(str_replace('\\', '/', trim($destinationInput)), '/');

	return $scheme . '://' . $host . '/' . $path;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
	json_response(405, [
		'success' => false,
		'message' => tr($i18n, $lang, 'method_not_allowed')
	]);
}

if ($raw === false || trim($raw) === '') {
	json_response(400, [
		'success' => false,
		'message' => tr($i18n, $lang, 'missing_payload')
	]);
}

if (!is_array($data)) {
	json_response(400, [
		'success' => false,
		'message' => tr($i18n, $lang, 'invalid_payload')
	]);
}

$blueprint = isset($data['blueprint']) ? trim((string) $data['blueprint']) : '';
$destinationInput = isset($data['destination']) ? trim((string) $data['destination']) : '';
$siteUrlInput = isset($data['url']) ? trim((string) $data['url']) : '';
$dbName = isset($data['db_name']) ? trim((string) $data['db_name']) : '';

if ($blueprint === '' || $destinationInput === '' || $dbName === '') {
	json_response(422, [
		'success' => false,
		'message' => tr($i18n, $lang, 'required_fields')
	]);
}

if (!preg_match('/^[A-Za-z0-9_-]+$/', $dbName)) {
	json_response(422, [
		'success' => false,
		'message' => tr($i18n, $lang, 'invalid_db_name')
	]);
}

$siteUrl = $siteUrlInput !== '' ? $siteUrlInput : compose_default_site_url($destinationInput);
if (filter_var($siteUrl, FILTER_VALIDATE_URL) === false) {
	json_response(422, [
		'success' => false,
		'message' => tr($i18n, $lang, 'invalid_url')
	]);
}

$projectRoot = __DIR__;
$env = load_env_file($projectRoot . DIRECTORY_SEPARATOR . '.env');

$dbUser = env_value($env, 'DB_USER', env_value($env, 'WP_BLUEPRINT_DB_USER', ''));
$dbPass = env_value($env, 'DB_PASS', env_value($env, 'WP_BLUEPRINT_DB_PASS', ''));
$dbHost = env_value($env, 'DB_HOST', env_value($env, 'WP_BLUEPRINT_DB_HOST', ''));

if ($dbUser === '' || $dbPass === '' || $dbHost === '') {
	json_response(422, [
		'success' => false,
		'message' => tr($i18n, $lang, 'missing_db_defaults')
	]);
}

$isUrlBlueprint = (bool) preg_match('/^https?:\/\//i', $blueprint);
$blueprintArg = $blueprint;

if (!$isUrlBlueprint) {
	$blueprintPath = $projectRoot . DIRECTORY_SEPARATOR . ltrim(str_replace('/', DIRECTORY_SEPARATOR, $blueprint), DIRECTORY_SEPARATOR);
	$blueprintRealPath = realpath($blueprintPath);

	if ($blueprintRealPath === false || !is_file($blueprintRealPath)) {
		json_response(404, [
			'success' => false,
			'message' => tr($i18n, $lang, 'blueprint_not_found')
		]);
	}

	if (strpos($blueprintRealPath, $projectRoot . DIRECTORY_SEPARATOR) !== 0) {
		json_response(403, [
			'success' => false,
			'message' => tr($i18n, $lang, 'outside_root')
		]);
	}

	$blueprintArg = $blueprintRealPath;
}

$destinationPath = $destinationInput;
if (!preg_match('/^([A-Za-z]:)?[\/]/', $destinationInput)) {
	$destinationPath = $projectRoot . DIRECTORY_SEPARATOR . $destinationInput;
}

$destinationPath = rtrim($destinationPath, DIRECTORY_SEPARATOR);

$checkWp = [];
$checkWpCode = 0;
exec('command -v wp 2>/dev/null', $checkWp, $checkWpCode);
if ($checkWpCode !== 0) {
	json_response(500, [
		'success' => false,
		'message' => tr($i18n, $lang, 'wp_not_found')
	]);
}

$commandParts = [
	'wp',
	'blueprint',
	'install',
	escapeshellarg($blueprintArg),
	'--destination=' . escapeshellarg($destinationPath),
	'--url=' . escapeshellarg($siteUrl),
	'--db-name=' . escapeshellarg($dbName),
	'--db-user=' . escapeshellarg($dbUser),
	'--db-pass=' . escapeshellarg($dbPass),
	'--db-host=' . escapeshellarg($dbHost),
	'--skip-content=true',
];

$command = implode(' ', $commandParts) . ' 2>&1';
$output = [];
$exitCode = 0;
exec($command, $output, $exitCode);

if ($exitCode !== 0) {
	json_response(500, [
		'success' => false,
		'message' => tr($i18n, $lang, 'wp_command_failed'),
		'command' => $command,
		'output' => implode("\n", $output),
	]);
}

$publicUrl = path_to_public_url($projectRoot, $destinationPath);
$successMessage = $publicUrl !== null
	? tr($i18n, $lang, 'installed_at_url') . $siteUrl
	: tr($i18n, $lang, 'installed_to') . $destinationPath;

json_response(200, [
	'success' => true,
	'message' => $successMessage,
	'target' => $destinationPath,
	'target_url' => $publicUrl,
	'site_url' => $siteUrl,
	'db_name' => $dbName,
	'command' => $command,
	'output' => implode("\n", $output),
]);
