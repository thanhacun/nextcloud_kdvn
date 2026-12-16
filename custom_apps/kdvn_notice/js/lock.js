/* Dashboard only: the sticky widgets (ids from initial state 'lock') cannot be dragged and cannot be unticked in Customize.
   Built on the Nextcloud 35 dashboard markup (read from dist/dashboard-main.mjs): a panel is div.panel with div.panel--header (the drag handle)
   and a descendant [data-id=<widget id>]; Customize rows are li.panel-<id> with input.checkbox and a label.draggable (handle).
   The hourly StickyJob puts any sticky widget back anyway, so a miss here only costs a short-lived change. */
(function () {
	'use strict'
	function ids() {
		const el = document.getElementById('initial-state-kdvn_notice-lock')
		if (!el) return []
		try {
			const bytes = Uint8Array.from(atob(el.value), c => c.charCodeAt(0))
			const s = JSON.parse(new TextDecoder().decode(bytes))
			return Array.isArray(s.widgets) ? s.widgets.filter(x => typeof x === 'string') : []
		} catch (e) { return [] }
	}
	const locked = ids()
	if (!locked.length) return

	function lockedPanelHeader(t) {
		const head = t.closest && t.closest('.panel--header')
		const panel = head && head.closest('.panel')
		if (!panel) return false
		const d = panel.querySelector('[data-id]')
		return !!d && locked.includes(d.getAttribute('data-id'))
	}
	function lockedRow(t) {
		const li = t.closest && t.closest('li')
		return !!li && locked.some(id => li.classList.contains('panel-' + id)) && !!li.querySelector('input.checkbox')
	}
	// before the sortable library sees the start of a drag (capture phase on document)
	['pointerdown', 'mousedown', 'touchstart'].forEach(type => {
		document.addEventListener(type, e => {
			if (lockedPanelHeader(e.target) || lockedRow(e.target)) e.stopPropagation()
		}, true)
	})
	// a click on the row (checkbox, its label, or the space key on the checkbox) must not untick it
	document.addEventListener('click', e => {
		if (lockedRow(e.target)) { e.preventDefault(); e.stopPropagation() }
	}, true)

	const css = document.createElement('style')
	css.textContent = locked.map(id => '.panel-' + id + ' label{cursor:default !important}'
		+ ' .panel-' + id + ' input.checkbox{opacity:.5;pointer-events:none}').join('\n')
		+ '\n.kdvn-locked-note{font-size:12px;color:var(--color-text-maxcontrast);margin-left:6px}'
	document.head.appendChild(css)

	// mark the rows in Customize (the modal is built after load, so watch for it)
	function mark() {
		locked.forEach(id => {
			document.querySelectorAll('li.panel-' + id).forEach(li => {
				const cb = li.querySelector('input.checkbox')
				if (cb && !cb.disabled) { cb.disabled = true; cb.title = 'Cố định bởi công ty / 会社により固定' }
				if (!li.querySelector('.kdvn-locked-note')) {
					const n = document.createElement('span')
					n.className = 'kdvn-locked-note'
					n.textContent = '🔒 Cố định / 固定'
					li.appendChild(n)
				}
			})
		})
	}
	new MutationObserver(mark).observe(document.body, { childList: true, subtree: true })
	mark()
})()
