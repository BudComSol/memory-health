(function () {
	'use strict';

	function copyText(text) {
		if (navigator.clipboard && navigator.clipboard.writeText) {
			return navigator.clipboard.writeText(text);
		}

		return new Promise(function (resolve, reject) {
			var textarea = document.createElement('textarea');
			textarea.value = text;
			textarea.setAttribute('readonly', 'readonly');
			textarea.style.position = 'fixed';
			textarea.style.left = '-9999px';
			document.body.appendChild(textarea);
			textarea.select();

			try {
				document.execCommand('copy');
				resolve();
			} catch (error) {
				reject(error);
			} finally {
				document.body.removeChild(textarea);
			}
		});
	}

	document.addEventListener('click', function (event) {
		var button = event.target.closest('.wmh-copy-report');

		if (!button) {
			return;
		}

		var feedback = document.querySelector('.wmh-copy-feedback');

		copyText(button.getAttribute('data-report') || '').then(function () {
			if (feedback) {
				feedback.textContent = 'Copied to clipboard.';
			}
		}).catch(function () {
			if (feedback) {
				feedback.textContent = 'Copy failed. Please try again.';
			}
		});
	});

	document.addEventListener('click', function (event) {
		var button = event.target.closest('[data-wmh-dismiss]');
		var config = window.twcmiAlerts;

		if (!button || !config) {
			return;
		}

		var notice = button.closest('[data-wmh-alert]');
		var data = new window.FormData();
		data.append('action', 'twcmi_dismiss_alert');
		data.append('nonce', config.nonce);
		data.append('dismissAction', button.getAttribute('data-wmh-dismiss'));

		button.disabled = true;

		window.fetch(config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: data
		}).then(function (response) {
			if (!response.ok) {
				throw new Error('Dismiss failed');
			}

			if (notice) {
				notice.remove();
			}
		}).catch(function () {
			button.disabled = false;
		});
	});
}());
