/** Thin notice bar under the Nextcloud header. Built with textContent only. Skipped where there is no #header (public pages) and in iframes. */
(function () {
	'use strict'
	const DISMISS_KEY = 'kdvn_notice_dismissed'
	function state() {
		const el = document.getElementById('initial-state-kdvn_notice-bar')
		if (!el) return null
		try {
			const bytes = Uint8Array.from(atob(el.value), c => c.charCodeAt(0))
			return JSON.parse(new TextDecoder().decode(bytes))
		} catch (e) { return null }
	}
	function dismissed() {
		try { return JSON.parse(localStorage.getItem(DISMISS_KEY) || '[]') } catch (e) { return [] }
	}
	function dismiss(id) {
		const d = dismissed()
		if (!d.includes(id)) d.push(id)
		try { localStorage.setItem(DISMISS_KEY, JSON.stringify(d.slice(-200))) } catch (e) { /* private mode */ }
	}
	function el(tag, cls, text) {
		const e = document.createElement(tag)
		if (cls) e.className = cls
		if (text !== undefined) e.textContent = text
		return e
	}
	function start() {
		if (window.self !== window.top || !document.getElementById('header')) return
		const s = state()
		if (!s || !s.slides) return
		let slides = s.slides.filter(x => !x.id || !dismissed().includes(x.id))
		if (!slides.length) return
		const bar = el('div', 'kn-bar')
		const tag = el('span', 'kn-bar-tag')
		const txt = el('span', 'kn-bar-txt')
		const dots = el('span', 'kn-bar-dots')
		const go = el('a', 'kn-bar-go', 'Chi tiết · 詳細 →')
		const x = el('button', 'kn-bar-x', '×')
		x.type = 'button'
		x.title = 'Ẩn / 閉じる'
		bar.append(tag, txt, dots, go, x)
		document.body.appendChild(bar)
		document.body.classList.add('kn-bar-on')
		let k = 0
		function draw() {
			const sl = slides[k]
			bar.className = 'kn-bar kn-' + sl.level
			tag.textContent = sl.tag
			txt.textContent = ''
			if (sl.n) { const b = el('b', '', sl.n + '.'); txt.append(b) }
			txt.append(sl.vi && sl.ja ? sl.ja + ' / ' + sl.vi : (sl.ja || sl.vi))
			dots.textContent = ''
			if (slides.length > 1) slides.forEach((_, i) => dots.append(el('i', i === k ? 'on' : '')))
			if (sl.url) { go.href = sl.url; go.style.display = '' } else { go.style.display = 'none' }
			x.style.display = sl.closable ? '' : 'none'
		}
		x.addEventListener('click', () => {
			const sl = slides[k]
			if (sl.id) dismiss(sl.id)
			slides = slides.filter(y => y !== sl)
			if (!slides.length) { bar.remove(); document.body.classList.remove('kn-bar-on'); return }
			k = k % slides.length
			draw()
		})
		draw()
		setInterval(() => { if (slides.length > 1) { k = (k + 1) % slides.length; draw() } }, 6000)
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start)
	else start()
})()
