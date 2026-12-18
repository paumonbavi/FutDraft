/* =========================================================
   FutDraft v2 — Cliente Web (PC-First + Responsive)
   ========================================================= */
let S = {};
let sel = null;
let dragSrc = null;
let tac = 'int';
let vel = 420;                 // ms por minuto en simulación normal
let vivo = false;              // ¿reloj de partido corriendo?
let timer = null;
let enCurso = false;           // evita peticiones solapadas
let toastTimer = null;
let ocultarMgr = false;        // permite inspeccionar plantilla en fase míster
let ocultarPicker = false;     // oculta selector de 5 cartas sin perder las opciones
let modalNombreMostrado = false;
let torneoTab = 'previa';      // 'previa' | 'cuadro' | 'plantilla'
let partidoTab = 'mc';         // 'mc' | 'campo'

const RONDAS_DEF = ['Dieciseisavos', 'Octavos', 'Cuartos', 'Semifinal', 'Final'];
const RARITIES = new Set([
  'bronce', 'plata', 'comun', 'brillante', 'if',
  'icono', 'heroe', 'future', 'dfg', 'potm', 'star', 'especial',
]);
const RARITY_TXT = {
  bronce: 'Bronce',
  plata: 'Plata',
  comun: 'Oro Común',
  brillante: 'Oro Único',
  if: 'En Forma',
  icono: 'Icono',
  heroe: 'Héroe',
  future: 'Future Stars',
  dfg: 'Destined for Glory',
  potm: 'Jugador del Mes',
  star: 'Star Performer',
  especial: 'Especial',
};

const FORM_DOTS = {
  '4-4-2':         [[50,89],[14,70],[38,74],[62,74],[86,70],[14,44],[38,49],[62,49],[86,44],[38,18],[62,18]],
  '4-3-3':         [[50,89],[14,69],[38,74],[62,74],[86,69],[28,47],[50,55],[72,47],[18,22],[50,15],[82,22]],
  '4-3-3 (4)':     [[50,89],[14,70],[38,74],[62,74],[86,70],[30,52],[70,52],[50,34],[18,20],[50,14],[82,20]],
  '4-2-3-1':       [[50,89],[14,70],[38,75],[62,75],[86,70],[36,56],[64,56],[18,35],[50,34],[82,35],[50,14]],
  '4-1-2-1-2 (2)': [[50,89],[14,70],[38,75],[62,75],[86,70],[50,59],[28,45],[72,45],[50,32],[37,15],[63,15]],
  '4-2-2-2':       [[50,89],[14,70],[38,75],[62,75],[86,70],[35,55],[65,55],[27,34],[73,34],[37,15],[63,15]],
  '4-3-2-1':       [[50,89],[14,70],[38,75],[62,75],[86,70],[26,50],[50,55],[74,50],[33,31],[67,31],[50,14]],
  '3-5-2':         [[50,89],[25,73],[50,76],[75,73],[12,46],[36,56],[64,56],[88,46],[50,35],[37,15],[63,15]],
  '5-3-2':         [[50,89],[12,62],[30,73],[50,76],[70,73],[88,62],[28,47],[50,51],[72,47],[37,17],[63,17]],
};

const PALETAS_CLUB = [
  ['#1d4ed8', '#93c5fd'], ['#b91c1c', '#fca5a5'], ['#047857', '#6ee7b7'],
  ['#6d28d9', '#c4b5fd'], ['#b45309', '#fcd34d'], ['#0f766e', '#5eead4'],
  ['#be123c', '#fda4af'], ['#334155', '#e2e8f0'], ['#0369a1', '#7dd3fc'],
];

const $ = id => document.getElementById(id);
const esc = t => String(t ?? '').replace(/[&<>"']/g, c => ({
  '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
}[c]));

function mapY(y) {
  const n = Number(y);
  if (!Number.isFinite(n)) return 50;
  return Math.max(8, Math.min(92, n));
}

function clamp(v, min, max) {
  return Math.max(min, Math.min(max, v));
}

function nombreRonda(idx) {
  const info = S.rondas_info && S.rondas_info[idx];
  if (info && typeof info === 'object' && info.nombre) return info.nombre;
  if (typeof info === 'string' && info) return info;
  return RONDAS_DEF[idx] || 'Eliminatoria';
}

function toast(msg, esError = false) {
  const el = $('toast');
  if (!el) return;
  el.textContent = msg;
  el.className = 'toast show' + (esError ? ' err' : '');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => { el.className = 'toast'; }, 2800);
}

function pararReloj() {
  vivo = false;
  if (timer) {
    clearTimeout(timer);
    timer = null;
  }
}

/* ---------- API ---------- */
async function api(accion, datos = {}) {
  const res = await fetch(`api.php?a=${encodeURIComponent(accion)}`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ a: accion, ...datos }),
  });
  let json = null;
  try {
    json = await res.json();
  } catch {
    json = null;
  }
  if (!res.ok) {
    throw new Error((json && json.error) || `Error HTTP ${res.status}`);
  }
  if (json && typeof json === 'object' && !Array.isArray(json) && json.error) {
    throw new Error(json.error);
  }
  return json;
}

async function ir(accion, datos = {}) {
  const fasePrev = S.fase;
  try {
    const res = await api(accion, datos);
    S = res || {};
    if (S.tac && ['def', 'int', 'ofe'].includes(S.tac)) {
      tac = S.tac;
    }
    if (res && res.cerrar_picker) {
      ocultarPicker = true;
    } else if (accion === 'abrir_hueco' || accion === 'formacion' || accion === 'nuevo') {
      ocultarPicker = false;
    }
    if (accion === 'nuevo') {
      pararReloj();
      sel = null;
      dragSrc = null;
      ocultarMgr = false;
      ocultarPicker = false;
      modalNombreMostrado = false;
      torneoTab = 'previa';
      partidoTab = 'mc';
      cerrarModal();
    }
    if (accion === 'formacion') {
      ocultarMgr = false;
      sel = null;
    }
    if (accion === 'elegir' && fasePrev === 'mister' && S.fase === 'torneo') {
      torneoTab = 'previa';
      ocultarMgr = false;
    }
    if (S.fase === 'partido' && fasePrev !== 'partido') {
      partidoTab = 'mc';
    }
    pintar();
    if (S.fase === 'fin' && S.puede_nombrar && !modalNombreMostrado) {
      modalNombreMostrado = true;
      abrirModalNombre();
    }
    return true;
  } catch (err) {
    toast(err?.message || 'Error de conexión con el servidor', true);
    return false;
  }
}

/* ---------- Banderas, Camisetas y Escudos ---------- */
function codigoCortoPais(nat) {
  const clean = String(nat || '').trim();
  if (!clean) return '??';
  const partes = clean.split(/\s+/).filter(Boolean);
  if (partes.length >= 2) return (partes[0][0] + partes[1][0]).toUpperCase();
  return clean.slice(0, 3).toUpperCase();
}

function bandera(nat, cls = '') {
  const raw = String(nat || '').trim();
  if (!raw) return '';
  const fb = codigoCortoPais(raw);
  const iso = String((S.banderas && S.banderas[raw]) || '').toLowerCase();
  if (/^[a-z]{2}(-[a-z0-9]+)?$/.test(iso)) {
    const c = cls ? `flag-img ${cls}` : 'flag-img';
    return `<img class="${c}" src="https://flagcdn.com/w40/${iso}.png" srcset="https://flagcdn.com/w80/${iso}.png 2x" alt="${esc(raw)}" title="${esc(raw)}" loading="lazy" data-fb="${esc(fb)}" onerror="const s=document.createElement('span');s.className='flag-fb';s.textContent=this.dataset.fb;this.replaceWith(s);">`;
  }
  return `<span class="flag-fb" title="${esc(raw)}">${esc(fb)}</span>`;
}

function camisetaSvg(color) {
  const c = /^#[0-9a-f]{6}$/i.test(String(color || '')) ? color : '#2b5ea8';
  return `<svg viewBox="0 0 64 64" aria-hidden="true">
    <path d="M21 16c1-7 21-7 22 0 1 6-2 11-11 11s-12-5-11-11z" fill="#e2cbb5"/>
    <path d="M21 15c1-8 21-8 22 0-4-3-18-3-22 0z" fill="#2c221b" opacity=".82"/>
    <path d="M10 59 L13 35 L23 27 Q32 34 41 27 L51 35 L54 59 Z" fill="${c}" stroke="rgba(0,0,0,.38)" stroke-width="2" stroke-linejoin="round"/>
    <path d="M23 27 Q32 36 41 27" fill="none" stroke="rgba(255,255,255,.6)" stroke-width="2"/>
    <path d="M13 35 L20 38 L18 59 M51 35 L44 38 L46 59" fill="none" stroke="rgba(0,0,0,.18)" stroke-width="1.5"/>
  </svg>`;
}

function hashTexto(txt) {
  let h = 0;
  const s = String(txt || 'club');
  for (let i = 0; i < s.length; i++) h = ((h << 5) - h + s.charCodeAt(i)) | 0;
  return Math.abs(h);
}

function inicialesClub(nombre) {
  const palabras = String(nombre || 'FC').replace(/[^A-Za-zÁÉÍÓÚÜÑáéíóúüñ0-9\s]/g, '').trim().split(/\s+/).filter(Boolean);
  if (!palabras.length) return 'FC';
  if (palabras.length === 1) return palabras[0].slice(0, 3).toUpperCase();
  return palabras.slice(0, 3).map(w => w[0]).join('').toUpperCase();
}

