/** Vision page: JA / VI / both switch (remembered), version picker, print. */
(function () {
	'use strict'
	function start() {
		const root = document.getElementById('kv-app')
		if (!root) return
		const KEY = 'kdvn_vision_lang'
		function setLang(l) {
			root.dataset.lang = l
			root.querySelectorAll('.kv-toolbar button[data-l]').forEach(b => b.classList.toggle('is-on', b.dataset.l === l))
			try { localStorage.setItem(KEY, l) } catch (e) { /* private mode */ }
		}
		root.querySelectorAll('.kv-toolbar button[data-l]').forEach(b => b.addEventListener('click', () => setLang(b.dataset.l)))
		let saved = null
		try { saved = localStorage.getItem(KEY) } catch (e) { /* ignore */ }
		if (saved === 'ja' || saved === 'vi' || saved === 'both') setLang(saved)

		const sel = document.getElementById('kv-version')
		if (sel) sel.addEventListener('change', () => { window.location.href = sel.dataset.base + '?id=' + encodeURIComponent(sel.value) })
		const pr = document.getElementById('kv-print')
		if (pr) pr.addEventListener('click', () => window.print())
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start)
	else start()
})()
