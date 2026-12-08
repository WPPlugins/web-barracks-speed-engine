(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		var input = document.getElementById('wbse-import-file');
		var output = document.getElementById('wbse-import-name');
		var form = document.getElementById('wbse-import-form');

		if (!input || !form) {
			return;
		}

		var button = form.querySelector('[type="submit"]');

		var sync = function () {
			var file = input.files && input.files[0] ? input.files[0] : null;
			if (output) {
				output.textContent = file ? file.name : '';
			}
			if (button) {
				button.disabled = !file;
			}
		};

		input.addEventListener('change', sync);
		sync();
	});
}());