function escudoSvg(nombre, c1, c2, size = 34) {
  const pal = PALETAS_CLUB[hashTexto(nombre) % PALETAS_CLUB.length];
  const col1 = /^#[0-9a-f]{6}$/i.test(String(c1 || '')) ? c1 : pal[0];
  const col2 = /^#[0-9a-f]{6}$/i.test(String(c2 || '')) ? c2 : pal[1];
  const ini = inicialesClub(nombre);
  const fSize = ini.length >= 3 ? 13 : 16;
  return `<svg class="crest-svg" width="${size}" height="${size}" style="flex:none" viewBox="0 0 48 52" aria-hidden="true">
    <path d="M24 3 L43 10 V26 C43 38 33 46 24 49 C15 46 5 38 5 26 V10 Z" fill="${col1}" stroke="${col2}" stroke-width="2.6"/>
    <path d="M24 7 L39 12.5 V25 C39 35 31 42 24 44.6 Z" fill="#ffffff" opacity=".09"/>
    <text x="24" y="30" text-anchor="middle" font-family="Barlow Condensed, Arial, sans-serif" font-size="${fSize}" font-weight="800" fill="#ffffff" letter-spacing="0.4">${esc(ini)}</text>
  </svg>`;
}

/* ---------- Helpers de datos ---------- */
function rarezaInfo(p) {
  const raw = String(p?.tipo_real || p?.tipo || '').toLowerCase().trim();
  if (RARITIES.has(raw)) {
    return { cls: raw, txt: RARITY_TXT[raw] || p.rarity || '' };
  }
  const rTxt = String(p?.rarity || '').toLowerCase();
  if (rTxt.includes('icon')) return { cls: 'icono', txt: RARITY_TXT.icono };
  if (rTxt.includes('hero')) return { cls: 'heroe', txt: RARITY_TXT.heroe };
  if (rTxt.includes('team of the week') || rTxt.includes('totw')) return { cls: 'if', txt: RARITY_TXT.if };
  if (rTxt.includes('future')) return { cls: 'future', txt: RARITY_TXT.future };
  if (rTxt.includes('destined')) return { cls: 'dfg', txt: RARITY_TXT.dfg };
  if (rTxt.includes('potm')) return { cls: 'potm', txt: RARITY_TXT.potm };
  if (rTxt.includes('star')) return { cls: 'star', txt: RARITY_TXT.star };
  if (rTxt && rTxt !== 'rare') return { cls: 'especial', txt: p.rarity };
  const ovr = Number(p?.ovr || 0);
  if (ovr >= 75) return { cls: 'brillante', txt: RARITY_TXT.brillante };
  if (ovr >= 65) return { cls: 'plata', txt: RARITY_TXT.plata };
  return { cls: 'bronce', txt: RARITY_TXT.bronce };
}

function clubBonito(club) {
  if (club === 'ICON') return 'Icono';
  if (club === 'HERO') return 'Héroe';
  return String(club || '');
}

function esEscala33() {
  if (S.quimica_max === 33 || S.q_max === 3) return true;
  const qList = S.q || [];
  if ((S.quimica || 0) > 33 || qList.some(v => Number(v) > 3)) return false;
  const tit = (S.sq || []).slice(0, 11).filter(Boolean).length;
  return tit >= 6 && qList.length > 0 && qList.every(v => Number(v) <= 3);
}

function claseChem(v) {
  const n = Number(v || 0);
  if (esEscala33()) {
    return n >= 3 ? 'q-hi' : (n >= 2 ? 'q-mid' : 'q-low');
  }
  return n >= 8 ? 'q-hi' : (n >= 5 ? 'q-mid' : 'q-low');
}

function claseChemTeam(total) {
  const n = Number(total || 0);
  if (esEscala33()) return n >= 26 ? '' : (n >= 16 ? 'mid' : 'low');
  return n >= 80 ? '' : (n >= 50 ? 'mid' : 'low');
}

function chemBarPct(total) {
  const n = Number(total || 0);
  if (esEscala33()) return clamp(Math.round((n / 33) * 100), 0, 100);
  return clamp(n, 0, 100);
}

function encajeNivel(slot) {
  const e = S.encajes && S.encajes[slot];
  if (e === null || e === undefined) return 3;
  if (typeof e === 'number') return clamp(e, 0, 3);
  const s = String(e).toLowerCase();
  if (s.includes('exact') || s === '3') return 3;
  if (s.includes('alt') || s === '2') return 2;
  if (s.includes('compat') || s === '1') return 1;
  return 0;
}

function posicionesJugador(p) {
  const raw = [p?.pos, ...((p && p.pos_alt) || [])].filter(Boolean);
  return [...new Set(raw)];
}

function targetClaseSlot(slot) {
  if (sel === null || sel === slot) return '';
  const orig = S.sq && S.sq[sel];
  if (!orig) return '';
  if (S.fase === 'partido') {
    if (slot >= 18) return '';
    if ((S.exp || []).includes(slot)) return '';
    if (slot >= 11 && (S.salidos || []).includes(slot)) return '';
  }
  if (slot >= 11) return '';
  const reqPos = S.pos?.[slot]?.[0] || '';
  if (!reqPos) return '';
  const propias = posicionesJugador(orig);
  if (propias.includes(reqPos)) return 'target-exact';
  const compatMap = S.pos_compat || {};
  const compatibles = propias.flatMap(pos => Array.isArray(compatMap[pos]) ? compatMap[pos] : []);
  if (compatibles.includes(reqPos)) return 'target-compat';
  return '';
}

function parsePrevia(pv) {
  if (!pv || typeof pv !== 'object') return null;
  let w = pv.win ?? pv.victoria ?? pv.p_yo ?? pv.g_yo ?? pv.yo ?? null;
  let d = pv.draw ?? pv.empate ?? pv.p_emp ?? pv.emp ?? null;
  let l = pv.lose ?? pv.derrota ?? pv.p_riv ?? pv.g_riv ?? pv.riv ?? null;
  if (w === null || d === null || l === null) return null;
  w = Number(w); d = Number(d); l = Number(l);
  if ([w, d, l].some(x => !Number.isFinite(x))) return null;
  if (w + d + l <= 1.25) {
    w *= 100; d *= 100; l *= 100;
  }
  const sum = w + d + l || 1;
  const wr = Math.round((w / sum) * 100);
  const dr = Math.round((d / sum) * 100);
  const lr = Math.max(0, 100 - wr - dr);
  let pase = pv.pase ?? pv.p_pase ?? pv.avanzar ?? pv.pass ?? (w + d * 0.5);
  pase = Number(pase);
  if (Number.isFinite(pase) && pase <= 1.05 && w + d + l <= 105) pase *= 100;
  const xgYo = pv.xg_yo ?? pv.lambda_yo ?? pv.l_yo ?? (Array.isArray(pv.xg) ? pv.xg[0] : null);
  const xgRv = pv.xg_riv ?? pv.lambda_riv ?? pv.l_riv ?? (Array.isArray(pv.xg) ? pv.xg[1] : null);
  return {
    win: wr,
    draw: dr,
    lose: lr,
    pase: Number.isFinite(pase) ? clamp(Math.round(pase), 0, 100) : Math.round(wr + dr / 2),
    xgYo: Number.isFinite(Number(xgYo)) ? Number(xgYo).toFixed(2) : null,
    xgRv: Number.isFinite(Number(xgRv)) ? Number(xgRv).toFixed(2) : null,
  };
}

