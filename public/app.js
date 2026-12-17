/* =========================================================
   FutDraft — Cliente Web (PC-First)
   ========================================================= */
let S = {};
let sel = null;
let tac = 'int';
let vel = 420;            // ms por minuto en simulación normal
let vivo = false;         // ¿reloj corriendo?
let timer = null;
let enCurso = false;      // evita peticiones solapadas al backend
let toastTimer = null;
let ocultarMgr = false;   // permite inspeccionar el campo al elegir míster
let modalNombreMostrado = false;

const RONDAS = ['Dieciseisavos', 'Octavos', 'Cuartos', 'Semifinal', 'Final'];
const RARITIES = new Set(['bronce','plata','comun','brillante','if','icono','heroe','future','dfg','potm','star']);
const RARITY_TXT = {
  bronce: 'Bronce', plata: 'Plata', comun: 'Oro Común', brillante: 'Oro Único',
  if: 'En Forma', icono: 'Icono', heroe: 'Héroe', future: 'Future Stars',
  dfg: 'Destined for Glory', potm: 'Jugador del Mes', star: 'Star Performer',
};

// Coordenadas solo para la miniatura del selector de formación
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

const $ = id => document.getElementById(id);
const esc = t => String(t ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));

function mapY(y) {
  if (y >= 85) return 90.5;
  return +(10.5 + (y - 14) * (60 / 62)).toFixed(1);
}

function toast(msg, esError = false) {
  const el = $('toast');
  el.textContent = msg;
  el.className = 'toast' + (esError ? ' err' : '');
  el.hidden = false;
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => { el.hidden = true; }, 3200);
}

function pararReloj() {
  vivo = false;
  clearTimeout(timer);
  timer = null;
}

async function api(a, x = {}) {
  const r = await fetch('api.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ a, ...x }),
  });
  if (!r.ok) throw new Error('HTTP ' + r.status);
  return r.json();
}

async function ir(a, x = {}) {
  if (enCurso) return;
  enCurso = true;
  try {
    const res = await api(a, x);
    if (res.err) toast(res.err, true);
    S = res;
    if (S.p && S.p.tac) tac = S.p.tac;
    if (a === 'nuevo') {
      pararReloj();
      sel = null;
      ocultarMgr = false;
      modalNombreMostrado = false;
      $('modal').hidden = true;
    }
    pintar();
  } catch (e) {
    toast('Error de conexión con el servidor', true);
  } finally {
    enCurso = false;
  }
}

/* ---------- Camiseta SVG ---------- */
function camisetaSvg(color) {
  const c = /^#[0-9a-f]{6}$/i.test(color) ? color : '#2b5ea8';
  return `<svg class="c-kit" viewBox="0 0 64 64" aria-hidden="true">
    <circle cx="32" cy="18" r="10.5" fill="#d9c2ae"/>
    <path d="M22 17c1-7 19-7 20 0-3-3-17-3-20 0z" fill="#2b211a" opacity=".78"/>
    <path d="M10 60 L13 36 L23 28 Q32 34 41 28 L51 36 L54 60 Z" fill="${c}" stroke="rgba(0,0,0,.35)" stroke-width="2"/>
    <path d="M23 28 Q32 35 41 28" fill="none" stroke="rgba(255,255,255,.55)" stroke-width="2"/>
  </svg>`;
}

function bandera(nat) {
  return esc((S.banderas && S.banderas[nat]) || nat || '');
}

