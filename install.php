<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

$projectRoot = __DIR__;
require_once $projectRoot . DIRECTORY_SEPARATOR . 'helpers.php';

$i18n = load_language_section($projectRoot, 'install');

$env = load_env_file($projectRoot . DIRECTORY_SEPARATOR . '.env');
$lang = resolve_ui_lang($env, ['pl', 'en'], 'pl');

$raw = file_get_contents('php://input');
$data = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : null;

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
	json_response(405, [
		'success' => false,
		'message' => translate($i18n, $lang, 'method_not_allowed')
	]);
}

if ($raw === false || trim($raw) === '') {
	json_response(400, [
		'success' => false,
		'message' => translate($i18n, $lang, 'missing_payload')
	]);
}

if (!is_array($data)) {
	json_response(400, [
		'success' => false,
		'message' => translate($i18n, $lang, 'invalid_payload')
	]);
}

$blueprint = isset($data['blueprint']) ? trim((string) $data['blueprint']) : '';
$destinationInput = isset($data['destination']) ? trim((string) $data['destination']) : '';
$siteUrlInput = isset($data['url']) ? trim((string) $data['url']) : '';
$dbName = isset($data['db_name']) ? trim((string) $data['db_name']) : '';

if ($blueprint === '' || $destinationInput === '' || $dbName === '') {
	json_response(422, [
		'success' => false,
		'message' => translate($i18n, $lang, 'required_fields')
	]);
}

if (!preg_match('/^[A-Za-z0-9_-]+$/', $dbName)) {
	json_response(422, [
		'success' => false,
		'message' => translate($i18n, $lang, 'invalid_db_name')
	]);
}

$siteUrl = $siteUrlInput !== '' ? $siteUrlInput : compose_default_site_url($destinationInput);
if (filter_var($siteUrl, FILTER_VALIDATE_URL) === false) {
	json_response(422, [
		'success' => false,
		'message' => translate($i18n, $lang, 'invalid_url')
	]);
}

$dbUser = env_value($env, 'DB_USER', env_value($env, 'WP_BLUEPRINT_DB_USER', ''));
$dbPass = env_value($env, 'DB_PASS', env_value($env, 'WP_BLUEPRINT_DB_PASS', ''));
$dbHost = env_value($env, 'DB_HOST', env_value($env, 'WP_BLUEPRINT_DB_HOST', ''));

if ($dbUser === '' || $dbPass === '' || $dbHost === '') {
	json_response(422, [
		'success' => false,
		'message' => translate($i18n, $lang, 'missing_db_defaults')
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
			'message' => translate($i18n, $lang, 'blueprint_not_found')
		]);
	}

	if (strpos($blueprintRealPath, $projectRoot . DIRECTORY_SEPARATOR) !== 0) {
		json_response(403, [
			'success' => false,
			'message' => translate($i18n, $lang, 'outside_root')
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
		'message' => translate($i18n, $lang, 'wp_not_found')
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
		'message' => translate($i18n, $lang, 'wp_command_failed'),
		'command' => $command,
		'output' => implode("\n", $output),
	]);
}

$publicUrl = path_to_public_url($projectRoot, $destinationPath);
$successMessage = $publicUrl !== null
	? translate($i18n, $lang, 'installed_at_url') . $siteUrl
	: translate($i18n, $lang, 'installed_to') . $destinationPath;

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
