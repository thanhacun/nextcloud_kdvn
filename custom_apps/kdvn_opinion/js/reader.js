/** Reader page of an opinion box: filters, list, status and note. */
(function () {
	'use strict'

	function el(tag, attrs, children) {
		const node = document.createElement(tag)
		Object.keys(attrs || {}).forEach(k => {
			if (k === 'text') node.textContent = attrs[k]
			else if (k === 'class') node.className = attrs[k]
			else node.setAttribute(k, attrs[k])
		})
		;(children || []).forEach(c => node.appendChild(c))
		return node
	}

	function start() {
		const root = document.getElementById('ko-reader')
		if (!root) return
		const cfg = JSON.parse(root.dataset.config)
		const t = cfg.t
		const locale = cfg.lang === 'vi' ? 'vi-VN' : 'en-GB'
		const token = document.head.dataset.requesttoken || ''
		document.getElementById('ko-title').textContent = cfg.name
		const list = document.getElementById('ko-items')
		const msg = document.getElementById('ko-msg')
		const countsBox = document.getElementById('ko-counts')
		const statusLabel = { new: t.rNew, progress: t.rProgress, done: t.rDone }

		// filters
		const fStatus = el('select')
		;[['', t.rAll], ['new', t.rNew], ['progress', t.rProgress], ['done', t.rDone]].forEach(o => fStatus.appendChild(el('option', { value: o[0], text: o[1] })))
		const fTopic = el('select')
		fTopic.appendChild(el('option', { value: '', text: t.rAll }))
		cfg.topics.forEach(x => fTopic.appendChild(el('option', { value: x, text: x })))
		if (cfg.allowOther) fTopic.appendChild(el('option', { value: '__other__', text: t.rOtherTopic.replace(/:\s*$/, '') }))
		const fFrom = el('input', { type: 'date' })
		const fTo = el('input', { type: 'date' })
		const fQ = el('input', { type: 'search', placeholder: t.rSearch })
		const filters = document.getElementById('ko-filters')
		;[[t.rStatus, fStatus], [t.rTopic, fTopic], [t.rFrom, fFrom], [t.rTo, fTo], [t.rSearch, fQ]].forEach(p => {
			filters.appendChild(el('label', { class: 'ko-filter' }, [el('span', { text: p[0] }), p[1]]))
		})
		const exportLink = el('a', { class: 'button', text: t.rExport, href: cfg.exportUrl })
		filters.appendChild(el('div', { class: 'ko-filter ko-export' }, [el('span', { text: '\u00a0' }), exportLink]))
		let timer = null
		;[fStatus, fTopic, fFrom, fTo].forEach(x => x.addEventListener('change', load))
		fQ.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(load, 300) })

		function showCounts(c) {
			countsBox.textContent = ['new', 'progress', 'done'].map(k => statusLabel[k] + ': ' + c[k]).join('   ')
		}

		function fmtDate(item) {
			const d = new Date(item.createdAt * 1000)
			if (item.anonymous) return d.toLocaleDateString(locale, { timeZone: 'UTC' })
			return d.toLocaleString(locale)
		}

		async function save(item, select, note, status) {
			status.classList.remove('is-error')
			status.textContent = ''
			try {
				const response = await fetch(cfg.updateUrl.replace(/\/0$/, '/' + item.id), {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/json', Accept: 'application/json', requesttoken: token },
					body: JSON.stringify({ status: select.value, note: note.value }),
				})
				const json = await response.json()
				if (!response.ok) throw new Error(json.message || String(response.status))
				showCounts(json.counts)
				status.textContent = t.rSaved
			} catch (e) {
				status.classList.add('is-error')
				status.textContent = e.message
			}
		}

		function card(item) {
			const head = el('div', { class: 'ko-card-head' })
			head.appendChild(el('span', { class: 'ko-date', text: fmtDate(item) }))
			head.appendChild(el('strong', { text: item.anonymous ? t.rAnonShort : (item.name || '?') }))
			if (item.anonymous) head.appendChild(el('span', { class: 'ko-muted', text: t.rOnlyDate }))
			const topic = item.topicOther ? t.rOtherTopic + item.topicOther : (item.topic || t.rNoTopic)
			head.appendChild(el('span', { class: 'ko-topic-badge', text: topic }))
			const body = el('p', { class: 'ko-body', text: item.text })
			const select = el('select')
			;['new', 'progress', 'done'].forEach(k => {
				const o = el('option', { value: k, text: statusLabel[k] })
				if (item.status === k) o.selected = true
				select.appendChild(o)
			})
			const note = el('textarea', { maxlength: '2000', placeholder: t.rNote })
			note.value = item.note || ''
			const status = el('span', { class: 'ko-status' })
			const btn = el('button', { type: 'button', class: 'primary', text: t.rSave })
			btn.addEventListener('click', () => save(item, select, note, status))
			return el('div', { class: 'ko-card' }, [head, body, el('div', { class: 'ko-card-foot' }, [select, note, btn, status])])
		}

		async function load() {
			msg.textContent = t.rLoading
			const params = new URLSearchParams()
			if (fStatus.value) params.set('status', fStatus.value)
			if (fTopic.value) params.set('topic', fTopic.value)
			if (fFrom.value) params.set('from', fFrom.value)
			if (fTo.value) params.set('to', fTo.value)
			if (fQ.value.trim()) params.set('q', fQ.value.trim())
			exportLink.href = cfg.exportUrl + (params.toString() ? '?' + params : '')
			try {
				const response = await fetch(cfg.itemsUrl + (params.toString() ? '?' + params : ''), {
					credentials: 'same-origin', headers: { Accept: 'application/json', requesttoken: token },
				})
				if (!response.ok) throw new Error(t.rFail)
				const json = await response.json()
				showCounts(json.counts)
				list.textContent = ''
				json.items.forEach(i => list.appendChild(card(i)))
				msg.textContent = json.items.length === 0 ? t.rEmpty : (json.more ? t.rMore : '')
			} catch (e) {
				msg.textContent = e.message || t.rFail
			}
		}
		load()
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start)
	else start()
})()
