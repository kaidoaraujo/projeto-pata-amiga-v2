/*
  PATA AMIGA - FRONT-END DEMONSTRATIVO
  Os dados abaixo são temporários e ficam no navegador (localStorage).
  Para integrar ao banco no futuro, substitua as funções de persistência
  por chamadas fetch() para endpoints PHP/API. A interface não depende
  diretamente de MySQL ou de qualquer tecnologia de backend.
*/
const APP_ROOT = new URL("../../", document.currentScript.src);
const STORAGE_KEY = "pataAmigaDemo_v1";
const seed = {
  tutores:[
    {id:1,nome:"Mariana Costa",cpf:"123.456.789-00",telefone:"(11) 99999-1111",email:"mariana@email.com",endereco:"Rua das Flores, 120",cadastro:"2026-10-12"},
    {id:2,nome:"Rafael Mendes",cpf:"987.654.321-00",telefone:"(11) 98888-2222",email:"rafael@email.com",endereco:"Av. Central, 450",cadastro:"2026-10-18"}
  ],
  pets:[
    {id:1,nome:"Luna",especie:"Cachorro",raca:"Golden Retriever",sexo:"Fêmea",nascimento:"2022-04-10",peso:"24",cor:"Dourado",observacoes:"Muito dócil.",tutorId:1,foto:""},
    {id:2,nome:"Mingau",especie:"Gato",raca:"SRD",sexo:"Macho",nascimento:"2023-01-20",peso:"4.5",cor:"Branco",observacoes:"",tutorId:2,foto:""}
  ],
  veterinarios:[
    {id:1,nome:"Dra. Ana Ribeiro",crmv:"CRMV-SP 12345",especialidade:"Clínica geral",telefone:"(11) 97777-3333",email:"ana@pataamiga.com",situacao:"Ativo"},
    {id:2,nome:"Dr. Pedro Lima",crmv:"CRMV-SP 67890",especialidade:"Dermatologia",telefone:"(11) 96666-4444",email:"pedro@pataamiga.com",situacao:"Ativo"}
  ],
  consultas:[
    {id:1,tutorId:1,petId:1,veterinarioId:1,data:"2026-11-12",horario:"09:30",descricao:"Consulta de rotina",observacoes:"Verificar vacinação.",status:"Confirmada"},
    {id:2,tutorId:2,petId:2,veterinarioId:2,data:"2026-11-13",horario:"14:00",descricao:"Avaliação dermatológica",observacoes:"",status:"Agendada"}
  ]
};
let db = {tutores:[],pets:[],veterinarios:[],consultas:[],pagamentos:[],despesas:[],prontuarios:[],medicamentos:[],movimentacoes:[]};
let currentType = "";
let editingId = null;
const $ = s => document.querySelector(s);
const $$ = s => [...document.querySelectorAll(s)];
// Tema claro/escuro: a preferência permanece salva no navegador.
const THEME_KEY = "pataAmigaTheme";
function setTheme(theme){
  const dark = theme === "dark";
  document.body.dataset.theme = dark ? "dark" : "light";
  [$("#themeToggle"), $("#loginThemeToggle")].filter(Boolean).forEach(toggle=>{
    toggle.setAttribute("aria-checked", String(dark));
    toggle.setAttribute("aria-label", dark ? "Desativar modo escuro" : "Ativar modo escuro");
  });
  localStorage.setItem(THEME_KEY, dark ? "dark" : "light");
}
const savedTheme = localStorage.getItem(THEME_KEY) || "light";
setTheme(savedTheme);
[ $("#themeToggle"), $("#loginThemeToggle") ].filter(Boolean).forEach(toggle=>toggle.addEventListener("click",()=>{
  setTheme(document.body.dataset.theme === "dark" ? "light" : "dark");
}));