/* ---------- Render de Cartas ---------- */
function miniCarta(p, opts = {}) {
  const { slot, q = null, subLabel = '', bench = false } = opts;
  const les = S.les || [];
  const exp = S.exp || [];
  const sal = S.salidos || [];
  const amMap = S.amarillas || {};

  if (!p) {
    const abrible = S.fase === 'draft' && S.cap_elegido && slot !== null && sel === null;
    const tieneGuardadas = S.fase === 'draft' && ocultarPicker && S.op_hueco === slot && (S.op || []).length > 0;
    const esCapPendiente = S.fase === 'draft' && !S.cap_elegido && S.op_hueco === slot;
    const posTxt = slot === null ? '?' : (slot < 11 ? (S.pos?.[slot]?.[0] || '?') : (S.bench_req?.[slot] || 'RES'));
    const targetCls = slot !== null ? targetClaseSlot(slot) : '';
    const emptyCls = [
      'slot-empty',
      bench ? 'bench-empty' : '',
      (esCapPendiente || tieneGuardadas) ? 'cap-next' : '',
    ].filter(Boolean).join(' ');
    const wrapCls = ['card-wrap', targetCls].filter(Boolean).join(' ');
    const hint = tieneGuardadas ? 'Retomar 5 opciones' : (abrible ? 'Elegir carta' : (sel !== null && S.fase !== 'partido' ? 'Mover aquí' : 'Vacío'));

    return `<div class="${wrapCls}" onclick="tocarHueco(${slot})" ondragover="dragSobre(event)" ondragleave="dragFuera(event)" ondrop="soltar(event,${slot})" title="${esc(posTxt)} · ${esc(hint)}">
      <div class="${emptyCls}">
        ${(abrible || esCapPendiente || tieneGuardadas) ? '<span class="plus">+</span>' : ''}
        <span class="pos-lbl">${esc(posTxt)}</span>
      </div>
      ${subLabel ? `<span class="sub-req-pill">${esc(subLabel)}</span>` : ''}
    </div>`;
  }

  const rar = rarezaInfo(p);
  const estaLes = slot !== null && les.includes(slot);
  const estaExp = slot !== null && exp.includes(slot);
  const estaSal = S.fase === 'partido' && slot !== null && slot >= 11 && sal.includes(slot);
  const noSub = S.fase === 'partido' && slot !== null && slot >= 18;
  const esCap = slot !== null && S.cap === slot;
  const numAm = slot !== null ? Number(amMap[slot] || 0) : 0;

  const targetCls = slot !== null ? targetClaseSlot(slot) : '';
  const wrapCls = [
    'card-wrap',
    slot !== null && sel === slot ? 'selected' : '',
    targetCls,
    (estaSal || noSub) ? 'is-out' : '',
    estaExp ? 'is-exp' : '',
  ].filter(Boolean).join(' ');

  const draggable = slot !== null && !(S.fase === 'partido' && (slot >= 18 || estaExp || estaSal));
  const clubShort = clubBonito(p.club);
  const enc = (slot !== null && slot < 11) ? encajeNivel(slot) : 3;
  const nc = p.nc || p.n || '';

  let badges = '';
  if (esCap) badges += `<span class="c-badge cap" title="Capitán">C</span>`;
  if (estaExp || numAm >= 2) badges += `<span class="c-badge roja" title="Expulsado"></span>`;
  else if (estaLes) badges += `<span class="c-badge les" title="Lesionado: haz un cambio">+</span>`;
  else if (numAm === 1) badges += `<span class="c-badge am" title="Tarjeta amarilla"></span>`;
  if (estaSal) badges += `<span class="c-badge out">SALIÓ</span>`;

  const alts = (p.pos_alt || []).filter(x => x && x !== p.pos);
  const statusTxt = estaExp ? ' · Expulsado' : (estaLes ? ' · Lesionado' : (estaSal ? ' · Ya salió' : (noSub ? ' · Reserva' : '')));
  const titleTxt = `${p.n} (${p.pos}${alts.length ? '/' + alts.join(',') : ''}) · ${p.ovr} · ${clubShort} · ${p.liga || ''}${q !== null ? ` · Q ${q}` : ''}${statusTxt}`;

  const qHtml = q !== null
    ? `<span class="chem-pill ${claseChem(q)}">Q ${Number(q)}</span>`
    : '';

  return `<div class="${wrapCls}" ${draggable ? `draggable="true" ondragstart="iniciarDrag(event,${slot})" ondragend="finDrag()"` : ''} onclick="tocarHueco(${slot})" ondragover="dragSobre(event)" ondragleave="dragFuera(event)" ondrop="soltar(event,${slot})" title="${esc(titleTxt)}">
    ${badges}
    <div class="fut-mini r-${rar.cls} ${bench ? 'bench-size' : ''}">
      <div class="fm-top">
        <div class="fm-ratcol">
          <span class="fm-ovr">${Number(p.ovr)}</span>
          <span class="fm-pos enc-${enc}">${esc(p.pos)}</span>
        </div>
        <div class="fm-kit">${camisetaSvg(p.color)}</div>
      </div>
      <div class="fm-name">${esc(nc)}</div>
      <div class="fm-meta">
        ${bandera(p.nat, 'sm')}
        <span class="fm-club">${esc(clubShort)}</span>
      </div>
    </div>
    ${qHtml}
    ${subLabel ? `<span class="sub-req-pill">${esc(subLabel)}</span>` : ''}
  </div>`;
}

function cartaGrandeOpcion(p, idx) {
  const rar = rarezaInfo(p);
  const clubShort = clubBonito(p.club);
  const alts = (p.pos_alt || []).filter(x => x && x !== p.pos).slice(0, 3);
  const posChips = `<div class="pos-chips">
    <span class="pos-chip main">${esc(p.pos)}</span>
    ${alts.map(a => `<span class="pos-chip">${esc(a)}</span>`).join('')}
  </div>`;
  const esPor = Boolean(p.es_por || p.pos === 'POR' || p.pos === 'GK');
  const statsLbl = esPor ? ['EST', 'PAR', 'SAQ', 'REF', 'VEL', 'POS'] : ['RIT', 'TIR', 'PAS', 'REG', 'DEF', 'FIS'];
  const statsHtml = (p.s || []).slice(0, 6).map((v, i) => `<span>${Number(v)}<small>${statsLbl[i]}</small></span>`).join('');

  return `<button type="button" class="opt-card r-${rar.cls}" onclick="elegirOpcion(${idx})">
    <div class="oc-top">
      <div class="oc-rating">
        <span class="oc-ovr">${Number(p.ovr)}</span>
        <span class="oc-pos">${esc(p.pos)}</span>
        <div class="oc-badges">${bandera(p.nat)}</div>
      </div>
      <div class="oc-kit">${camisetaSvg(p.color)}</div>
    </div>
    ${posChips}
    <div class="oc-info">
      <div class="oc-name">${esc(p.n)}</div>
      <div class="oc-club-row">
        ${escudoSvg(clubShort, p.color, '#ffffff', 16)}
        <span>${esc(clubShort)}</span>
      </div>
      <div class="oc-league">${esc(p.liga || '')}</div>
    </div>
    ${statsHtml ? `<div class="oc-stats">${statsHtml}</div>` : ''}
    <div class="oc-rarity">${esc(rar.txt)}</div>
  </button>`;
}

/* ---------- Drag & Drop / Cambios ---------- */
function iniciarDrag(ev, i) {
  dragSrc = i;
  if (ev.dataTransfer) {
    ev.dataTransfer.setData('text/plain', String(i));
    ev.dataTransfer.effectAllowed = 'move';
  }
}

function finDrag() {
  dragSrc = null;
  document.querySelectorAll('.drag-over').forEach(el => el.classList.remove('drag-over'));
}

function dragSobre(ev) {
  ev.preventDefault();
  const el = ev.currentTarget;
  if (el && el.classList) el.classList.add('drag-over');
}

function dragFuera(ev) {
  const el = ev.currentTarget;
  if (el && el.classList) el.classList.remove('drag-over');
}

async function soltar(ev, j) {
  ev.preventDefault();
  if (ev.currentTarget && ev.currentTarget.classList) ev.currentTarget.classList.remove('drag-over');
  let desde = dragSrc;
  if (desde === null && ev.dataTransfer) {
    const raw = ev.dataTransfer.getData('text/plain');
    if (raw !== '' && !Number.isNaN(Number(raw))) desde = Number(raw);
  }
  dragSrc = null;
  sel = null;
  if (desde === null || desde === j) return;
  await realizarCambio(desde, j);
}

async function tocarHueco(i) {
  if (!['draft', 'mister', 'torneo', 'partido'].includes(S.fase)) return;

  if (S.fase === 'draft' && sel === null && !S.sq[i]) {
    if (!S.cap_elegido) {
      ocultarPicker = false;
      pintar();
      return;
    }
    ocultarPicker = false;
    await ir('abrir_hueco', { i });
    return;
  }

  if (S.fase === 'partido') {
    if (i >= 18) {
      toast('Los reservas no pueden entrar durante el partido', true);
      return;
    }
    if (!S.sq[i]) return;
    if (sel === null && i < 11 && (S.exp || []).includes(i)) {
      toast('Un jugador expulsado no puede ser sustituido', true);
      return;
    }
    if (sel === null && i >= 11 && (S.salidos || []).includes(i)) {
      toast('Ese jugador ya salió del campo', true);
      return;
    }
  }

  if (sel === null) {
    if (!S.sq[i]) return;
    sel = i;
    pintar();
    return;
  }
  if (sel === i) {
    sel = null;
    pintar();
    return;
  }

  const desde = sel;
  sel = null;
  await realizarCambio(desde, i);
}

async function realizarCambio(i, j) {
  const ok = await ir('cambiar', { i, j });
  if (ok && S.fase === 'partido') {
    toast('Cambio realizado');
  }
}

function cancelarSeleccion() {
  sel = null;
  pintar();
}

async function elegirOpcion(idx) {
  ocultarPicker = false;
  await ir('elegir', { i: idx });
}

async function cerrarHueco() {
  ocultarPicker = true;
  await ir('cerrar_hueco');
}

/* ---------- Campo, Panel y Banquillo ---------- */
function campoHtml() {
  const pts = (S.pos || []).map(([z, x, y]) => [z, Number(x), mapY(y)]);
  const lineas = (S.links || []).map(([a, b, v]) => {
    if (!pts[a] || !pts[b]) return '';
    const vCls = (v === null || v === undefined || v < 0) ? 'v-1' : `v${clamp(Number(v), 0, 3)}`;
    return `<line class="link-line ${vCls}" x1="${pts[a][1]}" y1="${pts[a][2]}" x2="${pts[b][1]}" y2="${pts[b][2]}"/>`;
  }).join('');

  const huecos = pts.map(([, x, y], i) => `<div class="slot" style="left:${x}%;top:${y}%">
    ${miniCarta(S.sq?.[i] || null, { slot: i, q: S.sq?.[i] ? (S.q?.[i] ?? 0) : null })}
  </div>`).join('');

  return `<div class="pitch">
    <div class="pitch-lines">
      <div class="pitch-mid"></div>
      <div class="pitch-circle"></div>
      <div class="pitch-box-top"></div>
      <div class="pitch-goal-top"></div>
      <div class="pitch-box-bot"></div>
      <div class="pitch-goal-bot"></div>
    </div>
    <svg class="pitch-links" viewBox="0 0 100 100" preserveAspectRatio="none">${lineas}</svg>
    ${huecos}
  </div>`;
}

