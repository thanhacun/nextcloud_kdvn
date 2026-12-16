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
		if (!s || s.empty) { box.appendChild(h('p', '', 'Chưa có nội dung.')); el.appendChild(box); return }
		box.appendChild(h('div', 'kv-w-year', '経営ビジョン ' + s.year + ' · Tầm nhìn ' + s.year))
		const stmt = h('div', 'kv-w-stmt')
		stmt.appendChild(h('div', 'ja', s.visionJa))
		stmt.appendChild(h('div', 'vi', s.visionVi))
		box.appendChild(stmt)
		const grid = h('div', 'kv-w-chips')
		;(s.priorities || []).forEach((p, i) => {
			const chip = h('div', 'kv-w-chip')
			chip.title = p.tja + ' / ' + p.tvi
			chip.appendChild(h('i', '', String(i + 1)))
			const t = h('span')
			t.appendChild(h('span', 'ja', p.tja))
			t.appendChild(h('span', 'vi', p.tvi))
			chip.appendChild(t)
			grid.appendChild(chip)
		})
		box.appendChild(grid)
		const more = h('a', 'kv-w-more', 'Xem toàn văn · 詳細を見る →')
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
