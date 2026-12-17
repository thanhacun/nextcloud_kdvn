/**
 * Reception tablet. Screens:
 *   welcome  -> "I have a visitor pass" -> scan (or type code) -> result
 *            -> "Walk-in guest"         -> form                 -> result
 *            -> "Leaving? Check out"    -> scan (or type code) -> result
 * Goes back to the welcome screen after one minute without a touch.
 * Vietnamese / English / Japanese. Plain JavaScript, no build step.
 */
(function () {
	'use strict'

	const DEFAULT_LANG = 'vi'
	const LOCALES = { vi: 'vi-VN', en: 'en-GB', ja: 'ja-JP' }
	const IDLE_SECONDS = 60
	const RESULT_SECONDS = 9

	const T = {
		vi: {
			morning: 'Chào buổi sáng', afternoon: 'Chào buổi chiều', evening: 'Chào buổi tối',
			welcome: 'Chào mừng quý khách đến {company}',
			havePass: 'Tôi có thẻ khách', havePassSub: 'Đã có lịch hẹn và mã QR',
			walkIn: 'Khách chưa có lịch hẹn', walkInSub: 'Đăng ký tại đây',
			leaving: 'Ra về? Check-out',
			scanIn: 'Đưa mã QR trên thẻ khách hoặc thẻ thường xuyên vào camera.',
			card_invalid: 'Thẻ này không còn dùng được. Vui lòng liên hệ lễ tân.', regularDone: 'Đã báo cho lễ tân.', regularAlready: 'Bạn đã check-in rồi.',
			scanOut: 'Đưa mã QR trên thẻ khách vào camera để check-out.',
			typeCode: 'Nhập mã', codeTitle: 'Nhập mã 6 ký tự trong email của bạn',
			checkIn: 'Check-in', checkOut: 'Check-out', back: 'Quay lại', send: 'Gửi',
			checking: 'Đang kiểm tra…',
			hello: 'Xin chào {guest}!',
			told: 'Chúng tôi đã báo cho {host} biết bạn đã đến. Vui lòng ngồi chờ trong giây lát.',
			already: 'Bạn đã check-in rồi. {host} đã được thông báo.',
			room: 'Phòng họp: {room}',
			bye: 'Cảm ơn {guest} đã ghé thăm. Hẹn gặp lại!',
			noPassOut: 'Không có thẻ khách? Vui lòng báo nhân viên lễ tân khi ra về.',
			name: 'Họ và tên', company: 'Công ty', phone: 'Số điện thoại',
			host: 'Bạn muốn gặp ai?', hostHint: 'Nhập ít nhất {n} chữ cái của tên (có dấu hoặc không dấu)', notSure: 'Tôi không chắc', change: 'Đổi',
			purpose: 'Mục đích', optional: '(không bắt buộc)',
			purposeChoose: 'Chọn mục đích…', purposeOther: 'Khác…', purposeOtherHint: 'Vui lòng ghi rõ mục đích',
			requiredLegend: '* Bắt buộc', fieldRequired: 'Vui lòng điền mục này', consentRequired: 'Vui lòng đánh dấu đồng ý để tiếp tục',
			hostMore: 'Còn nhiều kết quả khác. Hãy nhập thêm một từ của tên (ví dụ họ hoặc tên đệm).',
			noHostFound: 'Không tìm thấy. Hãy thử tên khác hoặc chọn "Tôi không chắc".',
			consent: 'Tôi đồng ý để {company} lưu các thông tin này nhằm quản lý khách ra vào. Thông tin sẽ được xóa sau {days} ngày.',
			required: 'Vui lòng điền họ tên, công ty, số điện thoại và đánh dấu đồng ý.',
			walkDone: 'Cảm ơn bạn! Vui lòng ngồi chờ, lễ tân sẽ hỗ trợ bạn ngay.',
			walkTold: 'Chúng tôi cũng đã báo cho {host}.',
			service: 'Giao hàng / dịch vụ', serviceSub: 'Bưu điện, giao hàng, kỹ thuật viên, nhà cung cấp',
			serviceKind: 'Bạn thuộc nhóm nào?', k_delivery: 'Bưu điện / Giao hàng', k_delivery_sub: 'Thư, bưu kiện, đồ ăn',
			k_supplier: 'Nhà cung cấp', k_supplier_sub: 'Nước, văn phòng phẩm, vật tư',
			k_technician: 'Kỹ thuật / Bảo trì', k_technician_sub: 'Kỹ thuật viên, sửa chữa',
			k_building: 'Dịch vụ tòa nhà', k_building_sub: 'Vệ sinh, bảo vệ, quản lý tòa nhà',
			serviceCompany: 'Công ty của bạn', serviceOther: 'Khác…', serviceOtherHint: 'Nhập tên công ty',
			serviceFor: 'Giao cho ai?', serviceForHint: 'Không chọn thì lễ tân sẽ nhận.', servicePhone: 'Số điện thoại', serviceSend: 'Gửi', serviceDone: 'Đã báo cho lễ tân. Vui lòng chờ trong giây lát.',
			serviceNeed: 'Vui lòng chọn công ty hoặc nhập tên.',
			not_found: 'Không tìm thấy thẻ khách này. Vui lòng kiểm tra lại mã hoặc hỏi nhân viên lễ tân.',
			cancelled: 'Lịch hẹn này đã bị hủy. Vui lòng hỏi nhân viên lễ tân.',
			too_early: 'Lịch hẹn của bạn bắt đầu lúc {time}. Có thể check-in trước 3 giờ.',
			expired: 'Thẻ khách này đã hết hiệu lực. Vui lòng hỏi nhân viên lễ tân.',
			not_checked_in: 'Thẻ này chưa được check-in.',
			already_out: 'Bạn đã check-out rồi. Cảm ơn bạn!',
			invalid: 'Thông tin chưa hợp lệ. Vui lòng kiểm tra lại số điện thoại.',
			network: 'Đã xảy ra lỗi. Vui lòng thử lại hoặc hỏi nhân viên lễ tân.',
			not_paired: 'Máy tính bảng này chưa được thiết lập. Vui lòng liên hệ IT.',
			noCamera: 'Không dùng được camera. Vui lòng nhập mã.',
			contactBtn: 'Điền nhanh từ mã QR danh bạ / danh thiếp', contactScan: 'Đưa mã QR danh bạ trên điện thoại hoặc danh thiếp vào camera.',
			contactNot: 'Mã này không phải danh bạ. Hãy thử mã khác hoặc điền tay.', contactBack: 'Điền tay', contactFilled: 'Đã điền từ mã QR. Vui lòng kiểm tra lại.',
			tabVisitors: 'Khách đến', tabBook: 'Đặt phòng họp',
		},
		en: {
			morning: 'Good morning', afternoon: 'Good afternoon', evening: 'Good evening',
			welcome: 'Welcome to {company}',
			havePass: 'I have a visitor pass', havePassSub: 'Invited, with a QR code',
			walkIn: 'Walk-in guest', walkInSub: 'No appointment? Register here',
			leaving: 'Leaving? Check out',
			scanIn: 'Hold the QR code on your visitor pass or regular card up to the camera.',
			card_invalid: 'This card can no longer be used. Please see reception.', regularDone: 'Reception has been told.', regularAlready: 'You are already checked in.',
			scanOut: 'Hold your visitor pass QR code up to the camera to check out.',
			typeCode: 'Type my code', codeTitle: 'Type the 6-character code from your email',
			checkIn: 'Check in', checkOut: 'Check out', back: 'Back', send: 'Send',
			checking: 'Checking…',
			hello: 'Welcome, {guest}!',
			told: 'We have let {host} know you are here. Please take a seat.',
			already: 'You are already checked in. {host} knows you are here.',
			room: 'Meeting room: {room}',
			bye: 'Thank you for visiting, {guest}. Goodbye!',
			noPassOut: 'No visitor pass? Please tell reception when you leave.',
			name: 'Your name', company: 'Company', phone: 'Phone',
			host: 'Who are you visiting?', hostHint: 'Type at least {n} letters of their name', notSure: "I'm not sure", change: 'Change',
			purpose: 'Purpose of visit', optional: '(optional)',
			purposeChoose: 'Choose a purpose…', purposeOther: 'Other…', purposeOtherHint: 'Please tell us the purpose',
			requiredLegend: '* Required', fieldRequired: 'Please fill in this field', consentRequired: 'Please tick the box to continue',
			hostMore: 'More people match. Type another word of the name (for example the family name).',
			noHostFound: 'No match. Try another spelling or choose "I\'m not sure".',
			consent: 'I agree that {company} stores these details to manage building visitors. They are deleted after {days} days.',
			required: 'Please fill in your name, company and phone, and tick the consent box.',
			walkDone: 'Thank you! Please take a seat. Reception will be with you shortly.',
			walkTold: 'We have also let {host} know.',
			service: 'Delivery or service', serviceSub: 'Post, courier, technician, supplier',
			serviceKind: 'What kind of visit?', k_delivery: 'Post / Delivery', k_delivery_sub: 'Mail, parcels, food',
			k_supplier: 'Supplier', k_supplier_sub: 'Water, stationery, supplies',
			k_technician: 'Technician / Maintenance', k_technician_sub: 'Engineer, repairs',
			k_building: 'Building services', k_building_sub: 'Cleaning, security, building management',
			serviceCompany: 'Your company', serviceOther: 'Other…', serviceOtherHint: 'Type the company name',
			serviceFor: 'Who is it for?', serviceForHint: 'If you do not choose, reception takes it.', servicePhone: 'Phone', serviceSend: 'Send', serviceDone: 'Reception has been told. Please wait a moment.',
			serviceNeed: 'Please choose your company or type its name.',
			not_found: 'We could not find this pass. Please check the code or ask reception staff.',
			cancelled: 'This visit was cancelled. Please ask reception staff.',
			too_early: 'Your visit starts at {time}. Check-in opens 3 hours before.',
			expired: 'This pass is no longer valid. Please ask reception staff.',
			not_checked_in: 'This pass is not checked in.',
			already_out: 'You have already checked out. Thank you!',
			invalid: 'Some details are not valid. Please check your phone number.',
			network: 'Something went wrong. Please try again or ask reception staff.',
			not_paired: 'This tablet is not set up for check-in. Please ask IT.',
			noCamera: 'The camera is not available. Please type your code.',
			contactBtn: 'Fill in from a contact QR (phone or business card)', contactScan: 'Show the contact QR from your phone or business card to the camera.',
			contactNot: 'This QR is not a contact. Try another one or type your details.', contactBack: 'Type instead', contactFilled: 'Filled in from the QR. Please check it.',
			tabVisitors: 'Visitors', tabBook: 'Book a room',
		},
		ja: {
			morning: 'おはようございます', afternoon: 'こんにちは', evening: 'こんばんは',
			welcome: '{company}へようこそ',
			havePass: '来訪者パスをお持ちの方', havePassSub: '事前にご招待いただいた方（QRコード）',
			walkIn: 'ご予約のないお客様', walkInSub: 'こちらで受付してください',
			leaving: 'お帰りの方（退館）',
			scanIn: '来訪者パスまたは常連カードのQRコードをカメラにかざしてください。',
			card_invalid: 'このカードは使用できません。受付にお声がけください。', regularDone: '受付に連絡しました。', regularAlready: 'すでにチェックイン済みです。',
			scanOut: '退館の際は来訪者パスのQRコードをカメラにかざしてください。',
			typeCode: 'コードを入力する', codeTitle: 'メールに記載された6文字のコードを入力してください',
			checkIn: '受付する', checkOut: '退館する', back: '戻る', send: '送信',
			checking: '確認中…',
			hello: '{guest}様、ようこそ',
			told: '{host}にご到着をお知らせしました。おかけになってお待ちください。',
			already: 'すでに受付済みです。{host}にお知らせ済みです。',
			room: '会議室：{room}',
			bye: '{guest}様、ご来訪ありがとうございました。',
			noPassOut: 'パスをお持ちでない方は、お帰りの際に受付にお声がけください。',
			name: 'お名前', company: '会社名', phone: '電話番号',
			host: '訪問先の担当者', hostHint: 'お名前を{n}文字以上入力してください', notSure: 'わからない', change: '変更',
			purpose: 'ご用件', optional: '（任意）',
			purposeChoose: 'ご用件を選択…', purposeOther: 'その他…', purposeOtherHint: 'ご用件をご記入ください',
			requiredLegend: '* 必須', fieldRequired: 'この項目を入力してください', consentRequired: '続けるには同意にチェックしてください',
			hostMore: '他にも該当者がいます。名前の別の部分(姓など)も入力してください。',
			noHostFound: '該当者が見つかりません。別の綴りをお試しいただくか「わからない」を選択してください。',
			consent: '来訪者管理のため、{company}がこの情報を保存することに同意します。情報は{days}日後に削除されます。',
			required: 'お名前、会社名、電話番号を入力し、同意にチェックしてください。',
			walkDone: 'ありがとうございます。おかけになってお待ちください。受付担当がすぐに参ります。',
			walkTold: '{host}にもお知らせしました。',
			service: '配達・サービス', serviceSub: '郵便、宅配、技術者、取引先',
			serviceKind: '訪問の種類を選んでください', k_delivery: '郵便・配達', k_delivery_sub: '郵便物、荷物、フード',
			k_supplier: '納入業者', k_supplier_sub: '水、文具、消耗品',
			k_technician: '技術者・保守', k_technician_sub: '修理、点検',
			k_building: 'ビルサービス', k_building_sub: '清掃、警備、ビル管理',
			serviceCompany: '会社名', serviceOther: 'その他…', serviceOtherHint: '会社名を入力してください',
			serviceFor: '宛先', serviceForHint: '選ばない場合は受付が対応します。', servicePhone: '電話番号', serviceSend: '送信', serviceDone: '受付に連絡しました。少々お待ちください。',
			serviceNeed: '会社を選ぶか、名前を入力してください。',
			not_found: 'パスが見つかりません。コードをご確認いただくか、受付スタッフにお声がけください。',
			cancelled: 'このご来訪はキャンセルされています。受付スタッフにお声がけください。',
			too_early: 'ご来訪は{time}からです。受付は開始3時間前から可能です。',
			expired: 'このパスは有効期限が切れています。受付スタッフにお声がけください。',
			not_checked_in: 'このパスは受付されていません。',
			already_out: 'すでに退館済みです。ありがとうございました。',
			invalid: '入力内容に誤りがあります。電話番号をご確認ください。',
			network: 'エラーが発生しました。もう一度お試しいただくか、受付スタッフにお声がけください。',
			not_paired: 'このタブレットは受付用に設定されていません。IT担当にお問い合わせください。',
			noCamera: 'カメラが使用できません。コードを入力してください。',
			contactBtn: '連絡先QR（スマートフォン・名刺）から入力', contactScan: 'スマートフォンの連絡先QRまたは名刺のQRをカメラにかざしてください。',
			contactNot: '連絡先のQRではありません。別のQRを試すか、手入力してください。', contactBack: '手入力する', contactFilled: 'QRから入力しました。内容を確認してください。',
			tabVisitors: '来訪者', tabBook: '会議室予約',
		},
	}

	function h(tag, attrs, ...children) {
		const el = document.createElement(tag)
		for (const [key, value] of Object.entries(attrs || {})) {
			if (value === null || value === undefined || value === false) continue
			if (key.startsWith('on')) el.addEventListener(key.slice(2), value)
			else if (key === 'class') el.className = value
			else if (value === true) el.setAttribute(key, '')
			else el.setAttribute(key, value)
		}
		for (const child of children.flat()) {
			if (child === null || child === undefined || child === false) continue
			el.append(child instanceof Node ? child : String(child))
		}
		return el
	}

	/**
	 * Reads a phone contact QR (vCard) or a business-card QR (MECARD) into name, company and phone.
	 * Only these three fields are taken; e-mail, address and the rest are dropped. Returns null if the text is no contact.
	 */
	function parseContact(text) {
		const clean = v => String(v || '').replace(/[\u0000-\u001f\u007f]/g, ' ').replace(/\s+/g, ' ').trim()
		const unesc = v => String(v || '').replace(/\\([,;:\\])/g, '$1').replace(/\\n/gi, ' ')
		let name = ''
		let company = ''
		let phone = ''
		const raw = String(text || '').trim()
		if (raw.length > 4000) return null
		if (/^BEGIN:VCARD/i.test(raw)) {
			const lines = raw.replace(/\r?\n[ \t]/g, '').split(/\r?\n/)
			let given = ''
			let family = ''
			for (const line of lines) {
				const i = line.indexOf(':')
				if (i < 1) continue
				const head = line.slice(0, i).toUpperCase().split(';')
				const prop = head[0].replace(/^.*\./, '')
				const val = line.slice(i + 1)
				if (prop === 'FN' && !name) name = unesc(val)
				else if (prop === 'N' && !given && !family) { const p = val.split(';'); family = unesc(p[0]); given = unesc(p[1]) }
				else if (prop === 'ORG' && !company) company = unesc(val.split(';')[0])
				else if (prop === 'TEL' && (!phone || head.some(x => /CELL|MOBILE/.test(x)))) phone = unesc(val).replace(/^tel:/i, '')
			}
			if (!name) name = (/[\u3000-\u9fff\uff00-\uffef]/.test(family + given) ? family + ' ' + given : given + ' ' + family).trim()
		} else if (/^MECARD:/i.test(raw)) {
			const parts = raw.slice(7).split(/(?<!\\);/)
			for (const part of parts) {
				const i = part.indexOf(':')
				if (i < 1) continue
				const key = part.slice(0, i).toUpperCase()
				const val = unesc(part.slice(i + 1))
				if (key === 'N' && !name) name = val.includes(',') ? val.split(',').reverse().map(x => x.trim()).join(' ') : val
				else if (key === 'ORG' && !company) company = val
				else if (key === 'TEL' && !phone) phone = val
			}
		} else {
			return null
		}
		name = clean(name).slice(0, 255)
		company = clean(company).slice(0, 255)
		phone = clean(phone).replace(/[^0-9+()\-. ]/g, '').slice(0, 64)
		if (!name && !company && !phone) return null
		return { name, company, phone }
	}

	function start() {
		const root = document.getElementById('kv-kiosk')
		if (!root) return
		const cfg = root.dataset
		let look = {}
		try { look = JSON.parse(cfg.appearance || '{}') } catch (e) { /* use defaults */ }
		if (look.accent) {
			root.style.setProperty('--kk-accent', look.accent)
			root.style.setProperty('--kk-accent-text', look.accentText || '#fff')
		}
		const loadedAt = Date.now()
		const RELOAD_AFTER_MS = 15 * 60 * 1000 // pick up new settings and app updates

		let purposes = []
		try { purposes = JSON.parse(cfg.purposes || '[]') } catch (e) { /* only "Other" */ }
		const maskHosts = cfg.maskHosts === '1'
		const MIN_HOST_LETTERS = maskHosts ? 3 : 2
		const newWalkin = () => ({
			guestName: '', guestCompany: '', guestPhone: '', filled: false, purpose: '', purposeOther: false,
			host: null, notSure: false, consent: false, error: '', errors: {},
		})
		const newService = () => ({ kind: '', company: '', other: false, phone: '', host: null, notSure: false, consent: false, error: '' })

		const state = {
			lang: DEFAULT_LANG,
			screen: 'welcome', // welcome | scan | code | walkin | contact | service | busy | result
			purpose: 'in',     // in | out (for scan / code)
			result: null,
			walkin: newWalkin(),
			service: newService(),
		}
		let idleTimer = null
		let resultTimer = null
		let lastScan = { value: '', at: 0 }

		const t = (key, params) => {
			let text = (T[state.lang] && T[state.lang][key]) || T.en[key] || key
			const all = Object.assign({ company: cfg.company, days: cfg.retentionDays }, params || {})
			for (const [k, v] of Object.entries(all)) text = text.split('{' + k + '}').join(v)
			return text
		}

		function go(screen, extra) {
			if (screen !== 'result') clearTimeout(resultTimer) // don't let an old result timer interrupt the next guest
			if (screen === 'scan' && cameraFailed) screen = 'code'
			if (screen === 'contact' && cameraFailed) screen = 'walkin'
			Object.assign(state, { screen }, extra || {})
			if (screen === 'welcome') {
				state.lang = DEFAULT_LANG
				state.walkin = newWalkin()
				state.service = newService()
			}
			if (screen === 'scan' || screen === 'contact') startCamera(); else stopCamera()
			render()
			touch()
		}

		// Back to the welcome screen after a minute without a touch.
		function touch() {
			clearTimeout(idleTimer)
			if (state.screen !== 'welcome' && state.screen !== 'result') {
				idleTimer = setTimeout(() => go('welcome'), IDLE_SECONDS * 1000)
			}
		}
		document.addEventListener('pointerdown', touch, true)
		document.addEventListener('keydown', touch, true)

		// --------------------------------------------------------- camera

		const video = h('video', { class: 'kk-video', autoplay: true, muted: true, playsinline: true })
		const canvas = document.createElement('canvas')
		const ctx = canvas.getContext('2d', { willReadFrequently: true })
		let stream = null
		let cameraFailed = false

		async function startCamera() {
			if (stream || cameraFailed) return
			try {
				stream = await navigator.mediaDevices.getUserMedia({
					video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false,
				})
				if (state.screen !== 'scan' && state.screen !== 'contact') { stopCamera(); return }
				video.srcObject = stream
				await video.play()
				scanLoop()
			} catch (e) {
				console.warn('Visitors kiosk: camera not available', e)
				cameraFailed = true
				stream = null
				if (state.screen === 'scan') go('code')
				else if (state.screen === 'contact') go('walkin')
			}
		}

		function stopCamera() {
			if (stream) stream.getTracks().forEach(track => track.stop())
			stream = null
			video.srcObject = null
		}

		function scanLoop() {
			if (!stream || (state.screen !== 'scan' && state.screen !== 'contact')) return
			if (video.readyState >= 2 && window.jsQR && video.videoWidth > 0) {
				const w = Math.min(640, video.videoWidth)
				const hgt = Math.round(video.videoHeight * (w / video.videoWidth))
				canvas.width = w
				canvas.height = hgt
				ctx.drawImage(video, 0, 0, w, hgt)
				const found = window.jsQR(ctx.getImageData(0, 0, w, hgt).data, w, hgt, { inversionAttempts: 'dontInvert' })
				if (found && found.data) {
					const now = Date.now()
					if (found.data !== lastScan.value || now - lastScan.at > 6000) {
						lastScan = { value: found.data, at: now }
						if (state.screen === 'contact') {
							const c = parseContact(found.data)
							if (c) { fillFromContact(c); return }
							state.contactNot = true
							render()
						} else {
							submitPass(found.data)
							return
						}
					}
				}
			}
			setTimeout(() => requestAnimationFrame(scanLoop), 200)
		}

		// ----------------------------------------------------------- server

		async function post(url, body) {
			try {
				const response = await fetch(url, {
					method: 'POST', credentials: 'omit',
					headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
					body: JSON.stringify(body),
				})
				return await response.json()
			} catch (e) {
				return { ok: false, error: 'network' }
			}
		}

		async function submitPass(value) {
			const out = state.purpose === 'out'
			go('busy')
			const res = await post(out ? cfg.checkOutUrl : cfg.checkInUrl, { value })
			showResult(Object.assign({ kind: out ? 'out' : 'in' }, res))
		}

		/** The guest still reads the form and ticks the consent box; nothing is sent from here. */
		function fillFromContact(c) {
			const w = state.walkin
			if (c.name) w.guestName = c.name
			if (c.company) w.guestCompany = c.company
			if (c.phone) w.guestPhone = c.phone
			w.errors = {}
			w.error = ''
			w.filled = true
			state.contactNot = false
			go('walkin')
		}

		/** Which required fields are still empty? Keys match the field names in walkInView. */
		function missingWalkIn(w) {
			const missing = {}
			if (!w.guestName.trim()) missing.guestName = 'fieldRequired'
			if (!w.guestCompany.trim()) missing.guestCompany = 'fieldRequired'
			if (!w.guestPhone.trim()) missing.guestPhone = 'fieldRequired'
			if (w.purposeOther && !w.purpose.trim()) missing.purpose = 'purposeOtherHint'
			if (!w.consent) missing.consent = 'consentRequired'
			return missing
		}

		async function submitWalkIn() {
			const w = state.walkin
			w.errors = missingWalkIn(w)
			if (Object.keys(w.errors).length) {
				w.error = t('required')
				render()
				const first = document.querySelector('#kv-kiosk [aria-invalid="true"]')
				if (first) first.scrollIntoView({ block: 'center', behavior: 'smooth' })
				return
			}
			w.error = ''
			go('busy')
			const res = await post(cfg.walkInUrl, {
				guestName: w.guestName, guestCompany: w.guestCompany, guestPhone: w.guestPhone,
				purpose: w.purpose, hostUid: w.host ? w.host.id : '', consent: true, language: state.lang,
			})
			if (!res.ok && (res.error === 'invalid' || res.error === 'consent')) {
				w.error = t(res.error === 'consent' ? 'required' : 'invalid')
				go('walkin')
				return
			}
			showResult(Object.assign({ kind: 'walkin' }, res))
		}

		async function submitService() {
			const v = state.service
			if (!v.company.trim()) { v.error = t('serviceNeed'); render(); return }
			if (!v.consent) { v.error = t('consentRequired'); render(); return }
			go('busy')
			const res = await post(cfg.serviceUrl, {
				kind: v.kind, company: v.company, guestPhone: v.phone, hostUid: v.host ? v.host.id : '', consent: true, language: state.lang,
			})
			if (!res.ok && (res.error === 'invalid' || res.error === 'consent')) {
				v.error = t(res.error === 'consent' ? 'required' : 'invalid')
				go('service')
				return
			}
			showResult(Object.assign({ kind: 'service' }, res))
		}

		function showResult(res) {
			clearTimeout(resultTimer)
			go('result', { result: res })
			resultTimer = setTimeout(() => go('welcome'), (res.ok ? RESULT_SECONDS : RESULT_SECONDS + 4) * 1000)
		}

		// ------------------------------------------------------------ views

		function greeting() {
			const hour = new Date().getHours()
			return t(hour < 11 ? 'morning' : hour < 18 ? 'afternoon' : 'evening')
		}

		function clock() {
			const now = new Date()
			return h('p', { class: 'kk-clock' },
				h('span', { class: 'kk-clock__time' }, now.toLocaleTimeString(LOCALES[state.lang], { hour: '2-digit', minute: '2-digit' })),
				h('span', { class: 'kk-clock__date' }, now.toLocaleDateString(LOCALES[state.lang], { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })),
			)
		}

		// ---------------------------------------------- optional second tab
		// A page shown inside this one (an iPad in kiosk mode cannot open another browser tab). The frame lives in its own
		// layer that render() never rebuilds, so the page keeps its state and does not reload when the clock redraws.
		const tabUrl = cfg.tabUrl || ''
		const hasTab = tabUrl !== ''
		// The framed page has its own language (?lang= in its address, English when absent); its buttons follow that, not the tablet's.
		let tabLang = null
		try { tabLang = new URL(tabUrl, location.href).searchParams.get('lang') } catch (e) { /* bad address */ }
		const tabText = (key, lang) => (T[lang] && T[lang][key]) || T.en[key]
		const tabLabel = (inFrame) => inFrame
			? tabText('tabBook', T[tabLang] ? tabLang : 'en')
			: (cfg.tabLabel || t('tabBook'))
		// Our own display page (same address as this tablet) draws its back button inside its header, where the sensor strip and
		// clock leave room for it; any other page gets the floating button below.
		let frameSrc = tabUrl
		let ownPage = false
		try {
			const u = new URL(tabUrl, location.href)
			if (u.origin === location.origin) {
				u.searchParams.set('embed', '1')
				frameSrc = u.toString()
				ownPage = true
			}
		} catch (e) { /* bad address */ }
		window.addEventListener('message', (e) => {
			if (ownPage && e.origin === location.origin && e.data && e.data.kdvnBack === true) showTab('visitors')
		})
		let frameLayer = null
		let frameTabs = null
		let frameIdle = null
		const FRAME_IDLE_SECONDS = 180

		// One button only: the visitor screen offers the other page, the framed page offers the way back (in its own language).
		function tabButtons(active) {
			const fl = T[tabLang] ? tabLang : 'en'
			return active === 'extra'
				? h('div', { class: 'kk-tabs' },
					h('button', { type: 'button', class: 'kk-tab', onclick: () => showTab('visitors') }, '‹ ' + tabText('tabVisitors', fl)))
				: h('div', { class: 'kk-tabs' },
					h('button', { type: 'button', class: 'kk-tab', onclick: () => showTab('extra') }, tabLabel(false)))
		}

		function showTab(which) {
			clearTimeout(frameIdle)
			if (which === 'visitors') {
				if (frameLayer) frameLayer.style.display = 'none'
				go('welcome')
				return
			}
			if (!frameLayer) {
				const iframe = h('iframe', { class: 'kk-embed', src: frameSrc, title: tabLabel(true), allow: "camera 'self'; fullscreen 'self'" })
				// Same-origin pages (our own display) tell us about touches, so a booking is not cut off; other sites cannot be watched.
				iframe.addEventListener('load', () => {
					try {
						iframe.contentWindow.document.addEventListener('pointerdown', frameTouched, true)
					} catch (e) { /* another website: no idle return */ }
					frameTouched()
				})
				frameTabs = h('nav', { class: 'kk-top kk-frame-top' })
				frameTabs.style.cssText = 'position:absolute;top:2.2vh;left:0;right:0;height:8vh;display:flex;justify-content:center;align-items:center;pointer-events:none;z-index:2'
				frameLayer = h('div', { class: 'kk-frame-layer' }, iframe, frameTabs)
				// The buttons float over the framed page's own header line (between logo and clock) so the page keeps the full height.
				// Layout inline as well: a browser that kept an older kiosk.css (cached for months) would otherwise open this
				// layer unstyled, behind the welcome screen, and the tab would look dead.
				frameLayer.style.cssText = 'position:fixed;top:0;right:0;bottom:0;left:0;z-index:11;display:none;flex-direction:column;background:#f2f3f1'
				iframe.style.cssText = 'flex:1;width:100%;border:0;background:#fff'
				document.body.append(frameLayer)
			}
			const bar = tabButtons('extra')
			bar.style.pointerEvents = 'auto'
			frameTabs.replaceChildren(ownPage ? '' : bar)
			frameLayer.style.display = 'flex'
			frameTouched()
		}

		// Back to the visitor welcome screen after 3 minutes without a touch in the frame (only where we can see touches).
		let frameWatchable = false
		function frameTouched() {
			clearTimeout(frameIdle)
			if (!frameLayer || frameLayer.style.display === 'none') return
			try {
				frameWatchable = !!frameLayer.querySelector('iframe').contentWindow.document
			} catch (e) { frameWatchable = false }
			if (frameWatchable) frameIdle = setTimeout(() => showTab('visitors'), FRAME_IDLE_SECONDS * 1000)
		}

		function topBar() {
			return h('nav', { class: 'kk-top' },
				state.screen === 'welcome'
					? h('span', { class: 'kk-top__company' }, look.logoUrl ? '' : cfg.company) // the logo already says it
					: h('button', { type: 'button', class: 'kk-lang', onclick: () => go('welcome') }, '‹ ' + t('back')),
				state.screen === 'welcome' && hasTab ? tabButtons('visitors') : null,
				h('span', { class: 'kk-langs' },
					[['vi', 'Tiếng Việt'], ['en', 'English'], ['ja', '日本語']].map(([code, label]) =>
						h('button', {
							type: 'button', lang: code,
							class: 'kk-lang' + (code === state.lang ? ' is-active' : ''),
							'aria-pressed': String(code === state.lang),
							onclick: () => { state.lang = code; render() },
						}, label)),
					document.fullscreenEnabled
						? h('button', { type: 'button', class: 'kk-lang', 'aria-label': 'Full screen', onclick: () => document.documentElement.requestFullscreen().catch(() => {}) }, '⛶')
						: null,
				),
			)
		}

		function custom(field) {
			const text = look.texts && look.texts[state.lang] && look.texts[state.lang][field]
			return text ? text.split('{company}').join(cfg.company) : ''
		}

		function welcomeView() {
			const message = custom('message')
			return h('main', { class: 'kk-main kk-welcome-screen' },
				h('div', { class: 'kk-hero' },
					look.logoUrl ? h('img', { class: 'kk-logo', src: look.logoUrl, alt: '' }) : null,
					h('p', { class: 'kk-greeting' }, greeting()),
					h('h1', { class: 'kk-title' }, custom('title') || t('welcome')),
					clock(),
					message ? h('p', { class: 'kk-message' }, message) : null,
				),
				h('div', { class: 'kk-choices' + ((look.walkIn === false) === !look.service ? ' kk-choices--single' : '') + (look.walkIn !== false && look.service ? ' kk-choices--three' : '') },
					h('button', { type: 'button', class: 'kk-choice kk-choice--primary', onclick: () => go('scan', { purpose: 'in' }) },
						h('span', { class: 'kk-choice__icon', 'aria-hidden': 'true' }, '▣'),
						h('span', { class: 'kk-choice__label' }, t('havePass')),
						h('span', { class: 'kk-choice__sub' }, t('havePassSub'))),
					look.walkIn === false ? null : h('button', { type: 'button', class: 'kk-choice', onclick: () => go('walkin') },
						h('span', { class: 'kk-choice__icon', 'aria-hidden': 'true' }, '✎'),
						h('span', { class: 'kk-choice__label' }, t('walkIn')),
						h('span', { class: 'kk-choice__sub' }, t('walkInSub'))),
					look.service ? h('button', { type: 'button', class: 'kk-choice', onclick: () => go('service') },
						h('span', { class: 'kk-choice__icon', 'aria-hidden': 'true' }, '📦'),
						h('span', { class: 'kk-choice__label' }, t('service')),
						h('span', { class: 'kk-choice__sub' }, t('serviceSub'))) : null,
				),
				look.checkOut === false ? null : h('button', { type: 'button', class: 'kk-leave', onclick: () => go('scan', { purpose: 'out' }) }, t('leaving')),
			)
		}

		function scanView() {
			const out = state.purpose === 'out'
			return h('main', { class: 'kk-main' },
				h('div', { class: 'kk-camera' }, video, h('div', { class: 'kk-frame', 'aria-hidden': 'true' })),
				h('p', { class: 'kk-text' }, t(out ? 'scanOut' : 'scanIn')),
				h('button', { type: 'button', class: 'kk-button kk-button--ghost', onclick: () => go('code') }, t('typeCode')),
				out ? h('p', { class: 'kk-text kk-muted kk-small' }, t('noPassOut')) : null,
			)
		}

		function contactView() {
			return h('main', { class: 'kk-main' },
				h('div', { class: 'kk-camera' }, video, h('div', { class: 'kk-frame', 'aria-hidden': 'true' })),
				h('p', { class: 'kk-text' }, t('contactScan')),
				state.contactNot ? h('p', { class: 'kk-error', role: 'alert' }, t('contactNot')) : null,
				h('button', { type: 'button', class: 'kk-button kk-button--ghost', onclick: () => go('walkin') }, t('contactBack')),
			)
		}

		function codeView() {
			const input = h('input', {
				class: 'kk-code-input', type: 'text', maxlength: 6, autocomplete: 'off', autocapitalize: 'characters',
				spellcheck: 'false', 'aria-label': t('codeTitle'),
				oninput: e => { e.target.value = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '') },
			})
			setTimeout(() => input.focus(), 50)
			return h('main', { class: 'kk-main' },
				cameraFailed ? h('p', { class: 'kk-text kk-muted' }, t('noCamera')) : null,
				h('form', { class: 'kk-code', onsubmit: e => { e.preventDefault(); if (input.value.length === 6) submitPass(input.value) } },
					h('p', { class: 'kk-text' }, t('codeTitle')),
					input,
					h('button', { type: 'submit', class: 'kk-button' }, t(state.purpose === 'out' ? 'checkOut' : 'checkIn')),
				),
			)
		}

		/** "Who is it for?" picker shared by the walk-in form and the delivery screen; `o` holds host and notSure. */
		function hostPicker(o) {
			let hostPart
			if (o.host || o.notSure) {
				hostPart = h('div', { class: 'kk-host-chosen' },
					h('span', {}, o.host ? o.host.name : t('notSure')),
					h('button', { type: 'button', class: 'kk-link', onclick: () => { o.host = null; o.notSure = false; render() } }, t('change')))
			} else {
				const results = h('div', { class: 'kk-host-results', role: 'listbox' })
				let timer = null
				let latest = 0
				const search = h('input', {
					class: 'kk-input', type: 'search', autocomplete: 'off', placeholder: t('hostHint', { n: MIN_HOST_LETTERS }), 'aria-label': t('host'),
					oninput: e => {
						clearTimeout(timer)
						const q = e.target.value.trim()
						latest++
						if (q.length < MIN_HOST_LETTERS) { results.replaceChildren(); return }
						const mine = latest
						timer = setTimeout(async () => {
							try {
								const res = await fetch(cfg.hostsUrl + '?q=' + encodeURIComponent(q), { credentials: 'omit', headers: { Accept: 'application/json' } })
								const data = await res.json()
								if (mine !== latest) return // a newer search is already on its way
								const hosts = data.hosts || []
								results.replaceChildren(...(hosts.length
									? [...hosts.map(host => h('button', { type: 'button', class: 'kk-host', role: 'option', onclick: () => { o.host = host; render() } }, host.name)),
										...(data.more ? [h('p', { class: 'kk-text kk-muted' }, t('hostMore'))] : [])]
									: [h('p', { class: 'kk-text kk-muted' }, t('noHostFound'))]))
							} catch (err) { /* ignore; the guest can pick "I'm not sure" */ }
						}, 300)
					},
				})
				hostPart = h('div', { class: 'kk-host-pick' }, search, results,
					h('button', { type: 'button', class: 'kk-link', onclick: () => { o.notSure = true; render() } }, t('notSure')))
			}
			return hostPart
		}

		function walkInView() {
			const w = state.walkin

			/** Clears a field's error as soon as the guest starts fixing it, without redrawing the form. */
			const clearError = (key, el) => {
				if (!w.errors[key]) return
				delete w.errors[key]
				const wrap = el.closest('.kk-field, .kk-consent')
				if (wrap) wrap.classList.remove('has-error')
				el.removeAttribute('aria-invalid')
				const message = wrap && wrap.querySelector('.kk-field__error')
				if (message) message.remove()
				if (!Object.keys(w.errors).length) {
					w.error = ''
					const summary = document.querySelector('#kv-kiosk .kk-form > .kk-error')
					if (summary) summary.remove()
				}
			}
			const bind = key => e => { w[key] = e.target.value; clearError(key, e.target) }
			const errorLine = key => w.errors[key] ? h('span', { class: 'kk-field__error', role: 'alert' }, t(w.errors[key])) : null
			const mark = key => w.errors[key] ? 'true' : null

			/** A labelled field. `required` adds the red star; the error shows right under the input. */
			const field = (key, label, input, required) => h('label', { class: 'kk-field' + (w.errors[key] ? ' has-error' : '') },
				h('span', { class: 'kk-field__label' },
					label,
					required ? h('span', { class: 'kk-req', 'aria-hidden': 'true' }, ' *') : h('span', { class: 'kk-opt' }, ' ' + t('optional'))),
				input,
				errorLine(key))
			const text = (key, type, max) => h('input', {
				class: 'kk-input', type, maxlength: max, autocomplete: 'off', value: w[key],
				required: true, 'aria-invalid': mark(key), oninput: bind(key),
			})

			// Who are you visiting? (optional)
			const hostPart = hostPicker(w)

			// Purpose of visit: a drop-down from the settings, plus "Other" with a free text box.
			const OTHER = '__other__'
			const select = h('select', {
				class: 'kk-input kk-select', 'aria-label': t('purpose'),
				onchange: e => {
					const other = e.target.value === OTHER
					w.purposeOther = other
					w.purpose = other ? '' : e.target.value
					delete w.errors.purpose
					render()
					if (other) { const box = document.querySelector('#kv-kiosk .kk-purpose-other'); if (box) box.focus() }
				},
			},
				h('option', { value: '' }, t('purposeChoose')),
				purposes.map(p => h('option', { value: p.value, selected: !w.purposeOther && w.purpose === p.value }, (p.labels && p.labels[state.lang]) || p.value)),
				h('option', { value: OTHER, selected: w.purposeOther }, t('purposeOther')))
			const purposePart = h('div', { class: 'kk-purpose' },
				select,
				w.purposeOther ? h('input', {
					class: 'kk-input kk-purpose-other', type: 'text', maxlength: 1000, autocomplete: 'off', value: w.purpose,
					placeholder: t('purposeOtherHint'), 'aria-label': t('purposeOtherHint'), 'aria-invalid': mark('purpose'), oninput: bind('purpose'),
				}) : null)

			return h('main', { class: 'kk-main kk-main--form' },
				h('h1', { class: 'kk-subtitle' }, t('walkIn')),
				cameraFailed ? null : h('button', { type: 'button', class: 'kk-button kk-button--ghost kk-contact', onclick: () => { state.contactNot = false; go('contact') } }, t('contactBtn')),
				w.filled ? h('p', { class: 'kk-text kk-muted', role: 'status' }, t('contactFilled')) : null,
				h('p', { class: 'kk-legend' }, h('span', { class: 'kk-req' }, '*'), ' ', t('requiredLegend').replace(/^\*\s*/, '')),
				h('form', { class: 'kk-form', novalidate: true, onsubmit: e => { e.preventDefault(); submitWalkIn() } },
					h('div', { class: 'kk-form__row' },
						field('guestName', t('name'), text('guestName', 'text', 255), true),
						field('guestCompany', t('company'), text('guestCompany', 'text', 255), true),
					),
					h('div', { class: 'kk-form__row' },
						field('guestPhone', t('phone'), text('guestPhone', 'tel', 64), true),
						h('div', { class: 'kk-field' }, h('span', { class: 'kk-field__label' }, t('host'), h('span', { class: 'kk-opt' }, ' ' + t('optional'))), hostPart),
					),
					h('div', { class: 'kk-field' + (w.errors.purpose ? ' has-error' : '') },
						h('span', { class: 'kk-field__label' }, t('purpose'), h('span', { class: 'kk-opt' }, ' ' + t('optional'))),
						purposePart,
						errorLine('purpose')),
					h('label', { class: 'kk-consent' + (w.errors.consent ? ' has-error' : '') },
						h('input', { type: 'checkbox', checked: w.consent, 'aria-invalid': mark('consent'), onchange: e => { w.consent = e.target.checked; clearError('consent', e.target) } }),
						h('span', {}, t('consent'), h('span', { class: 'kk-req', 'aria-hidden': 'true' }, ' *')),
						errorLine('consent')),
					w.error ? h('p', { class: 'kk-error', role: 'alert' }, w.error) : null,
					h('button', { type: 'submit', class: 'kk-button' }, t('send')),
				),
			)
		}

		/** Courier, supplier, technician, building service: pick the kind, then the company; no name needed. */
		function serviceView() {
			const v = state.service
			const kinds = look.serviceKinds || {}
			if (!v.kind) {
				const order = ['delivery', 'supplier', 'technician', 'building']
				return h('main', { class: 'kk-main' },
					h('h1', { class: 'kk-subtitle' }, t('serviceKind')),
					h('div', { class: 'kk-tiles' }, order.map(k => h('button', { type: 'button', class: 'kk-tile', onclick: () => { v.kind = k; v.error = ''; render() } },
						h('span', { class: 'kk-tile__label' }, t('k_' + k)),
						h('span', { class: 'kk-tile__sub' }, t('k_' + k + '_sub'))))),
					h('button', { type: 'button', class: 'kk-button kk-button--ghost', onclick: () => go('welcome') }, t('back')),
				)
			}
			const companies = kinds[v.kind] || []
			const pick = (name, other) => { v.other = other; v.company = other ? '' : name; v.error = ''; render(); if (other) { const box = document.querySelector('#kv-kiosk .kk-service-other'); if (box) box.focus() } }
			return h('main', { class: 'kk-main kk-main--form' },
				h('h1', { class: 'kk-subtitle' }, t('k_' + v.kind)),
				h('form', { class: 'kk-form', novalidate: true, onsubmit: e => { e.preventDefault(); submitService() } },
					h('div', { class: 'kk-field' },
						h('span', { class: 'kk-field__label' }, t('serviceCompany'), h('span', { class: 'kk-req', 'aria-hidden': 'true' }, ' *')),
						h('div', { class: 'kk-chips' },
							companies.map(name => h('button', { type: 'button', class: 'kk-chip' + (!v.other && v.company === name ? ' is-on' : ''), onclick: () => pick(name, false) }, name)),
							h('button', { type: 'button', class: 'kk-chip' + (v.other ? ' is-on' : ''), onclick: () => pick('', true) }, t('serviceOther'))),
						v.other || !companies.length ? h('input', {
							class: 'kk-input kk-service-other', type: 'text', maxlength: 255, autocomplete: 'off', value: v.company, placeholder: t('serviceOtherHint'),
							oninput: e => { v.company = e.target.value; v.error = '' },
						}) : null),
					h('label', { class: 'kk-field' },
						h('span', { class: 'kk-field__label' }, t('servicePhone'), h('span', { class: 'kk-opt' }, ' ' + t('optional'))),
						h('input', { class: 'kk-input', type: 'tel', maxlength: 64, autocomplete: 'off', value: v.phone, oninput: e => { v.phone = e.target.value } })),
					h('div', { class: 'kk-field' }, h('span', { class: 'kk-field__label' }, t('serviceFor'), h('span', { class: 'kk-opt' }, ' ' + t('optional'))), hostPicker(v),
						v.host || v.notSure ? null : h('p', { class: 'kk-text kk-muted kk-small' }, t('serviceForHint'))),
					h('label', { class: 'kk-consent' },
						h('input', { type: 'checkbox', checked: v.consent, onchange: e => { v.consent = e.target.checked; if (v.error) { v.error = ''; render() } } }),
						h('span', {}, t('consent'))),
					v.error ? h('p', { class: 'kk-error', role: 'alert' }, v.error) : null,
					h('div', { class: 'kk-row' },
						h('button', { type: 'button', class: 'kk-button kk-button--ghost', onclick: () => { v.kind = ''; v.company = ''; v.other = false; v.host = null; v.notSure = false; render() } }, t('back')),
						h('button', { type: 'submit', class: 'kk-button' }, t('serviceSend'))),
				),
			)
		}

		function resultView() {
			const res = state.result
			let lines
			if (!res.ok) {
				const time = res.startAt
					? new Date(res.startAt * 1000).toLocaleTimeString(LOCALES[state.lang], { hour: '2-digit', minute: '2-digit' })
					: ''
				lines = [h('p', { class: 'kk-text' }, t(T.en[res.error] ? res.error : 'network', { time }))]
			} else if (res.kind === 'out') {
				lines = [h('p', { class: 'kk-big' }, t('bye', { guest: res.guestName }))]
			} else if (res.regular) {
				lines = [
					h('p', { class: 'kk-big' }, t('hello', { guest: res.guestName })),
					h('p', { class: 'kk-text' }, t(res.already ? 'regularAlready' : 'regularDone')),
				]
			} else if (res.kind === 'service') {
				lines = [
					h('p', { class: 'kk-big' }, t('serviceDone')),
					res.hostName ? h('p', { class: 'kk-text kk-muted' }, t('walkTold', { host: res.hostName })) : null,
				]
			} else if (res.kind === 'walkin') {
				lines = [
					h('p', { class: 'kk-big' }, t('walkDone')),
					res.hostName ? h('p', { class: 'kk-text kk-muted' }, t('walkTold', { host: res.hostName })) : null,
				]
			} else {
				lines = [
					h('p', { class: 'kk-big' }, t('hello', { guest: res.guestName })),
					h('p', { class: 'kk-text' }, t(res.already ? 'already' : 'told', { host: res.hostName })),
					res.roomName ? h('p', { class: 'kk-text kk-muted' }, t('room', { room: res.roomName })) : null,
				]
			}
			return h('main', { class: 'kk-main' },
				h('div', { class: 'kk-result ' + (res.ok ? 'is-ok' : 'is-error'), role: 'status', 'aria-live': 'assertive' },
					h('div', { class: 'kk-result__icon', 'aria-hidden': 'true' }, res.ok ? '✓' : '!'),
					lines,
					h('button', { type: 'button', class: 'kk-button kk-button--ghost', onclick: () => go('welcome') }, t('back')),
				),
			)
		}

		function render() {
			document.documentElement.lang = state.lang
			const view = {
				welcome: welcomeView,
				scan: scanView,
				code: codeView,
				walkin: walkInView,
				contact: contactView,
				service: serviceView,
				busy: () => h('main', { class: 'kk-main' }, h('p', { class: 'kk-text kk-muted', role: 'status' }, t('checking'))),
				result: resultView,
			}[state.screen]()
			root.replaceChildren(topBar(), view)
			// Browsers pause a <video> when it is taken out of the page; resume it after re-rendering.
			if (stream && video.isConnected && video.paused) video.play().catch(() => {})
		}

		// Keep the clock and greeting fresh on the welcome screen.
		setInterval(() => {
			if (state.screen !== 'welcome' || (frameLayer && frameLayer.style.display !== 'none')) return
			if (Date.now() - loadedAt > RELOAD_AFTER_MS && navigator.onLine !== false) {
				window.location.reload() // only while nobody is using the tablet
				return
			}
			render()
		}, 30 * 1000)

		async function keepScreenOn() {
			try { if ('wakeLock' in navigator) await navigator.wakeLock.request('screen') } catch (e) { /* fine */ }
		}
		document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') keepScreenOn() })
		keepScreenOn()

		if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) cameraFailed = true
		go('welcome')
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start)
	else start()
})()