function misterBoxHtml() {
  if (S.mgr) {
    return `<div class="mister-card">
      <div class="mister-ico">👔</div>
      <div>
        <b>${esc(S.mgr.n)}</b>
        <small>${bandera(S.mgr.nat, 'sm')} ${esc(S.mgr.liga || '')} · +1 química país/liga</small>
      </div>
    </div>`;
  }
  if (S.fase === 'mister') {
    return `<div class="mister-card">
      <div class="mister-ico">👔</div>
      <div style="flex:1">
        <b>Entrenador pendiente</b>
        <small>Elige tu técnico para sumar química</small>
      </div>
      <button type="button" class="btn btn-gold btn-sm" onclick="ocultarMgr=false;pintar()">Elegir</button>
    </div>`;
  }
  return '';
}

function benchResHtml() {
  const banq = [];
  for (let i = 11; i < 18; i++) {
    banq.push(miniCarta(S.sq?.[i] || null, { slot: i, subLabel: S.bench_req?.[i] || '', bench: true }));
  }
  const res = [];
  for (let i = 18; i < 23; i++) {
    res.push(miniCarta(S.sq?.[i] || null, { slot: i, bench: true }));
  }
  const cambInfo = S.fase === 'partido'
    ? `Cambios: ${S.cambios || 0}/${S.max_cambios || 5}`
    : '1 POR · 2 DEF · 2 MED · 2 ATA';

  return `<div class="panel-box">
    <div class="panel-title">Banquillo <small>${esc(cambInfo)}</small></div>
    <div class="bench-grid">${banq.join('')}</div>
  </div>
  <div class="panel-box">
    <div class="panel-title">Reservas <small>${S.fase === 'partido' ? 'No jugables en partido' : '5 huecos libres'}</small></div>
    <div class="res-grid">${res.join('')}</div>
  </div>`;
}

function panelResumenHtml() {
  const llenos = (S.sq || []).filter(Boolean).length;
  const chem = S.quimica || 0;
  const eq = S.mi_eq || {};
  const atq = Math.round(eq.atq ?? eq.f_atq ?? S.media ?? 0);
  const med = Math.round(eq.med ?? S.media ?? 0);
  const def = Math.round(eq.def ?? eq.f_def ?? S.media ?? 0);

  let ayuda = '';
  if (sel !== null) {
    ayuda = `<span><strong>Carta seleccionada:</strong> pulsa otro hueco</span><button type="button" class="btn btn-sm btn-ghost" onclick="cancelarSeleccion()">Cancelar</button>`;
  } else if (S.fase === 'draft') {
    ayuda = S.cap_elegido
      ? `<span>Pulsa un hueco vacío para abrir 5 cartas o arrastra para intercambiar.</span>`
      : `<span>Elige primero a tu capitán.</span>`;
  } else if (S.fase === 'mister') {
    ayuda = `<span>Puedes reordenar la plantilla y elegir entrenador.</span><button type="button" class="btn btn-sm btn-gold" onclick="ocultarMgr=false;pintar()">Ver técnicos</button>`;
  } else if (S.fase === 'torneo') {
    ayuda = `<span>Ajusta tu once titular antes del partido.</span>`;
  } else if (S.fase === 'partido') {
    const rest = Math.max(0, (S.max_cambios || 5) - (S.cambios || 0));
    ayuda = `<span>Te quedan <strong>${rest}</strong> cambio${rest === 1 ? '' : 's'}. Arrastra titular ↔ suplente.</span>`;
  }

  return `<div class="panel-box">
    <div class="summary-grid">
      <div class="stat-tile gold"><b>${S.media || 0}</b><span>Media</span></div>
      <div class="stat-tile green"><b>${chem}</b><span>Química</span></div>
      <div class="stat-tile"><b>${llenos}/23</b><span>Plantilla</span></div>
    </div>
    ${llenos > 0 ? `<div class="line-ratings">
      <div class="line-pill"><span>DEF</span><b>${def}</b></div>
      <div class="line-pill"><span>MED</span><b>${med}</b></div>
      <div class="line-pill"><span>ATQ</span><b>${atq}</b></div>
    </div>` : ''}
    ${ayuda ? `<div class="help-strip">${ayuda}</div>` : ''}
    <div class="progress-bar"><span style="width:${chemBarPct(chem)}%"></span></div>
  </div>`;
}

/* ---------- Overlay de elección (5 cartas / 5 técnicos) ---------- */
function pintarPicker() {
  const pk = $('picker');
  if (!pk) return;
  const mostrarCartas = S.fase === 'draft' && (S.op || []).length > 0 && !ocultarPicker;
  const mostrarMgr = S.fase === 'mister' && (S.op || []).length > 0 && !ocultarMgr;

  if (!mostrarCartas && !mostrarMgr) {
    pk.hidden = true;
    pk.innerHTML = '';
    return;
  }

  if (mostrarMgr) {
    const cards = S.op.map((m, i) => `<button type="button" class="mgr-opt" onclick="elegirOpcion(${i})">
      <div class="mgr-avatar">👔</div>
      <b>${esc(m.n)}</b>
      <div class="mgr-meta">${bandera(m.nat)}<span>${esc(m.nat || '')}</span></div>
      <span class="mgr-league">${esc(m.liga || '')}</span>
      <span class="mgr-bonus">+1 química país / liga</span>
    </button>`).join('');

    pk.innerHTML = `<div class="picker-box">
      <div class="picker-head">
        <div>
          <h2>Elige tu entrenador</h2>
          <p>Suma química a los titulares que compartan su nacionalidad o liga.</p>
        </div>
        <button type="button" class="btn btn-ghost btn-sm" onclick="ocultarMgr=true;pintar()">Ver plantilla</button>
      </div>
      <div class="picker-grid">${cards}</div>
    </div>`;
    pk.hidden = false;
    return;
  }

  const esCap = !S.cap_elegido;
  const slot = S.op_hueco;
  const reqTxt = S.op_pos || (slot !== null && slot < 11 ? (S.pos?.[slot]?.[0] || '') : (S.bench_req?.[slot] || 'Reserva'));
  const titulo = esCap ? 'Elige tu capitán' : (slot < 11 ? `Elige ${reqTxt}` : (slot < 18 ? `Elige suplente · ${reqTxt}` : 'Elige reserva'));
  const subTxt = esCap
    ? 'Será el capitán de tu equipo y ocupará su hueco titular en el campo.'
    : 'Puedes volver al campo para mirar tus enlaces sin perder estas 5 cartas.';

  const cards = S.op.map((p, i) => cartaGrandeOpcion(p, i)).join('');
  pk.innerHTML = `<div class="picker-box">
    <div class="picker-head">
      <div>
        <h2>${esc(titulo)}</h2>
        <p>${esc(subTxt)}</p>
      </div>
      ${esCap ? '' : `<button type="button" class="btn btn-ghost btn-sm" onclick="cerrarHueco()">← Volver al campo</button>`}
    </div>
    <div class="picker-grid">${cards}</div>
  </div>`;
  pk.hidden = false;
}

/* ---------- TORNEO: Previa y Cuadro eliminatorio ---------- */
function penPanelHtml(up) {
  const pd = up && up.pen_data;
  if (!pd) return '';
  const dots = arr => (arr || []).map(x => `<span class="pen-dot ${x.ok ? 'ok' : 'ko'}" title="${esc(x.jug || '')}">${x.ok ? '✓' : '✕'}</span>`).join('');
  return `<div class="pen-panel">
    <div class="panel-title" style="font-size:15px;margin-bottom:8px">Tanda de penaltis <small>${esc(pd.g[0])} - ${esc(pd.g[1])}</small></div>
    <div class="pen-row"><span class="pen-row-name" style="color:var(--yo-hi)">TU EQUIPO</span><div class="pen-dots">${dots(pd.yo)}</div></div>
    <div class="pen-row"><span class="pen-row-name" style="color:var(--riv-hi)">${esc(up.rival?.n || 'Rival')}</span><div class="pen-dots">${dots(pd.riv)}</div></div>
  </div>`;
}

function lastMatchStripHtml() {
  const up = S.ultimo_partido;
  if (!up) return '';
  const penTxt = up.pen ? ` (pen. ${up.pen})` : '';
  const posYo = up.stats?.pos?.[0] ?? 50;
  const tYo = up.stats?.tiros?.[0] ?? 0;
  const tRv = up.stats?.tiros?.[1] ?? 0;
  return `<div class="last-match-strip ${up.gano ? 'win' : 'loss'}">
    <div>
      <strong style="color:${up.gano ? 'var(--yo-hi)' : 'var(--riv-hi)'}">${up.gano ? 'VICTORIA' : 'DERROTA'} · ${esc(up.ronda || '')}</strong>
      <span style="margin-left:8px;font-family:var(--font-card);font-size:19px;font-weight:800;color:#fff">${up.g[0]} - ${up.g[1]}${esc(penTxt)}</span>
      <span style="margin-left:8px;color:var(--txt-dim);font-size:12.5px">vs ${esc(up.rival?.n || 'Rival')} · Pos ${posYo}% · Tiros ${tYo}-${tRv}</span>
    </div>
    <button type="button" class="btn btn-sm" onclick="abrirResumenUltimo()">Ver detalles</button>
  </div>`;
}

