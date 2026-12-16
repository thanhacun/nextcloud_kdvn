/** Editor: list of years on the left, form on the right. All values go through .value / textContent (no innerHTML). */
(function () {
	'use strict'
	const API_TOKEN = () => document.head.dataset.requesttoken || ''
	function state() {
		const el = document.getElementById('initial-state-kdvn_vision-editor')
		if (!el) return null
		const bytes = Uint8Array.from(atob(el.value), c => c.charCodeAt(0))
		return JSON.parse(new TextDecoder().decode(bytes))
	}
	async function call(method, url, body) {
		const r = await fetch(url, {
			method, credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', Accept: 'application/json', requesttoken: API_TOKEN() },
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
	const FIELDS = ['tja', 'dja', 'tvi', 'dvi']

	function start() {
		const root = document.getElementById('kv-edit')
		const st = state()
		if (!root || !st) return
		const status = h('span', { class: 'kv-status' })
		let current = null // version being edited

		function say(msg, err) { status.textContent = msg; status.classList.toggle('is-error', !!err) }
		function input(label, value, opts = {}) {
			const i = opts.area ? h('textarea', { rows: opts.rows || 2 }) : h('input', { type: opts.type || 'text' })
			i.value = value || ''
			if (opts.max) i.maxLength = opts.max
			return { el: h('label', { class: 'kv-f' }, h('span', {}, label), i), i }
		}

		function rowsEditor(title, list, labels) {
			const wrap = h('div', { class: 'kv-rows' }, h('h3', {}, title))
			const body = h('div')
			wrap.append(body)
			const rows = []
			function add(r) {
				const f = {}
				const box = h('div', { class: 'kv-row' })
				const grid = h('div', { class: 'kv-two' })
				FIELDS.forEach((k, idx) => {
					f[k] = input(labels[idx], r[k], { area: true, rows: 2 })
				})
				grid.append(f.tja.el, f.tvi.el, f.dja.el, f.dvi.el)
				const ctl = h('div', { class: 'kv-rowctl' })
				const up = h('button', { type: 'button', textContent: '↑' })
				const down = h('button', { type: 'button', textContent: '↓' })
				const del = h('button', { type: 'button', textContent: 'Xóa / Remove' })
				const entry = { f, box }
				up.onclick = () => { const i = rows.indexOf(entry); if (i > 0) { rows.splice(i - 1, 0, rows.splice(i, 1)[0]); redraw() } }
				down.onclick = () => { const i = rows.indexOf(entry); if (i < rows.length - 1) { rows.splice(i + 1, 0, rows.splice(i, 1)[0]); redraw() } }
				del.onclick = () => { rows.splice(rows.indexOf(entry), 1); redraw() }
				ctl.append(up, down, del)
				box.append(grid, ctl)
				rows.push(entry)
			}
			function redraw() {
				body.textContent = ''
				rows.forEach((e, i) => { e.box.dataset.n = String(i + 1); body.append(e.box) })
			}
			;(list || []).forEach(add)
			redraw()
			const addBtn = h('button', { type: 'button', textContent: '+ Thêm / Add' })
			addBtn.onclick = () => { add({}); redraw() }
			wrap.append(addBtn)
			wrap.collect = () => rows.map(e => Object.fromEntries(FIELDS.map(k => [k, e.f[k].i.value])))
			return wrap
		}

		const side = h('div', { class: 'kv-side' })
		const main = h('div', { class: 'kv-main' })
		root.textContent = ''
		root.append(h('h2', {}, 'Tầm nhìn / 経営ビジョン: chỉnh sửa'), h('div', { class: 'kv-layout' }, side, main))

		async function loadList(selectId) {
			const { versions } = await call('GET', st.apiUrl)
			side.textContent = ''
			const nb = h('button', { type: 'button', class: 'primary', textContent: '+ Năm mới / New year' })
			nb.onclick = () => openForm({
				id: null, year: new Date().getFullYear() + 1, effectiveDate: (new Date().getFullYear() + 1) + '-01-01',
				signerJa: '', signerVi: '', status: 'draft',
				content: { banner_ja: '', banner_vi: '', title_ja: '', title_vi: '', vision_ja: '', vision_vi: '', policies: [], priorities: [] },
			})
			side.append(nb)
			versions.forEach(v => {
				const b = h('button', { type: 'button', class: 'kv-ver' + (v.id === selectId ? ' is-on' : ''), textContent: v.year + ' · ' + v.status })
				b.onclick = async () => openForm(await call('GET', st.apiUrl + '/' + v.id))
				side.append(b)
			})
			return versions
		}

		function openForm(v) {
			current = v
			const c = v.content
			const year = input('Năm / Year', String(v.year), { type: 'number' })
			const date = input('Ngày hiệu lực / Effective date (YYYY-MM-DD)', v.effectiveDate, { max: 10 })
			const sJa = input('Người ký (JA, tùy chọn)', v.signerJa, { max: 200 })
			const sVi = input('Người ký (VI), vd. Tổng Giám đốc – Ông …', v.signerVi, { max: 200 })
			const tJa = input('Tiêu đề / タイトル (JA)', c.title_ja, { max: 200 })
			const tVi = input('Tiêu đề (VI)', c.title_vi, { max: 200 })
			const bJa = input('Dòng ngắn trên thanh banner / バナー用の短文 (JA, tùy chọn)', c.banner_ja, { max: 200 })
			const bVi = input('Dòng ngắn trên thanh banner (VI, tùy chọn)', c.banner_vi, { max: 200 })
			const vJa = input('Tầm nhìn / 経営ビジョン (JA)', c.vision_ja, { area: true, rows: 3 })
			const vVi = input('Tầm nhìn (VI)', c.vision_vi, { area: true, rows: 4 })
			const pol = rowsEditor('Phương châm kinh doanh / 経営方針', c.policies, ['Tiêu đề (JA)', 'Mô tả (JA)', 'Tiêu đề (VI)', 'Mô tả (VI)'])
			const pri = rowsEditor('Hạng mục trọng điểm / 重点取組事項', c.priorities, ['Tiêu đề (JA)', 'Lý do / mô tả (JA)', 'Tiêu đề (VI)', 'Lý do / mô tả (VI)'])

			function payload() {
				return {
					id: current.id, year: parseInt(year.i.value, 10) || 0, effectiveDate: date.i.value.trim(),
					signerJa: sJa.i.value, signerVi: sVi.i.value,
					content: { banner_ja: bJa.i.value, banner_vi: bVi.i.value, title_ja: tJa.i.value, title_vi: tVi.i.value, vision_ja: vJa.i.value, vision_vi: vVi.i.value, policies: pol.collect(), priorities: pri.collect() },
				}
			}
			async function save() {
				const saved = await call('POST', st.apiUrl, payload())
				current = saved
				await loadList(saved.id)
				return saved
			}
			const bSave = h('button', { type: 'button', textContent: 'Lưu / Save' })
			bSave.onclick = async () => { try { await save(); say('Đã lưu / Saved.') } catch (e) { say(e.message, true) } }
			const bPub = h('button', { type: 'button', class: 'primary', textContent: 'Công bố / Publish' })
			bPub.onclick = async () => {
				if (!window.confirm('Công bố bản ' + (parseInt(year.i.value, 10) || '') + ' cho toàn công ty? Bản đang công bố sẽ được lưu trữ.')) return
				try { const s = await save(); await call('POST', st.apiUrl + '/' + s.id + '/publish'); await loadList(s.id); say('Đã công bố / Published.') } catch (e) { say(e.message, true) }
			}
			const bView = h('a', { class: 'button', textContent: 'Xem / View', href: st.pageUrl + (current.id ? '?id=' + current.id : '') })
			const ctl = h('p', { class: 'kv-actions' }, bSave, bPub, bView)
			if (v.id && v.status === 'draft') {
				const bDel = h('button', { type: 'button', textContent: 'Xóa bản nháp / Delete draft' })
				bDel.onclick = async () => {
					if (!window.confirm('Xóa bản nháp này?')) return
					try { await call('DELETE', st.apiUrl + '/' + v.id); main.textContent = ''; await loadList(); say('Đã xóa / Deleted.') } catch (e) { say(e.message, true) }
				}
				ctl.append(bDel)
			}
			ctl.append(status)
			status.textContent = ''
			main.textContent = ''
			const swStatus = h('span', { class: 'kv-status' })
			const barBox = h('input', { type: 'checkbox', checked: st.bar })
			const stickyBox = h('input', { type: 'checkbox', checked: st.sticky })
			async function saveSwitches() {
				try { await call('POST', st.switchesUrl, { bar: barBox.checked, sticky: stickyBox.checked }); swStatus.textContent = 'Đã lưu / Saved.'; swStatus.classList.remove('is-error') }
				catch (err) { swStatus.textContent = err.message; swStatus.classList.add('is-error') }
			}
			barBox.onchange = saveSwitches
			stickyBox.onchange = saveSwitches
			const switches = h('div', { class: 'kv-switches' },
				h('p', { class: 'kv-hint' }, 'Hiển thị / Display (cần quản trị viên cho phép Vision trong Notices / needs the admin to allow Vision in Notices):'),
				h('p', {}, h('label', {}, barBox, ' Hiện tầm nhìn trên thanh mỏng phía trên mọi trang, cho đến khi người dùng mở trang đầy đủ / Show the vision in the thin bar until the user opens the full page')),
				h('p', {}, h('label', {}, stickyBox, ' Ghim widget Vision lên đầu Dashboard của mọi người / Keep the Vision widget first in everyone\'s dashboard'), ' ', swStatus))
			main.append(
				switches,
				h('p', { class: 'kv-hint' }, 'Trạng thái / Status: ' + v.status + (v.status === 'published' ? ' (đang hiển thị / live)' : '')),
				h('div', { class: 'kv-two' }, year.el, date.el, sJa.el, sVi.el),
				h('div', { class: 'kv-two' }, tJa.el, tVi.el),
				h('div', { class: 'kv-two' }, vJa.el, vVi.el),
				h('div', { class: 'kv-two' }, bJa.el, bVi.el),
				pol, pri, ctl)
		}

		loadList().then(vs => { if (vs.length) call('GET', st.apiUrl + '/' + vs[0].id).then(openForm).catch(e => say(e.message, true)) }).catch(e => say(e.message, true))
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start)
	else start()
})()
