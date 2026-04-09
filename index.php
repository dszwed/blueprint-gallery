<?php

/**
 * Build a web-safe relative path from an absolute path rooted at project dir.
 */
function to_relative_web_path(string $projectRoot, string $absolutePath): string
{
	$relative = ltrim(str_replace($projectRoot, '', $absolutePath), DIRECTORY_SEPARATOR);
	return str_replace(DIRECTORY_SEPARATOR, '/', $relative);
}

$projectRoot = __DIR__;

$canInstall = false;
if (function_exists('exec')) {
	$wpPathCheck = [];
	$wpPathCode = 1;
	exec('command -v wp 2>/dev/null', $wpPathCheck, $wpPathCode);

	if ($wpPathCode === 0) {
		$wpBlueprintCheck = [];
		$wpBlueprintCode = 1;
		exec('wp help blueprint 2>/dev/null', $wpBlueprintCheck, $wpBlueprintCode);
		$canInstall = $wpBlueprintCode === 0;
	}
}

$lang = isset($_GET['lang']) && $_GET['lang'] === 'en' ? 'en' : 'pl';
$i18n = [
	'pl' => [
		'page_title' => 'Galeria Blueprintow',
		'header_title' => 'Galeria Blueprintow',
		'subtitle' => 'Wszystkie znalezione pliki blueprint.json z metadanymi i opcjonalnym obrazem.',
		'no_description' => 'Brak opisu.',
		'no_screenshot' => 'BRAK SCREENSHOT',
		'empty' => 'Nie znaleziono plikow blueprint.json w blueprints/ lub bleuprints/.',
		'install' => 'Instaluj',
		'dialog_title' => 'Instalacja Blueprintu',
		'close' => 'Zamknij',
		'field_blueprint' => 'Blueprint',
		'field_destination' => 'Cel instalacji',
		'field_url' => 'URL strony',
		'url_help' => 'Domyslnie: biezaca domena + sciezka destination.',
		'field_db_name' => 'Nazwa bazy danych',
		'db_name_placeholder' => 'np. wordpress_blueprint',
		'db_name_help' => 'Nazwa bazy do przekazania do instalacji.',
		'destination_placeholder' => 'np. /tmp/site-blueprints lub exports/moj-site',
		'url_placeholder' => 'np. http://localhost:8000/exports/moj-site',
		'destination_help' => 'Sciezki wzgledne sa liczone od katalogu projektu.',
		'cancel' => 'Anuluj',
		'install_now' => 'Instaluj teraz',
		'status_installing' => 'Instalowanie...',
		'status_install_failed' => 'Instalacja nie powiodla sie.',
		'status_installed' => 'Zainstalowano pomyslnie.',
		'status_unexpected_error' => 'Nieoczekiwany blad instalacji.',
	],
	'en' => [
		'page_title' => 'Blueprint Gallery',
		'header_title' => 'Blueprint Gallery',
		'subtitle' => 'All discovered blueprint.json files with metadata and optional cover image.',
		'no_description' => 'No description available.',
		'no_screenshot' => 'NO SCREENSHOT',
		'empty' => 'No blueprint.json files found in blueprints/ or bleuprints/.',
		'install' => 'Install',
		'dialog_title' => 'Install Blueprint',
		'close' => 'Close',
		'field_blueprint' => 'Blueprint',
		'field_destination' => 'Destination',
		'field_url' => 'Site URL',
		'url_help' => 'Default: current domain + destination path.',
		'field_db_name' => 'Database Name',
		'db_name_placeholder' => 'e.g. wordpress_blueprint',
		'db_name_help' => 'Database name passed to installation.',
		'destination_placeholder' => 'e.g. /tmp/site-blueprints or exports/my-site',
		'url_placeholder' => 'e.g. http://localhost:8000/exports/my-site',
		'destination_help' => 'Relative paths are resolved from this project directory.',
		'cancel' => 'Cancel',
		'install_now' => 'Install Now',
		'status_installing' => 'Installing...',
		'status_install_failed' => 'Install failed.',
		'status_installed' => 'Installed successfully.',
		'status_unexpected_error' => 'Unexpected install error.',
	],
];

/**
 * Resolve translated text from current language dictionary.
 */
