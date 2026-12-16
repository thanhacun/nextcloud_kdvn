/** Administration settings > Opinion boxes: the "keep the widget in every dashboard" switch. */
(function () {
	'use strict'
	function start() {
		const box = document.getElementById('ko-sticky')
		if (!box) return
		const status = document.getElementById('ko-sticky-status')
		box.addEventListener('change', async () => {
			try {
				const r = await fetch(box.dataset.url, {
					method: 'POST', credentials: 'same-origin',
					headers: { 'Content-Type': 'application/json', Accept: 'application/json', requesttoken: document.head.dataset.requesttoken || '' },
					body: JSON.stringify({ sticky: box.checked }),
				})
				if (!r.ok) throw new Error('Request failed (' + r.status + ').')
				status.textContent = 'Saved.'
			} catch (e) { status.textContent = e.message }
		})
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start)
	else start()
})()