/* ---------- Render de Cartas ---------- */
function carta(p, opts = {}) {
  const {
    slot = null,
    q = null,
    pickIdx = null,
    grande = false,
    extraClass = '',
    subLabel = '',
  } = opts;

  const les = S.les || [];
  const exp = S.exp || [];
  const sal = (S.p && S.p.salidos) || [];

  if (!p) {
    const abrible = S.fase === 'draft' && S.cap_elegido && slot !== null && sel === null;
    const posTxt = slot === null ? '?' : (slot < 11 ? (S.pos?.[slot]?.[0] || '?') : (S.bench_req?.[slot] || 'RES'));
    const hint = abrible ? 'Elegir' : (sel !== null && S.fase !== 'partido' ? 'Mover aquí' : (slot !== null && slot >= 18 ? 'Reserva' : 'Vacío'));
    const attrs = slot !== null
      ? `onclick="tocarHueco(${slot})" ondragover="event.preventDefault()" ondrop="soltar(${slot})"`
      : '';
    return `<div class="carta-wrap">
      <div class="carta vacia ${abrible ? 'abrible' : ''}" ${attrs} title="${esc(posTxt)} · ${esc(hint)}">
        <div class="carta-in">
          <div class="vacia-pos">${esc(posTxt)}</div>
          <div class="vacia-hint">${esc(hint)}</div>
        </div>
      </div>
      ${subLabel ? `<div class="slot-lbl">${esc(subLabel)}</div>` : ''}
    </div>`;
  }

  const tipoRaw = p.tipo_real || p.tipo || 'comun';
  const tipo = RARITIES.has(tipoRaw) ? tipoRaw : 'comun';
  const estaLes = les.includes(p.id);
  const estaExp = exp.includes(p.id);
  const estaSal = S.fase === 'partido' && slot !== null && slot >= 11 && sal.includes(p.id);
  const noSub = S.fase === 'partido' && slot !== null && slot >= 18;
  const esCap = slot !== null && S.cap === slot;

  const wrapCls = [
    'carta-wrap',
    grande && p.ovr >= 85 ? 'top' : '',
    slot !== null && sel === slot ? 'sel' : '',
    estaLes ? 'lesion' : '',
    estaExp ? 'expulsado' : '',
    estaSal ? 'salido' : '',
    noSub ? 'no-sub' : '',
    extraClass,
  ].filter(Boolean).join(' ');

  const attrs = pickIdx !== null
    ? `onclick="elegirOpcion(${pickIdx})"`
    : (slot !== null
      ? `draggable="true" onclick="tocarHueco(${slot})" ondragstart="iniciarDrag(event,${slot})" ondragend="if(sel!==null){sel=null;pintar()}" ondragover="event.preventDefault()" ondrop="soltar(${slot})"`
      : '');

  const statsLbl = p.es_por ? ['EST','PAR','SAQ','REF','VEL','POS'] : ['RIT','TIR','PAS','REG','DEF','FIS'];
  const statsHtml = (p.s || []).map((v, i) => `<span>${Number(v)}<small>${statsLbl[i]}</small></span>`).join('');
  const alts = (p.pos_alt || []).filter(x => x && x !== p.pos).slice(0, 3);
  const altsHtml = alts.length ? `<div class="c-alts">${alts.map(a => `<span class="alt-chip">${esc(a)}</span>`).join('')}</div>` : '';

  const clubShort = p.club === 'HERO' ? 'Héroe' : (p.club === 'ICON' ? 'Icono' : p.club);
  const statusTxt = estaExp ? ' · Expulsado' : (estaLes ? ' · Lesionado' : (estaSal ? ' · Ya sustituido' : ''));
  const titleTxt = `${p.n} (${p.pos}${alts.length ? '/' + alts.join(',') : ''}) · ${p.ovr} · ${clubShort} · ${p.liga}${q !== null ? ` · Química ${q}/10` : ''}${statusTxt}`;

  let qHtml = '';
  if (q !== null) {
    const qCls = q >= 8 ? 'q-alta' : (q >= 5 ? 'q-media' : 'q-baja');
    qHtml = `<div class="q-pill ${qCls}">Q ${q}</div>`;
  }

  const capBadge = esCap ? `<span class="badge-cap" title="Capitán">C</span>` : '';
  const estBadge = estaExp
    ? `<span class="badge-est" title="Expulsado">🟥</span>`
    : (estaLes ? `<span class="badge-est" title="Lesionado">🚑</span>` : '');

  return `<div class="${wrapCls}">
    ${capBadge}${estBadge}
    <div class="carta ${tipo}" ${attrs} title="${esc(titleTxt)}">
      <div class="carta-in">
        <div class="c-top">
          <div class="c-rat">
            <span class="c-ovr">${Number(p.ovr)}</span>
            <span class="c-pos">${esc(p.pos)}</span>
          </div>
          ${camisetaSvg(p.color)}
        </div>
        ${altsHtml}
        <div class="c-name">${esc(p.n)}</div>
        <div class="c-meta"><span>${bandera(p.nat)}</span><span>${esc(clubShort)}</span></div>
        <div class="c-liga">${esc(p.liga)}</div>
        <div class="c-st">${statsHtml}</div>
        <div class="c-rarity">${esc(RARITY_TXT[tipo] || p.rarity || '')}</div>
      </div>
    </div>
    ${qHtml}
    ${subLabel ? `<div class="slot-lbl">${esc(subLabel)}</div>` : ''}
  </div>`;
}

