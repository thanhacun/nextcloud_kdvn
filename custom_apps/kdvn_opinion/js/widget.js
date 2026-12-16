/** Dashboard widget of the opinion boxes. Data from initial state (see OpinionWidget::load); built with textContent only. */
(function () {
	'use strict'
	const LABEL = { vi: 'Gửi ý kiến', ja: 'ご意見を送る', en: 'Send an opinion' }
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
		if (!s || !s.boxes || !s.boxes.length) { box.appendChild(h('p', '', 'Chưa có hộp thư nào đang mở.')); el.appendChild(box); return }
		s.boxes.forEach(b => {
			const row = h('div', 'ko-w-row')
			const t = h('span', 'ko-w-name', b.name)
			t.title = b.name
			const a = h('a', 'button primary ko-w-btn', LABEL[b.lang] || LABEL.en)
			a.href = b.url
			row.append(t, a)
			box.appendChild(row)
		})
		box.appendChild(h('p', 'ko-w-note', 'Bạn có thể gửi ẩn danh hoặc ghi tên (tùy hộp). / 匿名または記名で送れます。'))
		el.appendChild(box)
	}
	function register() {
		if (window.OCA && window.OCA.Dashboard && window.OCA.Dashboard.register) window.OCA.Dashboard.register('kdvn_opinion', render)
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', register)
	else register()
})()