function previaHtml() {
  const riv = S.rival;
  if (!riv) return '';
  const rIdx = S.t?.ronda || 0;
  const rondaTxt = nombreRonda(rIdx);
  const eq = S.mi_eq || {};
  const yoAtq = Math.round(eq.atq ?? eq.f_atq ?? S.media ?? 0);
  const yoMed = Math.round(eq.med ?? S.media ?? 0);
  const yoDef = Math.round(eq.def ?? eq.f_def ?? S.media ?? 0);
  const rvAtq = Math.round(riv.atq ?? riv.r ?? 80);
  const rvMed = Math.round(riv.med ?? riv.r ?? 80);
  const rvDef = Math.round(riv.def ?? riv.r ?? 80);
  const pv = parsePrevia(S.previa);
  const estrellas = (riv.estrellas || []).slice(0, 3);
  const esSorpresa = Boolean(riv.sorpresa || (riv.r && S.media && riv.r >= S.media + 4 && rIdx <= 1));

  const probHtml = pv ? `<div class="prob-card">
    <div class="prob-labels">
      <span class="yo">Victoria ${pv.win}%</span>
      <span class="draw">Empate ${pv.draw}%</span>
      <span class="riv">Derrota ${pv.lose}%</span>
    </div>
    <div class="prob-bar">
      <div class="prob-seg yo" style="width:${pv.win}%"></div>
      <div class="prob-seg draw" style="width:${pv.draw}%"></div>
      <div class="prob-seg riv" style="width:${pv.lose}%"></div>
    </div>
    <div class="prob-meta">
      <span>Probabilidad de pase (incl. penaltis): <b>${pv.pase}%</b></span>
      ${pv.xgYo !== null && pv.xgRv !== null ? `<span>xG esperado: <b>${pv.xgYo}</b> – <b>${pv.xgRv}</b></span>` : ''}
    </div>
  </div>` : '';

  return `${lastMatchStripHtml()}
  <section class="preview-card">
    <div class="preview-top">
      <span class="round-pill">${esc(rondaTxt)}</span>
      ${esSorpresa ? `<span class="surprise-pill">Rival exigente</span>` : ''}
    </div>

    <div class="preview-duel">
      <div class="duel-side yo">
        ${escudoSvg('TU EQUIPO', '#059669', '#fde073', 56)}
        <div class="duel-name">TU EQUIPO</div>
        <div class="duel-sub">${esc(S.f)} · Química ${S.quimica || 0}</div>
        <div class="duel-ovr"><span>Media</span><b>${S.media || 0}</b></div>
        <div class="duel-lines">
          <span>DEF<b>${yoDef}</b></span>
          <span>MED<b>${yoMed}</b></span>
          <span>ATQ<b>${yoAtq}</b></span>
        </div>
        ${S.mgr ? `<div class="duel-stars">Técnico: <b>${esc(S.mgr.n)}</b></div>` : ''}
      </div>

      <div class="duel-vs">VS</div>

      <div class="duel-side riv">
        ${escudoSvg(riv.n, riv.c1 || riv.color, riv.c2, 56)}
        <div class="duel-name">${esc(riv.n)}</div>
        <div class="duel-sub">${riv.nat || riv.pais ? `${bandera(riv.nat || riv.pais, 'sm')} ` : ''}${esc(riv.liga || 'Club invitado')}</div>
        <div class="duel-ovr"><span>Valoración</span><b>${Number(riv.r || 80)}</b></div>
        <div class="duel-lines">
          <span>DEF<b>${rvDef}</b></span>
          <span>MED<b>${rvMed}</b></span>
          <span>ATQ<b>${rvAtq}</b></span>
        </div>
        ${estrellas.length ? `<div class="duel-stars">Estrellas: <b>${estrellas.map(esc).join(', ')}</b></div>` : ''}
      </div>
    </div>

    ${probHtml}

    <div class="preview-actions">
      <div class="tac-group">
        <span style="font-size:12px;color:var(--txt-dim);margin-right:4px">Táctica inicial:</span>
        <button type="button" class="btn btn-sm btn-tac ${tac === 'def' ? 'on' : ''}" onclick="setTac('def')">Defensivo</button>
        <button type="button" class="btn btn-sm btn-tac ${tac === 'int' ? 'on' : ''}" onclick="setTac('int')">Intermedio</button>
        <button type="button" class="btn btn-sm btn-tac ${tac === 'ofe' ? 'on' : ''}" onclick="setTac('ofe')">Ofensivo</button>
      </div>
      <button type="button" class="btn btn-play btn-lg" onclick="empezarPartido()">Jugar partido</button>
    </div>
  </section>`;
}

function teamRowBracket(team, score, isWin, isLose) {
  if (!team) {
    return `<div class="b-team"><div class="b-team-info"><span class="b-team-name" style="color:var(--txt-mute)">Por definir</span></div><span class="b-score"></span></div>`;
  }
  const esYo = Boolean(team.user);
  const cls = ['b-team', esYo ? 'user-team' : '', isWin ? 'win' : '', isLose ? 'lose' : ''].filter(Boolean).join(' ');
  const crest = esYo
    ? escudoSvg('TU', '#059669', '#fde073', 18)
    : escudoSvg(team.n, team.c1 || team.color, team.c2, 18);
  const scTxt = (score === null || score === undefined) ? '' : String(score);
  return `<div class="${cls}">
    <div class="b-team-info">
      ${crest}
      <span class="b-team-name" title="${esc(team.n)}">${esc(team.n)}</span>
      ${!esYo && team.r ? `<span class="b-team-ovr">${Number(team.r)}</span>` : ''}
    </div>
    <span class="b-score">${esc(scTxt)}</span>
  </div>`;
}

function cuadroHtml() {
  const t = S.t;
  if (!t || !Array.isArray(t.rondas)) return '';

  const cols = t.rondas.map((rondaMatches, rIdx) => {
    const isCur = !t.fin && rIdx === Number(t.ronda || 0);
    const matchesHtml = (rondaMatches || []).map(m => {
      const esMio = Boolean(m?.a?.user || m?.b?.user);
      const played = m && (m.win === 'a' || m.win === 'b');
      const mCls = ['b-match', esMio ? 'mine' : '', played ? 'played' : ''].filter(Boolean).join(' ');
      return `<div class="${mCls}">
        ${teamRowBracket(m?.a, played ? m.ga : null, m?.win === 'a', m?.win === 'b')}
        ${teamRowBracket(m?.b, played ? m.gb : null, m?.win === 'b', m?.win === 'a')}
        ${m?.pen ? `<div class="b-pen">Pen. ${esc(m.pen)}</div>` : ''}
      </div>`;
    }).join('');

    return `<div class="b-col">
      <div class="b-col-head ${isCur ? 'current' : ''}">${esc(nombreRonda(rIdx))}</div>
      <div class="b-matches">${matchesHtml}</div>
    </div>`;
  }).join('');

  let champNombre = 'Por decidir';
  let champSub = '5 eliminatorias';
  const lastRonda = t.rondas[t.rondas.length - 1];
  const finalMatch = Array.isArray(lastRonda) ? lastRonda[0] : null;
  if (t.campeon) {
    champNombre = 'TU EQUIPO';
    champSub = '¡Campeón del torneo!';
  } else if (t.fin && finalMatch && (finalMatch.win === 'a' || finalMatch.win === 'b')) {
    const ganador = finalMatch.win === 'a' ? finalMatch.a : finalMatch.b;
    champNombre = ganador?.n || 'Campeón';
    champSub = 'Ganador final';
  }

  return `<section class="bracket-shell">
    <div class="bracket-legend">
      <div class="panel-title" style="margin:0">Cuadro del torneo <small>32 equipos · 5 rondas</small></div>
      <span style="font-size:12px;color:var(--txt-dim)">Desliza horizontalmente si tu pantalla es estrecha</span>
    </div>
    <div class="bracket-grid">
      ${cols}
      <div class="b-col">
        <div class="b-col-head ${t.fin ? 'current' : ''}">Campeón</div>
        <div class="b-matches">
          <div class="b-champ-box">
            <div class="b-trophy">🏆</div>
            <b>${esc(champNombre)}</b>
            <span>${esc(champSub)}</span>
          </div>
        </div>
      </div>
    </div>
  </section>`;
}

/* ---------- PARTIDO: Match Center ---------- */
function iconoEvento(tipo) {
  switch (tipo) {
    case 'gol': return '⚽';
    case 'tiro_puerta': return '🎯';
    case 'parada': return '🧤';
    case 'tiro_fuera': return '•';
    case 'amarilla': return '🟨';
    case 'roja': return '🟥';
    case 'lesion': return '✚';
    case 'cambio': return '⇄';
    case 'descanso': return '⏸';
    case 'penaltis': return '🎯';
    default: return '•';
  }
}

function textoGoleadores(arr) {
  if (!arr || !arr.length) return '';
  return arr.map(g => `${esc(g.jug)} ${Number(g.min)}'`).join(' · ');
}

