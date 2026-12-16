/** Print button on the regular visitor card page (no inline script: Nextcloud's CSP forbids it). */
(function () {
	'use strict'
	function start() {
		const button = document.getElementById('kv-print')
		if (button) button.addEventListener('click', () => window.print())
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start)
	else start()
})()
