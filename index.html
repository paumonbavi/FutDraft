let S={},sel=null,tac='int',vivo=false,log=[];
const $=id=>document.getElementById(id),esc=t=>String(t).replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';');
async function api(a,x={}){const r=await fetch('api.php',{method:'POST',body:JSON.stringify({a,...x})});if(!r.ok)throw Error(r.status);return r.json()}
async function ir(a,x){S=await api(a,x);pintar()}
function nuevo(){vivo=false;const n=prompt('Nombre para el ranking');if(n!==null){log=[];sel=null;ir('nuevo',{nombre:n})}}
async function ranking(){const r=await api('ranking');$('modal').hidden=false;
 $('modal').innerHTML='<h2>Ranking</h2>'+(r.map((x,i)=>`<p>${i+1}. ${esc(x.nombre)}: ${x.puntos} puntos (${x.rondas} rondas, media ${x.media}, química ${x.quimica})</p>`).join('')||'<p>Aún no hay puntuaciones. Termina un draft para estrenarlo.</p>')+'<button onclick="modal.hidden=true">Cerrar</button>'}
function carta(p,extra='',q=null){if(!p)return `<div class="carta vacia" ${extra}></div>`;
 const color=/^#[0-9a-f]{6}$/i.test(p.color)?p.color:'#888';
 return `<div class="carta ${p.tipo} ${p.ovr>=85?'top':''}" ${extra}><span class="m">${p.ovr}<br><small>${p.pos}</small></span>
 <svg viewBox="0 0 40 40"><circle cx="20" cy="11" r="8" fill="#6b5344"/><path d="M4 40L6 24L14 20Q20 25 26 20L34 24L36 40Z" fill="${color}" stroke="#0006"/></svg>
 <strong>${esc(p.n)}</strong><div>${S.banderas[p.nat]||esc(p.nat)} ${esc(p.club)}</div><div>${esc(p.liga)}</div>
 <div class="st">${['RIT','TIR','PAS','REG','DEF','FIS'].map((s,i)=>`<span>${p.s[i]} ${s}</span>`).join('')}</div>
 ${q===null?'':`<div class="q">Química ${q}${S.les.includes(p.id)?' 🚑':''}</div>`}</div>`}
const drag=i=>`draggable="true" onclick="tocar(${i})" ondragstart="sel=${i}" ondragover="event.preventDefault()" ondrop="tocar(${i})"`;
async function tocar(i){if(!['equipo','partido'].includes(S.fase))return;if(sel===null||sel===i){sel=sel===i?null:i;return pintar()}
 const j=sel;sel=null;await ir('cambiar',{i:j,j:i})}
function campo(){const c=['#ef4444','#f59e0b','#22c55e','#22c55e'];
 const l=S.links.map(([a,b,v])=>`<line x1="${S.pos[a][1]}%" y1="${S.pos[a][2]}%" x2="${S.pos[b][1]}%" y2="${S.pos[b][2]}%" stroke="${v===null?'#fff3':c[v]}" stroke-width="5"/>`).join('');
 const h=S.pos.map(([z,x,y],i)=>`<div class="hueco" style="left:${x}%;top:${y}%">${S.sq[i]?carta(S.sq[i],drag(i)+(sel===i?' style="outline:3px solid #38e1ff"':''),S.q[i]):`<div class="carta vacia" ${S.hueco===i?'style="border:3px solid #38e1ff"':''}>${z}</div>`}</div>`).join('');
 const banco=(t,a,b)=>`<h3>${t}</h3><div class="fila">${S.sq.slice(a,b).map((p,k)=>sel===a+k?`<div class="sel">${carta(p,drag(a+k))}</div>`:carta(p,drag(a+k))).join('')}</div>`;
 return `<div class="campo"><svg class="l">${l}</svg>${h}</div>${banco('Banquillo',11,18)}${banco('Reservas',18,23)}`}
