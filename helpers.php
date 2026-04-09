<?php

declare(strict_types=1);

/**
 * Build a web-safe relative path from an absolute path rooted at project dir.
 */
function to_relative_web_path(string $projectRoot, string $absolutePath): string
{
	$relative = ltrim(str_replace($projectRoot, '', $absolutePath), DIRECTORY_SEPARATOR);
	return str_replace(DIRECTORY_SEPARATOR, '/', $relative);
}

/**
 * Resolve translated text from language dictionary.
 */
function translate(array $i18n, string $lang, string $key): string
{
	return $i18n[$lang][$key] ?? $i18n['en'][$key] ?? $key;
}

/**
 * Load a language section from lang/{code}.php with fallback to English.
 */
function load_language_section(string $projectRoot, string $sectionName): array
{
	$langDirectory = $projectRoot . DIRECTORY_SEPARATOR . 'lang';
	$baseLanguageFile = $langDirectory . DIRECTORY_SEPARATOR . 'en.php';

	$baseTranslations = is_file($baseLanguageFile) ? require $baseLanguageFile : [];
	$baseSectionTranslations = is_array($baseTranslations) ? ($baseTranslations[$sectionName] ?? []) : [];

	$i18n = ['en' => $baseSectionTranslations];
	foreach (['pl', 'en'] as $languageCode) {
		$languageFile = $langDirectory . DIRECTORY_SEPARATOR . $languageCode . '.php';
		$translations = is_file($languageFile) ? require $languageFile : [];
		$section = is_array($translations) ? ($translations[$sectionName] ?? []) : [];
		$i18n[$languageCode] = is_array($section)
			? array_merge($baseSectionTranslations, $section)
			: $baseSectionTranslations;
	}

	return $i18n;
}

/**
 * Resolve UI language from UI_LANG env variable with fallback.
 */
function resolve_ui_lang(array $envMap, array $supportedLanguages = ['pl', 'en'], string $fallback = 'pl'): string
{
	$raw = strtolower(trim(env_value($envMap, 'UI_LANG', $fallback)));
	return in_array($raw, $supportedLanguages, true) ? $raw : $fallback;
}

/**
 * Check if wp and wp blueprint commands are available.
 */
function can_use_wp_blueprint(): bool
{
	if (!function_exists('exec')) {
		return false;
	}

	$wpPathCheck = [];
	$wpPathCode = 1;
	exec('command -v wp 2>/dev/null', $wpPathCheck, $wpPathCode);
	if ($wpPathCode !== 0) {
		return false;
	}

	$wpBlueprintCheck = [];
	$wpBlueprintCode = 1;
	exec('wp help blueprint 2>/dev/null', $wpBlueprintCheck, $wpBlueprintCode);

	return $wpBlueprintCode === 0;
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