async function api(action, options={}) {
  const response = await fetch(`api.php?action=${action}`, options);
  const result = await response.json();
  if (!response.ok) throw new Error(result.error || "Erro na comunicação com o servidor.");
  return result;
}
async function loadData(){
  const state=await api("state");
  db={tutores:state.tutores||[],pets:state.pets||[],veterinarios:state.veterinarios||[],consultas:state.consultas||[],pagamentos:state.pagamentos||[],despesas:state.despesas||[],prontuarios:state.prontuarios||[],medicamentos:state.medicamentos||[],movimentacoes:state.movimentacoes||[]};
}
async function saveRecord(type,id,formData){
  formData.append("type",type); if(id)formData.append("id",id);
  await api("save",{method:"POST",body:formData});
  await loadData();
}
function esc(v=""){return String(v).replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]))}
function tutorName(id){return db.tutores.find(x=>x.id==id)?.nome||"Tutor não encontrado"}
function petName(id){return db.pets.find(x=>x.id==id)?.nome||"Pet não encontrado"}
function vetName(id){return db.veterinarios.find(x=>x.id==id)?.nome||"Veterinário não encontrado"}
function dateBR(d){if(!d)return "—";return new Date(d+"T12:00:00").toLocaleDateString("pt-BR")}
function toast(msg){const el=$("#toast");el.textContent=msg;el.classList.add("show");setTimeout(()=>el.classList.remove("show"),2600)}
function showPage(page){
  const current = $(".page.active");
  if(current && current.id === "page-" + page) return;
  $$(".page").forEach(p=>p.classList.remove("active"));
  const next = $("#page-" + page);
  if(next){
    // Reinicia a animação sempre que o usuário troca de seção.
    void next.offsetWidth;
    next.classList.add("active");
  }
  $$(".nav-link[data-page]").forEach(b=>b.classList.toggle("active",b.dataset.page===page));
  $("#sidebar").classList.remove("open");
  renderAll();
}
function renderAll(){renderDashboard();renderTutores();renderPets();renderVets();renderConsultas()}
function renderDashboard(){
  $("#statTutores").textContent=db.tutores.length;$("#statPets").textContent=db.pets.length;$("#statVets").textContent=db.veterinarios.length;$("#statConsultas").textContent=db.consultas.filter(c=>c.status!=="Cancelada"&&c.status!=="Concluída").length;
  const list=[...db.consultas].filter(c=>c.status!=="Cancelada").sort((a,b)=>(a.data+a.horario).localeCompare(b.data+b.horario)).slice(0,4);
  $("#upcomingList").innerHTML=list.length?list.map(c=>`<div class="appointment-row"><div class="appointment-date"><small>${dateBR(c.data).slice(0,5)}</small>${esc(c.horario)}</div><div class="appointment-info"><b>${esc(petName(c.petId))} · ${esc(tutorName(c.tutorId))}</b><small>${esc(vetName(c.veterinarioId))} · ${esc(c.descricao)}</small></div><span class="status ${statusClass(c.status)}">${esc(c.status)}</span></div>`).join(""):`<div class="empty-state">Nenhuma consulta cadastrada ainda.</div>`;
}
function statusClass(s){return s==="Concluída"?"done":s==="Cancelada"?"cancelled":s==="Confirmada"?"confirmed":s==="Em atendimento"?"waiting":"active"}
function filterRows(type,items,fn){const q=($(`[data-search="${type}"]`)?.value||"").toLowerCase();const filtered=items.filter(x=>fn(x).toLowerCase().includes(q));$(`#count-${type}`).textContent=`${filtered.length} registro(s)`;return filtered}
function renderTutores(){const items=filterRows("tutores",db.tutores,x=>Object.values(x).join(" "));$("#table-tutores").innerHTML=items.map(x=>`<tr><td><div class="person-cell"><span class="mini-avatar">♙</span>${esc(x.nome)}</div></td><td>${esc(x.cpf)}</td><td>${esc(x.telefone)}</td><td>${esc(x.email)}</td><td>${dateBR(x.cadastro)}</td><td>${actions("tutores",x.id)}</td></tr>`).join("")||emptyRow(6)}
function renderVets(){const items=filterRows("veterinarios",db.veterinarios,x=>Object.values(x).join(" "));$("#table-veterinarios").innerHTML=items.map(x=>`<tr><td><div class="person-cell"><span class="mini-avatar">✚</span>${esc(x.nome)}</div></td><td>${esc(x.crmv)}</td><td>${esc(x.especialidade)}</td><td>${esc(x.telefone)}</td><td><span class="status ${x.situacao==="Ativo"?"active":"inactive"}">${esc(x.situacao)}</span></td><td>${actions("veterinarios",x.id)}</td></tr>`).join("")||emptyRow(6)}
function localDateISO(date){const local=new Date(date.getTime()-date.getTimezoneOffset()*60000);return local.toISOString().slice(0,10)}
function setVetView(view){const availability=view==="availability";$("#vetListTab")?.setAttribute("aria-pressed",String(!availability));$("#vetAvailabilityTab")?.setAttribute("aria-pressed",String(availability));$("#vetListPanel")?.classList.toggle("hidden",availability);$("#vetAvailabilityPanel")?.classList.toggle("hidden",!availability);if(availability)renderAvailability()}
function renderAvailability(){const body=$("#table-vet-availability"),vetSelect=$("#availabilityVet");if(!body||!vetSelect)return;const active=db.veterinarios.filter(v=>v.situacao==="Ativo"),selected=vetSelect.value;vetSelect.innerHTML='<option value="">Todos os veterinários ativos</option>'+active.map(v=>`<option value="${esc(v.id)}">${esc(v.nome)}</option>`).join("");vetSelect.value=active.some(v=>String(v.id)===selected)?selected:"";const fromInput=$("#availabilityFrom"),toInput=$("#availabilityTo");if(!fromInput.value){const today=new Date();fromInput.value=localDateISO(today);const later=new Date(today);later.setDate(later.getDate()+6);toInput.value=localDateISO(later)}else if(!toInput.value){const later=new Date(fromInput.value+"T12:00:00");later.setDate(later.getDate()+6);toInput.value=localDateISO(later)}const from=fromInput.value,to=toInput.value,start=$("#availabilityTimeFrom").value,end=$("#availabilityTimeTo").value,summary=$("#availabilitySummary");if(!active.length){summary.textContent="Nenhum veterinário ativo cadastrado.";body.innerHTML=emptyRow(4);return}const toMinutes=value=>{if(!/^\d{2}:\d{2}$/.test(value))return NaN;const [h,m]=value.split(":").map(Number);return h<24&&m<60?h*60+m:NaN};const startMin=toMinutes(start),endMin=toMinutes(end);if(!from||!to||from>to||!Number.isFinite(startMin)||!Number.isFinite(endMin)||startMin>=endMin){summary.textContent="Informe um período e uma faixa de horário válidos.";body.innerHTML=emptyRow(4);return}const first=new Date(from+"T12:00:00"),last=new Date(to+"T12:00:00"),days=Math.round((last-first)/86400000)+1;if(days>31){summary.textContent="Selecione um período de até 31 dias.";body.innerHTML=emptyRow(4);return}const dayFilter=$("#availabilityDay").value,selectedVet=vetSelect.value,vets=active.filter(v=>!selectedVet||v.id==selectedVet),weekdayNames=["Domingo","Segunda-feira","Terça-feira","Quarta-feira","Quinta-feira","Sexta-feira","Sábado"],available=[];for(let offset=0;offset<days;offset++){const dateObj=new Date(first);dateObj.setDate(first.getDate()+offset);const date=localDateISO(dateObj),weekday=dateObj.getDay();if(dayFilter!==""&&String(weekday)!==dayFilter)continue;for(const vet of vets){for(let minute=startMin;minute+30<=endMin;minute+=30){const time=String(Math.floor(minute/60)).padStart(2,"0")+":"+String(minute%60).padStart(2,"0"),busy=db.consultas.some(c=>c.veterinarioId==vet.id&&c.data===date&&c.status!=="Cancelada"&&c.horario===time);if(!busy)available.push({date,weekday,time,vet:vet.nome})}}}summary.textContent=`${available.length} horário(s) livre(s) encontrado(s) · intervalos de 30 minutos.`;body.innerHTML=available.map(x=>`<tr><td>${dateBR(x.date)}</td><td>${x.weekday<7?weekdayNames[x.weekday]:""}</td><td>${esc(x.time)}</td><td>${esc(x.vet)}</td></tr>`).join("")||emptyRow(4)}
function demoDogPhoto(pet){if(pet.especie!=="Cachorro")return "";const filename=/golden/i.test(pet.raca||"")?"luna-golden-retriever.jpg":"bento-mixed-breed.jpg";return new URL(`img/dogs/${filename}`,APP_ROOT).href}
function renderPets(){const items=filterRows("pets",db.pets,x=>[x.nome,x.especie,x.raca,tutorName(x.tutorId)].join(" "));$("#petCards").innerHTML=items.map(x=>{const photo=x.foto||demoDogPhoto(x);return `<article class="pet-card"><div class="pet-photo">${photo?`<img src="${esc(photo)}" alt="${x.foto?`Foto de ${esc(x.nome)}`:`Foto ilustrativa de um cão no cadastro de ${esc(x.nome)}`}" loading="lazy">`:x.especie==="Gato"?"🐱":x.especie==="Coelho"?"🐰":"🐶"}</div><div class="pet-body"><div class="pet-body-top"><div><h3>${esc(x.nome)}</h3><p>${esc(x.raca||x.especie)} · ${esc(x.sexo)}</p></div><div class="pet-card-actions">${actions("pets",x.id)}</div></div><div class="pet-meta"><span>♙ ${esc(tutorName(x.tutorId))}</span><span>${esc(x.peso)} kg</span></div></div></article>`}).join("")||`<div class="empty-state">Nenhum pet encontrado.</div>`}
function renderConsultas(){const items=filterRows("consultas",db.consultas,x=>[petName(x.petId),tutorName(x.tutorId),vetName(x.veterinarioId),x.descricao,x.status].join(" "));$("#table-consultas").innerHTML=items.map(x=>`<tr><td><div class="person-cell"><span class="mini-avatar">♡</span><span>${esc(petName(x.petId))}<small style="display:block;color:#999;font-weight:400;margin-top:3px">${esc(tutorName(x.tutorId))}</small></span></div></td><td>${esc(vetName(x.veterinarioId))}</td><td>${dateBR(x.data)} · ${esc(x.horario)}</td><td>${esc(x.descricao)}</td><td><span class="status ${statusClass(x.status)}">${esc(x.status)}</span></td><td>${actions("consultas",x.id)}</td></tr>`).join("")||emptyRow(6)}
function emptyRow(n){return `<tr><td colspan="${n}" class="empty-state">Nenhum registro encontrado.</td></tr>`}
function actions(type,id){const record=(db[type]||[]).find(x=>x.id==id);const name=record?.nome||record?.descricao||(record?.petId?petName(record.petId):'');const label=name||`${type} ${id}`;return `<div class="actions"><button class="icon-btn" title="Editar" aria-label="Editar ${esc(label)}" data-edit="${type}" data-id="${id}">✎</button><button class="icon-btn" title="Excluir" aria-label="Excluir ${esc(label)}" data-delete="${type}" data-id="${id}">×</button></div>`}
const configs={
 tutores:{title:"tutor",fields:[["nome","Nome completo","text",1],["cpf","CPF fictício","text",1],["telefone","Telefone","tel",1],["email","E-mail","email",1],["endereco","Endereço","text",1,"full"],["cadastro","Data de cadastro","date",1]]},
 pets:{title:"pet",fields:[["nome","Nome do animal","text",1],["especie","Espécie","select",1,["Cachorro","Gato","Ave","Roedor","Réptil","Outro"]],["raca","Raça","text",0],["sexo","Sexo","select",1,["Macho","Fêmea"]],["nascimento","Data de nascimento","date",0],["peso","Peso (kg)","number",0],["cor","Cor","text",0],["tutorId","Tutor responsável","select",1,"tutores"],["foto","Fotografia do animal","file",0,"full"],["observacoes","Observações","textarea",0,"full"]]},
 veterinarios:{title:"veterinário",fields:[["nome","Nome completo","text",1],["crmv","CRMV fictício","text",1],["especialidade","Especialidade","text",1],["telefone","Telefone","tel",1],["email","E-mail","email",1],["situacao","Situação","select",1,["Ativo","Inativo"]]]},
 consultas:{title:"consulta",fields:[["tutorId","Tutor","select",1,"tutores"],["petId","Pet","select",1,"pets"],["veterinarioId","Veterinário","select",1,"veterinarios"],["data","Data","date",1],["horario","Horário","time",1],["descricao","Descrição","text",1,"full"],["observacoes","Observações","textarea",0,"full"],["status","Status","select",1,["Agendada","Confirmada","Em atendimento","Concluída","Cancelada"]]]}
};
function openModal(type,id=null){currentType=type;editingId=id;const cfg=configs[type];const item=id?db[type].find(x=>x.id===id):{};if(!id&&type==="consultas")item.situacao_pagamento="Pendente";$("#modalTitle").textContent=(id?"Editar ":"Novo ")+cfg.title;$("#formError").textContent="";$("#modalFields").innerHTML=cfg.fields.map(([key,label,kind,required,opts,layout])=>fieldHTML(key,label,kind,required,opts,layout,item[key])).join("");$("#modalBackdrop").classList.remove("hidden");if(type==="medicamentos"&&id){const quantity=$("#modalFields [name='quantidade']");if(quantity){quantity.readOnly=true;quantity.setAttribute("aria-describedby","stock-edit-help");const hint=document.createElement("small");hint.id="stock-edit-help";hint.textContent="Para alterar o saldo, registre uma entrada ou saída.";quantity.parentElement.append(hint)}}
 if(type==="consultas") updatePetOptions(item.petId);
 if(type==="pets"&&item.foto) showPhoto(item.foto);
}
function fieldHTML(key,label,kind,required,opts,layout,value){let req=required?"required":"";let cls=layout==="full"?"field full":"field";let val=value??(key==="cadastro"?new Date().toISOString().slice(0,10):"");let control="";
 if(kind==="select"){let options=opts==="tutores"?db.tutores.map(x=>[x.id,x.nome]):opts==="veterinarios"?db.veterinarios.filter(x=>x.situacao==="Ativo").map(x=>[x.id,x.nome]):opts==="pets"?db.pets.map(x=>[x.id,x.nome+" · "+tutorName(x.tutorId)]):opts==="medicamentos"?db.medicamentos.map(x=>[x.id,x.nome+" · estoque "+x.quantidade+" "+x.unidade]):opts.map(x=>[x,x]);control=`<select name="${key}" id="field-${key}" ${req}><option value="">Selecione...</option>${options.map(([v,t])=>`<option value="${esc(v)}" ${String(v)===String(val)?"selected":""}>${esc(t)}</option>`).join("")}</select>`}
 else if(kind==="textarea")control=`<textarea name="${key}" ${req} placeholder="Digite aqui...">${esc(val)}</textarea>`;
 else if(kind==="file")control=`<input type="file" name="${key}" id="field-foto" accept="image/*"><div class="photo-preview" id="photoPreview">Escolha uma imagem para visualizar</div>`;
 else {const stockInteger=["quantidade","quantidade_minima"].includes(key);control=`<input type="${kind}" name="${key}" value="${esc(val)}" ${req} ${kind==="number"?(stockInteger?'min="0" step="1" inputmode="numeric" pattern="[0-9]*"':'min="0" step="0.1"'):""} placeholder="${kind==="date"?"": "Digite "+label.toLowerCase()}">`;}
 return `<label class="${cls}">${label}${required?' *':''}${control}</label>`}