function timelineHtml(ev, minActual) {
  const pct = clamp((Number(minActual || 0) / 90) * 100, 0, 100);
  const importantes = new Set(['gol', 'amarilla', 'roja', 'lesion', 'cambio', 'tiro_puerta', 'parada']);
  const pins = (ev || []).filter(e => (e.eq === 'yo' || e.eq === 'riv') && importantes.has(e.tipo)).map(e => {
    const left = clamp((Number(e.min || 0) / 90) * 100, 1, 99);
    const esDot = e.tipo === 'tiro_puerta' || e.tipo === 'parada';
    const cls = ['tl-pin', e.eq, esDot ? 'dot' : e.tipo].join(' ');
    const txt = esDot ? '' : (e.tipo === 'gol' ? '⚽' : (e.tipo === 'lesion' ? '+' : (e.tipo === 'cambio' ? '⇄' : '')));
    return `<span class="${cls}" style="left:${left}%" title="${Number(e.min)}' · ${esc(e.txt)}">${txt}</span>`;
  }).join('');

  return `<div class="tl-track">
    <div class="tl-fill" style="width:${pct}%"></div>
    <div class="tl-half"></div>
    <div class="tl-cursor" style="left:${pct}%"></div>
    ${pins}
  </div>
  <div class="tl-ticks"><span>0'</span><span>15'</span><span>30'</span><span>45' DESC.</span><span>60'</span><span>75'</span><span>90'</span></div>`;
}

function statsBarsHtml(stats) {
  const st = stats || {};
  const filas = [
    ['Posesión', st.pos || [50, 50], true, false],
    ['xG', st.xg || [0, 0], false, true],
    ['Tiros totales', st.tiros || [0, 0], false, false],
    ['A puerta', st.puerta || [0, 0], false, false],
    ['Córners', st.corners || [0, 0], false, false],
    ['Paradas', st.paradas || [0, 0], false, false],
    ['Faltas', st.faltas || [0, 0], false, false],
    ['Amarillas', st.am || [0, 0], false, false],
    ['Rojas', st.rojas || [0, 0], false, false],
  ];

  return filas.map(([lbl, vals, esPct, esDec]) => {
    const a = Number(vals[0] || 0);
    const b = Number(vals[1] || 0);
    const sum = a + b;
    const pA = esPct ? clamp(a, 0, 100) : (sum > 0 ? Math.round((a / sum) * 100) : 50);
    const pB = esPct ? clamp(b, 0, 100) : (sum > 0 ? 100 - pA : 50);
    const fmtA = esPct ? `${a}%` : (esDec ? a.toFixed(2) : String(a));
    const fmtB = esPct ? `${b}%` : (esDec ? b.toFixed(2) : String(b));
    return `<div class="stat-row">
      <div class="stat-row-top">
        <span class="val-yo">${fmtA}</span>
        <span class="val-lbl">${lbl}</span>
        <span class="val-riv">${fmtB}</span>
      </div>
      <div class="stat-dual-bar">
        <div class="bar-half left"><span style="width:${sum > 0 || esPct ? pA : 0}%"></span></div>
        <div class="bar-half right"><span style="width:${sum > 0 || esPct ? pB : 0}%"></span></div>
      </div>
    </div>`;
  }).join('');
}

function feedColItems(ev, eq) {
  const items = (ev || []).filter(e => e.eq === eq);
  if (!items.length) return `<div class="feed-empty">Sin acciones registradas todavía.</div>`;
  return items.slice().reverse().map(e => `<div class="ev-item ${eq} ${esc(e.tipo || '')}">
    <span class="ev-min">${Number(e.min)}'</span>
    <span class="ev-ico">${iconoEvento(e.tipo)}</span>
    <span>${esc(e.txt)}</span>
  </div>`).join('');
}

function matchCenterHtml() {
  const p = S.p;
  const riv = S.rival || { n: 'Rival' };
  const rondaTxt = nombreRonda(S.t?.ronda || 0);
  const golesYo = textoGoleadores(p.goleadores?.yo);
  const golesRv = textoGoleadores(p.goleadores?.riv);

  return `<section class="mc-shell">
    <div class="mc-scoreboard">
      <div class="mc-sb-head">
        <span class="round-pill">${esc(rondaTxt)}</span>
      </div>
      <div class="mc-sb-main">
        <div class="mc-team yo">
          <div>
            <div class="mc-team-name">TU EQUIPO</div>
            <div class="mc-scorers" id="mcScorersYo">${golesYo}</div>
          </div>
          ${escudoSvg('TU EQUIPO', '#059669', '#fde073', 48)}
        </div>

        <div class="mc-center">
          <div class="mc-score" id="mcScore">${p.g[0]} - ${p.g[1]}</div>
          <span class="mc-min ${vivo ? '' : 'paused'}" id="mcMin"><span class="mc-live-dot"></span>${p.min}' · ${vivo ? 'EN VIVO' : 'EN PAUSA'}</span>
        </div>

        <div class="mc-team riv">
          ${escudoSvg(riv.n, riv.c1 || riv.color, riv.c2, 48)}
          <div>
            <div class="mc-team-name">${esc(riv.n)}</div>
            <div class="mc-scorers" id="mcScorersRiv">${golesRv}</div>
          </div>
        </div>
      </div>

      <div class="mc-controls">
        <div class="ctrl-cluster">
          <button type="button" class="btn btn-sm ${vivo ? 'btn-gold' : 'btn-play'}" id="btnPlayPause" onclick="togglePlay()">${vivo ? '⏸ Pausar' : '▶ Reanudar'}</button>
          <button type="button" class="btn btn-sm btn-speed ${vel === 1000 ? 'on' : ''}" onclick="setVel(1000)">Lento</button>
          <button type="button" class="btn btn-sm btn-speed ${vel === 420 ? 'on' : ''}" onclick="setVel(420)">Normal</button>
          <button type="button" class="btn btn-sm btn-speed ${vel === 110 ? 'on' : ''}" onclick="setVel(110)">Rápido</button>
        </div>
        <div class="ctrl-cluster">
          <span style="font-size:12px;color:var(--txt-dim);margin-right:2px">Táctica:</span>
          <button type="button" class="btn btn-sm btn-tac ${tac === 'def' ? 'on' : ''}" onclick="setTac('def')">Defensivo</button>
          <button type="button" class="btn btn-sm btn-tac ${tac === 'int' ? 'on' : ''}" onclick="setTac('int')">Intermedio</button>
          <button type="button" class="btn btn-sm btn-tac ${tac === 'ofe' ? 'on' : ''}" onclick="setTac('ofe')">Ofensivo</button>
        </div>
      </div>
    </div>

    <div class="mc-timeline-card">
      <div class="tl-head">
        <div class="panel-title" style="margin:0;font-size:16px">Línea de tiempo <small>Arriba: Tu equipo · Abajo: Rival</small></div>
        <div class="tl-legend">
          <span><i style="background:var(--yo)"></i>Gol</span>
          <span><i style="background:#facc15;border-radius:2px"></i>Amarilla</span>
          <span><i style="background:#ef4444;border-radius:2px"></i>Roja</span>
          <span><i style="background:#38bdf8"></i>Cambio</span>
          <span><i style="background:#fff;border:1.5px solid #dc2626"></i>Lesión</span>
        </div>
      </div>
      <div class="tl-wrap" id="tlWrap">${timelineHtml(p.ev, p.min)}</div>
    </div>

    <div class="mc-body">
      <div class="panel-box">
        <div class="panel-title">Estadísticas</div>
        <div id="matchStats">${statsBarsHtml(p.stats)}</div>
      </div>

      <div class="mc-feeds">
        <div class="feed-col yo">
          <div class="feed-col-head"><span>Tu equipo</span></div>
          <div class="feed-list" id="feedYo">${feedColItems(p.ev, 'yo')}</div>
        </div>
        <div class="feed-col riv">
          <div class="feed-col-head"><span>${esc(riv.n)}</span></div>
          <div class="feed-list" id="feedRiv">${feedColItems(p.ev, 'riv')}</div>
        </div>
      </div>
    </div>
  </section>`;
}

/* ---------- Motor de simulación en vivo ---------- */
async function empezarPartido() {
  pararReloj();
  sel = null;
  partidoTab = 'mc';
  const ok = await ir('jugar');
  if (ok && S.fase === 'partido') {
    vivo = true;
    pintar();
    programarTick();
  }
}

function togglePlay() {
  if (S.fase !== 'partido') return;
  if (vivo) {
    pararReloj();
  } else {
    vivo = true;
    programarTick();
  }
  actualizarControlesPartido();
}

async function setTac(t) {
  tac = t;
  document.querySelectorAll('.btn-tac').forEach(btn => {
    const label = btn.textContent.toLowerCase();
    const match = (t === 'def' && label.startsWith('def'))
      || (t === 'int' && label.startsWith('int'))
      || (t === 'ofe' && label.startsWith('ofe'));
    btn.classList.toggle('on', match);
  });
  if (S.fase === 'torneo') {
    await ir('tactica', { tac: t });
  }
}

function setVel(ms) {
  vel = ms;
  document.querySelectorAll('.btn-speed').forEach(btn => {
    const label = btn.textContent.toLowerCase();
    const match = (ms === 1000 && label.startsWith('lento'))
      || (ms === 420 && label.startsWith('normal'))
      || (ms === 110 && label.startsWith('ráp'));
    btn.classList.toggle('on', match);
  });
  if (vivo && S.fase === 'partido') {
    clearTimeout(timer);
    programarTick();
  }
}

function programarTick() {
  if (!vivo || S.fase !== 'partido') return;
  timer = setTimeout(hacerTick, vel);
}