/* ---------- Interacción: Clic y Drag & Drop ---------- */
function iniciarDrag(ev, i) {
  sel = i;
  if (ev.dataTransfer) {
    ev.dataTransfer.setData('text/plain', String(i));
    ev.dataTransfer.effectAllowed = 'move';
  }
}

async function soltar(i) {
  if (sel === null || sel === i) { sel = null; pintar(); return; }
  const desde = sel;
  sel = null;
  await realizarCambio(desde, i);
}

async function tocarHueco(i) {
  if (!['draft', 'mister', 'equipo', 'partido'].includes(S.fase)) return;

  if (S.fase === 'draft' && sel === null && S.sq[i] === null) {
    if (!S.cap_elegido) return;
    await ir('abrir_hueco', { i });
    return;
  }

  if (S.fase === 'partido') {
    if (i >= 18) { toast('Los reservas no pueden entrar en el partido.', true); return; }
    if (!S.sq[i]) return;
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
  if (S.fase === 'partido') {
    try {
      const res = await api('cambiar', { i, j });
      if (res.err) {
        toast(res.err, true);
      } else {
        S = res;
        if (res.ev && res.ev.length) toast(res.ev[0].txt);
      }
      pintar();
    } catch {
      toast('No se pudo realizar el cambio', true);
    }
    return;
  }
  await ir('cambiar', { i, j });
}

function cancelarSeleccion() {
  sel = null;
  pintar();
}

async function elegirOpcion(idx) {
  ocultarMgr = false;
  await ir('elegir', { i: idx });
}

async function cerrarHueco() {
  await ir('cerrar_hueco');
}

/* ---------- Render de Campo y Paneles ---------- */
function campoHtml() {
  const linkColor = ['#ef4444', '#f59e0b', '#22c55e', '#34f5a5'];
  const pts = (S.pos || []).map(([z, x, y]) => [z, x, mapY(y)]);

  const lineas = (S.links || []).map(([a, b, v]) => {
    const isHyper = v === 3;
    const stroke = v === null ? 'rgba(255,255,255,0.2)' : linkColor[v];
    const width = isHyper ? 4.5 : (v === null ? 2.5 : 3.5);
    return `<line class="${isHyper ? 'hyperlink' : ''}" x1="${pts[a][1]}%" y1="${pts[a][2]}%" x2="${pts[b][1]}%" y2="${pts[b][2]}%" stroke="${stroke}" stroke-width="${width}" stroke-linecap="round"/>`;
  }).join('');

  const huecos = pts.map(([z, x, y], i) => {
    return `<div class="hueco" style="left:${x}%;top:${y}%">
      ${carta(S.sq[i], { slot: i, q: S.sq[i] ? (S.q?.[i] ?? 0) : null })}
    </div>`;
  }).join('');

  return `<div class="campo-frame">
    <div class="campo">
      <div class="campo-marcas">
        <div class="linea-media"></div>
        <div class="circulo-centro"></div>
        <div class="punto-centro"></div>
        <div class="area-sup"></div>
        <div class="area-chica-sup"></div>
        <div class="area-inf"></div>
        <div class="area-chica-inf"></div>
      </div>
      <svg class="links-svg">${lineas}</svg>
      ${huecos}
    </div>
    <div class="campo-leyenda">
      <span>Formación: <strong>${esc(S.f)}</strong></span>
      <div class="leyenda-links">
        <span><i style="background:#ef4444"></i>Rojo</span>
        <span><i style="background:#f59e0b"></i>Naranja</span>
        <span><i style="background:#22c55e"></i>Verde</span>
        <span><i style="background:#34f5a5;box-shadow:0 0 5px #34f5a5"></i>Hiperlink</span>
      </div>
    </div>
  </div>`;
}

function misterBoxHtml() {
  if (S.mgr) {
    return `<div class="mister-card">
      <div class="mister-ico">👔</div>
      <div>
        <b>${esc(S.mgr.n)}</b>
        <small>${bandera(S.mgr.nat)} ${esc(S.mgr.liga)} · +1 química país/liga</small>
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
      <button class="btn btn-gold btn-sm" onclick="ocultarMgr=false;pintar()">Elegir</button>
    </div>`;
  }
  return '';
}

function benchResHtml() {
  const banq = [];
  for (let i = 11; i < 18; i++) {
    banq.push(carta(S.sq[i], { slot: i, subLabel: S.bench_req?.[i] || '' }));
  }
  const res = [];
  for (let i = 18; i < 23; i++) {
    res.push(carta(S.sq[i], { slot: i }));
  }
  return `<div class="panel-box">
      <div class="panel-title">Banquillo <small>1 POR · 2 DEF · 2 MED · 2 ATA</small></div>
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
  let ayuda = '';
  if (sel !== null) {
    ayuda = `<strong>Carta seleccionada:</strong> pulsa otro hueco <button class="btn btn-sm btn-ghost" onclick="cancelarSeleccion()">Cancelar</button>`;
  } else if (S.fase === 'draft') {
    ayuda = S.cap_elegido ? `Pulsa cualquier hueco libre para elegir carta` : `Elige tu capitán para empezar`;
  } else if (S.fase === 'equipo') {
    ayuda = `Puedes intercambiar cartas antes del partido`;
  } else if (S.fase === 'partido') {
    const ch = S.p ? `${S.p.cambios}/${S.p.max_cambios}` : '0/5';
    ayuda = `Cambios usados: <strong>${ch}</strong> · Arrastra titular ↔ suplente`;
  }

  return `<div class="panel-box">
    <div class="stats-trio">
      <div class="stat-tile"><span>Media</span><b>${S.media || 0}</b></div>
      <div class="stat-tile chem-tile"><span>Química</span><b>${chem}</b></div>
      <div class="stat-tile"><span>Plantilla</span><b>${llenos}/23</b></div>
    </div>
    <div class="chem-track"><div class="chem-fill" style="width:${Math.min(100, chem)}%"></div></div>
    <div class="helper-line">${ayuda}</div>
  </div>`;
}

function logItemsHtml(items) {
  if (!items || !items.length) return `<div class="log-item">El partido está a punto de comenzar…</div>`;
  return items.slice().reverse().map(ev => `<div class="log-item ${esc(ev.tipo || '')}">${esc(ev.txt)}</div>`).join('');
}

function statsBarsHtml(p) {
  const posYo = Math.max(0, Math.min(100, p.pos_yo ?? 50));
  const posRiv = 100 - posYo;
  const t0 = p.tiros?.[0] ?? 0, t1 = p.tiros?.[1] ?? 0;
  const p0 = p.puerta?.[0] ?? 0, p1 = p.puerta?.[1] ?? 0;
  const a0 = p.amarillas?.[0] ?? 0, a1 = p.amarillas?.[1] ?? 0;
  const r0 = p.rojas?.[0] ?? 0, r1 = p.rojas?.[1] ?? 0;
  const tPct = (t0 + t1) ? (t0 / (t0 + t1) * 100) : 50;
  const pPct = (p0 + p1) ? (p0 / (p0 + p1) * 100) : 50;
  const c0 = a0 + r0 * 2, c1 = a1 + r1 * 2;
  const cPct = (c0 + c1) ? (c0 / (c0 + c1) * 100) : 50;

  return `<div class="match-stats">
    <div class="ms-row"><b>${posYo}%</b><div><span>Posesión</span><div class="ms-bar"><i style="width:${posYo}%"></i></div></div><b>${posRiv}%</b></div>
    <div class="ms-row"><b>${t0}</b><div><span>Tiros</span><div class="ms-bar"><i style="width:${tPct}%"></i></div></div><b>${t1}</b></div>
    <div class="ms-row"><b>${p0}</b><div><span>A puerta</span><div class="ms-bar"><i style="width:${pPct}%"></i></div></div><b>${p1}</b></div>
    <div class="ms-row"><b>${a0}/${r0}</b><div><span>Tarjetas (Am./R.)</span><div class="ms-bar"><i style="width:${cPct}%"></i></div></div><b>${a1}/${r1}</b></div>
  </div>`;
}

function panelPartidoHtml() {
  const p = S.p;
  const riv = S.t.vivos[1];
  const rondaTxt = RONDAS[S.t.ronda] || 'Partido';
  return `<div class="panel-box" id="matchBox">
    <div class="scoreboard">
      <div class="sb-round">${esc(rondaTxt)}</div>
      <div class="sb-main">
        <div class="sb-team yo">TU EQUIPO</div>
        <div class="sb-score" id="sbScore">${p.g[0]} - ${p.g[1]}</div>
        <div class="sb-team riv">${esc(riv.n)}</div>
      </div>
      <span class="sb-min ${vivo ? '' : 'paused'}" id="sbMin">${p.min}' · ${vivo ? 'EN VIVO' : 'EN PAUSA'}</span>
    </div>

    <div class="controls-row">
      <button class="btn btn-sm btn-tac ${tac === 'def' ? 'on' : ''}" onclick="setTac('def')">Defensivo</button>
      <button class="btn btn-sm btn-tac ${tac === 'int' ? 'on' : ''}" onclick="setTac('int')">Intermedio</button>
      <button class="btn btn-sm btn-tac ${tac === 'ofe' ? 'on' : ''}" onclick="setTac('ofe')">Ofensivo</button>
    </div>

    <div class="speed-row">
      <button class="btn btn-sm ${vivo ? '' : 'btn-gold'}" id="btnPlayPause" style="flex:1.25;padding:7px 10px;font-size:12px" onclick="togglePlay()">${vivo ? '⏸ Pausar' : '▶ Reanudar'}</button>
      <button class="btn btn-sm btn-speed ${vel === 1000 ? 'on' : ''}" onclick="setVel(1000)">Lento</button>
      <button class="btn btn-sm btn-speed ${vel === 420 ? 'on' : ''}" onclick="setVel(420)">Normal</button>
      <button class="btn btn-sm btn-speed ${vel === 110 ? 'on' : ''}" onclick="setVel(110)">Rápido</button>
    </div>
  </div>

  <div class="panel-box">
    <div class="panel-title">Estadísticas</div>
    <div id="matchStats">${statsBarsHtml(p)}</div>
  </div>

  <div class="panel-box">
    <div class="panel-title">Minuto a minuto</div>
    <div class="log-feed" id="logFeed">${logItemsHtml(p.log)}</div>
  </div>`;
}

function panelTorneoAccionHtml() {
  let lastHtml = '';
  if (S.ultimo_partido) {
    const up = S.ultimo_partido;
    const penTxt = up.pen && up.pen_score ? ` (pen. ${up.pen_score[0]}-${up.pen_score[1]})` : '';
    lastHtml = `<div class="last-match">
      <div class="res-line ${up.gano ? 'win' : 'loss'}">${up.gano ? 'Victoria' : 'Derrota'} ${up.g[0]}-${up.g[1]}${esc(penTxt)}</div>
      <small>vs ${esc(up.rival)} · Posesión ${up.pos_yo}% · Tiros ${up.tiros[0]}-${up.tiros[1]}</small>
    </div>`;
  }

  if (S.fase === 'equipo') {
    const riv = S.t.vivos[1];
    const rondaTxt = RONDAS[S.t.ronda] || 'Eliminatoria';
    return `<div class="panel-box" style="display:flex;flex-direction:column;gap:10px">
      <div class="panel-title">${esc(rondaTxt)} <small>Siguiente rival</small></div>
      <div style="font:700 20px/1.1 var(--font-card)">TU EQUIPO <span style="color:var(--txt-dim)">vs</span> <span style="color:var(--gold-hi)">${esc(riv.n)}</span></div>
      <button class="btn-play" onclick="empezarPartido()">Jugar partido</button>
      ${lastHtml}
    </div>`;
  }

  if (S.fase === 'fin') {
    return lastHtml ? `<div class="panel-box"><div class="panel-title">Último partido</div>${lastHtml}</div>` : '';
  }

  return '';
}

function cuadroHtml() {
  if (!S.t) return '';
  const cols = S.t.hist.map((r, i) => {
    const chips = r.map(([a, b, g, w, pen, pSc]) => {
      const esMio = a === 'TU EQUIPO' || b === 'TU EQUIPO';
      const penTxt = pen && pSc ? ` (${pSc[0]}-${pSc[1]}p)` : (pen ? ' (p)' : '');
      return `<div class="match-chip ${esMio ? 'mine' : ''}">
        <span>${w === 0 ? '<b>' + esc(a) + '</b>' : esc(a)} – ${w === 1 ? '<b>' + esc(b) + '</b>' : esc(b)}</span>
        <span>${g[0]}-${g[1]}${esc(penTxt)}</span>
      </div>`;
    }).join('');
    return `<div class="cuadro-col"><h4>${esc(RONDAS[i] || 'Ronda')}</h4>${chips}</div>`;
  });

  if (!S.t.fin && S.t.vivos.length >= 2) {
    const chips = [];
    for (let i = 0; i < S.t.vivos.length; i += 2) {
      const a = S.t.vivos[i].n;
      const b = S.t.vivos[i + 1].n;
      chips.push(`<div class="match-chip ${i === 0 ? 'mine' : ''}"><span>${esc(a)} – ${esc(b)}</span><span>Pend.</span></div>`);
    }
    cols.push(`<div class="cuadro-col"><h4>${esc(RONDAS[S.t.ronda] || 'Ronda')}</h4>${chips.join('')}</div>`);
  }

  return `<div class="panel-box cuadro-wrap">
    <div class="panel-title">Cuadro del torneo <small>5 rondas eliminatorias</small></div>
    <div class="cuadro">${cols.join('')}</div>
  </div>`;
}

/* ---------- Overlay de elección (5 cartas o 5 entrenadores) ---------- */
function pintarPicker() {
  const pk = $('picker');
  const mostrarCartas = S.fase === 'draft' && S.op && S.op.length > 0;
  const mostrarMgr = S.fase === 'mister' && S.op && S.op.length > 0 && !ocultarMgr;

  if (!mostrarCartas && !mostrarMgr) {
    pk.hidden = true;
    pk.innerHTML = '';
    return;
  }

  if (mostrarMgr) {
    const cards = S.op.map((m, i) => `<button type="button" class="mgr-opt" onclick="elegirOpcion(${i})">
      <div class="flag-big">${bandera(m.nat)}</div>
      <b>${esc(m.n)}</b>
      <small>${esc(m.liga)}</small>
    </button>`).join('');
    pk.innerHTML = `<div class="picker-panel">
      <div class="picker-head">
        <div>
          <h2>Elige entrenador</h2>
          <p>Suma +1 de química a cada titular con su misma nacionalidad o liga</p>
        </div>
        <button type="button" class="btn btn-ghost btn-sm" onclick="ocultarMgr=true;pintar()">Ver plantilla</button>
      </div>
      <div class="mgr-pick-row">${cards}</div>
    </div>`;
    pk.hidden = false;
    return;
  }

  const esCap = !S.cap_elegido;
  const slot = S.op_hueco;
  const subTxt = esCap
    ? 'Se colocará automáticamente en su mejor posición y será tu capitán'
    : (slot < 11
      ? `Posición: ${S.pos?.[slot]?.[0] || ''} · Puedes volver al campo sin perder estas opciones`
      : (slot < 18 ? `Suplente (${S.bench_req?.[slot] || ''})` : 'Reserva'));
  const titulo = esCap ? 'Elige tu capitán' : (slot < 11 ? `Elige ${S.pos?.[slot]?.[0] || 'titular'}` : (slot < 18 ? `Elige suplente · ${S.bench_req?.[slot] || ''}` : 'Elige reserva'));

  const cards = S.op.map((p, i) => carta(p, { pickIdx: i, grande: true })).join('');
  pk.innerHTML = `<div class="picker-panel">
    <div class="picker-head">
      <div>
        <h2>${esc(titulo)}</h2>
        <p>${esc(subTxt)}</p>
      </div>
      ${esCap ? '' : `<button type="button" class="btn btn-ghost btn-sm" onclick="cerrarHueco()">← Volver al campo</button>`}
    </div>
    <div class="pick-row">${cards}</div>
  </div>`;
  pk.hidden = false;
}

/* ---------- Motor en Vivo ---------- */
function empezarPartido() {
  pararReloj();
  sel = null;
  ir('jugar').then(() => {
    if (S.fase === 'partido') {
      vivo = true;
      pintar();
      programarTick();
    }
  });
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

function setTac(t) {
  tac = t;
  document.querySelectorAll('.btn-tac').forEach(b => {
    b.classList.toggle('on', b.getAttribute('onclick')?.includes(`'${t}'`));
  });
}

function setVel(ms) {
  vel = ms;
  document.querySelectorAll('.btn-speed').forEach(b => {
    b.classList.toggle('on', b.getAttribute('onclick')?.includes(`(${ms})`));
  });
  if (vivo) {
    clearTimeout(timer);
    programarTick();
  }
}

function programarTick() {
  clearTimeout(timer);
  if (!vivo || S.fase !== 'partido') return;
  timer = setTimeout(hacerTick, vel);
}

async function hacerTick() {
  if (!vivo || S.fase !== 'partido' || enCurso) return;
  enCurso = true;
  try {
    const res = await api('minuto', { tac });
    const prevLes = (S.les || []).length;
    const prevExp = (S.exp || []).length;
    S = res;

    if (res.acabado || S.fase !== 'partido') {
      pararReloj();
      pintar();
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
      pintar();
      const motivo = hayRoja ? 'Tarjeta roja: se pausa el partido'
        : (hayLesion ? 'Lesión en el equipo: haz un cambio' : 'Descanso: haz cambios si quieres');
      toast(motivo);
      return;
    }

    actualizarTickLigero();
    if (((S.les || []).length !== prevLes) || ((S.exp || []).length !== prevExp)) {
      pintar();
    } else if (vivo) {
      programarTick();
    }
  } catch {
    pararReloj();
    actualizarControlesPartido();
    toast('Error al simular minuto', true);
  } finally {
    enCurso = false;
  }
}

function actualizarControlesPartido() {
  const minEl = $('sbMin');
  if (minEl && S.p) {
    minEl.className = 'sb-min ' + (vivo ? '' : 'paused');
    minEl.textContent = `${S.p.min}' · ${vivo ? 'EN VIVO' : 'EN PAUSA'}`;
  }
  const btn = $('btnPlayPause');
  if (btn) {
    btn.className = 'btn btn-sm ' + (vivo ? '' : 'btn-gold');
    btn.textContent = vivo ? '⏸ Pausar' : '▶ Reanudar';
  }
}

