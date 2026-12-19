/** Dashboard widget of the opinion boxes. Data from initial state (see OpinionWidget::load); built with textContent only. */
(function () {
	'use strict'
	const TEXT = {
		vi: { none: 'Chưa có hộp thư nào đang mở.', note: 'Bạn có thể gửi ẩn danh hoặc ghi tên (tùy hộp).' },
		ja: { none: '現在開いている意見箱はありません。', note: '匿名または記名で送れます（意見箱によります）。' },
	}
	function state() {
		const el = document.getElementById('initial-state-kdvn_opinion-widget')
		if (!el) return null
		try {
			const bytes = Uint8Array.from(atob(el.value), c => c.charCodeAt(0))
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
		const box = h('div', 'ko-w')
		const T = TEXT[s && s.lang === 'ja' ? 'ja' : 'vi']
		if (!s || !s.boxes || !s.boxes.length) { box.appendChild(h('p', '', T.none)); el.appendChild(box); return }
		// The whole row is the link: nothing else to click, and the box name is never covered.
		s.boxes.forEach(b => {
			const row = h('a', 'ko-w-row')
			row.href = b.url
			row.appendChild(h('span', 'ko-w-name', b.name))
			row.appendChild(h('span', 'ko-w-go', '›'))
			box.appendChild(row)
		})
		box.appendChild(h('p', 'ko-w-note', T.note))
		el.appendChild(box)
	}
	function register() {
		if (window.OCA && window.OCA.Dashboard && window.OCA.Dashboard.register) window.OCA.Dashboard.register('kdvn_opinion', render)
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', register)
	else register()
})()