function updatePetOptions(selected=""){const tutor=$("#field-tutorId");const pet=$("#field-petId");if(!tutor||!pet)return;const id=tutor.value;const list=db.pets.filter(p=>!id||p.tutorId==id);pet.innerHTML=`<option value="">Selecione o pet...</option>`+list.map(p=>`<option value="${p.id}" ${p.id==selected?"selected":""}>${esc(p.nome)} (${esc(tutorName(p.tutorId))})</option>`).join("");if(!list.length)pet.innerHTML=`<option value="">Nenhum pet cadastrado para este tutor</option>`}
function showPhoto(src){const box=$("#photoPreview");if(box)box.innerHTML=`<img src="${src}" alt="Pré-visualização da foto">`}
function closeModal(){$("#modalBackdrop").classList.add("hidden");$("#recordForm").reset();editingId=null}
$("#closeModal").addEventListener("click",closeModal);$("#cancelModal").addEventListener("click",closeModal);$("#modalBackdrop").addEventListener("click",e=>{if(e.target.id==="modalBackdrop")closeModal()});
document.addEventListener("change",e=>{if(e.target.id==="field-tutorId")updatePetOptions();if(e.target.id==="field-foto"&&e.target.files[0]){const reader=new FileReader();reader.onload=()=>showPhoto(reader.result);reader.readAsDataURL(e.target.files[0])}});
$("#recordForm").addEventListener("submit",async e=>{e.preventDefault();const form=new FormData(e.currentTarget);const data={};for(const [k,v] of form.entries())if(k!=="foto")data[k]=v;
 if(currentType==="consultas"&&!db.pets.some(p=>p.id==data.petId)){ $("#formError").textContent="Cadastre e selecione um pet antes de agendar a consulta.";return}
 if(currentType==="consultas"&&db.pets.find(p=>p.id==data.petId)?.tutorId!=data.tutorId){$("#formError").textContent="O pet selecionado não pertence ao tutor escolhido.";return}
 if(currentType==="pets"&&!db.tutores.some(t=>t.id==data.tutorId)){$("#formError").textContent="Selecione um tutor cadastrado.";return}
 const old=editingId?db[currentType].find(x=>x.id===editingId):null;
 const payload=new FormData(e.currentTarget);
 if(currentType==="pets" && !$("#field-foto")?.files[0] && old?.foto) payload.append("manter_foto","1");
 try { await saveRecord(currentType,editingId,payload); }
 catch(err){ $("#formError").textContent=err.message; return; }
 closeModal();renderAll();toast(old?"Cadastro atualizado com sucesso!":"Cadastro realizado com sucesso!");
});
document.addEventListener("click",e=>{
const add=e.target.closest("[data-add]");if(add){if(add.dataset.add==="movimentacoes"&&!db.medicamentos.length){toast("Cadastre um medicamento antes de registrar uma movimentação.");return}openModal(add.dataset.add);return}const edit=e.target.closest("[data-edit]");if(edit){openModal(edit.dataset.edit,Number(edit.dataset.id));return}const del=e.target.closest("[data-delete]");if(del){const type=del.dataset.delete,id=Number(del.dataset.id);if(type==="tutores"&&db.pets.some(p=>p.tutorId===id)){toast("Este tutor possui pets vinculados. Remova ou transfira os pets primeiro.");return}if(type==="pets"&&db.consultas.some(c=>c.petId===id&&c.status!=="Cancelada")){toast("Este pet possui consultas ativas. Cancele-as primeiro.");return}if(confirm(type==="consultas"?"Deseja cancelar esta consulta?":"Deseja realmente excluir este registro?")){api("delete",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({type,id})}).then(()=>loadData()).then(()=>{renderAll();toast(type==="consultas"?"Consulta cancelada.":"Registro excluído.")}).catch(err=>toast(err.message))}}const goto=e.target.closest("[data-goto]");if(goto)showPage(goto.dataset.goto)});
$$(".nav-link[data-page]").forEach(b=>b.addEventListener("click",()=>showPage(b.dataset.page)));
$$("[data-search]").forEach(i=>i.addEventListener("input",()=>renderAll()));
$("#loginForm").addEventListener("submit",async e=>{e.preventDefault();try{const r=await api("login",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({email:$("#loginEmail").value,senha:$("#loginPassword").value})});await loadData();$("#loginScreen").classList.add("hidden");$("#app").classList.remove("hidden");toast("Bem-vindo, "+r.nome+"!")}catch(err){toast(err.message)}});
$("#logoutBtn").addEventListener("click",async()=>{try{await api("logout",{method:"POST"});}catch(e){}$("#app").classList.add("hidden");$("#loginScreen").classList.remove("hidden");$("#loginPassword").value="";});
$("#mobileMenu").addEventListener("click",()=>$("#sidebar").classList.toggle("open"));
$("#todayDate").textContent=new Date().toLocaleDateString("pt-BR",{day:"2-digit",month:"long",year:"numeric"});
api("session").then(async s=>{if(s.logged){await loadData();$("#loginScreen").classList.add("hidden");$("#app").classList.remove("hidden");renderAll();}else{renderAll();}}).catch(()=>renderAll());

