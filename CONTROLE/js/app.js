async function api(u,d){
  const o=d?{method:"POST",body:new URLSearchParams(d)}:{};
  let r,t;try{r=await fetch(u,o);t=await r.text()}catch(e){alert("Falha de rede");return{ok:false,error:"Falha de rede",status:0}}
  let j=null;try{j=t?JSON.parse(t):null}catch(e){}
  if(r.status===401){alert("Sessão expirada");location.href="php/login.php";return{ok:false,status:401}}
  if(j&&typeof j.ok==="boolean")return j;
  if(!r.ok)return{ok:false,error:t||(`${r.status} ${r.statusText}`),status:r.status};
  return{ok:true,data:null,status:r.status}
}

const elS=document.getElementById('station');
const elT=document.querySelector('#grid tbody');
const elRes=document.getElementById('res');
const elSearch=document.getElementById('searchId');

let rowsCache=[];

function msg(s){if(elRes) elRes.textContent=s||''}
function norm(v){return(v||'').trim().toUpperCase()}

function makeBtn(text,cls,fn){const b=document.createElement('button');b.className='btn '+cls;b.textContent=text;b.onclick=fn;return b}

function renderRow(o){
  const tr=document.createElement('tr');
  function td(v){const t=document.createElement('td');t.textContent=v??'';return t}
  tr.appendChild(td(o.estacao_id));
  tr.appendChild(td(o.mouse));
  tr.appendChild(td(o.teclado));
  tr.appendChild(td(o.fone));
  tr.appendChild(td(o.monitor1));
  tr.appendChild(td(o.monitor2));
  const act=document.createElement('td');act.className='actions';
  const btnEdit=makeBtn('Editar','btn-blue',()=>enterEdit(tr,o.estacao_id));
  const btnClear=makeBtn('Limpar','btn-red',()=>clearRow(o.estacao_id));
  act.appendChild(btnEdit);
  act.appendChild(btnClear);
  tr.appendChild(act);
  return tr
}

function enterEdit(tr,est){
  const t=tr.querySelectorAll('td');
  ['mouse','teclado','fone','monitor1','monitor2'].forEach((k,i)=>{
    const v=t[i+1].textContent;
    const td=document.createElement('td');td.className='cell-edit';
    const inp=document.createElement('input');inp.value=v;td.appendChild(inp);
    tr.replaceChild(td,t[i+1]);
  });
  const act=tr.querySelector('.actions');act.innerHTML='';
  const btnSave=makeBtn('Salvar','btn-green',()=>saveRow(est,tr));
  const btnCancel=makeBtn('Cancelar','btn-red',()=>refresh());
  act.appendChild(btnSave);
  act.appendChild(btnCancel);
}

function readRow(tr){
  const t=tr.querySelectorAll('td');
  const R=i=>t[i].querySelector('input')?t[i].querySelector('input').value:t[i].textContent;
  return{mouse:R(1),teclado:R(2),fone:R(3),monitor1:R(4),monitor2:R(5)}
}

function validateRow(d){
  const m=norm(d.mouse),t=norm(d.teclado),f=norm(d.fone),d1=norm(d.monitor1),d2=norm(d.monitor2);
  const rx=(v,h)=>!v||new RegExp('^'+h+'[0-9]{7}$').test(v);
  if(m&&!rx(m,'M'))return'Mouse: use M + 7 números';
  if(t&&!rx(t,'T'))return'Teclado: use T + 7 números';
  if(f&&!rx(f,'F'))return'Fone: use F + 7 números';
  if(d1&&!rx(d1,'D'))return'Monitor 01: use D + 7 números';
  if(d2&&!rx(d2,'D'))return'Monitor 02: use D + 7 números';
  if(d1&&d2&&d1===d2)return'Os dois monitores devem ter IDs diferentes';
  return''
}

function renderRows(rows){
  if(!elT) return;
  elT.innerHTML='';
  (rows||[]).forEach(o=>elT.appendChild(renderRow(o)));
}

async function loadStations(){
  const r=await api('php/station_list.php');
  if(!r.ok){msg(r.error||'Erro ao carregar estações');return}
  if(!elS) return;
  elS.innerHTML='';
  (r.data||[]).forEach(s=>{const o=document.createElement('option');o.value=s.id;o.textContent=s.id;elS.appendChild(o)})
}

async function refresh(){
  const r=await api('php/device_list.php');
  if(!r.ok){msg(r.error||'Erro ao listar');return}
  rowsCache=r.data||[];
  applyFilter()
}

async function saveRow(estacao_id,tr){
  const d=readRow(tr);
  const err=validateRow(d);if(err){msg(err);alert(err);return}
  const r=await api('php/device_upsert.php',{estacao_id,mouse:norm(d.mouse),teclado:norm(d.teclado),fone:norm(d.fone),monitor1:norm(d.monitor1),monitor2:norm(d.monitor2)});
  if(!r.ok){msg(r.error||'Erro');alert(r.error||'Erro');return}
  msg('Salvo');await refresh()
}

async function clearRow(estacao_id){
  if(!confirm('Zerar esta estação?'))return;
  const r=await api('php/device_clear.php',{estacao_id});
  if(!r.ok){msg(r.error||'Erro');alert(r.error||'Erro');return}
  msg('Limpo');await refresh()
}

