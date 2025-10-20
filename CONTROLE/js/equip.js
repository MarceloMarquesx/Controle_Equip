async function api(u, d) {
  const o = d ? { method: "POST", body: new URLSearchParams(d) } : {};
  let r, t;
  try {
    r = await fetch(u, o);
    t = await r.text();
  } catch (e) {
    alert("Falha de rede");
    return { ok: false, error: "Falha de rede" };
  }
  let j = null;
  try {
    j = t ? JSON.parse(t) : null;
  } catch (e) {}
  if (r.status === 401) {
    location.href = "php/login.php";
    return { ok: false };
  }
  if (j && typeof j.ok === "boolean") return j;
  if (!r.ok) return { ok: false, error: t || `${r.status} ${r.statusText}` };
  return { ok: true, data: null };
}

const tb = document.querySelector("#grid tbody");
const res = document.getElementById("res");

function msg(s) {
  if (res) res.textContent = s || "";
}

function norm(v) {
  return (v || "").trim().toUpperCase();
}

function pad(n) {
  return (n < 10 ? "0" : "") + n;
}

function fmtDate(s) {
  if (!s) return "";
  const d = new Date(s.replace(" ", "T"));
  if (isNaN(d)) return s;
  return `${pad(d.getDate())}/${pad(d.getMonth() + 1)}/${d.getFullYear()} - ${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

function makeSelectStatus(value) {
  const s = document.createElement("select");
  ["Novo", "Em uso", "Defeituoso", "Manutenção"].forEach((opt) => {
    const o = document.createElement("option");
    o.value = opt;
    o.textContent = opt;
    if (opt === value) o.selected = true;
    s.appendChild(o);
  });
  return s;
}

function render(rows) {
  if (!tb) return;
  tb.innerHTML = "";
  (rows || []).forEach((r) => {
    const tr = document.createElement("tr");

    const tdId = document.createElement("td");
    tdId.textContent = r.id;
    tr.appendChild(tdId);

    const tdTipo = document.createElement("td");
    tdTipo.textContent = r.tipo || "";
    tr.appendChild(tdTipo);

    const tdStatus = document.createElement("td");
    tdStatus.textContent = r.status || "";
    tr.appendChild(tdStatus);

    const tdUpd = document.createElement("td");
    tdUpd.textContent = fmtDate(r.updated_at || "");
    tr.appendChild(tdUpd);

    const tdAct = document.createElement("td");
    tdAct.className = "actions";

    const btnEdit = document.createElement("button");
    btnEdit.className = "btn btn-blue";
    btnEdit.textContent = "Editar";
    btnEdit.onclick = () => enterEdit(tr, r.id, r.status);

    const btnDel = document.createElement("button");
    btnDel.className = "btn btn-red";
    btnDel.textContent = "Excluir";
    btnDel.onclick = () => delItem(r.id);

    tdAct.appendChild(btnEdit);
    tdAct.appendChild(btnDel);
    tr.appendChild(tdAct);

    tb.appendChild(tr);
  });
}

function enterEdit(tr, id, currentStatus) {
  const tds = tr.querySelectorAll("td");
  const tdStatus = tds[2];
  const tdUpd = tds[3];
  const tdAct = tds[4];

  const sel = makeSelectStatus(currentStatus);
  tdStatus.innerHTML = "";
  tdStatus.appendChild(sel);
  tdUpd.textContent = "";

  tdAct.innerHTML = "";

  const btnSave = document.createElement("button");
  btnSave.className = "btn btn-green";
  btnSave.textContent = "Salvar";

  const btnCancel = document.createElement("button");
  btnCancel.className = "btn btn-red";
  btnCancel.textContent = "Cancelar";

  btnSave.onclick = async () => {
    const st = sel.value;
    const r = await api("php/equipment_upsert.php", { id, status: st });
    if (!r.ok) {
      alert(r.error || "Erro ao salvar");
      return;
    }
    await refresh();
  };

  btnCancel.onclick = () => refresh();

  tdAct.appendChild(btnSave);
  tdAct.appendChild(btnCancel);
}

async function delItem(id) {
  if (!confirm(`Excluir equipamento ${id}?`)) return;
  const r = await api("php/equipment_delete.php", { id });
  if (!r.ok) {
    alert(r.error || "Erro ao excluir");
    return;
  }
  await refresh();
}

async function refresh() {
  let j = null;
  try {
    const r = await fetch("php/equipment_list.php");
    j = await r.json();
  } catch (e) {}
  if (!j || !j.ok) {
    msg((j && j.error) || "Erro ao listar equipamentos");
    return;
  }
  render(j.data);
  msg("");
}

const btnReg = document.getElementById("eq_register");
if (btnReg) {
  btnReg.onclick = async () => {
    const id = norm(document.getElementById("eq_id").value);
    const st = document.getElementById("eq_status").value;
    if (!/^[MTFD][0-9]{7}$/.test(id)) {
      msg("ID inválido");
      alert("ID inválido");
      return;
    }
    const r = await api("php/equipment_upsert.php", { id, status: st });
    if (!r.ok) {
      msg(r.error || "Erro ao salvar");
      alert(r.error || "Erro ao salvar");
      return;
    }
    document.getElementById("eq_id").value = "";
    await refresh();
  };
}

refresh();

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
    const field = document.getElementById('eq_id');
    if(field){ field.value = id; field.dispatchEvent(new Event('input')); }
    input.value = id;
    pop.style.display = 'none';
  });
})();
