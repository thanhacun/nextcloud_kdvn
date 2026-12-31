/** New Year message over the page. Made by office-control/newyear-2027/build.py: do not edit here. No letter text in this file (it can be fetched without signing in). */
(function () {
'use strict'
// Falling sakura (pale, notched petals) and peach blossom (deep pink, round petals, some whole flowers).
function petals(cv,n,fps){
  var c=cv.getContext('2d'),W,H,L=[],R=Math.random,last=0;
  function size(){W=cv.width=cv.dataset.w?+cv.dataset.w:innerWidth;H=cv.height=cv.dataset.h?+cv.dataset.h:innerHeight}
  size();if(!cv.dataset.w)addEventListener('resize',size);
  function sp(draw){var s=document.createElement('canvas');s.width=s.height=64;var x=s.getContext('2d');x.translate(32,32);draw(x);return s}
  function petal(x,a,b,notch){var g=x.createLinearGradient(0,14,0,-26);g.addColorStop(0,b);g.addColorStop(1,a);x.fillStyle=g;x.beginPath();x.moveTo(0,16);
    x.bezierCurveTo(-20,4,-17,-22,-5,-26);notch?x.lineTo(0,-19):x.quadraticCurveTo(0,-29,0,-28);x.lineTo(5,-26);x.bezierCurveTo(17,-22,20,4,0,16);x.fill()}
  function flower(a,b,notch){return sp(function(x){for(var i=0;i<5;i++){x.save();x.rotate(i*1.2566);x.translate(0,-13);x.scale(.62,.62);petal(x,a,b,notch);x.restore()}
    x.fillStyle='#ffd76a';for(i=0;i<7;i++){x.beginPath();x.arc(Math.cos(i*.9)*5,Math.sin(i*.9)*5,1.5,0,7);x.fill()}})}
  var S=[sp(function(x){petal(x,'#fff1f5','#f7b6ca',1)}),sp(function(x){petal(x,'#f77fa6','#d93a72',0)}),flower('#fff1f5','#f5a9c1',1),flower('#f98bae','#d2326b',0)];
  function add(top){var k=R();L.push({s:S[k<.45?0:k<.8?1:k<.9?2:3],x:R()*W*1.15-W*.05,y:top?-40:R()*H,z:(k<.8?14+R()*16:22+R()*14)*(H/1000+.35),v:.35+R()*.6,p:R()*7,r:R()*7,w:(R()-.5)*.03})}
  for(var i=0;i<n;i++)add(0);
  function f(t){requestAnimationFrame(f);if(t-last<1000/fps-3)return;var d=Math.min(4,(t-last)/16.7);last=t;c.clearRect(0,0,W,H);
    for(var i=L.length;i--;){var q=L[i];q.p+=.02*d;q.r+=q.w*d;q.y+=q.v*d*H/900;q.x+=(Math.sin(q.p)*.6-.15)*d*H/900;
      if(q.y>H+40){L.splice(i,1);add(1);continue}
      c.save();c.translate(q.x,q.y);c.rotate(q.r);c.scale(1,.55+.45*Math.abs(Math.cos(q.p)));c.globalAlpha=.9;c.drawImage(q.s,-q.z/2,-q.z/2,q.z,q.z);c.restore()}}
  requestAnimationFrame(f)}

// Two glasses meet: drawn, no footage. cheer(box) builds the scene, returns play(): a promise that ends when the scene is over.
function cheer(box){
  var N='http://www.w3.org/2000/svg',CX=960,CY=134; // CX,CY = where the rims touch
  function glass(id,tilt){var b='',i;
    for(i=0;i<11;i++){var x=-62+Math.random()*124,r=2.5+Math.random()*4;b+='<circle class="bub" cx="'+x+'" cy="-52" r="'+r+'" style="animation-duration:'+(1.6+Math.random()*2)+'s;animation-delay:-'+Math.random()*4+'s"/>'}
    return '<g id="'+id+'"><clipPath id="c'+id+'"><path d="M-92-300C-122-180-112-58 0-42C112-58 122-180 92-300Z"/></clipPath>'+
     '<path d="M-92-300C-122-180-112-58 0-42C112-58 122-180 92-300Z" fill="rgba(255,255,255,.10)"/>'+
     '<g clip-path="url(#c'+id+')"><g transform="rotate('+(-tilt)+' 0 -170)"><rect x="-200" y="-205" width="400" height="260" fill="url(#wine)"/><ellipse cx="0" cy="-205" rx="118" ry="11" fill="#fff0b8" opacity=".85"/></g>'+b+'</g>'+
     '<path d="M-7-44Q-5 90-9 176Q-40 192-96 199L96 199Q40 192 9 176Q5 90 7-44Z" fill="rgba(255,255,255,.38)"/><ellipse cx="0" cy="199" rx="96" ry="9" fill="rgba(255,255,255,.5)"/>'+
     '<path d="M-92-300C-122-180-112-58 0-42C112-58 122-180 92-300" fill="none" stroke="rgba(255,255,255,.75)" stroke-width="4"/>'+
     '<ellipse cx="0" cy="-300" rx="92" ry="12" fill="none" stroke="#fff" stroke-width="4"/>'+
     '<path d="M-84-262C-98-190-92-120-58-84" fill="none" stroke="#fff" stroke-width="9" stroke-linecap="round" opacity=".55"/></g>'}
  var sp='',i;for(i=0;i<22;i++){sp+='<path class="sp" d="M0-9L2.6-2.6L9 0L2.6 2.6L0 9L-2.6 2.6L-9 0L-2.6-2.6Z" fill="'+(i%3?'#ffe08a':'#fff')+'"/>'}
  box.innerHTML='<svg width="1920" height="890" viewBox="0 0 1920 890"><defs><linearGradient id="wine" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffe08a"/><stop offset="1" stop-color="#dc9a2c"/></linearGradient>'+
    '<radialGradient id="glow"><stop offset="0" stop-color="#ffe9a8" stop-opacity=".55"/><stop offset=".4" stop-color="#e9c46a" stop-opacity=".2"/><stop offset="1" stop-color="#e9c46a" stop-opacity="0"/></radialGradient></defs>'+
    '<circle id="glo" cx="'+CX+'" cy="'+CY+'" r="620" fill="url(#glow)" opacity=".5"/>'+glass('gl',14)+glass('gr',-14)+'<g transform="translate('+CX+' '+CY+')">'+sp+'</g></svg>'+
    '<div class="ct"><span lang="ja">乾杯！</span> Chúc mừng năm mới!</div>';
  var q=function(s){return box.querySelector(s)};
  // [ms, distance of the glass from the touching point, tilt]
  var K=[[0,900,2],[1500,90,4],[1900,0,14],[2060,34,10],[2700,70,8],[3300,60,9],[3700,0,14],[3880,30,11],[4800,46,10],[12000,52,9]],T=12000;
  // rim corner (92,-300) at scale 1.25: the glass is placed so that this corner is at CX,CY when the distance is 0
  function at(side,d,t){var a=t*Math.PI/180,x=1.25*(92*Math.cos(a)+300*Math.sin(a)),y=1.25*(92*Math.sin(a)-300*Math.cos(a));
    return 'translate('+(CX-side*(x+d))+'px,'+(CY-y)+'px) rotate('+side*t+'deg) scale(1.25)'}
  function move(el,side){return el.animate(K.map(function(k,i){return{offset:k[0]/T,transform:at(side,k[1],k[2]),easing:i==1||i==5?'ease-in':'ease-out'}}),{duration:T,fill:'both'})}
  var run=[];
  function play(){
    run=[move(q('#gl'),1),move(q('#gr'),-1)];
    run.push(box.animate([{opacity:0},{opacity:1,offset:.07},{opacity:1,offset:.92},{opacity:0}],{duration:T,fill:'both'}));
    run.push(q('#glo').animate([{opacity:.35},{opacity:.35,offset:.155},{opacity:1,offset:.17},{opacity:.5,offset:.3},{opacity:1,offset:.32},{opacity:.55}],{duration:T,fill:'both'}));
    run.push(q('.ct').animate([{opacity:0,offset:0},{opacity:0,offset:.17},{opacity:1,offset:.25},{opacity:1}],{duration:T,fill:'both'}));
    box.querySelectorAll('.sp').forEach(function(s,i){var a=i/22*6.283+Math.random()*.3,r=130+Math.random()*230,z=1+Math.random()*2.2;
      run.push(s.animate([{transform:'scale(0)',opacity:1},{transform:'translate('+Math.cos(a)*r+'px,'+Math.sin(a)*r+'px) scale('+z+') rotate(90deg)',opacity:1,offset:.6},{transform:'translate('+Math.cos(a)*r*1.2+'px,'+(Math.sin(a)*r*1.2+60)+'px) scale(0) rotate(180deg)',opacity:0}],{duration:1700,delay:i%2?1900:3700,easing:'ease-out',fill:'both'}))});
    return Promise.all(run.map(function(a){return a.finished})).then(function(){run.forEach(function(a){a.cancel()})})}
  play.stop=function(){run.forEach(function(a){a.cancel()});run=[]};return play}

const KEY = 'kdvn_greeting_2027'
function state() {
	const el = document.getElementById('initial-state-kdvn_greeting-letter')
	if (!el) return null
	try { return JSON.parse(new TextDecoder().decode(Uint8Array.from(atob(el.value), c => c.charCodeAt(0)))) } catch (e) { return null }
}
function start() {
	const s = state()
	if (!s || window.self !== window.top || !document.getElementById('header') || document.getElementById('kg')) return
	const box = document.createElement('div')
	box.id = 'kg'
	box.setAttribute('role', 'dialog')
	box.setAttribute('aria-modal', 'true')
	box.setAttribute('aria-label', s.ja + ' / ' + s.vi)
	box.innerHTML = '<div class="kg-top"><div><img alt="Kinden"><img alt="Vietnam"></div><button type="button" class="kg-x">Đóng · <span lang="ja">閉じる</span></button></div>'
		+ '<div class="kg-view" tabindex="-1"><div class="kg-roll"><div class="kg-head"><h1 lang="ja"></h1><h2 lang="vi"></h2></div>' + s.html + '</div></div><div class="kg-cheer"></div><canvas></canvas>'
	const $ = q => box.querySelector(q), view = $('.kg-view'), btn = $('.kg-x'), imgs = box.querySelectorAll('.kg-top img')
	imgs[0].src = OC.filePath('kdvn_greeting', 'img', 'logo-kinden-white.png')
	imgs[1].src = OC.filePath('kdvn_greeting', 'img', 'logo-vietnam-gold.png')
	$('h1').textContent = s.ja
	$('h2').textContent = s.vi
	const before = document.activeElement
	document.body.appendChild(box)
	const fit = () => $('.kg-cheer').style.setProperty('--c', Math.min(innerWidth / 1000, (innerHeight - 80) / 890, 1.4))
	addEventListener('resize', fit)
	fit()
	btn.focus({ preventScroll: true })
	let open = true
	function close(tell) {
		if (!open) return
		open = false
		if (!s.preview && tell) {
			fetch(OC.generateUrl('/apps/kdvn_greeting/seen'), { method: 'POST', headers: { requesttoken: OC.requestToken }, keepalive: true }).catch(() => {})
			try { localStorage.setItem(KEY, Date.now()) } catch (e) { /* private mode */ }
		}
		removeEventListener('keydown', key, true)
		removeEventListener('resize', fit)
		box.classList.add('out')
		setTimeout(() => { box.remove(); if (before && before.focus) before.focus({ preventScroll: true }) }, 600)
	}
	// the page below must not react to keys; scrolling keys work on the letter
	function key(e) {
		if (e.ctrlKey || e.metaKey || e.altKey || /^F\d/.test(e.key)) return
		e.stopPropagation()
		if (e.key === 'Escape') { e.preventDefault(); close(true); return }
		if (e.key === 'Tab') { e.preventDefault(); btn.focus(); return }
		const d = { ArrowDown: 80, ArrowUp: -80, PageDown: innerHeight * .8, PageUp: -innerHeight * .8 }[e.key]
		if (d) { e.preventDefault(); hold(); view.scrollBy({ top: d }) }
	}
	addEventListener('keydown', key, true)
	btn.addEventListener('click', () => close(true))
	addEventListener('storage', e => { if (e.key === KEY) close(false) }) // closed in another tab
	const still = matchMedia('(prefers-reduced-motion: reduce)').matches
	if (still) return // the letter stays, the reader scrolls and closes
	petals($('canvas'), innerWidth < 700 ? 16 : 34, 40)
	// Same speed as on the TV (title 5 s, then the whole letter in about 109 s); a reader who scrolls takes over for 4 s.
	const T = 108850
	let wait = performance.now() + 5200, last = 0, y = 0
	function hold() { wait = performance.now() + 4000 }
	;['wheel', 'touchstart', 'touchmove', 'pointerdown'].forEach(n => view.addEventListener(n, hold, { passive: true }))
	function step(t) {
		if (!open) return
		const end = view.scrollHeight - view.clientHeight, dt = Math.min(100, t - last)
		last = t
		if (t < wait) y = view.scrollTop
		else if (view.scrollTop >= end - 1) { setTimeout(toast, 5000); return }
		else { y += end * dt / T; view.scrollTop = y }
		requestAnimationFrame(step)
	}
	const play = cheer($('.kg-cheer'))
	function toast() {
		if (!open) return
		if (performance.now() < wait || view.scrollTop < view.scrollHeight - view.clientHeight - 2) { requestAnimationFrame(step); return } // still reading
		view.style.opacity = 0
		setTimeout(() => { if (open) play().then(() => close(true)) }, 1200)
	}
	requestAnimationFrame(step)
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start)
else start()
})()
