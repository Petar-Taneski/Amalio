(function () {
	'use strict';

	var btn = document.getElementById('aichat-reindex');
	var status = document.getElementById('aichat-reindex-status');

	if (btn && status) {
		btn.addEventListener('click', function () {
			btn.disabled = true;
			status.textContent = 'Re-indexing...';

			function requestReindex(url) {
				return fetch(url, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': aichatAdmin.nonce,
				},
				});
			}

			requestReindex(aichatAdmin.restUrl + '/reindex')
				.then(function (res) {
					if (res.status === 404 && aichatAdmin.restFallbackUrl) {
						return requestReindex(aichatAdmin.restFallbackUrl);
					}

					return res;
				})
				.then(function (res) { return res.json(); })
				.then(function (data) {
					if (data.success) {
						status.textContent = 'Done! ' + data.message + ' (' + data.prompt_length + ' chars)';
					} else {
						status.textContent = 'Error: ' + (data.message || 'Unknown error');
					}
					btn.disabled = false;
				})
				.catch(function (err) {
					status.textContent = 'Error: ' + err.message;
					btn.disabled = false;
				});
		});
	}

	var providerSelect = document.getElementById('aichat_provider');
	var modelSelect = document.getElementById('aichat_model');

	if (providerSelect && modelSelect) {
		filterModels(providerSelect.value);

		providerSelect.addEventListener('change', function () {
			filterModels(this.value);
		});
	}

	initMediaPicker({
		uploadBtn: 'aichat-upload-icon',
		removeBtn: 'aichat-remove-icon',
		input: 'aichat_widget_icon_custom',
		preview: 'aichat-icon-preview',
		frameTitle: 'Select Bubble Icon',
		buttonText: 'Use this icon',
		previewClass: 'aichat-admin-icon-preview',
	});

	initMediaPicker({
		uploadBtn: 'aichat-upload-avatar',
		removeBtn: 'aichat-remove-avatar',
		input: 'aichat_bot_avatar_custom',
		preview: 'aichat-avatar-preview',
		frameTitle: 'Select Bot Avatar',
		buttonText: 'Use this avatar',
		previewClass: 'aichat-admin-avatar-preview',
	});

	function filterModels(provider) {
		var optgroups = modelSelect.querySelectorAll('optgroup');
		var firstVisible = null;

		for (var i = 0; i < optgroups.length; i++) {
			var group = optgroups[i];
			var match = group.className.indexOf('aichat-models-' + provider) !== -1;
			group.style.display = match ? '' : 'none';

			var options = group.querySelectorAll('option');
			for (var j = 0; j < options.length; j++) {
				options[j].style.display = match ? '' : 'none';
				if (match && !firstVisible) {
					firstVisible = options[j];
				}
			}
		}

		var current = modelSelect.options[modelSelect.selectedIndex];
		if (current && current.style.display === 'none' && firstVisible) {
			firstVisible.selected = true;
		}
	}

	function initMediaPicker(opts) {
		var uploadBtn = document.getElementById(opts.uploadBtn);
		var removeBtn = document.getElementById(opts.removeBtn);
		var input = document.getElementById(opts.input);
		var preview = document.getElementById(opts.preview);

		if (!uploadBtn || !removeBtn || !input || !preview || !window.wp || !wp.media) return;

		var frame;

		uploadBtn.addEventListener('click', function (e) {
			e.preventDefault();

			if (!frame) {
				frame = wp.media({
					title: opts.frameTitle,
					button: { text: opts.buttonText },
					multiple: false,
				});

				frame.on('select', function () {
					var attachment = frame.state().get('selection').first().toJSON();
					input.value = attachment.url || '';
					renderPreview(preview, attachment.url || '', opts.previewClass);
					removeBtn.style.display = input.value ? '' : 'none';
				});
			}

			frame.open();
		});

		removeBtn.addEventListener('click', function (e) {
			e.preventDefault();
			input.value = '';
			renderPreview(preview, '', opts.previewClass);
			removeBtn.style.display = 'none';
		});
	}

	function renderPreview(container, imageUrl, className) {
		container.innerHTML = '';
		if (!imageUrl) return;

		var img = document.createElement('img');
		img.src = imageUrl;
		img.alt = '';
		img.className = className;
		if (className === 'aichat-admin-avatar-preview') {
			img.style.cssText = 'width:32px;height:32px;object-fit:cover;border:1px solid #ddd;padding:2px;border-radius:50%;';
		} else {
			img.style.cssText = 'width:40px;height:40px;object-fit:contain;border:1px solid #ddd;padding:4px;border-radius:4px;';
		}
		container.appendChild(img);
	}
})();
