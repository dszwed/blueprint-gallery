<?php

$projectRoot = __DIR__;
require_once $projectRoot . DIRECTORY_SEPARATOR . 'helpers.php';

$canInstall = can_use_wp_blueprint();

$env = load_env_file($projectRoot . DIRECTORY_SEPARATOR . '.env');
$lang = resolve_ui_lang($env, ['pl', 'en'], 'pl');
$i18n = load_language_section($projectRoot, 'index');

// Support both the expected "blueprints" folder and a common typo "bleuprints".
$blueprintRoots = [
	$projectRoot . DIRECTORY_SEPARATOR . 'blueprints',
	$projectRoot . DIRECTORY_SEPARATOR . 'bleuprints',
];

$cards = [];

foreach ($blueprintRoots as $root) {
	if (!is_dir($root)) {
		continue;
	}

	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
	);

	foreach ($iterator as $fileInfo) {
		if (!$fileInfo->isFile() || $fileInfo->getFilename() !== 'blueprint.json') {
			continue;
		}

		$blueprintPath = $fileInfo->getPathname();
		$blueprintDir = dirname($blueprintPath);

		$rawJson = @file_get_contents($blueprintPath);
		if ($rawJson === false) {
			continue;
		}

		$data = json_decode($rawJson, true);
		if (!is_array($data)) {
			continue;
		}

		$meta = $data['meta'] ?? [];
		$title = is_array($meta) && isset($meta['title']) ? (string) $meta['title'] : basename($blueprintDir);
		$description = is_array($meta) && isset($meta['description']) ? (string) $meta['description'] : translate($i18n, $lang, 'no_description');

		$screenshotPath = $blueprintDir . DIRECTORY_SEPARATOR . 'screenshot.png';
		$cover = is_file($screenshotPath)
			? to_relative_web_path($projectRoot, $screenshotPath)
			: null;

		$cards[] = [
			'title' => $title,
			'description' => $description,
			'blueprint' => to_relative_web_path($projectRoot, $blueprintPath),
			'cover' => $cover,
		];
	}
}

usort(
	$cards,
	static fn(array $a, array $b): int => strcasecmp($a['title'], $b['title'])
);