// Extensões clínicas: usam os mesmos modais, persistência e escaping do CRUD existente.
Object.assign(configs,{
 pagamentos:{title:'pagamento',fields:[['consultaId','Consulta não cancelada','select',1,'consultas'],['data_pagamento','Data do lançamento','date',1],['valor','Valor (R$)','number',1],['forma','Forma de pagamento','select',1,['Dinheiro','Pix','Cartão de débito','Cartão de crédito','Transferência','Outro']],['situacao','Situação','select',1,['Pago','Pendente']],['observacoes','Observações','textarea',0,'full']]},
 despesas:{title:'despesa',fields:[['data_despesa','Data','date',1],['descricao','Descrição','text',1],['categoria','Categoria','text',1],['valor','Valor (R$)','number',1],['observacoes','Observações','textarea',0,'full']]},
 prontuarios:{title:'prontuário',fields:[['petId','Pet','select',1,'pets'],['veterinarioId','Veterinário','select',1,'veterinarios'],['consultaId','Consulta (opcional)','select',0,'consultas'],['data','Data do atendimento','date',1],['diagnostico','Diagnóstico','textarea',1,'full'],['medicamentos','Medicamentos prescritos','textarea',0,'full'],['observacoes','Observações veterinárias','textarea',0,'full']]},
 medicamentos:{title:'medicamento',fields:[['nome','Nome do medicamento','text',1],['principio_ativo','Princípio ativo','text',0],['unidade','Unidade (ex.: comprimido, ml)','text',1],['quantidade','Quantidade inicial disponível','number',1],['quantidade_minima','Alerta abaixo de','number',1],['observacoes','Observações','textarea',0,'full']]},
 movimentacoes:{title:'movimentação de estoque',fields:[['medicamentoId','Medicamento','select',1,'medicamentos'],['tipo','Tipo','select',1,['Entrada','Saída']],['quantidade','Quantidade','number',1],['data','Data','date',1],['motivo','Motivo','text',0,'full']]}
});
const _renderAll=renderAll;
renderAll=function(){_renderAll();renderFinance();renderProntuarios();renderEstoque();renderAvailability()};
function money(n){return Number(n||0).toLocaleString('pt-BR',{style:'currency',currency:'BRL'})}
function monthSelected(){return $('#financeMonth')?.value||new Date().toISOString().slice(0,7)}
function paidFor(c){return (db.pagamentos||[]).filter(p=>p.consultaId==c.id&&p.situacao==='Pago').reduce((s,p)=>s+Number(p.valor),0)}
function balanceStatus(c){const paid=paidFor(c),total=Number(c.valor||0);return total<=0?'Sem valor definido':total<=paid?'Paga':paid>0?'Parcial':'Pendente'}
function renderFinance(){if(!$('#table-finance-consultas'))return;const m=monthSelected();const consult=db.consultas.filter(c=>(c.data||'').startsWith(m)&&c.status!=='Cancelada');const pays=db.pagamentos.filter(p=>(p.data_pagamento||'').startsWith(m));const exps=db.despesas.filter(p=>(p.data||p.data_despesa||'').startsWith(m));const received=pays.filter(x=>x.situacao==='Pago').reduce((s,x)=>s+Number(x.valor),0),expenses=exps.reduce((s,x)=>s+Number(x.valor),0),pending=consult.reduce((s,c)=>s+Math.max(0,Number(c.valor||0)-paidFor(c)),0);[['financeReceived',received],['financePending',pending],['financeExpenses',expenses],['financeNet',received-expenses]].forEach(([id,v])=>{if($('#'+id))$('#'+id).textContent=money(v)});
 $('#table-finance-consultas').innerHTML=consult.map(c=>`<tr><td>${esc(petName(c.petId))} · ${esc(tutorName(c.tutorId))}</td><td>${dateBR(c.data)}</td><td>${money(c.valor)}</td><td>${money(paidFor(c))}</td><td>${money(Math.max(0,c.valor-paidFor(c)))}</td><td><span class="status ${balanceStatus(c)==='Paga'?'done':balanceStatus(c)==='Parcial'?'waiting':'active'}">${balanceStatus(c)}</span></td><td>${actions('consultas',c.id)}</td></tr>`).join('')||emptyRow(7);
 $('#table-pagamentos').innerHTML=pays.map(p=>{const c=db.consultas.find(x=>x.id==p.consultaId);const status=p.situacao||'Pago';return `<tr><td>${dateBR(p.data_pagamento)}</td><td>${esc(c?petName(c.petId)+' · '+c.descricao:'Consulta')}</td><td>${esc(p.forma)}</td><td><span class="status ${status==='Pago'?'done':'waiting'}">${esc(status)}</span></td><td>${money(p.valor)}</td><td>${actions('pagamentos',p.id)}</td></tr>`}).join('')||emptyRow(6);
 $('#table-despesas').innerHTML=exps.map(x=>`<tr><td>${dateBR(x.data||x.data_despesa)}</td><td>${esc(x.descricao)}</td><td>${esc(x.categoria)}</td><td>${money(x.valor)}</td><td>${actions('despesas',x.id)}</td></tr>`).join('')||emptyRow(5)}