function actualizarTickLigero() {
  const p = S.p;
  if (!p) return;
  const sc = $('sbScore');
  if (sc) sc.textContent = `${p.g[0]} - ${p.g[1]}`;
  actualizarControlesPartido();
  const st = $('matchStats');
  if (st) st.innerHTML = statsBarsHtml(p);
  const lf = $('logFeed');
  if (lf) lf.innerHTML = logItemsHtml(p.log);
}

/* ---------- Modales (Nuevo Draft, Ranking, Guardar Nombre) ---------- */
function cerrarModal() {
  $('modal').hidden = true;
  $('modal').innerHTML = '';
}

function abrirNuevo() {
  $('modal').innerHTML = `<div class="modal-card narrow">
    <div class="modal-head">
      <h2>Nuevo draft</h2>
      <button type="button" class="btn btn-ghost btn-sm" onclick="cerrarModal()">Cerrar</button>
    </div>
    <form onsubmit="enviarNuevo(event)">
      <div class="field">
        <label for="inpNombre">Nombre para el ranking (opcional)</label>
        <input id="inpNombre" class="input" type="text" maxlength="20" placeholder="Puedes ponerlo también al terminar">
      </div>
      <label class="check-row">
        <input id="inpFem" type="checkbox" checked>
        <span>Incluir fútbol femenino (Liga F, etc.)</span>
      </label>
      <div class="modal-actions">
        <button type="button" class="btn btn-ghost" onclick="cerrarModal()">Cancelar</button>
        <button type="submit" class="btn btn-gold">Empezar draft</button>
      </div>
    </form>
  </div>`;
  $('modal').hidden = false;
  setTimeout(() => $('inpNombre')?.focus(), 40);
}

