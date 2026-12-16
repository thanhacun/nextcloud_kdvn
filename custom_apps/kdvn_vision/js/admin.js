/** Administration settings > Vision */
(function () {
	'use strict'
	function start() {
		const root = document.getElementById('kv-admin')
		if (!root) return
		const status = document.getElementById('kv-status')
		document.getElementById('kv-save').addEventListener('click', async () => {
			const body = {
				banner: document.getElementById('kv-banner').checked,
				force: document.getElementById('kv-force').checked,
				editorGroup: document.getElementById('kv-editor').value,
				deniedGroup: document.getElementById('kv-denied').value,
			}
			status.textContent = 'Saving…'
			try {
				const response = await fetch(root.dataset.saveUrl, {
					method: 'POST', credentials: 'same-origin',
					headers: { 'Content-Type': 'application/json', Accept: 'application/json', requesttoken: document.head.dataset.requesttoken || '' },
					body: JSON.stringify(body),
				})
				let json = {}
				try { json = await response.json() } catch (e) { /* empty */ }
				if (!response.ok) throw new Error(json.message || 'Request failed (' + response.status + ').')
				status.textContent = 'Saved.' + (body.force ? ' Dashboards changed: ' + json.dashboardsChanged + '.' : '')
				status.classList.remove('is-error')
			} catch (e) {
				status.textContent = e.message
				status.classList.add('is-error')
			}
		})
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start)
	else start()
})()