async function hacerTick() {
  if (!vivo || S.fase !== 'partido' || enCurso) return;
  enCurso = true;
  try {
    const prevLes = (S.les || []).length;
    const prevExp = (S.exp || []).length;
    const res = await api('minuto', { tac });
    S = res;

    if (res.acabado || S.fase !== 'partido') {
      pararReloj();
      if (S.fase === 'torneo') torneoTab = 'previa';
      pintar();
      if (S.ultimo_partido) {
        const up = S.ultimo_partido;
        toast(`${up.gano ? 'Victoria' : 'Derrota'} ${up.g[0]}-${up.g[1]}${up.pen ? ` (pen. ${up.pen})` : ''}`);
      }
      if (S.fase === 'fin' && S.puede_nombrar && !modalNombreMostrado) {
        modalNombreMostrado = true;
        abrirModalNombre();
      }
      return;
    }

    const evs = res.ev || [];
    const hayDescanso = evs.some(e => e.tipo === 'descanso');
    const hayLesion = evs.some(e => e.tipo === 'lesion');
    const hayRoja = evs.some(e => e.tipo === 'roja');

    if (hayDescanso || hayLesion || hayRoja) {
      pararReloj();
      if (hayLesion) partidoTab = 'campo';
      pintar();
      toast(hayRoja ? 'Tarjeta roja: partido en pausa'
        : (hayLesion ? 'Lesión en tu equipo: haz un cambio' : 'Descanso: revisa táctica y cambios'));
      return;
    }

    if (partidoTab === 'mc') {
      actualizarTickLigero();
    } else if (((S.les || []).length !== prevLes) || ((S.exp || []).length !== prevExp)) {
      pintar();
    } else {
      const mb = $('mcLiveMinBadge');
      if (mb && S.p) mb.textContent = `${S.p.min}'`;
    }

    if (vivo) programarTick();
  } catch (err) {
    pararReloj();
    actualizarControlesPartido();
    toast(err?.message || 'Error al simular minuto', true);
  } finally {
    enCurso = false;
  }
}

function actualizarControlesPartido() {
  const minEl = $('mcMin');
  if (minEl && S.p) {
    minEl.className = 'mc-min ' + (vivo ? '' : 'paused');
    minEl.innerHTML = `<span class="mc-live-dot"></span>${S.p.min}' · ${vivo ? 'EN VIVO' : 'EN PAUSA'}`;
  }
  const btn = $('btnPlayPause');
  if (btn) {
    btn.className = 'btn btn-sm ' + (vivo ? 'btn-gold' : 'btn-play');
    btn.textContent = vivo ? '⏸ Pausar' : '▶ Reanudar';
  }
}

function actualizarTickLigero() {
  const p = S.p;
  if (!p) return;
  const sc = $('mcScore');
  if (sc) sc.textContent = `${p.g[0]} - ${p.g[1]}`;
  const sy = $('mcScorersYo');
  if (sy) sy.innerHTML = textoGoleadores(p.goleadores?.yo);
  const sr = $('mcScorersRiv');
  if (sr) sr.innerHTML = textoGoleadores(p.goleadores?.riv);
  const tl = $('tlWrap');
  if (tl) tl.innerHTML = timelineHtml(p.ev, p.min);
  const st = $('matchStats');
  if (st) st.innerHTML = statsBarsHtml(p.stats);
  const fy = $('feedYo');
  if (fy) fy.innerHTML = feedColItems(p.ev, 'yo');
  const fr = $('feedRiv');
  if (fr) fr.innerHTML = feedColItems(p.ev, 'riv');
  actualizarControlesPartido();
}

/* ---------- Modales ---------- */
function cerrarModal() {
  const m = $('modal');
  if (!m) return;
  m.hidden = true;
  m.innerHTML = '';
}

function abrirNuevo() {
  $('modal').innerHTML = `<div class="modal-card narrow">
    <div class="modal-head">
      <h2>Nuevo draft</h2>
      <button type="button" class="btn btn-ghost btn-sm" onclick="cerrarModal()">Cerrar</button>
    </div>
    <form onsubmit="enviarNuevo(event)">
      <div class="field">
        <label for="inpNombre">Tu nombre para el ranking (opcional)</label>
        <input id="inpNombre" class="input" type="text" maxlength="20" placeholder="Ej. Pau" value="${esc(S.nombre || '')}">
      </div>
      <label class="check-row">
        <input id="inpFem" type="checkbox" ${S.incluir_fem === false ? '' : 'checked'}>
        <span>Incluir cartas de fútbol femenino</span>
      </label>
      <div class="modal-actions">
        <button type="button" class="btn btn-ghost" onclick="cerrarModal()">Cancelar</button>
        <button type="submit" class="btn btn-gold">Elegir formación</button>
      </div>
    </form>
  </div>`;
  $('modal').hidden = false;
  setTimeout(() => $('inpNombre')?.focus(), 40);
}

function enviarNuevo(ev) {
  ev.preventDefault();
  const nombre = ($('inpNombre')?.value || '').trim();
  const incluir_fem = Boolean($('inpFem')?.checked);
  ir('nuevo', { nombre, incluir_fem });
}

function abrirModalNombre() {
  $('modal').innerHTML = `<div class="modal-card narrow">
    <div class="modal-head">
      <h2>Guardar en el ranking</h2>
      <button type="button" class="btn btn-ghost btn-sm" onclick="cerrarModal()">Omitir</button>
    </div>
    <p style="color:var(--txt-dim);font-size:13px;margin:0 0 14px">
      Has terminado con <strong style="color:var(--gold-hi)">${Number(S.puntos || 0)} puntos</strong>. Escribe el nombre que aparecerá en la tabla:
    </p>
    <form onsubmit="enviarNombre(event)">
      <div class="field">
        <label for="inpNombreFin">Tu nombre</label>
        <input id="inpNombreFin" class="input" type="text" maxlength="20" placeholder="Ej. Pau" required>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-ghost" onclick="cerrarModal()">Más tarde</button>
        <button type="submit" class="btn btn-gold">Guardar</button>
      </div>
    </form>
  </div>`;
  $('modal').hidden = false;
  setTimeout(() => $('inpNombreFin')?.focus(), 40);
}

async function enviarNombre(ev) {
  ev.preventDefault();
  const nombre = ($('inpNombreFin')?.value || '').trim();
  if (!nombre) return;
  await ir('guardar_nombre', { nombre });
  if (S.ok_nombre) {
    cerrarModal();
    toast('Nombre guardado en el ranking');
  }
}

function abrirResumenUltimo() {
  const up = S.ultimo_partido;
  if (!up) return;
  const penTxt = up.pen ? ` (pen. ${up.pen})` : '';
  $('modal').innerHTML = `<div class="modal-card">
    <div class="modal-head">
      <h2>${esc(up.ronda || 'Resumen')} · ${up.g[0]} - ${up.g[1]}${esc(penTxt)}</h2>
      <button type="button" class="btn btn-ghost btn-sm" onclick="cerrarModal()">Cerrar</button>
    </div>
    <p style="margin:0 0 14px;color:var(--txt-dim)">
      <strong style="color:${up.gano ? 'var(--yo-hi)' : 'var(--riv-hi)'}">${up.gano ? 'Victoria' : 'Derrota'}</strong> frente a <strong style="color:#fff">${esc(up.rival?.n || 'Rival')}</strong>
    </p>
    <div class="mc-timeline-card" style="margin-bottom:14px">
      <div class="tl-wrap">${timelineHtml(up.ev, 90)}</div>
    </div>
    <div class="mc-body">
      <div class="panel-box">${statsBarsHtml(up.stats)}</div>
      <div class="mc-feeds">
        <div class="feed-col yo">
          <div class="feed-col-head"><span>Tu equipo</span></div>
          <div class="feed-list">${feedColItems(up.ev, 'yo')}</div>
        </div>
        <div class="feed-col riv">
          <div class="feed-col-head"><span>${esc(up.rival?.n || 'Rival')}</span></div>
          <div class="feed-list">${feedColItems(up.ev, 'riv')}</div>
        </div>
      </div>
    </div>
    ${penPanelHtml(up)}
  </div>`;
  $('modal').hidden = false;
}

async function ranking() {
  try {
    const r = await api('ranking');
    const rows = Array.isArray(r) ? r : [];
    const body = rows.length
      ? `<div class="rank-table-wrap"><table class="rank-table">
          <thead><tr><th>#</th><th>Jugador</th><th>Puntos</th><th>Rondas</th><th>Media</th><th>Química</th><th>DG</th><th>Formación</th><th>Fecha</th></tr></thead>
          <tbody>${rows.map((x, i) => `<tr>
            <td>${i + 1}</td>
            <td>${esc(x.nombre)}</td>
            <td class="rank-pts">${Number(x.puntos)}</td>
            <td>${Number(x.rondas)}/5</td>
            <td>${Number(x.media)}</td>
            <td>${Number(x.quimica)}</td>
            <td>${Number(x.dif_goles || 0) >= 0 ? '+' : ''}${Number(x.dif_goles || 0)}</td>
            <td>${esc(x.formacion || '—')}</td>
            <td>${esc(x.fecha || '')}</td>
          </tr>`).join('')}</tbody>
        </table></div>`
      : `<p style="color:var(--txt-dim);padding:18px 0">Aún no hay puntuaciones. Completa un draft para estrenar el ranking.</p>`;

    $('modal').innerHTML = `<div class="modal-card">
      <div class="modal-head">
        <h2>Ranking</h2>
        <button type="button" class="btn btn-ghost btn-sm" onclick="cerrarModal()">Cerrar</button>
      </div>
      ${body}
    </div>`;
    $('modal').hidden = false;
  } catch (err) {
    toast(err?.message || 'No se pudo cargar el ranking', true);
  }
}

