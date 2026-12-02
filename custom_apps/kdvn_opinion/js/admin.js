/** Administration settings > Opinion boxes */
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
		const root = document.getElementById('ko-admin')
		if (!root) return
		const cfg = JSON.parse(root.dataset.config)
		const list = document.getElementById('ko-boxes')

		function blank() {
			return {
				id: 0, slug: '', name: '', lang: 'vi', theme: 'plain', intro: '', consent: '', thanks: '', anonAllowed: true, anonText: '', pubText: '',
				pubTick: '', topics: [], allowOther: false, readerGroup: '', enabled: false, locked: false,
			}
		}

		function render(box) {
			const f = {}
			function field(label, input, hint) {
				const wrap = el('div')
				wrap.appendChild(el('label', { text: label }))
				wrap.appendChild(input)
				if (hint) wrap.appendChild(el('small', { text: hint }))
				return wrap
			}
			function text(name, max) {
				f[name] = el('input', { type: 'text', maxlength: String(max) })
				f[name].value = box[name] || ''
				return f[name]
			}
			function area(name, max) {
				f[name] = el('textarea', { maxlength: String(max) })
				f[name].value = box[name] || ''
				return f[name]
			}
			function check(name, label) {
				f[name] = el('input', { type: 'checkbox' })
				f[name].checked = !!box[name]
				return el('label', { class: 'ko-check' }, [f[name], el('span', { text: label })])
			}

			const details = el('details', { class: 'ko-box' })
			if (!box.id) details.setAttribute('open', '')
			const badge = el('span', { class: 'ko-badge' + (box.enabled ? ' is-on' : ''), text: box.id ? (box.enabled ? 'ON' : 'off') : 'new' })
			details.appendChild(el('summary', { text: box.name || 'New box' }, [badge]))

			details.appendChild(field('Name', text('name', 120)))
			f.slug = text('slug', 40)
			if (box.locked) f.slug.setAttribute('readonly', '')
			details.appendChild(field('Address', f.slug, box.locked
				? 'Locked: this box already has opinions and the address may be printed.'
				: '3 to 40 lower-case letters, digits or "-". Locked after the first opinion.'))
			const address = el('div', { class: 'ko-address' })
			function showAddress() {
				const slug = f.slug.value.trim()
				address.textContent = slug ? cfg.addressTemplate.replace('SLUG-MARKER', slug) : ''
			}
			f.slug.addEventListener('input', showAddress)
			showAddress()
			details.appendChild(address)

			f.lang = el('select')
			;[['vi', 'Vietnamese'], ['en', 'English']].forEach(o => {
				const opt = el('option', { value: o[0], text: o[1] })
				if (box.lang === o[0]) opt.selected = true
				f.lang.appendChild(opt)
			})
			details.appendChild(field('Language of the form', f.lang))
			f.theme = el('select')
			;[['plain', 'Plain card (any theme)'], ['union', 'Green (Kinden): sky blue and green, like the Union poster']].forEach(o => {
				const opt = el('option', { value: o[0], text: o[1] })
				if (box.theme === o[0]) opt.selected = true
				f.theme.appendChild(opt)
			})
			details.appendChild(field('Look of the form', f.theme))
			details.appendChild(field('Introduction', area('intro', 2000)))
			details.appendChild(field('Consent text (shown above the choice)', area('consent', 2000)))
			details.appendChild(field('Thank-you text (shown after sending)', area('thanks', 1000)))
			details.appendChild(check('anonAllowed', 'Allow anonymous opinions'))
			details.appendChild(field('Explanation of "Anonymous"', area('anonText', 1000)))
			details.appendChild(field('Explanation of "With my name"', area('pubText', 1000)))
			details.appendChild(field('Tick box text for named opinions (empty = no tick box)', text('pubTick', 500)))

			f.topics = el('textarea')
			f.topics.value = (box.topics || []).join('\n')
			details.appendChild(field('Topics, one per line (empty = no topics)', f.topics))
			details.appendChild(check('allowOther', 'Add an "Other" topic with a free-text box'))

			f.readerGroup = el('select')
			f.readerGroup.appendChild(el('option', { value: '', text: '(none: box cannot be switched on)' }))
			let known = false
			cfg.groups.forEach(g => {
				const opt = el('option', { value: g.id, text: g.name === g.id ? g.id : g.name + ' (' + g.id + ')' })
				if (box.readerGroup === g.id) { opt.selected = true; known = true }
				f.readerGroup.appendChild(opt)
			})
			if (box.readerGroup && !known) {
				const opt = el('option', { value: box.readerGroup, text: box.readerGroup + ' (group no longer exists)' })
				opt.selected = true
				f.readerGroup.appendChild(opt)
			}
			details.appendChild(field('Readers: members of this group', f.readerGroup,
				'Only these people can open the opinions of this box. Administrators are not readers unless they are in the group.'))
			details.appendChild(check('enabled', 'Box is ON (staff can send opinions)'))

			const status = el('span', { class: 'ko-status' })
			const save = el('button', { type: 'button', class: 'primary', text: 'Save' })
			details.appendChild(el('div', { class: 'ko-actions' }, [save, status]))

			save.addEventListener('click', async () => {
				const body = {
					id: box.id,
					slug: f.slug.value,
					name: f.name.value,
					lang: f.lang.value,
					theme: f.theme.value,
					intro: f.intro.value,
					consent: f.consent.value,
					thanks: f.thanks.value,
					anonAllowed: f.anonAllowed.checked,
					anonText: f.anonText.value,
					pubText: f.pubText.value,
					pubTick: f.pubTick.value,
					topics: f.topics.value.split('\n'),
					allowOther: f.allowOther.checked,
					readerGroup: f.readerGroup.value,
					enabled: f.enabled.checked,
				}
				try {
					const response = await fetch(cfg.saveUrl, {
						method: 'POST',
						credentials: 'same-origin',
						headers: { 'Content-Type': 'application/json', Accept: 'application/json', requesttoken: document.head.dataset.requesttoken || '' },
						body: JSON.stringify({ box: body }),
					})
					let json = {}
					try { json = await response.json() } catch (e) { /* empty */ }
					if (!response.ok) throw new Error(json.message || 'Request failed (' + response.status + ').')
					const fresh = render(json.box)
					fresh.setAttribute('open', '')
					fresh.querySelector('.ko-status').textContent = 'Saved.'
					details.replaceWith(fresh)
				} catch (e) {
					status.textContent = e.message
					status.classList.add('is-error')
				}
			})
			return details
		}

		cfg.boxes.forEach(b => list.appendChild(render(b)))
		document.getElementById('ko-new').addEventListener('click', () => {
			const node = render(blank())
			list.appendChild(node)
			node.scrollIntoView({ behavior: 'smooth' })
		})
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start)
	else start()
})()
