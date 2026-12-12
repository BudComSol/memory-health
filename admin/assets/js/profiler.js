(function () {
	'use strict';

	var button = document.getElementById('wmh-profile-start');
	var status = document.getElementById('wmh-profile-status');
	var table = document.getElementById('wmh-profile-results');
	var config = window.twcmiProfiler;

	if (!button || !status || !table || !config) {
		return;
	}

	function formatBytes(bytes) {
		return (bytes / 1048576).toFixed(2) + ' MB';
	}

	function measure(plugin) {
		var data = new window.FormData();
		data.append('action', 'twcmi_profile');
		data.append('nonce', config.nonce);
		data.append('plugin', plugin);
		return window.fetch(config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: data
		}).then(function (response) {
			return response.json().then(function (result) {
				if (!response.ok || !result.success) {
					throw new Error(result.data && result.data.message ? result.data.message : config.strings.failed);
				}
				return result.data;
			});
		});
	}

	function addRow(plugin, peak, difference) {
		var row = table.tBodies[0].insertRow();
		row.insertCell().textContent = plugin;
		row.insertCell().textContent = peak;
		row.insertCell().textContent = difference;
	}

	button.addEventListener('click', async function () {
		button.disabled = true;
		table.hidden = true;
		table.tBodies[0].textContent = '';
		status.textContent = config.strings.baseline;

		try {
			var baseline = await measure('');
			if (!baseline.plugins.length) {
				status.textContent = config.strings.none;
				return;
			}
			table.hidden = false;
			for (var i = 0; i < baseline.plugins.length; i++) {
				var plugin = baseline.plugins[i];
				status.textContent = config.strings.testing + ' ' + plugin.name;
				try {
					var result = await measure(plugin.file);
					var delta = baseline.peak - result.peak;
					addRow(plugin.name, formatBytes(result.peak), (delta > 0 ? '+' : '') + formatBytes(delta));
				} catch (error) {
					addRow(plugin.name, '—', error.message || config.strings.failed);
				}
			}
			status.textContent = config.strings.complete + ' ' + formatBytes(baseline.peak);
		} catch (error) {
			status.textContent = error.message || config.strings.failed;
		} finally {
			button.disabled = false;
		}
	});
}());
