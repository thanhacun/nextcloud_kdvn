/** Thin vision bar under the Nextcloud header. Built with textContent only. Skipped where there is no #header (public pages, editor iframes). */
(function () {
	'use strict'
	function state() {
		const el = document.getElementById('initial-state-kdvn_vision-banner')
		if (!el) return null
		try {
			const bytes = Uint8Array.from(atob(el.value), c => c.charCodeAt(0))
			return JSON.parse(new TextDecoder().decode(bytes))
		} catch (e) { return null }
	}
	function start() {
		if (window.self !== window.top || !document.getElementById('header')) return
		const s = state()
		if (!s || !s.slides || !s.slides.length) return
		const bar = document.createElement('a')
		bar.className = 'kv-bar'
		bar.href = s.url
		const tag = document.createElement('span'); tag.className = 'kv-bar-tag'; tag.textContent = '経営ビジョン ' + s.year
		const txt = document.createElement('span'); txt.className = 'kv-bar-txt'
		const dots = document.createElement('span'); dots.className = 'kv-bar-dots'
		s.slides.forEach(() => dots.appendChild(document.createElement('i')))
		const go = document.createElement('span'); go.className = 'kv-bar-go'; go.textContent = 'Xem toàn văn →'
		bar.append(tag, txt, dots, go)
		document.body.appendChild(bar)
		document.body.classList.add('kv-bar-on')
		let k = 0
		function draw() {
			const sl = s.slides[k]
			txt.textContent = ''
			if (sl.n) { const b = document.createElement('b'); b.textContent = sl.n + '.'; txt.append(b) }
			txt.append(sl.vi ? sl.ja + ' / ' + sl.vi : sl.ja)
			dots.childNodes.forEach((d, i) => d.classList.toggle('on', i === k))
		}
		draw()
		if (s.slides.length > 1) setInterval(() => { k = (k + 1) % s.slides.length; draw() }, 6000)
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start)
	else start()
})()