const btnRegister=document.getElementById('register');
if(btnRegister){
  btnRegister.onclick=async()=>{
    const est=elS?elS.value:'';
    const d={
      mouse:document.getElementById('mouse')?.value||'',
      teclado:document.getElementById('teclado')?.value||'',
      fone:document.getElementById('fone')?.value||'',
      monitor1:document.getElementById('monitor1')?.value||'',
      monitor2:document.getElementById('monitor2')?.value||''
    };
    if(!est){msg('Selecione a estação.');alert('Selecione a estação.');return}
    const err=validateRow(d);if(err){msg(err);alert(err);return}
    const r=await api('php/device_upsert.php',{estacao_id:est,mouse:norm(d.mouse),teclado:norm(d.teclado),fone:norm(d.fone),monitor1:norm(d.monitor1),monitor2:norm(d.monitor2)});
    if(!r.ok){msg(r.error||'Erro');alert(r.error||'Erro');return}
    msg('Salvo');
    ['mouse','teclado','fone','monitor1','monitor2'].forEach(id=>{const el=document.getElementById(id);if(el) el.value='';});
    refresh()
  };
}

function applyFilter(){
  const q=norm(elSearch?elSearch.value:'');
  const list=!q?rowsCache:rowsCache.filter(o=>[o.mouse,o.teclado,o.fone,o.monitor1,o.monitor2].some(v=>(v||'').toUpperCase().includes(q)));
  renderRows(list)
}

if(elSearch){
  elSearch.addEventListener('input',()=>{clearTimeout(window.__flt);window.__flt=setTimeout(applyFilter,200)});
}

(async function init(){
  await loadStations();
  await refresh();
})();

(function(){
  var input=document.getElementById('q-station');
  var tbody=document.querySelector('#grid tbody');
  function filterByStation(){
    if(!tbody) return;
    var q=(input.value||'').trim().toUpperCase();
    var rows=tbody.querySelectorAll('tr');
    rows.forEach(function(row){
      var c=row.querySelector('td');
      if(!c){ row.style.display=''; return; }
      var v=(c.textContent||'').trim().toUpperCase();
      row.style.display = q && v.indexOf(q)===-1 ? 'none' : '';
    });
  }
  if(input){ input.addEventListener('input', filterByStation); }
  if(tbody){
    var mo=new MutationObserver(filterByStation);
    mo.observe(tbody,{childList:true});
  }
})();

(function(){
  const input = document.getElementById('q-id');
  const pop = document.getElementById('q-results');
  if (!input || !pop) return;
  let last = '';
  let t = null;

  function renderItems(items){
    if(!items || !items.length){
      pop.innerHTML = '<div class="q-empty">Nenhum resultado</div>';
      pop.style.display = 'block';
      return;
    }
    pop.innerHTML = items.map(function(r){
      const loc = r.estacao_id ? ('• Estação ' + r.estacao_id) : '• sem alocação';
      const when = r.updated_at ? (' • ' + r.updated_at) : '';
      const tipo = r.tipo ? r.tipo : (r.id ? (r.id[0]==='M'?'mouse':r.id[0]==='T'?'teclado':r.id[0]==='F'?'fone':'monitor') : '');
      return '<div class="q-item" data-id="'+r.id+'"><div class="q-id">'+r.id+'</div><div class="q-meta">'+tipo+' • '+(r.status||'')+' '+loc+when+'</div></div>';
    }).join('');
    pop.style.display = 'block';
  }

  input.addEventListener('input', function(){
    const v = input.value.trim().toUpperCase();
    if(v === last) return;
    last = v;
    clearTimeout(t);
    if(v.length < 2){ pop.style.display='none'; return; }
    t = setTimeout(function(){
      fetch('php/api/equipment_search.php', { method:'POST', body:new URLSearchParams({q:v}) })
        .then(function(r){ return r.text(); })
        .then(function(txt){ try{ return JSON.parse(txt); } catch(e){ return {ok:false}; } })
        .then(function(j){ if(!j || !j.ok){ pop.innerHTML='<div class="q-empty">Erro na busca</div>'; pop.style.display='block'; return; } renderItems(j.data||[]); })
        .catch(function(){ pop.innerHTML='<div class="q-empty">Erro na busca</div>'; pop.style.display='block'; });
    }, 180);
  });

  document.addEventListener('click', function(e){
    if(!pop.contains(e.target) && e.target !== input){ pop.style.display='none'; }
  });

  pop.addEventListener('click', function(e){
    const it = e.target.closest('.q-item'); if(!it) return;
    const id = it.getAttribute('data-id');
    const prefix = id ? String(id)[0] : '';
    if(prefix==='M'){ const f=document.getElementById('mouse'); if(f){ f.value=id; f.dispatchEvent(new Event('input')); } }
    else if(prefix==='T'){ const f=document.getElementById('teclado'); if(f){ f.value=id; f.dispatchEvent(new Event('input')); } }
    else if(prefix==='F'){ const f=document.getElementById('fone'); if(f){ f.value=id; f.dispatchEvent(new Event('input')); } }
    else { const f=document.getElementById('monitor1'); if(f){ f.value=id; f.dispatchEvent(new Event('input')); } }
    input.value = id;
    pop.style.display = 'none';
  });
})();