$appConfig = [
	'lang' => $lang,
	'messages' => $i18n[$lang] ?? $i18n['en'],
];
?>
<!doctype html>
<html lang="<?= htmlspecialchars($lang, ENT_QUOTES, 'UTF-8') ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= htmlspecialchars(translate($i18n, $lang, 'page_title'), ENT_QUOTES, 'UTF-8') ?></title>
	<link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<main class="container">
	<h1><?= htmlspecialchars(translate($i18n, $lang, 'header_title'), ENT_QUOTES, 'UTF-8') ?></h1>
	<p class="subtitle"><?= htmlspecialchars(translate($i18n, $lang, 'subtitle'), ENT_QUOTES, 'UTF-8') ?></p>

	<?php if ($cards === []): ?>
		<section class="empty">
			<?= htmlspecialchars(translate($i18n, $lang, 'empty'), ENT_QUOTES, 'UTF-8') ?>
		</section>
	<?php else: ?>
		<section class="grid">
			<?php foreach ($cards as $card): ?>
				<article class="card">
					<?php if ($card['cover'] !== null): ?>
						<img class="cover" src="<?= htmlspecialchars($card['cover'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($card['title'], ENT_QUOTES, 'UTF-8') ?> cover">
					<?php else: ?>
						<div class="cover placeholder"><?= htmlspecialchars(translate($i18n, $lang, 'no_screenshot'), ENT_QUOTES, 'UTF-8') ?></div>
					<?php endif; ?>

					<div class="content">
						<h2 class="title"><?= htmlspecialchars($card['title'], ENT_QUOTES, 'UTF-8') ?></h2>
						<p class="description"><?= htmlspecialchars($card['description'], ENT_QUOTES, 'UTF-8') ?></p>

						<div class="footer">
							<span class="path"><?= htmlspecialchars($card['blueprint'], ENT_QUOTES, 'UTF-8') ?></span>
							<?php if ($canInstall): ?>
								<div class="actions">
									<button
										type="button"
										class="install install-trigger"
										data-blueprint="<?= htmlspecialchars($card['blueprint'], ENT_QUOTES, 'UTF-8') ?>"
										data-title="<?= htmlspecialchars($card['title'], ENT_QUOTES, 'UTF-8') ?>"
									>
											<?= htmlspecialchars(translate($i18n, $lang, 'install'), ENT_QUOTES, 'UTF-8') ?>
									</button>
								</div>
							<?php endif; ?>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		</section>
	<?php endif; ?>

	<dialog id="installDialog">
		<form id="installForm" method="dialog">
			<div class="modal-head">
				<h2 class="modal-title"><?= htmlspecialchars(translate($i18n, $lang, 'dialog_title'), ENT_QUOTES, 'UTF-8') ?></h2>
				<button type="button" class="modal-close" id="closeDialogBtn" aria-label="<?= htmlspecialchars(translate($i18n, $lang, 'close'), ENT_QUOTES, 'UTF-8') ?>">x</button>
			</div>
			<div class="modal-body">
                <div class="field">
					<label for="blueprintField"><?= htmlspecialchars(translate($i18n, $lang, 'field_blueprint'), ENT_QUOTES, 'UTF-8') ?></label>
					<input id="blueprintField" name="blueprint" type="text" readonly>
				</div>

				<div class="field">
					<label for="destinationField"><?= htmlspecialchars(translate($i18n, $lang, 'field_destination'), ENT_QUOTES, 'UTF-8') ?></label>
					<input id="destinationField" name="destination" type="text" placeholder="<?= htmlspecialchars(translate($i18n, $lang, 'destination_placeholder'), ENT_QUOTES, 'UTF-8') ?>" required>
					<p class="help"><?= htmlspecialchars(translate($i18n, $lang, 'destination_help'), ENT_QUOTES, 'UTF-8') ?></p>
				</div>

				<div class="field">
					<label for="urlField"><?= htmlspecialchars(translate($i18n, $lang, 'field_url'), ENT_QUOTES, 'UTF-8') ?></label>
					<input id="urlField" name="url" type="url" placeholder="<?= htmlspecialchars(translate($i18n, $lang, 'url_placeholder'), ENT_QUOTES, 'UTF-8') ?>" required>
					<p class="help"><?= htmlspecialchars(translate($i18n, $lang, 'url_help'), ENT_QUOTES, 'UTF-8') ?></p>
				</div>

				<div class="field">
					<label for="dbNameField"><?= htmlspecialchars(translate($i18n, $lang, 'field_db_name'), ENT_QUOTES, 'UTF-8') ?></label>
					<input id="dbNameField" name="dbName" type="text" placeholder="<?= htmlspecialchars(translate($i18n, $lang, 'db_name_placeholder'), ENT_QUOTES, 'UTF-8') ?>" required>
					<p class="help"><?= htmlspecialchars(translate($i18n, $lang, 'db_name_help'), ENT_QUOTES, 'UTF-8') ?></p>
				</div>

				<p id="installStatus" class="status" aria-live="polite"></p>

				<div class="modal-actions">
					<button type="button" class="ghost" id="cancelBtn"><?= htmlspecialchars(translate($i18n, $lang, 'cancel'), ENT_QUOTES, 'UTF-8') ?></button>
					<button type="submit" class="primary" id="submitBtn"><?= htmlspecialchars(translate($i18n, $lang, 'install_now'), ENT_QUOTES, 'UTF-8') ?></button>
				</div>
			</div>
		</form>
	</dialog>
</main>
<script id="app-config" type="application/json"><?= htmlspecialchars((string) json_encode($appConfig, JSON_UNESCAPED_SLASHES), ENT_NOQUOTES, 'UTF-8') ?></script>
<script src="assets/js/app.js" defer></script>
</body>
</html>