/* ---------- Render principal ---------- */
function pintarTopbarMarca() {
  const marca = $('marca');
  if (!marca) return;
  if (!S.fase || S.fase === 'inicio') {
    marca.innerHTML = '';
    return;
  }
  const chemCls = claseChemTeam(S.quimica || 0);
  const rondaPill = (S.fase === 'torneo' || S.fase === 'partido') && S.t
    ? `<span class="marca-pill round"><b>${esc(nombreRonda(S.t.ronda || 0))}</b></span>`
    : '';
  marca.innerHTML = `
    ${rondaPill}
    <span class="marca-pill">Media <b>${S.media || 0}</b></span>
    <span class="marca-pill chem ${chemCls}">Química <b>${S.quimica || 0}</b></span>
  `;
}

function pintar() {
  const app = $('app');
  if (!app) return;
  pintarTopbarMarca();

  if (!S.fase || S.fase === 'inicio') {
    app.innerHTML = `<section class="hero">
      <div class="hero-tag">Base de datos real · 9.962 cartas</div>
      <h1>Arma tu once, clava la <span>química</span> y conquista el torneo</h1>
      <p>Elige formación, selecciona tus 23 jugadores en el orden que prefieras y supera 5 eliminatorias con previa estadística, tácticas en vivo, lesiones y penaltis.</p>
      <div class="hero-actions">
        <button type="button" class="btn btn-gold btn-lg" onclick="abrirNuevo()">Empezar draft</button>
        <button type="button" class="btn btn-lg" onclick="ranking()">Ver ranking</button>
      </div>
      <div class="hero-stats">
        <div><b>9</b>formaciones</div>
        <div><b>154</b>iconos</div>
        <div><b>88</b>héroes</div>
        <div><b>149</b>países</div>
      </div>
    </section>`;
    pintarPicker();
    return;
  }

  if (S.fase === 'formacion') {
    const nombresForm = Array.isArray(S.formaciones)
      ? S.formaciones
      : Object.keys(S.formaciones || FORM_DOTS);
    const cards = nombresForm.map(f => {
      const dots = (FORM_DOTS[f] || []).map(([x, y]) => `<span class="mini-dot" style="left:${x}%;top:${y}%"></span>`).join('');
      return `<button type="button" class="form-card" onclick="ir('formacion',{f:'${esc(f)}'})">
        <div class="form-card-title">${esc(f)}</div>
        <div class="mini-pitch">${dots}</div>
      </button>`;
    }).join('');
    app.innerHTML = `<div class="section-head">
      <h1>Elige tu formación</h1>
      <p>El sistema definirá los huecos del once titular y las líneas de química.</p>
    </div>
    <div class="form-grid">${cards}</div>`;
    pintarPicker();
    return;
  }

  if (S.fase === 'draft' || S.fase === 'mister') {
    app.innerHTML = `<div class="workspace">
      <div class="col-campo">${campoHtml()}</div>
      <aside class="col-panel">
        ${panelResumenHtml()}
        ${misterBoxHtml()}
        ${benchResHtml()}
      </aside>
    </div>`;
    pintarPicker();
    return;
  }

  if (S.fase === 'torneo') {
    const tabs = `<div class="view-tabs">
      <div class="tabs-group">
        <button type="button" class="tab-btn ${torneoTab === 'previa' ? 'active' : ''}" onclick="torneoTab='previa';pintar()">Previa del partido</button>
        <button type="button" class="tab-btn ${torneoTab === 'cuadro' ? 'active' : ''}" onclick="torneoTab='cuadro';pintar()">Cuadro del torneo</button>
        <button type="button" class="tab-btn ${torneoTab === 'plantilla' ? 'active' : ''}" onclick="torneoTab='plantilla';pintar()">Plantilla</button>
      </div>
      <button type="button" class="btn btn-play btn-sm" onclick="empezarPartido()">Jugar ${esc(nombreRonda(S.t?.ronda || 0))}</button>
    </div>`;

    let body = '';
    if (torneoTab === 'cuadro') {
      body = lastMatchStripHtml() + cuadroHtml();
    } else if (torneoTab === 'plantilla') {
      body = `<div class="workspace">
        <div class="col-campo">${campoHtml()}</div>
        <aside class="col-panel">
          ${panelResumenHtml()}
          ${misterBoxHtml()}
          ${benchResHtml()}
        </aside>
      </div>`;
    } else {
      body = previaHtml();
    }

    app.innerHTML = tabs + body;
    pintarPicker();
    return;
  }

  if (S.fase === 'partido') {
    const lesionActiva = (S.les || []).length > 0;
    const cambiosRest = Math.max(0, (S.max_cambios || 5) - (S.cambios || 0));
    const tabs = `<div class="view-tabs">
      <div class="tabs-group">
        <button type="button" class="tab-btn ${partidoTab === 'mc' ? 'active' : ''}" onclick="partidoTab='mc';pintar()">
          Match Center <span class="tab-badge" id="mcLiveMinBadge">${S.p?.min || 0}'</span>
        </button>
        <button type="button" class="tab-btn ${partidoTab === 'campo' ? 'active' : ''}" onclick="partidoTab='campo';pintar()">
          Campo y cambios <span class="tab-badge ${lesionActiva ? 'alert' : ''}">${lesionActiva ? '!' : cambiosRest}</span>
        </button>
      </div>
      ${partidoTab === 'campo'
        ? `<button type="button" class="btn btn-sm ${vivo ? 'btn-gold' : 'btn-play'}" onclick="togglePlay()">${vivo ? '⏸ Pausar' : '▶ Reanudar'}</button>`
        : `<span style="font-size:12px;color:var(--txt-dim)">Cambios restantes: <strong style="color:#fff">${cambiosRest}</strong></span>`}
    </div>`;

    const body = partidoTab === 'campo'
      ? `<div class="workspace">
          <div class="col-campo">${campoHtml()}</div>
          <aside class="col-panel">
            ${panelResumenHtml()}
            ${benchResHtml()}
            ${misterBoxHtml()}
          </aside>
        </div>`
      : matchCenterHtml();

    app.innerHTML = tabs + body;
    pintarPicker();
    return;
  }

  if (S.fase === 'fin') {
    const esChamp = Boolean(S.t?.campeon);
    const sub = esChamp
      ? `¡Has ganado las 5 eliminatorias! Puntuación final: ${Number(S.puntos || 0)} pts`
      : `Eliminado en ${nombreRonda(S.t?.ronda || 0)} · Rondas ganadas: ${Number(S.rondas_ganadas || 0)}/5 · ${Number(S.puntos || 0)} pts`;
    const banner = `<section class="fin-banner ${esChamp ? 'champ' : ''}">
      <div style="font-size:44px;line-height:1">${esChamp ? '🏆' : '🏁'}</div>
      <h2>${esChamp ? '¡CAMPEÓN DEL TORNEO!' : 'FIN DEL DRAFT'}</h2>
      <p>${esc(sub)}</p>
      <div class="fin-actions">
        ${S.puede_nombrar ? `<button type="button" class="btn btn-gold" onclick="abrirModalNombre()">Guardar en ranking</button>` : ''}
        ${S.ultimo_partido ? `<button type="button" class="btn" onclick="abrirResumenUltimo()">Último partido</button>` : ''}
        <button type="button" class="btn" onclick="ranking()">Ranking</button>
        <button type="button" class="btn btn-gold" onclick="abrirNuevo()">Otro draft</button>
      </div>
    </section>`;

    const tabs = `<div class="view-tabs">
      <div class="tabs-group">
        <button type="button" class="tab-btn ${torneoTab !== 'plantilla' ? 'active' : ''}" onclick="torneoTab='cuadro';pintar()">Cuadro final</button>
        <button type="button" class="tab-btn ${torneoTab === 'plantilla' ? 'active' : ''}" onclick="torneoTab='plantilla';pintar()">Tu plantilla</button>
      </div>
    </div>`;

    const body = torneoTab === 'plantilla'
      ? `<div class="workspace">
          <div class="col-campo">${campoHtml()}</div>
          <aside class="col-panel">
            ${panelResumenHtml()}
            ${misterBoxHtml()}
            ${benchResHtml()}
          </aside>
        </div>`
      : (lastMatchStripHtml() + cuadroHtml());

    app.innerHTML = banner + tabs + body;
    pintarPicker();
  }
}

/* ---------- Eventos globales ---------- */
$('btnHome')?.addEventListener('click', () => {
  cerrarModal();
  if (S.fase === 'mister') ocultarMgr = false;
  if (S.fase === 'draft' && (S.op || []).length > 0 && !S.cap_elegido) ocultarPicker = false;
  pintar();
});

document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    const m = $('modal');
    if (m && !m.hidden) { cerrarModal(); return; }
    if (sel !== null) { cancelarSeleccion(); return; }
    if (S.fase === 'draft' && S.cap_elegido && typeof S.op_hueco === 'number' && !ocultarPicker) {
      cerrarHueco();
    }
  }
});

// Arrancar leyendo el estado actual de la sesión
ir('ver');