function t(array $i18n, string $lang, string $key): string
{
	return $i18n[$lang][$key] ?? $i18n['en'][$key] ?? $key;
}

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
		$description = is_array($meta) && isset($meta['description']) ? (string) $meta['description'] : t($i18n, $lang, 'no_description');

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
?>
<!doctype html>
<html lang="<?= htmlspecialchars($lang, ENT_QUOTES, 'UTF-8') ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= htmlspecialchars(t($i18n, $lang, 'page_title'), ENT_QUOTES, 'UTF-8') ?></title>
	<style>
		:root {
			--bg: #f8f7f3;
			--text: #1b1d21;
			--muted: #555d69;
			--card: #ffffff;
			--border: #d8d4cc;
			--accent: #007f5f;
			--accent-2: #ffb703;
		}

		* { box-sizing: border-box; }

		body {
			margin: 0;
			font-family: "Avenir Next", "Segoe UI", sans-serif;
			color: var(--text);
			background:
				radial-gradient(circle at 15% 15%, rgba(255, 183, 3, 0.15), transparent 30%),
				radial-gradient(circle at 85% 5%, rgba(0, 127, 95, 0.18), transparent 34%),
				var(--bg);
			min-height: 100vh;
		}

		.container {
			width: min(1200px, 92vw);
			margin: 0 auto;
			padding: 3rem 0 4rem;
		}

		h1 {
			margin: 0 0 0.5rem;
			font-size: clamp(2rem, 3.8vw, 3rem);
			letter-spacing: 0.02em;
		}

		.subtitle {
			margin: 0 0 2rem;
			color: var(--muted);
			font-size: 1.05rem;
		}

		.grid {
			display: grid;
			gap: 1.2rem;
			grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
		}

		.card {
			background: var(--card);
			border: 1px solid var(--border);
			border-radius: 16px;
			overflow: hidden;
			display: flex;
			flex-direction: column;
			box-shadow: 0 14px 36px rgba(16, 22, 28, 0.08);
			transform: translateY(8px);
			opacity: 0;
			animation: appear 500ms ease forwards;
		}

		.grid .card:nth-child(2) { animation-delay: 70ms; }
		.grid .card:nth-child(3) { animation-delay: 140ms; }
		.grid .card:nth-child(4) { animation-delay: 210ms; }

		@keyframes appear {
			to {
				transform: translateY(0);
				opacity: 1;
			}
		}

		.cover {
			aspect-ratio: 16 / 9;
			width: 100%;
			object-fit: cover;
			background: linear-gradient(130deg, #f5eecf, #dcefe8 55%, #f0dbc7);
		}

		.placeholder {
			display: grid;
			place-items: center;
			color: #5f6d63;
			font-weight: 600;
			letter-spacing: 0.03em;
		}

		.content {
			padding: 1rem 1rem 1.1rem;
			display: flex;
			flex-direction: column;
			gap: 0.65rem;
			flex: 1;
		}

		.title {
			margin: 0;
			font-size: 1.15rem;
			line-height: 1.35;
		}

		.description {
			margin: 0;
			color: var(--muted);
			line-height: 1.5;
			font-size: 0.96rem;
			flex: 1;
		}

		.footer {
			display: flex;
			align-items: center;
			justify-content: space-between;
			gap: 0.5rem;
			padding-top: 0.1rem;
		}

		.path {
			color: #66717f;
			font-size: 0.8rem;
			overflow: hidden;
			text-overflow: ellipsis;
			white-space: nowrap;
			max-width: 55%;
		}

		.actions {
			display: flex;
			gap: 0.4rem;
		}

		.install {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			text-decoration: none;
			border-radius: 999px;
			padding: 0.45rem 0.75rem;
			font-size: 0.84rem;
			font-weight: 700;
			border: 0;
			cursor: pointer;
		}

		.install {
			color: #f8fffc;
			background: linear-gradient(145deg, #1f8a70, #147a63);
		}

		dialog {
			border: 0;
			border-radius: 16px;
			padding: 0;
			width: min(560px, 92vw);
			background: #fffef9;
			box-shadow: 0 40px 80px rgba(15, 24, 32, 0.35);
		}

		dialog::backdrop {
			background: rgba(20, 26, 34, 0.45);
			backdrop-filter: blur(2px);
		}

		.modal-head {
			padding: 1.1rem 1.2rem;
			border-bottom: 1px solid #e7e1d7;
			display: flex;
			align-items: center;
			justify-content: space-between;
			gap: 1rem;
		}

		.modal-title {
			margin: 0;
			font-size: 1.2rem;
		}

		.modal-close {
			border: 0;
			background: #efe9dd;
			color: #3a4758;
			width: 32px;
			height: 32px;
			border-radius: 50%;
			cursor: pointer;
			font-size: 1rem;
		}

		.modal-body {
			padding: 1.1rem 1.2rem 1.2rem;
			display: grid;
			gap: 0.9rem;
		}

		.field {
			display: grid;
			gap: 0.36rem;
		}

		.field label {
			font-size: 0.87rem;
			font-weight: 700;
			color: #2f3a46;
		}

		.field input {
			width: 100%;
			border: 1px solid #d3cbc0;
			border-radius: 10px;
			padding: 0.62rem 0.72rem;
			font: inherit;
			background: #fff;
		}

		.field input[readonly] {
			background: #f4f1ea;
			color: #4c5a69;
		}

		.help {
			font-size: 0.8rem;
			color: #657486;
			margin: -0.2rem 0 0;
		}

		.modal-actions {
			display: flex;
			justify-content: flex-end;
			gap: 0.6rem;
			padding-top: 0.5rem;
		}

		.ghost,
		.primary {
			border: 0;
			border-radius: 999px;
			padding: 0.52rem 0.9rem;
			font-weight: 700;
			cursor: pointer;
		}

		.ghost {
			background: #ece8df;
			color: #33414e;
		}

		.primary {
			background: linear-gradient(145deg, #1f8a70, #147a63);
			color: #fff;
		}

		.status {
			min-height: 1.3rem;
			font-size: 0.86rem;
			font-weight: 600;
		}

		.status.ok { color: #0f7a5f; }
		.status.err { color: #a7263d; }
		.status a {
			color: inherit;
			font-weight: 700;
		}

		.empty {
			border: 2px dashed var(--border);
			border-radius: 14px;
			padding: 2rem;
			text-align: center;
			color: var(--muted);
			background: rgba(255, 255, 255, 0.6);
		}
	</style>
</head>
<body>
<main class="container">
	<h1><?= htmlspecialchars(t($i18n, $lang, 'header_title'), ENT_QUOTES, 'UTF-8') ?></h1>
	<p class="subtitle"><?= htmlspecialchars(t($i18n, $lang, 'subtitle'), ENT_QUOTES, 'UTF-8') ?></p>

	<?php if ($cards === []): ?>
		<section class="empty">
			<?= htmlspecialchars(t($i18n, $lang, 'empty'), ENT_QUOTES, 'UTF-8') ?>
		</section>
	<?php else: ?>
		<section class="grid">
			<?php foreach ($cards as $card): ?>
				<article class="card">
					<?php if ($card['cover'] !== null): ?>
						<img class="cover" src="<?= htmlspecialchars($card['cover'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($card['title'], ENT_QUOTES, 'UTF-8') ?> cover">
					<?php else: ?>
						<div class="cover placeholder"><?= htmlspecialchars(t($i18n, $lang, 'no_screenshot'), ENT_QUOTES, 'UTF-8') ?></div>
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
										<?= htmlspecialchars(t($i18n, $lang, 'install'), ENT_QUOTES, 'UTF-8') ?>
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
				<h2 class="modal-title"><?= htmlspecialchars(t($i18n, $lang, 'dialog_title'), ENT_QUOTES, 'UTF-8') ?></h2>
				<button type="button" class="modal-close" id="closeDialogBtn" aria-label="<?= htmlspecialchars(t($i18n, $lang, 'close'), ENT_QUOTES, 'UTF-8') ?>">x</button>
			</div>
			<div class="modal-body">
				<div class="field">
					<label for="blueprintField"><?= htmlspecialchars(t($i18n, $lang, 'field_blueprint'), ENT_QUOTES, 'UTF-8') ?></label>
					<input id="blueprintField" name="blueprint" type="text" readonly>
				</div>

				<div class="field">
					<label for="destinationField"><?= htmlspecialchars(t($i18n, $lang, 'field_destination'), ENT_QUOTES, 'UTF-8') ?></label>
					<input id="destinationField" name="destination" type="text" placeholder="<?= htmlspecialchars(t($i18n, $lang, 'destination_placeholder'), ENT_QUOTES, 'UTF-8') ?>" required>
					<p class="help"><?= htmlspecialchars(t($i18n, $lang, 'destination_help'), ENT_QUOTES, 'UTF-8') ?></p>
				</div>

				<div class="field">
					<label for="urlField"><?= htmlspecialchars(t($i18n, $lang, 'field_url'), ENT_QUOTES, 'UTF-8') ?></label>
					<input id="urlField" name="url" type="url" placeholder="<?= htmlspecialchars(t($i18n, $lang, 'url_placeholder'), ENT_QUOTES, 'UTF-8') ?>" required>
					<p class="help"><?= htmlspecialchars(t($i18n, $lang, 'url_help'), ENT_QUOTES, 'UTF-8') ?></p>
				</div>

				<div class="field">
					<label for="dbNameField"><?= htmlspecialchars(t($i18n, $lang, 'field_db_name'), ENT_QUOTES, 'UTF-8') ?></label>
					<input id="dbNameField" name="dbName" type="text" placeholder="<?= htmlspecialchars(t($i18n, $lang, 'db_name_placeholder'), ENT_QUOTES, 'UTF-8') ?>" required>
					<p class="help"><?= htmlspecialchars(t($i18n, $lang, 'db_name_help'), ENT_QUOTES, 'UTF-8') ?></p>
				</div>

				<p id="installStatus" class="status" aria-live="polite"></p>

				<div class="modal-actions">
					<button type="button" class="ghost" id="cancelBtn"><?= htmlspecialchars(t($i18n, $lang, 'cancel'), ENT_QUOTES, 'UTF-8') ?></button>
					<button type="submit" class="primary" id="submitBtn"><?= htmlspecialchars(t($i18n, $lang, 'install_now'), ENT_QUOTES, 'UTF-8') ?></button>
				</div>
			</div>
		</form>
	</dialog>
</main>
<script>
	(function () {
		const lang = <?= json_encode($lang) ?>;
		const messages = <?= json_encode($i18n[$lang], JSON_UNESCAPED_SLASHES) ?>;
		const dialog = document.getElementById('installDialog');
		const form = document.getElementById('installForm');
		const blueprintField = document.getElementById('blueprintField');
		const destinationField = document.getElementById('destinationField');
		const urlField = document.getElementById('urlField');
		const dbNameField = document.getElementById('dbNameField');
		const status = document.getElementById('installStatus');
		const submitBtn = document.getElementById('submitBtn');
		const closeDialogBtn = document.getElementById('closeDialogBtn');
		const cancelBtn = document.getElementById('cancelBtn');

		if (!dialog || !form || !blueprintField || !destinationField || !urlField || !dbNameField || !status || !submitBtn || !closeDialogBtn || !cancelBtn) {
			return;
		}

		const toDefaultUrl = (pathValue) => {
			const cleaned = String(pathValue || '')
				.trim()
				.replace(/\\\\/g, '/')
				.replace(/^\/+/, '');
			return window.location.origin + '/' + cleaned;
		};

		const escapeHtml = (value) => String(value)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/\"/g, '&quot;')
			.replace(/'/g, '&#39;');

		document.querySelectorAll('.install-trigger').forEach((btn) => {
			btn.addEventListener('click', () => {
				const blueprint = btn.getAttribute('data-blueprint') || '';
				const title = btn.getAttribute('data-title') || 'blueprint';

				blueprintField.value = blueprint;
				destinationField.value = 'exports/' + title.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
				urlField.value = toDefaultUrl(destinationField.value);
				dbNameField.value = 'wp_' + title.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
				status.innerHTML = '';
				status.className = 'status';

				dialog.showModal();
				destinationField.focus();
			});
		});

		closeDialogBtn.addEventListener('click', () => dialog.close());
		cancelBtn.addEventListener('click', () => dialog.close());
		destinationField.addEventListener('input', () => {
			urlField.value = toDefaultUrl(destinationField.value);
		});

		form.addEventListener('submit', async (event) => {
			event.preventDefault();
			status.textContent = messages.status_installing || 'Installing...';
			status.className = 'status';
			submitBtn.disabled = true;

			try {
				const response = await fetch('install.php', {
					method: 'POST',
					headers: {
						'Content-Type': 'application/json'
					},
					body: JSON.stringify({
						blueprint: blueprintField.value,
						destination: destinationField.value,
						url: urlField.value,
						db_name: dbNameField.value,
						lang: lang
					})
				});

				const payload = await response.json();
				if (!response.ok || !payload.success) {
					throw new Error(payload.message || messages.status_install_failed || 'Install failed.');
				}

				if (payload.site_url || payload.target_url) {
					const label = payload.message || messages.status_installed || 'Installed successfully.';
					const safeLabel = escapeHtml(label);
					const safeUrl = escapeHtml(payload.site_url || payload.target_url);
					status.innerHTML = safeLabel + ' <a href="' + safeUrl + '" target="_blank" rel="noopener noreferrer">' + safeUrl + '</a>';
				} else {
					status.textContent = payload.message || messages.status_installed || 'Installed successfully.';
				}
				status.className = 'status ok';
			} catch (error) {
				status.textContent = error instanceof Error ? error.message : (messages.status_unexpected_error || 'Unexpected install error.');
				status.className = 'status err';
			} finally {
				submitBtn.disabled = false;
			}
		});
	})();
</script>
</body>
</html>