function renderProntuarios(){if(!$('#table-prontuarios'))return;let list=db.prontuarios||[];const q=($('[data-search="prontuarios"]')?.value||'').toLowerCase();list=list.filter(x=>[petName(x.petId),tutorName(db.pets.find(p=>p.id==x.petId)?.tutorId),vetName(x.veterinarioId),x.diagnostico,x.medicamentos,x.observacoes].join(' ').toLowerCase().includes(q));if($('#count-prontuarios'))$('#count-prontuarios').textContent=`${list.length} registro(s)`;$('#table-prontuarios').innerHTML=list.map(x=>`<tr><td>${esc(petName(x.petId))} · ${esc(tutorName(db.pets.find(p=>p.id==x.petId)?.tutorId))}</td><td>${dateBR(x.data)}</td><td>${esc(vetName(x.veterinarioId))}</td><td>${esc(x.diagnostico)}</td><td>${esc(x.medicamentos||'—')}</td><td>${esc(x.observacoes||'—')}</td><td>${actions('prontuarios',x.id)}</td></tr>`).join('')||emptyRow(7)}
function renderEstoque(){if(!$('#table-medicamentos'))return;const meds=db.medicamentos||[],moves=db.movimentacoes||[],low=meds.filter(x=>Number(x.quantidade)<=Number(x.quantidade_minima));[['stockProducts',meds.length],['stockLow',low.length],['stockUnits',meds.reduce((s,x)=>s+Number(x.quantidade),0)],['stockMoves',moves.length]].forEach(([id,v])=>{if($('#'+id))$('#'+id).textContent=v});const visible=meds.filter(x=>(x.nome+' '+(x.principio_ativo||'')).toLowerCase().includes(($('[data-search="medicamentos"]')?.value||'').toLowerCase()));if($('#count-medicamentos'))$('#count-medicamentos').textContent=`${visible.length} registro(s)`;$('#low-stock-list').innerHTML=low.length?low.map(x=>`<div class="stock-alert"><div><strong>${esc(x.nome)}</strong><small>mínimo configurado: ${esc(x.quantidade_minima)} ${esc(x.unidade)}</small></div><span class="stock-count">${esc(x.quantidade)} ${esc(x.unidade)}</span></div>`).join(''):'<div class="no-stock-alerts">Nenhum item abaixo do mínimo.</div>';$('#table-medicamentos').innerHTML=visible.map(x=>`<tr><td>${esc(x.nome)}</td><td>${esc(x.principio_ativo||'—')}</td><td>${esc(x.quantidade)} ${esc(x.unidade)}</td><td>${esc(x.quantidade_minima)}</td><td><span class="status ${Number(x.quantidade)<=Number(x.quantidade_minima)?'cancelled':'active'}">${Number(x.quantidade)<=Number(x.quantidade_minima)?'Estoque baixo':'Disponível'}</span></td><td>${actions('medicamentos',x.id)}</td></tr>`).join('')||emptyRow(6);$('#table-movimentacoes').innerHTML=moves.map(x=>`<tr><td>${dateBR(x.data)}</td><td>${esc(x.medicamento)}</td><td>${esc(x.tipo)}</td><td>${esc(x.quantidade)}</td><td>${esc(x.motivo||'—')}</td></tr>`).join('')||emptyRow(5)}
// Opções ligadas à disponibilidade de cada módulo.
const _fieldHTML=fieldHTML;
fieldHTML=function(key,label,kind,required,opts,layout,value){if(key==='situacao_pagamento'){const html=_fieldHTML(key,label,kind,required,opts,layout,value);return html.replace('</label>','<small style="display:block;color:#a9a3b5;font-size:11px;line-height:1.4;margin-top:5px">Pago lança o saldo restante como “Outro”, com a data de hoje. Ao mudar de Pago para Pendente, os lançamentos deixam de contar como recebidos.</small></label>')}if(kind==='number') {let html=_fieldHTML(key,label,kind,required,opts,layout,value);return html.replace('min="0" step="0.1"','min="0" step="0.01"')} if(kind==='select'&&opts==='consultas'){const choices=db.consultas.filter(c=>c.status!=='Cancelada').map(c=>[c.id,`${petName(c.petId)} · ${dateBR(c.data)} · ${money(c.valor)} (saldo ${money(Math.max(0,c.valor-paidFor(c)))})`]);return `<label class="${layout==='full'?'field full':'field'}">${label}${required?' *':''}<select name="${key}" ${required?'required':''}><option value="">${required?'Selecione...':'Nenhuma consulta'}</option>${choices.map(([v,t])=>`<option value="${v}" ${String(v)===String(value)?'selected':''}>${esc(t)}</option>`).join('')}</select></label>`} return _fieldHTML(key,label,kind,required,opts,layout,value)};
// Mantém vinculação ao preço: preço é incluído no formulário de consultas.
configs.consultas.fields.splice(6,0,['valor','Valor da consulta (R$)','number',1]);
configs.consultas.fields.splice(7,0,['situacao_pagamento','Situação do pagamento','select',1,['Pendente','Pago']]);
$$("[data-vet-view]").forEach(button=>button.addEventListener("click",()=>setVetView(button.dataset.vetView)));$$("#availabilityFilters input, #availabilityFilters select").forEach(control=>control.addEventListener("change",renderAvailability));
$('#financeMonth')?.addEventListener('change',renderFinance);
$('#exportFinance')?.addEventListener('click',()=>{const m=monthSelected(),rows=[['Tipo','Data','Descrição','Forma','Situação','Valor (BRL)']];db.pagamentos.filter(x=>(x.data_pagamento||'').startsWith(m)).forEach(x=>rows.push(['Pagamento',x.data_pagamento,`Consulta ${x.consultaId}`,x.forma,x.situacao||'Pago',x.valor]));db.despesas.filter(x=>(x.data||'').startsWith(m)).forEach(x=>rows.push(['Despesa',x.data,x.descricao,'','',-x.valor]));const csv='\ufeff'+rows.map(r=>r.map(v=>'"'+String(v??'').replaceAll('"','""')+'"').join(';')).join('\r\n');const a=document.createElement('a');a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv;charset=utf-8'}));a.download=`financeiro-${m}.csv`;a.click();URL.revokeObjectURL(a.href)});


// Exibe a data local atual no cabeçalho ao abrir o sistema.
(function updateTopbarDate(){
  const dateElement = document.getElementById("topbar-current-date");
  if (!dateElement) return;
  const now = new Date();
  const formattedDate = new Intl.DateTimeFormat("pt-BR", {
    weekday: "long", day: "2-digit", month: "long", year: "numeric"
  }).format(now);
  dateElement.textContent = formattedDate.charAt(0).toLocaleUpperCase("pt-BR") + formattedDate.slice(1) + ", painel administrativo";
})();
