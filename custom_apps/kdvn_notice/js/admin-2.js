/** Administration settings > Notices: bar switch, allowed apps, denied group, announcements. All values go through .value / textContent. */
(function () {
	'use strict'
	const TOKEN = () => document.head.dataset.requesttoken || ''
	async function call(method, url, body) {
		const r = await fetch(url, {
			method, credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', Accept: 'application/json', requesttoken: TOKEN() },
			body: body ? JSON.stringify(body) : undefined,
		})
		let j = {}
		try { j = await r.json() } catch (e) { /* empty */ }
		if (!r.ok) throw new Error(j.message || 'Request failed (' + r.status + ').')
		return j
	}
	function h(tag, attrs, ...kids) {
		const e = document.createElement(tag)
		Object.entries(attrs || {}).forEach(([k, v]) => { if (k === 'class') e.className = v; else e[k] = v })
		kids.forEach(k => e.append(k))
		return e
	}
	const pad = n => String(n).padStart(2, '0')
	function toLocal(epoch) {
		if (!epoch) return ''
		const d = new Date(epoch * 1000)
		return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes())
	}
	function toEpoch(v) { return v ? Math.floor(new Date(v).getTime() / 1000) : null }
	function fmt(epoch) { return epoch ? toLocal(epoch).replace('T', ' ') : '–' }

	function start() {
		const root = document.getElementById('kn-admin')
		if (!root) return
		const api = root.dataset.api
		const body = document.getElementById('kn-body')
		const status = h('span', { class: 'kn-status' })
		function say(m, err) { status.textContent = m; status.style.color = err ? 'var(--color-error-text)' : '' }

		async function load() {
			const d = await call('GET', api)
			body.textContent = ''
			// --- settings
			const bar = h('input', { type: 'checkbox', id: 'kn-bar', className: 'checkbox', checked: d.settings.bar })
			const denied = h('input', { type: 'text', maxLength: 64, value: d.settings.deniedGroup })
			const apps = d.offers.map(o => {
				const c = h('input', { type: 'checkbox', id: 'kn-app-' + o.app, className: 'checkbox', checked: d.settings.allowed.includes(o.app) })
				c.dataset.app = o.app
				const pos = h('input', { type: 'number', min: 1, max: 999, value: o.position || '', style: 'width:5em' })
				pos.title = 'Position of its sticky widget in the dashboard: 1 = first (top left), 2 = next…'
				return { c, pos, row: h('p', {}, c, h('label', { htmlFor: c.id, textContent: ' ' + o.label + ' (' + o.app + ')   ' }), h('label', {}, 'Position ', pos)) }
			})
			const save = h('button', { type: 'button', class: 'primary', textContent: 'Save' })
			save.onclick = async () => {
				try {
					const r = await call('POST', api.replace(/\/admin$/, '') + '/settings', {
						bar: bar.checked, allowed: apps.filter(a => a.c.checked).map(a => a.c.dataset.app), deniedGroup: denied.value,
						order: Object.fromEntries(apps.filter(a => a.pos.value).map(a => [a.c.dataset.app, parseInt(a.pos.value, 10)])),
					})
					say('Saved. Dashboards changed: ' + r.dashboardsChanged + '.')
				} catch (e) { say(e.message, true) }
			}
			body.append(
				h('h3', {}, 'Bar and sticky dashboard'),
				h('p', {}, bar, h('label', { htmlFor: 'kn-bar', textContent: ' Show the thin bar under the header on every page' })),
				h('p', { class: 'settings-hint' }, 'Apps that offer the bar or a sticky dashboard widget. Untick an app to stop showing and pinning its items. Position = where its sticky widget goes in everyone\'s dashboard (1 = first, top left, then 2, 3…); the users\' own widgets follow:'),
				...(apps.length ? apps.map(a => a.row) : [h('p', { class: 'settings-hint', textContent: 'No app offers anything yet (kdvn_vision and kdvn_opinion appear here once updated).' })]),
				h('p', {}, h('label', {}, 'Denied group (these accounts see no bar and get no sticky widgets; empty = nobody) ', denied)),
				h('p', {}, save, ' ', status),
				h('p', { class: 'settings-hint' }, 'Sticky widgets are checked every hour and when you press Save. A user can remove one, and it comes back at the next check.'))

			// --- announcements
			const lv = h('select', {}, ...['info', 'warn', 'urgent'].map(v => h('option', { value: v, textContent: v })))
			const ja = h('input', { type: 'text', maxLength: 400 })
			const vi = h('input', { type: 'text', maxLength: 400 })
			const url = h('input', { type: 'text', maxLength: 500, placeholder: 'https://… or /apps/…' })
			const from = h('input', { type: 'datetime-local' })
			const to = h('input', { type: 'datetime-local' })
			let editing = null
			const form = h('div', { class: 'kn-form' },
				h('p', {}, h('label', {}, 'Level ', lv), ' ', h('small', { textContent: 'urgent cannot be closed by users' })),
				h('p', {}, h('label', {}, 'Nội dung (VI) ', vi)),
				h('p', {}, h('label', {}, '内容 (JA) ', ja)),
				h('p', {}, h('label', {}, 'Link (optional) ', url)),
				h('p', {}, h('label', {}, 'Starts ', from), ' ', h('label', {}, 'Ends (empty = no end) ', to)))
			const saveA = h('button', { type: 'button', class: 'primary', textContent: 'Save announcement' })
			const clear = h('button', { type: 'button', textContent: 'New' })
			function fill(a) {
				editing = a ? a.id : null
				lv.value = a ? a.level : 'info'; vi.value = a ? a.textVi : ''; ja.value = a ? a.textJa : ''; url.value = a ? a.url : ''
				from.value = a ? toLocal(a.startsAt) : ''; to.value = a ? toLocal(a.endsAt) : ''
			}
			saveA.onclick = async () => {
				try {
					await call('POST', api.replace(/\/admin$/, '') + '/announcements', {
						id: editing, level: lv.value, textJa: ja.value, textVi: vi.value, url: url.value, startsAt: toEpoch(from.value), endsAt: toEpoch(to.value),
					})
					await load()
				} catch (e) { say(e.message, true); window.alert(e.message) }
			}
			clear.onclick = () => fill(null)
			const now = Math.floor(Date.now() / 1000)
			const table = h('table', { class: 'grid' }, h('thead', {}, h('tr', {}, ...['Level', 'Text', 'From', 'To', 'Status', ''].map(t => h('th', { textContent: t })))))
			const tb = h('tbody')
			d.announcements.forEach(a => {
				const st = a.endsAt && a.endsAt < now ? 'Ended' : (a.startsAt > now ? 'Scheduled' : 'Active')
				const ed = h('button', { type: 'button', textContent: 'Edit' }); ed.onclick = () => { fill(a); form.scrollIntoView() }
				const del = h('button', { type: 'button', textContent: 'Delete' })
				del.onclick = async () => { if (window.confirm('Delete this announcement?')) { await call('DELETE', api.replace(/\/admin$/, '') + '/announcements/' + a.id); await load() } }
				tb.append(h('tr', {}, h('td', { textContent: a.level }), h('td', { textContent: a.textVi || a.textJa }), h('td', { textContent: fmt(a.startsAt) }),
					h('td', { textContent: fmt(a.endsAt) }), h('td', { textContent: st }), h('td', {}, ed, ' ', del)))
			})
			table.append(tb)
			body.append(h('h3', {}, 'Announcements'), h('p', { class: 'settings-hint' }, 'While an announcement is active the bar shows only announcements (urgent first); the vision returns after the end time.'),
				form, h('p', {}, saveA, ' ', clear), a_or_empty(d.announcements, table))
		}
		function a_or_empty(list, table) { return list.length ? table : h('p', { class: 'settings-hint', textContent: 'No announcements yet.' }) }
		load().catch(e => { body.textContent = e.message })
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start)
	else start()
})()