function cuadro(){const R=['Dieciseisavos','Octavos','Cuartos','Semifinal','Final'];
 return `<div class="cuadro">${S.t.hist.map((r,i)=>`<div><h3>${R[i]}</h3>${r.map(([a,b,g,w,pen])=>`<p>${w?esc(a):'<b>'+esc(a)+'</b>'} ${g[0]}-${g[1]} ${w?'<b>'+esc(b)+'</b>':esc(b)}${pen?' (pen.)':''}</p>`).join('')}</div>`).join('')}
 ${S.t.fin?'':`<div><h3>${R[S.t.ronda]}</h3>${S.t.vivos.map((e,i,v)=>i%2?'':`<p>${esc(e.n)} - ${esc(v[i+1].n)}</p>`).join('')}</div>`}</div>`}
function pintar(){const m=$('app');
 $('marca').innerHTML=S.fase==='inicio'?'':`Media ${S.media}<br>Química ${S.quimica||0}`;
 if(S.fase==='inicio')m.innerHTML='<h1>Elige 23, forma química y gana 5 eliminatorias</h1><button onclick="nuevo()">Empezar draft</button>';
 else if(S.fase==='formacion')m.innerHTML='<h2>Elige formación</h2><div class="fila">'+S.formaciones.map(f=>`<button onclick="ir('formacion',{f:'${f}'})"><h2>${f}</h2>${S.info[f].desc}</button>`).join('')+'</div>';
 else if(S.fase==='draft'||S.fase==='mister'){const i=S.hueco;
  const t=S.fase==='mister'?'Elige entrenador':S.cap===undefined?'Elige capitán':i<11?'Elige '+S.pos[i][0]:i<18?'Elige suplente':'Elige reserva';
  m.innerHTML=`<h2>${t}</h2><div class="fila grande">${S.op.map((p,k)=>S.fase==='mister'?`<button onclick="ir('elegir',{i:${k}})"><h3>${p.n}</h3>${S.banderas[p.nat]||p.nat} ${esc(p.liga)}</button>`:carta(p,`onclick="ir('elegir',{i:${k}})"`)).join('')}</div>${campo()}`}
 else if(S.fase==='partido'){const riv=S.t.vivos[1].n;
  m.innerHTML=`<div class="marcador">${S.p.g[0]} - ${S.p.g[1]}</div><div>Tu equipo contra ${esc(riv)}, minuto ${S.p.min}</div><div id="log">${log.map(e=>`<div>${esc(e)}</div>`).join('')}</div>
  <div class="fila">${[['def','Defensivo'],['int','Intermedio'],['ofe','Ofensivo']].map(([k,n])=>`<button class="${tac===k?'on':''}" onclick="tac='${k}';pintar()">${n}</button>`).join('')}
  <button onclick="vivo=false;pintar()">Pausar y hacer cambios</button>${vivo?'':`<button class="on" onclick="correr()">${S.p.min===45?'Jugar 2ª parte':'Continuar'}</button>`}</div>${vivo?'':campo()}`}
 else{m.innerHTML=(S.fase==='fin'?`<h1>${S.t.fin==='campeon'?'🏆 Campeón del draft':'Eliminado'}</h1><p>${S.puntos} puntos</p>`:'<button class="on" onclick="jugar()">Simular siguiente partido</button>')+
  (log.length?`<div id="log">${log.map(e=>`<div>${esc(e)}</div>`).join('')}</div>`:'')+cuadro()+(S.fase==='equipo'?campo():'')}
 const l=$('log');if(l)l.scrollTop=1e6}
async function jugar(){log=[];sel=null;tac='int';await ir('jugar');correr()}
async function correr(){if(vivo)return;vivo=true;
 while(vivo&&S.fase==='partido'){const r=await api('minuto',{tac});if(!vivo&&!r.ev)break;S=r;log.push(...(r.ev||[]));
  if(S.fase!=='partido'||S.p.min===45){vivo=false;if(S.fase==='partido')log.push('Descanso: haz tus cambios y elige mentalidad')}
  pintar();if(vivo)await new Promise(f=>setTimeout(f,220))}}
ir('ver');
