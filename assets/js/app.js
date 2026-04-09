(function () {
	const configNode = document.getElementById('app-config');
	let config = { lang: 'en', messages: {} };

	if (configNode && configNode.textContent) {
		try {
			config = JSON.parse(configNode.textContent);
		} catch (error) {
			config = { lang: 'en', messages: {} };
		}
	}

	const lang = config.lang || 'en';
	const messages = config.messages || {};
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
			.replace(/\\/g, '/')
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
					db_name: dbNameField.value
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
