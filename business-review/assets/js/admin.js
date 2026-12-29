// All Reviews list: click a shortcode field to copy it.
document.addEventListener('click', function (event) {
	var input = event.target.closest('[data-business-review-shortcode]');
	if (!input) {
		return;
	}
	var tooltip = input.parentNode.querySelector('.tooltip');
	var copied = function () {
		tooltip.textContent = wp.i18n.__('Copied Successfully!', 'business-review');
		setTimeout(function () {
			tooltip.textContent = wp.i18n.__('Copy To Clipboard', 'business-review');
		}, 1500);
	};

	input.select();
	if (navigator.clipboard && window.isSecureContext) {
		navigator.clipboard.writeText(input.value).then(copied);
	} else {
		document.execCommand('copy');
		copied();
	}
});
