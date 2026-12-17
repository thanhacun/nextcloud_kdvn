/**
 * Regular visitor card page: "Download PDF". Printing from the browser is unreliable (Safari prints a blank page, Chrome
 * rescales), so the card is drawn on a canvas in the browser and wrapped in a small PDF: one A4 page, the card at its true
 * size (54 x 86 mm) with a hairline to cut along. Nothing is sent to the server; no inline script (Nextcloud's CSP forbids it).
 */
(function () {
	'use strict'

	const MM = 12 // canvas pixels per millimetre (about 305 dpi)
	const CARD_W = 54
	const CARD_H = 86
	const FONT = 'system-ui, -apple-system, "Segoe UI", Roboto, "Hiragino Sans", "Noto Sans JP", "Noto Sans", sans-serif'

	const text = sel => { const el = document.querySelector(sel); return el ? el.textContent.trim() : '' }

	/** Letter-spaced centred text (canvas letterSpacing is not in every Safari). */
	function spaced(ctx, str, cx, y, spacing) {
		const chars = Array.from(str)
		const widths = chars.map(c => ctx.measureText(c).width)
		const total = widths.reduce((a, b) => a + b, 0) + spacing * (chars.length - 1)
		let x = cx - total / 2
		chars.forEach((c, i) => { ctx.fillText(c, x, y); x += widths[i] + spacing })
	}

	function fit(ctx, str, weight, sizeMm, minMm, maxWidthMm) {
		let size = sizeMm
		for (;;) {
			ctx.font = weight + ' ' + (size * MM) + 'px ' + FONT
			if (ctx.measureText(str).width <= maxWidthMm * MM || size <= minMm) return size
			size -= 0.1
		}
	}

	function loadLogo() {
		const img = document.querySelector('.kv-rcard__brand img')
		if (!img) return Promise.resolve(null)
		return new Promise(resolve => {
			const copy = new Image()
			copy.onload = () => resolve(copy)
			copy.onerror = () => resolve(null)
			copy.src = img.src
		})
	}

	async function drawCard() {
		const qrBox = document.getElementById('kv-qr')
		const canvas = document.createElement('canvas')
		canvas.width = CARD_W * MM
		canvas.height = CARD_H * MM
		const ctx = canvas.getContext('2d')
		ctx.textBaseline = 'alphabetic'
		ctx.fillStyle = '#fff'
		ctx.fillRect(0, 0, canvas.width, canvas.height)
		const cx = canvas.width / 2

		// band
		ctx.fillStyle = '#f59e0b'
		ctx.fillRect(0, 0, canvas.width, 15.5 * MM)
		ctx.fillStyle = '#141614'
		ctx.textAlign = 'left'
		ctx.font = '700 ' + (5.5 * MM) + 'px ' + FONT
		spaced(ctx, 'REGULAR', cx, 8.6 * MM, 0.44 * MM)
		ctx.font = '700 ' + (2.2 * MM) + 'px ' + FONT
		spaced(ctx, text('.kv-rcard__head span') || 'THƯỜNG XUYÊN · 常連', cx, 12.6 * MM, 0.33 * MM)

		// logo or company name
		const logo = await loadLogo()
		if (logo && logo.naturalWidth) {
			const h = 7 * MM
			const w = Math.min(40 * MM, h * logo.naturalWidth / logo.naturalHeight)
			const hh = w === 40 * MM ? w * logo.naturalHeight / logo.naturalWidth : h
			ctx.drawImage(logo, cx - w / 2, 18 * MM + (h - hh) / 2, w, hh)
		} else {
			ctx.fillStyle = '#141614'
			ctx.textAlign = 'center'
			ctx.font = '700 ' + (3 * MM) + 'px ' + FONT
			ctx.fillText(text('.kv-rcard__brand strong') || (document.querySelector('.kv-rcard__brand img') || {}).alt || '', cx, 22.5 * MM)
		}

		// name and kind
		ctx.fillStyle = '#141614'
		ctx.textAlign = 'center'
		const name = text('.kv-rcard__name')
		fit(ctx, name, '700', 4.2, 2.6, 49)
		ctx.fillText(name, cx, 30.5 * MM)
		ctx.fillStyle = '#545a54'
		ctx.font = '400 ' + (2.8 * MM) + 'px ' + FONT
		ctx.fillText(text('.kv-rcard__company'), cx, 35 * MM)

		// QR: whole-pixel modules so the edges are sharp
		if (qrBox && typeof window.qrcode === 'function') {
			const qr = window.qrcode(0, 'M')
			qr.addData(qrBox.dataset.value)
			qr.make()
			const n = qr.getModuleCount()
			const quiet = 4
			const m = Math.floor((36 * MM) / (n + 2 * quiet))
			const size = (n + 2 * quiet) * m
			const x0 = Math.round(cx - size / 2)
			const y0 = Math.round(38 * MM)
			ctx.fillStyle = '#fff'
			ctx.fillRect(x0, y0, size, size)
			ctx.fillStyle = '#000'
			for (let r = 0; r < n; r++) {
				for (let c = 0; c < n; c++) {
					if (qr.isDark(r, c)) ctx.fillRect(x0 + (c + quiet) * m, y0 + (r + quiet) * m, m, m)
				}
			}
		}

		// foot
		ctx.fillStyle = '#141614'
		ctx.fillRect(0, 78.8 * MM, canvas.width, CARD_H * MM - 78.8 * MM)
		ctx.fillStyle = '#fff'
		ctx.font = '400 ' + (2 * MM) + 'px ' + FONT
		const foot = text('.kv-rcard__foot').split(' · ')
		ctx.fillText(foot[0] || '', cx, 81.9 * MM)
		if (foot[1]) ctx.fillText(foot[1], cx, 84.6 * MM)
		return canvas
	}

	const enc = new TextEncoder()
	const bytes = s => enc.encode(s)

	/** One A4 page with the JPEG at its true size, 10 mm from the top-left, and a hairline around it. */
	function buildPdf(jpeg, wPx, hPx) {
		const PT = 72 / 25.4
		const pageW = 210 * PT
		const pageH = 297 * PT
		const x = 10 * PT
		const w = CARD_W * PT
		const h = CARD_H * PT
		const y = pageH - 10 * PT - h
		const content = 'q 0.78 G 0.4 w ' + x.toFixed(2) + ' ' + y.toFixed(2) + ' ' + w.toFixed(2) + ' ' + h.toFixed(2) + ' re S Q\n'
			+ 'q ' + w.toFixed(2) + ' 0 0 ' + h.toFixed(2) + ' ' + x.toFixed(2) + ' ' + y.toFixed(2) + ' cm /Im0 Do Q\n'
		const parts = []
		const offsets = []
		let length = 0
		const push = chunk => { parts.push(chunk); length += chunk.length }
		const object = (n, head, stream) => {
			offsets[n] = length
			push(bytes(n + ' 0 obj\n' + head))
			if (stream) { push(bytes('\nstream\n')); push(stream); push(bytes('\nendstream')) }
			push(bytes('\nendobj\n'))
		}
		push(bytes('%PDF-1.4\n'))
		object(1, '<< /Type /Catalog /Pages 2 0 R >>')
		object(2, '<< /Type /Pages /Kids [3 0 R] /Count 1 >>')
		object(3, '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' + pageW.toFixed(2) + ' ' + pageH.toFixed(2) + '] /Resources << /XObject << /Im0 5 0 R >> >> /Contents 4 0 R >>')
		const c = bytes(content)
		object(4, '<< /Length ' + c.length + ' >>', c)
		object(5, '<< /Type /XObject /Subtype /Image /Width ' + wPx + ' /Height ' + hPx + ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' + jpeg.length + ' >>', jpeg)
		const xref = length
		let table = 'xref\n0 6\n0000000000 65535 f \n'
		for (let i = 1; i <= 5; i++) table += String(offsets[i]).padStart(10, '0') + ' 00000 n \n'
		push(bytes(table + 'trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n' + xref + '\n%%EOF\n'))
		return new Blob(parts, { type: 'application/pdf' })
	}

	async function download(button) {
		const label = button.textContent
		button.disabled = true
		button.textContent = '…'
		try {
			const canvas = await drawCard()
			const dataUrl = canvas.toDataURL('image/jpeg', 0.95)
			const raw = atob(dataUrl.slice(dataUrl.indexOf(',') + 1))
			const jpeg = new Uint8Array(raw.length)
			for (let i = 0; i < raw.length; i++) jpeg[i] = raw.charCodeAt(i)
			const blob = buildPdf(jpeg, canvas.width, canvas.height)
			const url = URL.createObjectURL(blob)
			const link = document.createElement('a')
			link.href = url
			link.download = 'regular-card.pdf'
			document.body.appendChild(link)
			link.click()
			link.remove()
			setTimeout(() => URL.revokeObjectURL(url), 60000)
		} catch (e) {
			console.warn('Visitors: card PDF failed', e)
			button.textContent = 'Error'
			setTimeout(() => { button.textContent = label }, 2500)
			button.disabled = false
			return
		}
		button.textContent = label
		button.disabled = false
	}

	function start() {
		const button = document.getElementById('kv-pdf')
		if (button) button.addEventListener('click', () => download(button))
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start)
	else start()
})()