function enviarNuevo(ev) {
  ev.preventDefault();
  const nombre = ($('inpNombre')?.value || '').trim();
  const incluir_fem = !!$('inpFem')?.checked;
  ir('nuevo', { nombre, incluir_fem });
}

function abrirModalNombre() {
  $('modal').innerHTML = `<div class="modal-card narrow">
    <div class="modal-head">
      <h2>Guardar en el ranking</h2>
      <button type="button" class="btn btn-ghost btn-sm" onclick="cerrarModal()">Omitir</button>
    </div>
    <p style="color:var(--txt-dim);font-size:13px;margin-bottom:14px">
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

async function ranking() {
  try {
    const r = await api('ranking');
    if (r && r.error) { toast(r.error, true); return; }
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
  } catch {
    toast('No se pudo cargar el ranking', true);
  }
}

/* ---------- Render Principal ---------- */
function modChip(lbl, v) {
  const cls = v > 0 ? 'pos' : (v < 0 ? 'neg' : '');
  return `<span class="mod-chip ${cls}">${lbl} ${v > 0 ? '+' : ''}${v}</span>`;
}

function pintar() {
  const app = $('app');
  const marca = $('marca');

  if (!S.fase || S.fase === 'inicio') {
    marca.innerHTML = '';
    app.innerHTML = `<section class="hero">
      <div class="hero-tag">Base de datos real · 9.962 cartas</div>
      <h1>Arma tu once, clava la <span>química</span> y conquista el torneo</h1>
      <p>Elige formación, selecciona 23 jugadores en el orden que quieras y supera 5 eliminatorias con tácticas, lesiones y penaltis.</p>
      <div class="hero-actions">
        <button type="button" class="btn btn-gold" style="padding:11px 22px;font-size:15px" onclick="abrirNuevo()">Empezar draft</button>
        <button type="button" class="btn" style="padding:11px 18px;font-size:15px" onclick="ranking()">Ver ranking</button>
      </div>
      <div class="hero-stats">
        <div><b>9</b>formaciones</div>
        <div><b>155</b>iconos</div>
        <div><b>88</b>héroes</div>
      </div>
    </section>`;
    pintarPicker();
    return;
  }

  marca.innerHTML = `
    <span class="hud-pill">Media <strong>${S.media || 0}</strong></span>
    <span class="hud-pill chem">Química <strong>${S.quimica || 0}</strong></span>
  `;

  if (S.fase === 'formacion') {
    const cards = (S.formaciones || []).map(f => {
      const info = S.info?.[f] || { mod: [0,0,0], desc: '' };
      const dots = (FORM_DOTS[f] || []).map(([x, y]) => `<span class="form-dot" style="left:${x}%;top:${y}%"></span>`).join('');
      return `<button type="button" class="form-card" onclick="ir('formacion',{f:'${esc(f)}'})">
        <h3>${esc(f)}</h3>
        <div class="form-mini">${dots}</div>
        <div class="form-mods">
          ${modChip('ATQ', info.mod[0])}
          ${modChip('MED', info.mod[1])}
          ${modChip('DEF', info.mod[2])}
        </div>
        <p>${esc(info.desc)}</p>
      </button>`;
    }).join('');

    app.innerHTML = `<div class="sec-head">
      <h2>Elige tu formación</h2>
      <p>Cada sistema afecta al ataque, mediocampo, defensa y los enlaces de química</p>
    </div>
    <div class="form-grid">${cards}</div>`;
    pintarPicker();
    return;
  }

  let bannerFin = '';
  if (S.fase === 'fin') {
    const camp = S.t?.fin === 'campeon';
    const dg = Number(S.dif_goles || 0);
    bannerFin = `<div class="fin-banner ${camp ? 'campeon' : ''}">
      <div>
        <h2>${camp ? '¡Campeón del torneo!' : `Eliminado en ${esc(RONDAS[S.t?.ronda || 0] || 'torneo')}`}</h2>
        <p>Rondas ganadas: ${Number(S.t?.ronda || 0)}/5 · Media ${S.media} · Química ${S.quimica || 0} · DG ${dg >= 0 ? '+' : ''}${dg}</p>
      </div>
      <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
        <div class="fin-pts">${Number(S.puntos || 0)} pts</div>
        ${S.puede_nombrar ? `<button class="btn btn-gold" onclick="abrirModalNombre()">Poner nombre</button>` : ''}
        <button class="btn" onclick="ranking()">Ranking</button>
        <button class="btn btn-gold" onclick="abrirNuevo()">Otro draft</button>
      </div>
    </div>`;
  }

  const colDerecha = S.fase === 'partido'
    ? panelPartidoHtml() + benchResHtml() + misterBoxHtml()
    : panelResumenHtml() + panelTorneoAccionHtml() + misterBoxHtml() + benchResHtml();

  app.innerHTML = `${bannerFin}
    <div class="workspace">
      <div class="col-campo">${campoHtml()}</div>
      <aside class="col-panel">${colDerecha}</aside>
    </div>
    ${cuadroHtml()}`;

  pintarPicker();
}

/* ---------- Eventos globales ---------- */
$('btnHome')?.addEventListener('click', () => {
  cerrarModal();
  if (S.fase === 'mister') ocultarMgr = false;
  pintar();
});

document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    if (!$('modal').hidden) { cerrarModal(); return; }
    if (sel !== null) { cancelarSeleccion(); return; }
    if (S.fase === 'draft' && S.cap_elegido && typeof S.op_hueco === 'number') {
      cerrarHueco();
    }
  }
});

// Arrancar leyendo el estado actual de la sesión
ir('ver');