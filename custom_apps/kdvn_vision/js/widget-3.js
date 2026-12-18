/** Dashboard widget. Data comes from initial state (see VisionWidget::load); built with textContent only. */
(function () {
	'use strict'
	function state() {
		const el = document.getElementById('initial-state-kdvn_vision-widget')
		if (!el) return null
		try {
			const bin = atob(el.value)
			const bytes = Uint8Array.from(bin, c => c.charCodeAt(0))
			return JSON.parse(new TextDecoder().decode(bytes))
		} catch (e) { return null }
	}
	function h(tag, cls, text) {
		const e = document.createElement(tag)
		if (cls) e.className = cls
		if (text !== undefined) e.textContent = text
		return e
	}
	function render(el) {
		const s = state()
		el.textContent = ''
		const box = h('div', 'kv-widget')
		const ja = !!s && s.lang === 'ja'
		if (!s || s.empty) { box.appendChild(h('p', '', ja ? '内容はまだありません。' : 'Chưa có nội dung.')); el.appendChild(box); return }
		// One language only (the user's: Japanese or Vietnamese); if that text is empty, fall back to the other one.
		const pick = (a, b) => (ja ? (a || b) : (b || a)) || ''
		box.appendChild(h('div', 'kv-w-year', ja ? '経営ビジョン ' + s.year : 'Tầm nhìn ' + s.year))
		const stmt = h('div', 'kv-w-stmt')
		stmt.appendChild(h('div', 'txt', pick(s.visionJa, s.visionVi)))
		box.appendChild(stmt)
		const grid = h('div', 'kv-w-chips')
		;(s.priorities || []).forEach((p, i) => {
			const chip = h('div', 'kv-w-chip')
			chip.title = pick(p.tja, p.tvi)
			chip.appendChild(h('i', '', String(i + 1)))
			chip.appendChild(h('span', 'txt', pick(p.tja, p.tvi)))
			grid.appendChild(chip)
		})
		box.appendChild(grid)
		const more = h('a', 'kv-w-more', ja ? '全文を見る →' : 'Xem toàn văn →')
		more.href = s.url
		box.appendChild(more)
		el.appendChild(box)
	}
	function register() {
		if (window.OCA && window.OCA.Dashboard && window.OCA.Dashboard.register) {
			window.OCA.Dashboard.register('kdvn_vision', render)
		}
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', register)
	else register()
})()
