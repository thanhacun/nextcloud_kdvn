/** An opinion box page: choices, check, send. */
(function () {
	'use strict'
	function start() {
		const root = document.getElementById('ko-root')
		if (!root) return
		const $ = id => document.getElementById(id)
		const text = $('ko-text')
		const send = $('ko-send')
		const err = $('ko-error')
		const otherRadio = $('ko-other')
		const otherText = $('ko-other-text')
		const tickRow = $('ko-tick-row')
		const tick = $('ko-tick')
		const needTopic = root.dataset.topics === '1'

		const mode = () => document.querySelector('input[name=ko-mode]:checked').value
		const topicRadio = () => document.querySelector('input[name=ko-topic]:checked')

		function refresh() {
			$('ko-count').textContent = String(text.value.length)
			document.querySelectorAll('.ko-opt').forEach(l => l.classList.toggle('is-selected', l.querySelector('input').checked))
			if (tickRow) tickRow.classList.toggle('ko-hidden', mode() !== 'pub')
			if (otherText) otherText.classList.toggle('ko-hidden', !(otherRadio && otherRadio.checked))
			let ok = text.value.trim().length >= 5
			if (needTopic) {
				const t = topicRadio()
				ok = ok && !!t && (t !== otherRadio || otherText.value.trim() !== '')
			}
			if (tick && mode() === 'pub') ok = ok && tick.checked
			send.disabled = !ok
		}
		root.addEventListener('input', refresh)
		root.addEventListener('change', refresh)

		send.addEventListener('click', async () => {
			err.textContent = ''
			send.disabled = true
			send.textContent = root.dataset.sending
			const t = topicRadio()
			const isOther = t && t === otherRadio
			const body = {
				mode: mode(),
				text: text.value,
				topic: t && !isOther ? t.value : '',
				topicOther: isOther ? otherText.value : '',
				agree: !!(tick && tick.checked),
			}
			try {
				const response = await fetch(root.dataset.submitUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/json', Accept: 'application/json', requesttoken: document.head.dataset.requesttoken || '' },
					body: JSON.stringify(body),
				})
				let json = {}
				try { json = await response.json() } catch (e) { /* empty */ }
				if (!response.ok) throw new Error(json.message || root.dataset.errGeneric)
				$('ko-form').classList.add('ko-hidden')
				$('ko-done').classList.remove('ko-hidden')
				text.value = ''
			} catch (e) {
				err.textContent = e.message || root.dataset.errGeneric
			}
			send.textContent = root.dataset.send
			refresh()
		})

		$('ko-again').addEventListener('click', () => {
			$('ko-done').classList.add('ko-hidden')
			$('ko-form').classList.remove('ko-hidden')
			refresh()
		})
		refresh()
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start)
	else start()
})()
