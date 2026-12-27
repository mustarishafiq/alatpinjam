(() => {
'use strict';
const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
const el = (tag, cls, text) => { const e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; };

/* ---------- bahasa ---------- */
const ms = document.documentElement.lang === 'ms', MS = {
  "Show": "Tunjuk",
  "Hide": "Sorok",
  "Book :name (:code)": "Tempah :name (:code)",
  "Tap to change the file": "Tekan untuk tukar fail",
  "This photo cannot be read. Choose another one.": "Gambar ni tak boleh dibaca. Pilih yang lain.",
  "Change photo": "Tukar gambar",
  "Location access is off. Allow it in your browser settings.": "Akses lokasi ditutup. Benarkan dalam tetapan browser.",
  "Could not read the location. Tap to try again.": "Tak dapat baca lokasi. Tekan untuk cuba lagi.",
  "Record GPS location once": "Rekod lokasi GPS sekali",
  "Finding your location": "Mencari lokasi",
  "GPS location recorded": "Lokasi GPS dah direkod",
  "Copied": "Dah disalin",
  "Copy this link:": "Salin pautan ni:",
  "Hold the NFC tag against the back of the phone.": "Rapatkan tag NFC pada belakang telefon.",
  "The NFC tag is ready.": "Tag NFC dah siap ditulis.",
  "Could not write. Make sure NFC is on, then try again.": "Tak berjaya tulis. Pastikan NFC dibuka, kemudian cuba lagi.",
  "Your session has ended. Reload this page.": "Sesi dah tamat. Muat semula halaman ni.",
  "Could not save. Try again.": "Tak dapat disimpan. Cuba lagi.",
  "No connection. This tool is not counted yet, try again.": "Tak ada sambungan. Alat ni belum dikira, cuba lagi.",
  "The camera needs an https connection. Type the code for now.": "Kamera perlukan sambungan https. Taip kod buat sementara.",
  "The camera is not allowed. Type the code below.": "Kamera tak dibenarkan. Taip kod di bawah.",
  "Hold the phone against the tag": "Rapatkan telefon pada tag",
  "NFC could not be opened. Try again.": "NFC tak dapat dibuka. Cuba lagi.",
  ":n available": ":n alat ada",
  "Location marked": "Lokasi dah ditanda",
  ":name borrows": ":name ambil",
  ":name borrows 1 tool": ":name ambil 1 alat",
  ":name borrows :n tools": ":name ambil :n alat",
};
const T = (s, v = {}) => (ms && MS[s] || s).replace(/:(\w+)/g, (m, k) => v[k] ?? m);

/* ---------- panel ---------- */
const openPanel = id => { const d = document.getElementById(id); if (d && d.showModal && !d.open) { d.showModal(); d.dispatchEvent(new Event('buka')); } return d; };
document.addEventListener('click', e => {
  const o = e.target.closest('[data-open]'); if (o) openPanel(o.dataset.open);
  if (e.target.closest('[data-close]')) e.target.closest('dialog').close();
  if (e.target.matches('dialog.panel')) { const r = e.target.getBoundingClientRect(); if (e.clientY < r.top || e.clientY > r.bottom || e.clientX < r.left || e.clientX > r.right) e.target.close(); }
  const t = e.target.closest('[data-tunjuk]');
  if (t) { const i = document.getElementById(t.dataset.tunjuk), on = i.type === 'password'; i.type = on ? 'text' : 'password'; t.textContent = on ? T('Hide') : T('Show'); t.setAttribute('aria-pressed', on); }
  if (e.target.closest('[data-dismiss]')) e.target.closest('.mesej').remove();
  const due = e.target.closest('[data-due]');
  if (due) { const f = due.closest('fieldset'); $('input[type=date]', f).value = due.dataset.due; $$('[data-due]', f).forEach(b => b.setAttribute('aria-pressed', b === due)); }
});
document.addEventListener('change', e => { if (e.target.matches('.pilih > input[type=date]')) $$('[data-due]', e.target.parentNode).forEach(b => b.setAttribute('aria-pressed', b.dataset.due === e.target.value)); });
const fromHash = () => { if (location.hash === '#search') return $('#search input')?.focus(); if (/^#[a-z][\w-]*$/.test(location.hash)) openPanel(location.hash.slice(1)); };
addEventListener('hashchange', fromHash);

/* Kalau borang dalam panel ditolak, buka semula panel itu bersama mesejnya. */
const KEY = 'panel-akhir', bad = $('.mesej.salah'), last = sessionStorage.getItem(KEY); sessionStorage.removeItem(KEY);
if (bad && last && !document.body.dataset.kiosk) {
  const s = JSON.parse(last), d = s.path === location.pathname && document.getElementById(s.id);
  if (d) { if (s.book) fillBook(s.book); openPanel(s.id); bad.style.margin = '0 0 12px'; $('.panel-head', d).after(bad); }
} else fromHash();
document.addEventListener('submit', e => {
  const f = e.target;
  if (f.dataset.confirm && !confirm(f.dataset.confirm)) return e.preventDefault();
  if (f.dataset.sent) return e.preventDefault();
  const d = f.closest('dialog');
  if (d) sessionStorage.setItem(KEY, JSON.stringify({ id: d.id, path: location.pathname, book: d.id === 'p-tempah' ? { ...f.dataset, from: f.from.value, to: f.to.value } : null }));
  if (f.method === 'post') { f.dataset.sent = 1; setTimeout(() => $$('button:not([name])', f).forEach(b => b.disabled = true)); }
});
addEventListener('pageshow', e => { if (e.persisted) $$('form[data-sent]').forEach(f => { delete f.dataset.sent; $$('button', f).forEach(b => b.disabled = false); }); });

/* ---------- tempahan ---------- */
function fillBook(b) { const f = $('[data-bookform]'); f.action = b.book; f.dataset.book = b.book; f.dataset.name = b.name; f.dataset.code = b.code; f.from.value = b.from; f.to.value = b.to; $('#p-tempah-t').textContent = T('Book :name (:code)', b); }
document.addEventListener('click', e => {
  const b = e.target.closest('[data-book]:not(form)'); if (b) { fillBook(b.dataset); openPanel('p-tempah'); }
  const u = e.target.closest('[data-unbook]'); if (u) { $('[data-unbookform]').action = u.dataset.unbook; $('[data-bataltext]').textContent = u.dataset.text + (u.dataset.kit ? `, ${u.dataset.kit}` : ''); const one = $('[data-batalsatu]'); $('[data-batalset]').hidden = !u.dataset.kit; one.textContent = u.dataset.kit ? one.dataset.set : one.dataset.satu; one.className = `btn besar ${u.dataset.kit ? 'halus' : 'bahaya'}`; openPanel('p-batal'); }
});

/* ---------- gambar: kecilkan dalam telefon dulu supaya muat naik laju ---------- */
document.addEventListener('change', async e => {
  const f = e.target.closest('[data-fail]'); if (f) { if (f.files[0]) { const b = f.closest('.fail'); b.classList.add('ada'); $('strong', b).textContent = f.files[0].name; $('small', b).textContent = T('Tap to change the file'); } return; }
  const i = e.target; if (!i.matches('[data-photo]') || !i.files[0]) return;
  const label = i.closest('.foto'), text = $('span', label); let url;
  try {
    const bmp = await createImageBitmap(i.files[0], { imageOrientation: 'from-image' }), r = Math.min(1, 1600 / Math.max(bmp.width, bmp.height));
    const c = el('canvas'); c.width = Math.round(bmp.width * r); c.height = Math.round(bmp.height * r); c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height);
    const png = i.files[0].type === 'image/png' || i.files[0].type === 'image/webp';
    const blob = await new Promise(ok => c.toBlob(ok, png ? 'image/webp' : 'image/jpeg', .85));
    if (blob && (r < 1 || blob.size < i.files[0].size)) { const t = new DataTransfer(); t.items.add(new File([blob], blob.type === 'image/png' ? 'gambar.png' : blob.type === 'image/webp' ? 'gambar.webp' : 'gambar.jpg', { type: blob.type })); i.files = t.files; }
    url = URL.createObjectURL(i.files[0]);
  } catch { text.textContent = T('This photo cannot be read. Choose another one.'); i.value = ''; return; }
  $('img', label)?.remove(); const im = el('img'); im.alt = ''; im.src = url; label.prepend(im); text.textContent = T('Change photo');
});

/* ---------- GPS ---------- */
const where = () => new Promise((ok, no) => navigator.geolocation ? navigator.geolocation.getCurrentPosition(p => ok([p.coords.latitude.toFixed(7), p.coords.longitude.toFixed(7)]), no, { enableHighAccuracy: true, timeout: 12000, maximumAge: 30000 }) : no());
const gpsText = e => e && e.code === 1 ? T('Location access is off. Allow it in your browser settings.') : T('Could not read the location. Tap to try again.');
document.addEventListener('click', async e => {
  const b = e.target.closest('[data-gps]'); if (!b) return;
  const box = b.closest('.gps'), t = $('span', b), lat = $('[name=lat]', box), lng = $('[name=lng]', box);
  if (lat.value) { lat.value = lng.value = ''; b.classList.remove('ada'); t.textContent = T('Record GPS location once'); return; }
  t.textContent = T('Finding your location');
  try { [lat.value, lng.value] = await where(); b.classList.add('ada'); t.textContent = T('GPS location recorded'); } catch (x) { t.textContent = gpsText(x); }
});

/* ---------- salin dan NFC ---------- */
document.addEventListener('click', async e => {
  const c = e.target.closest('[data-copy]');
  if (c) { const old = c.textContent; try { await navigator.clipboard.writeText(c.dataset.copy); c.textContent = T('Copied'); } catch { prompt(T('Copy this link:'), c.dataset.copy); } setTimeout(() => c.textContent = old, 2000); }
  const n = e.target.closest('[data-nfc]');
  if (n) { const m = $('[data-nfcmsg]'); m.textContent = T('Hold the NFC tag against the back of the phone.'); try { await new NDEFReader().write({ records: [{ recordType: 'url', data: n.dataset.nfc }] }); m.textContent = T('The NFC tag is ready.'); } catch { m.textContent = T('Could not write. Make sure NFC is on, then try again.'); } }
});
if ('NDEFReader' in window) $$('[data-nfc],[data-nfcread]').forEach(b => b.hidden = false);

/* ---------- set alat ---------- */
$$('[data-tempahset]').forEach(f => { // tarikh berubah: alat yang bertembung dinyahtanda bersama sebabnya
  const sync = () => {
    if (f.from.value && f.to.value < f.from.value) f.to.value = f.from.value;
    $$('[data-sibuk]', f).forEach(c => {
      const hit = JSON.parse(c.dataset.sibuk).find(([a, b]) => a <= f.to.value && b >= f.from.value), why = $('[data-sebab]', c.parentNode);
      if (hit && !c.disabled) c.dataset.mahu = c.checked ? 1 : '';
      if (hit) c.checked = false; else if (c.disabled) c.checked = !!c.dataset.mahu;
      c.disabled = !!hit; why.hidden = !hit; why.textContent = hit ? hit[2] : ''; c.parentNode.classList.toggle('tak-ada', !!hit);
    });
  };
  f.addEventListener('change', sync); addEventListener('pageshow', sync); sync();
});
$$('[data-bilang]').forEach(f => { // butang tunjuk berapa alat yang ditanda
  const b = $('[data-n-alat]', f), n = () => { const k = $$('[data-ada]:checked', f).length; b.textContent = b.dataset.nAlat.split('|').at(k === 1 ? 0 : -1).replace('#', k); b.disabled = k < +(f.dataset.bilang || 1); };
  f.addEventListener('change', n); addEventListener('pageshow', n); n();
});
$$('[data-saring]').forEach(i => i.addEventListener('input', () => { const q = i.value.trim().toLowerCase(); let n = 0; $$('[data-cari]').forEach(r => { r.hidden = !r.dataset.cari.includes(q); n += !r.hidden; }); $('[data-kosong]').hidden = n > 0; }));
$$('[data-saring]').forEach(i => i.addEventListener('keydown', e => e.key === 'Enter' && e.preventDefault()));

/* ---------- audit stok ---------- */
const audit = $('[data-audit]'); let queue = Promise.resolve();
const count = (url, data) => queue = queue.then(async () => {
  const out = $('[data-hasil]', audit), say = (t, c) => { out.hidden = false; out.className = 'hasil ' + c; out.textContent = t; };
  try {
    const r = await fetch(url, { method: 'POST', body: data, headers: { Accept: 'application/json' } }), d = await r.json().catch(() => ({}));
    if (!r.ok) return say(r.status === 419 || r.status === 401 ? T('Your session has ended. Reload this page.') : d.message || T('Could not save. Try again.'), 'salah');
    $(`[data-item="${d.item}"]`, audit)?.remove();
    if (d.list) $(`[data-list=${d.list}]`, audit).insertAdjacentHTML('afterbegin', d.html);
    ['extra', 'found'].forEach(k => $(`[data-kad=${k}]`, audit).hidden = !$(`[data-list=${k}]`, audit).children.length);
    $('[data-n=found]', audit).textContent = $('[data-bar]', audit).value = d.found; $('[data-habis]', audit).hidden = !!$('[data-list=todo]', audit).children.length;
    say(d.text, d.list === 'extra' ? 'awas' : '');
  } catch { say(T('No connection. This tool is not counted yet, try again.'), 'salah'); }
});
if (audit) document.addEventListener('submit', e => {
  const f = e.target; if (!f.matches('[data-kira]')) return;
  e.preventDefault(); e.stopImmediatePropagation(); count(f.action, new FormData(f)); if ('taip' in f.dataset) { f.q.value = ''; f.q.focus(); }
}, true);

/* ---------- scan ---------- */
$$('[data-scan]').forEach(box => {
  const v = $('video', box), btn = $('[data-cam]', box), msg = $('[data-cammsg]', box), frame = $('.bingkai', box); let live = false;
  let same = '', at = 0;
  const go = q => {
    if (audit) { // kamera kekal terbuka; kod sama yang masih di depan kamera tak dihantar lagi
      const now = Date.now(), again = q === same && now - at < 2500; same = q; at = now;
      if (!again) { navigator.vibrate?.(60); const f = $('[data-taip]'), d = new FormData(f); d.set('q', q); count(f.action, d); }
      return;
    }
    if (!live) return; live = false; v.srcObject?.getTracks().forEach(t => t.stop()); navigator.vibrate?.(60); location.href = box.dataset.scan + '?q=' + encodeURIComponent(q);
  };
  const start = async () => {
    if (!navigator.mediaDevices) { msg.textContent = T('The camera needs an https connection. Type the code for now.'); return; }
    try { v.srcObject = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }); } catch { msg.textContent = T('The camera is not allowed. Type the code below.'); return; }
    v.hidden = frame.hidden = false; btn.hidden = true; msg.textContent = ''; await v.play(); live = true;
    let det = null; try { if ('BarcodeDetector' in window) det = new BarcodeDetector({ formats: (await BarcodeDetector.getSupportedFormats()).filter(f => f !== 'unknown') }); } catch {}
    const c = el('canvas'), x = c.getContext('2d', { willReadFrequently: true });
    const tick = async () => {
      if (!live) return;
      if (v.videoWidth) try {
        if (det) { const r = await det.detect(v); if (r[0]) { go(r[0].rawValue); if (!audit) return; } }
        else if (window.jsQR) { const k = Math.min(1, 720 / v.videoWidth); c.width = v.videoWidth * k; c.height = v.videoHeight * k; x.drawImage(v, 0, 0, c.width, c.height); const r = jsQR(x.getImageData(0, 0, c.width, c.height).data, c.width, c.height); if (r && r.data) { go(r.data); if (!audit) return; } }
      } catch {}
      setTimeout(tick, 160);
    };
    tick();
  };
  btn.addEventListener('click', start);
  if ('auto' in box.dataset && navigator.permissions) navigator.permissions.query({ name: 'camera' }).then(p => p.state === 'granted' && start()).catch(() => {});
  $('[data-nfcread]')?.addEventListener('click', async e => {
    e.target.textContent = T('Hold the phone against the tag');
    try { const n = new NDEFReader(); await n.scan(); n.onreading = ev => { const r = ev.message.records[0]; live = true; go(r && ['url', 'text'].includes(r.recordType) ? new TextDecoder().decode(r.data) : ev.serialNumber); }; } catch { e.target.textContent = T('NFC could not be opened. Try again.'); }
  });
});

/* ---------- peta ---------- */
const tiles = (m, url, credit) => { m.attributionControl.setPosition('topleft'); return L.tileLayer(url, { maxZoom: 19, attribution: credit }).addTo(m); };
const KL = [3.139, 101.687];
const show = id => { $$('[data-info]').forEach(a => a.hidden = a.dataset.info !== String(id)); };
$$('[data-map]').forEach(box => {
  if (!window.L) return;
  let map;
  const build = () => {
    if (map || !box.offsetWidth) return;
    const d = JSON.parse(box.dataset.map), diam = 'diam' in box.dataset, tags = []; map = L.map(box, diam ? { zoomControl: false, dragging: false, scrollWheelZoom: false, doubleClickZoom: false, touchZoom: false, boxZoom: false, keyboard: false } : { zoomControl: false }).setView(KL, 10); if (!diam) L.control.zoom({ position: 'topright' }).addTo(map); tiles(map, d.tiles, d.credit);
    const all = [], marks = {};
    d.places.forEach(p => { all.push(p.at); const h = el('div', 'titik' + (p.free ? '' : ' habis')); h.append(el('b', '', p.free), el('span', '', p.name)); tags.push(h); L.marker(p.at, { icon: L.divIcon({ html: h, iconSize: [140, 70], iconAnchor: [70, 21] }), title: `${p.name}, ${T(':n available', { n: p.free })}`, alt: p.name, keyboard: !diam }).on('click', () => { if (p.url) location.href = p.url; }).addTo(map); });
    const kecil = innerWidth < 700, S = kecil ? 46 : 54, gap = kecil ? 32 : 50, groups = {}; d.pins.forEach(p => (groups[p.at.map(n => n.toFixed(4))] ||= []).push(p));
    const pick = id => { Object.entries(marks).forEach(([k, m]) => { const on = k === String(id); m.getElement()?.firstChild.classList.toggle('pilihan', on); m.setZIndexOffset(on ? 1000 : 100); }); show(id); };
    Object.values(groups).forEach(g => g.forEach((p, k) => {
      all.push(p.at); const h = el('div', 'pin' + (p.late ? ' telat' : '')); let f;
      if (p.photo) { f = el('img', 'face'); f.src = p.photo; f.alt = ''; } else f = el('span', 'face h' + p.hue, p.ini);
      h.append(f); const row = Math.floor(k / 5), n = Math.min(5, g.length - row * 5), dx = ((k % 5) - (n - 1) / 2) * gap;
      marks[p.id] = L.marker(p.at, { icon: L.divIcon({ html: h, iconSize: [S, S + 6], iconAnchor: [S / 2 - dx, diam ? S / 2 + 3 : S + 30 + row * (S + 2)] }), title: `${p.name}, ${p.item}`, alt: `${p.name}, ${p.item}`, zIndexOffset: 100, keyboard: !diam }).on('click', () => pick(p.id)).addTo(map);
    }));
    if (all.length > 1) map.fitBounds(L.latLngBounds(all), { paddingTopLeft: kecil ? [58, 96] : [70, 110], paddingBottomRight: kecil ? [58, 52] : [70, 50], maxZoom: 15 }); else if (all.length) map.setView(all[0], 14);
    // nama tempat pindah ke tepi kalau muka orang menutupnya
    const label = () => {
      const muka = $$('.pin, .titik b', box).map(e => [e, e.getBoundingClientRect()]), b = box.getBoundingClientRect();
      tags.forEach(t => {
        const s = $('span', t); let best = Infinity, pos = '';
        ['', 'kanan', 'kiri', 'naik'].forEach(c => {
          t.classList.remove('kanan', 'kiri', 'naik'); if (c) t.classList.add(c); const r = s.getBoundingClientRect();
          const kena = muka.reduce((n, [e, m]) => e.parentNode === t ? n : n + Math.max(0, Math.min(r.right, m.right) - Math.max(r.left, m.left)) * Math.max(0, Math.min(r.bottom, m.bottom) - Math.max(r.top, m.top)), 0) + (r.left < b.left || r.right > b.right || r.bottom > b.bottom ? 400 : 0);
          if (kena < best - 1) { best = kena; pos = c; }
        });
        t.classList.remove('kanan', 'kiri', 'naik'); if (pos) t.classList.add(pos);
      });
    };
    map.on('zoomend resize', () => setTimeout(label)); setTimeout(label);
    const first = $('[data-info]:not([hidden])'); if (first && marks[first.dataset.info]) pick(first.dataset.info);
    document.addEventListener('click', e => { const b = e.target.closest('[data-show]'); if (b) { pick(b.dataset.show); b.closest('.lembar')?.scrollTo(0, 0); } });
  };
  build(); new ResizeObserver(() => map ? map.invalidateSize() : build()).observe(box);
});
$$('dialog').forEach(dlg => {
  const box = $('[data-pick]', dlg); if (!box) return;
  const f = box.closest('form'), lat = $('[name=lat]', f), lng = $('[name=lng]', f); let map, mark;
  const set = (a, zoom) => { lat.value = (+a[0]).toFixed(7); lng.value = (+a[1]).toFixed(7); if (!map) return; mark ? mark.setLatLng(a) : mark = L.marker(a, { icon: L.divIcon({ html: '<div class="titik"><b>&#10003;</b></div>', iconSize: [140, 42], iconAnchor: [70, 21] }) }).addTo(map); if (zoom) map.setView(a, 16); };
  dlg.addEventListener('buka', () => { if (!window.L || map) return; const a = lat.value ? [+lat.value, +lng.value] : null; map = L.map(box).setView(a || KL, a ? 15 : 10); tiles(map, box.dataset.tiles, box.dataset.credit); if (a) set(a); map.on('click', e => set([e.latlng.lat, e.latlng.lng])); });
  $('[data-here]', f).addEventListener('click', async e => { const t = $('span', e.currentTarget); t.textContent = T('Finding your location'); try { set(await where(), true); t.textContent = T('Location marked'); } catch (x) { t.textContent = gpsText(x); } });
});

/* ---------- kaunter ---------- */
const home = document.body.dataset.kiosk;
if (home) {
  let left = +document.body.dataset.idle || 0, start = left;
  const clock = $('[data-clock]'), tell = () => { const d = new Date(); clock.textContent = ms ? `${d.getHours() % 12 || 12}.${String(d.getMinutes()).padStart(2, '0')} ${d.getHours() < 12 ? 'pagi' : d.getHours() < 14 ? 'tengah hari' : d.getHours() < 19 ? 'petang' : 'malam'}` : `${d.getHours() % 12 || 12}:${String(d.getMinutes()).padStart(2, '0')} ${d.getHours() < 12 ? 'am' : 'pm'}`; };
  tell(); setInterval(() => { tell(); if (start && --left <= 0) location.replace(home); }, 1000);
  if (!start) setTimeout(() => location.replace(home), 20 * 60e3); // segarkan sesi dan senarai
  if (start > 10) ['pointerdown', 'keydown'].forEach(t => addEventListener(t, () => left = start));
  const f = $('[data-kioskform]');
  if (f) {
    const box = $('[data-pinbox]', f), pin = $('input', box), go = $('[data-go]', f), tools = $$('[name="items[]"]', f);
    const sync = () => {
      const r = $('[name=user]:checked', f), end = $('[name=days]:checked', f).dataset.hingga;
      tools.forEach(c => { // tempahan orang lain dalam tempoh ni: nyahtanda dan tunjuk sebabnya
        const hit = r && JSON.parse(c.dataset.tempah).find(([u, from]) => u !== +r.value && from <= end), why = $('[data-sebab]', c.parentNode);
        if (hit && !c.disabled) c.dataset.mahu = c.checked ? 1 : '';
        if (hit) c.checked = false; else if (c.disabled) c.checked = !!c.dataset.mahu;
        c.disabled = !!hit; why.hidden = !hit; why.textContent = hit ? hit[2] : '';
      });
      const n = tools.filter(c => c.checked).length;
      go.disabled = tools.length > 0 && !n;
      if (!r) return;
      go.textContent = T(!tools.length ? ':name borrows' : n === 1 ? ':name borrows 1 tool' : ':name borrows :n tools', { name: r.dataset.name, n });
      box.hidden = !('pin' in r.dataset); pin.required = !box.hidden;
    };
    f.addEventListener('change', e => { sync(); if (e.target.name === 'user') { pin.value = ''; if (!box.hidden && !tools.length) pin.focus(); } });
    addEventListener('pageshow', sync); sync();
  }
  // Pengimbas tangan menaip seperti papan kekunci, jadi fokus sentiasa sedia.
  if (matchMedia('(pointer: fine)').matches) $('[data-focus]')?.focus();
}
})();
