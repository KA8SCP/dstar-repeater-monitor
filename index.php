<?php
declare(strict_types=1);

require_once __DIR__.'/presentation.php';

$initial = monitor_payload($REFLECTORS);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Digital Repeater Monitor</title>
<style>
:root{color-scheme:dark;--bg:#08111f;--panel:#101c2e;--panel2:#16243a;--line:#2b3a52;--text:#e8eef7;--muted:#94a3b8;--green:#22c55e;--red:#ef4444;--blue:#60a5fa;--amber:#f59e0b}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font:14px/1.4 system-ui,-apple-system,Segoe UI,Arial,sans-serif}
header{padding:22px 18px;background:#0d1728;border-bottom:1px solid var(--line);position:sticky;top:0;z-index:5}
.wrap{max-width:1600px;margin:auto;padding:0 18px}.title{font-size:28px;font-weight:800}.sub{color:var(--muted);margin-top:3px}
.stats{display:grid;grid-template-columns:repeat(4,minmax(130px,1fr));gap:12px;margin:18px auto}.stat,.card,.panel{background:var(--panel);border:1px solid var(--line);border-radius:12px}.stat{padding:14px}.num{font-size:26px;font-weight:800}.lbl{color:var(--muted);font-size:12px}
.toolbar{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin:12px 0}.toolbar input,.toolbar select{background:var(--panel2);color:var(--text);border:1px solid var(--line);border-radius:8px;padding:9px 11px}.toolbar .updated{margin-left:auto;color:var(--muted)}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(470px,1fr));gap:16px;padding-bottom:24px}.card{overflow:hidden}.chead{padding:15px 16px;background:var(--panel2);display:flex;justify-content:space-between;align-items:center}.rname{font-size:21px;font-weight:800}.rtype{color:var(--muted);font-size:12px}.status{font-weight:800}.on{color:var(--green)}.off{color:var(--red)}.dot{display:inline-block;width:9px;height:9px;border-radius:50%;margin-right:6px}.dgreen{background:var(--green);box-shadow:0 0 8px var(--green)}.dred{background:var(--red)}.unknown{color:var(--amber)}.damber{background:var(--amber)}
.metrics{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;padding:12px}.metric{background:var(--panel2);padding:9px;border-radius:8px}.metric b{display:block;font-size:16px}.metric span{font-size:11px;color:var(--muted)}
section{padding:0 12px 12px}h3{font-size:13px;margin:5px 0 8px;color:#cbd5e1;border-bottom:1px solid var(--line);padding-bottom:6px}.modules{display:flex;gap:7px;flex-wrap:wrap}.mod{background:#263650;border:1px solid #3a4b67;border-radius:7px;padding:6px 9px}.mod.active{border-color:#168a4b;background:#0b3b27}.muted{color:var(--muted)}.servicegrid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}.serviceitem{background:var(--panel2);border-radius:8px;padding:9px 10px}.serviceitem .label{display:block;color:var(--muted);font-size:10px;text-transform:uppercase;letter-spacing:.06em;margin-bottom:2px}.serviceitem .value{font-weight:700;overflow-wrap:anywhere}@media(max-width:700px){.servicegrid{grid-template-columns:1fr}}
.table{overflow:auto;max-height:260px;border:1px solid var(--line);border-radius:8px}table{width:100%;border-collapse:collapse;font-size:12px}th,td{text-align:left;padding:7px 8px;border-bottom:1px solid var(--line);white-space:nowrap}th{position:sticky;top:0;background:#17253a;color:#aebbd0}.call{font-weight:800;color:var(--blue)}a.button{display:inline-block;margin:0 12px 15px;padding:8px 11px;background:#263650;color:#fff;text-decoration:none;border-radius:7px}
.alertbar{display:none;margin:0 0 12px;padding:10px 12px;border:1px solid var(--amber);border-radius:8px;background:#3b2b08;color:#fde68a}.activity{animation:pulse 1.2s ease-out}@keyframes pulse{0%{box-shadow:0 0 0 0 rgba(34,197,94,.65)}100%{box-shadow:0 0 0 12px rgba(34,197,94,0)}}.historygrid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:8px}.historyitem{background:var(--panel2);padding:9px;border-radius:8px}.network{margin:0 0 24px}.network h2{font-size:17px;margin:0 0 10px}.footer{color:var(--muted);padding:10px 0 30px;text-align:center}
@media(max-width:700px){.stats{grid-template-columns:repeat(2,minmax(0,1fr))}.grid{grid-template-columns:1fr}.metrics{grid-template-columns:repeat(2,1fr)}.updated{width:100%;margin-left:0!important}}
</style>
</head>
<body>
<header><div class="wrap"><div class="title">📡 Digital Repeater Monitor</div><div class="sub"><?= htmlspecialchars(implode(' · ', array_column($REFLECTORS, 'name')), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div></div></header>
<main class="wrap">
<div id="alertbar" class="alertbar"></div>
<div class="stats" id="stats"></div>
<div class="toolbar">
<input id="filter" placeholder="Filter callsign, repeater or host…">
<select id="type"><option value="">All types</option><option value="DPLUS_GATEWAY">DPLUS Gateway</option><option value="BRANDMEISTER">DMR / BrandMeister</option><option value="PISTAR">Multimode / Pi-Star</option></select>
<div class="updated" id="updated">Loading…</div>
</div>
<div class="network panel" style="padding:14px">
<h2>Network-wide Last Heard</h2>
<div class="table"><table><thead><tr><th>Repeater</th><th>Callsign</th><th>User Message</th><th>Module / Mode</th><th>Target</th><th>Time (Eastern)</th></tr></thead><tbody id="lastheard"></tbody></table></div>
</div>
<div class="network panel" style="padding:14px"><h2>24-hour Availability History</h2><div id="history" class="historygrid"><span class="muted">Loading history…</span></div></div>
<div class="grid" id="cards"></div>
<div class="network panel" style="padding:14px"><h2>Page Viewers</h2>
<p class="muted">Open pages active within the last two minutes. IPv4 and IPv6 connections are listed below.</p>
<div id="viewers">Loading viewer information…</div></div>
<div class="footer">Auto-refresh every <?=REFRESH_SECONDS?> seconds · Public repeater dashboards and BrandMeister API. Pi-Star availability measures dashboard reachability.</div>
</main>
<script>
const initial = <?=json_encode($initial,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_SLASHES)?>;
const REFRESH_MS = <?=REFRESH_SECONDS*1000?>;
let data = initial;
let previous = null;
let lastSuccess = Date.now();
let snapshotReceivedAt = Date.now();
let refreshInProgress = false;
let recentActivity = new Set();
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
function easternTime(value){
 if(!value)return 'Time unavailable';
 const date=new Date(value);if(Number.isNaN(date.getTime()))return 'Time unavailable';
 const parts=new Intl.DateTimeFormat('en-US',{timeZone:'America/New_York',year:'numeric',month:'2-digit',day:'2-digit',hour:'2-digit',minute:'2-digit',second:'2-digit',hourCycle:'h23',timeZoneName:'short'}).formatToParts(date);
 const p=Object.fromEntries(parts.map(x=>[x.type,x.value]));
 return `${p.year}-${p.month}-${p.day} ${p.hour}:${p.minute}:${p.second} ${p.timeZoneName}`;
}
function heardKey(x){return [x.reflector,x.callsign,x.module,x.mode,x.target,x.time||x.last_heard].join('|');}
function freshObservation(payload){
 if(!payload || payload.data_available!==true ||
    payload.data_stale!==false ||
    !payload.updated ||
    !Number.isFinite(payload.snapshot_age_seconds)){
  return false;
 }
 return payload.snapshot_age_seconds <
  (payload.stale_after_seconds??180);
}
function detectChanges(oldData,newData){
 recentActivity=new Set();

 if(!freshObservation(oldData) ||
    !freshObservation(newData)){
  return;
 }

 if(oldData.updated===newData.updated){
  return;
 }

 if(Date.parse(newData.updated)<=Date.parse(oldData.updated)){
  return;
 }

 const oldMap=Object.fromEntries(
  oldData.reflectors.map(r=>[r.name,r])
 );

 for(const r of newData.reflectors){
  const o=oldMap[r.name];
  if(!o) continue;

  const before=currentStatus(o);
  const after=currentStatus(r);

  if(before==='unknown' || after==='unknown'){
   continue;
  }

  if(before!==after){
   notify(r.name+' '+(
    after==='online'?'recovered':'is offline'
   ));
  }
 }

 const oldHeard=new Set(
  (oldData.last_heard||[]).map(heardKey)
 );

 for(const h of (newData.last_heard||[])){
  if(!oldHeard.has(heardKey(h))){
   recentActivity.add(h.reflector);
  }
 }
}
function notify(msg){
 try{
  if(typeof Notification!=='undefined' &&
     Notification.permission==='granted'){
   new Notification('D-STAR Monitor',{body:msg});
  }
 }catch(e){
  console.warn('Notification unavailable:',e);
 }
}

function snapshotAge(){
 if(!Number.isFinite(data.snapshot_age_seconds)) return null;
 return data.snapshot_age_seconds +
  Math.max(0,Math.floor((Date.now()-snapshotReceivedAt)/1000));
}
function staleCheck(){
 const age=snapshotAge();
 const limit=data.stale_after_seconds??180;
 const missing=data.data_available===false;
 const stale=missing || data.data_stale===true ||
  (age!==null && age>=limit);
 const b=document.querySelector('#alertbar');

 if(stale){
  const changed=data.reflectors.some(
   r=>currentStatus(r)!=='unknown'
  );
  data.data_stale=true;
  for(const r of data.reflectors){
   r.current_status='unknown';
   r.data_stale=true;
   r.cache_age_seconds=age;
  }
  data.summary.online=0;
  data.summary.offline=0;
  data.summary.unknown=data.reflectors.length;
  recentActivity.clear();

  if(changed) render();

  b.style.display='block';
  b.textContent=missing
   ? 'AWAITING BACKGROUND COLLECTION'
   : 'DATA STALE - current availability unknown' +
     (age===null?'':' - observation age '+age+' seconds');
 }else{
  b.style.display='none';
 }
}

async function loadHistory(){
 const el=document.querySelector('#history');const controller=new AbortController();const timer=setTimeout(()=>controller.abort(),5000);
 try{const r=await fetch('history_api.php?hours=24&ts='+Date.now(),{cache:'no-store',signal:controller.signal});if(!r.ok)throw new Error('HTTP '+r.status);const h=await r.json();if(!h.enabled){el.innerHTML='<span class="muted">History temporarily unavailable. Live repeater monitoring is still operating.</span>';return;}el.innerHTML=(h.reflectors||[]).map(x=>`<div class="historyitem"><b>${esc(x.reflector)}</b><div>${esc(x.availability_pct)}% available</div><span class="muted">${esc(x.samples)} samples · avg ${esc(x.avg_response_ms??'—')} ms</span></div>`).join('')||'<span class="muted">History will appear after samples are collected.</span>';}
 catch(e){el.innerHTML='<span class="muted">History temporarily unavailable. Live repeater monitoring is still operating.</span>';}finally{clearTimeout(timer);}
}
function render(){
 const f=document.querySelector('#filter').value.toLowerCase(), type=document.querySelector('#type').value;
 const rs=data.reflectors.filter(r=>(!type||r.type===type)&&(!f||[r.name,r.host,r.type,...(r.users||[]).map(x=>x.callsign||'')].join(' ').toLowerCase().includes(f)));
 const online=data.summary.online;
 document.querySelector('#stats').innerHTML=[
  [''+data.summary.total,'Repeaters'],[''+online,'Online'],[''+data.summary.offline,'Offline'],[''+(data.summary.unknown??0),'Unknown']
 ].map(x=>`<div class="stat"><div class="num">${esc(x[0])}</div><div class="lbl">${x[1]}</div></div>`).join('');
 document.querySelector('#updated').textContent=data.updated
  ? 'Collected '+easternTime(data.updated)
  : 'Awaiting first collection';
 document.querySelector('#cards').innerHTML=rs.map(card).join('');
 document.querySelector('#lastheard').innerHTML=(data.last_heard||[]).slice(0,100).map(x=>{
  const repeater=x.reflector||'—';
  const callsign=x.callsign||'—';
  const message=x.message||x.user||'—';
  const module=x.mode||x.last_tx_status||x.module||'—';
  const heard=x.display_time||'Time unavailable';

  return `<tr><td>${esc(repeater)}</td><td class="call">${esc(callsign)}</td><td>${esc(message)}</td><td>${esc(module)}</td><td>${esc(x.target||'—')}</td><td>${esc(heard)}</td></tr>`;
 }).join('')||'<tr><td colspan="6" class="muted">No Last Heard data published.</td></tr>';
}
function currentStatus(r){
 const state=r.current_status;
 if(['online','offline','unknown'].includes(state)) return state;
 if(r.data_stale || r.data_available===false) return 'unknown';
 return r.online?'online':'offline';
}
function statusClass(r){
 return {online:'on',offline:'off',unknown:'unknown'}[currentStatus(r)];
}
function statusDot(r){
 return {online:'dgreen',offline:'dred',unknown:'damber'}[currentStatus(r)];
}
function statusLabel(r){
 return currentStatus(r).toUpperCase();
}
function observationNote(r){
 if(currentStatus(r)!=='unknown') return '';
 const message=r.data_available===false
  ? 'Awaiting background collection.'
  : 'Current availability unknown; showing last observed data.';
 return `<section><p class="muted">${message}</p></section>`;
}
function serviceFields(r){
 const item=(label,value)=>`<div class="serviceitem"><span class="label">${esc(label)}</span><span class="value">${esc(value||'Not published')}</span></div>`;
 const state=item('Service',statusLabel(r));
 const uptime=item('Uptime',r.uptime);
 if(r.type==='DPLUS_GATEWAY'){
  let out=state+item('DPLUS Version',r.dplus_version)+item('Response',r.response_ms!==null&&r.response_ms!==undefined?r.response_ms+' ms':null);
  const sync=r.dsync;
  const expired=sync && (sync.stale || Date.now()>=sync.expires_at*1000);
  out+=item('DSync',sync?.status ? (expired?'Stale · last reported '+sync.status:sync.status) : 'Unavailable');
  if(r.g2_link_version){
   out+=item('g2_link Version',r.g2_link_version);
   out+=item('g2 Dashboard',r.g2_dashboard_version);
  }
  return out;
 }
 if(r.type==='DPLUS') return state+uptime+item('DREFD Version',r.drefd_version);
 if(r.type==='XLXD') return state+uptime+item('XLX Version',r.xlx_version)+item('Dashboard Version',r.dashboard_version);
 if(r.type==='DCS') return state+uptime+item('DCS Version',r.dcs_version);
 return state+uptime+item('Software',r.version);
}
function card(r){
 if(r.type==='BRANDMEISTER'||r.type==='PISTAR') return digitalCard(r);
 const dplusMods=[...(r.dplus_modules||r.modules||[])].sort(
  (a,b)=>String(a.module||'').localeCompare(String(b.module||''))
 );

 const dplusModules=dplusMods.length
  ? dplusMods.map(m=>{
      const linked=m.linked_to||'unlinked';
      const active=String(linked).toLowerCase()!=='unlinked';
      return `<span class="mod ${active&&currentStatus(r)==='online'?'active':''}"><b>${esc(m.module)}</b> · ${esc(linked)}</span>`;
    }).join('')
  : '<span class="muted">No DPLUS module data published.</span>';

 const dplusHeard=(r.dplus_last_heard||[]).length
  ? (r.dplus_last_heard||[]).slice(0,25).map(h=>
      `<tr>
       <td class="call">${esc(h.callsign||'')}</td>
       <td>${esc(h.message||'')}</td>
       <td>${esc(h.module||'')}</td>
       <td>${esc(h.display_time||'Time unavailable')}</td>
       </tr>`
    ).join('')
  : '<tr><td colspan="4" class="muted">No current DPLUS Last Heard data published.</td></tr>';

 const linkedCount=dplusMods.filter(
  m=>String(m.linked_to||'').toLowerCase()!=='unlinked'
 ).length;

 const remoteUsers=(r.users||[]);

 const remoteUsersHtml=remoteUsers.length
  ? remoteUsers.slice(0,50).map(u=>
      `<tr>
       <td class="call">${esc(u.callsign||"")}</td>
       <td>${esc(u.message||"")}</td>
       <td>${esc(u.module||u.last_tx_status||"")}</td>
       <td>${esc(u.type||"")}</td>
       </tr>`
    ).join("")
  : `<tr><td colspan="4" class="muted">No Remote Users connected.</td></tr>`;

 let g2Section='';

 if(r.g2_link_version || r.g2_error || (r.g2_modules||[]).length){
  const g2Mods=[...(r.g2_modules||[])].sort(
   (a,b)=>String(a.module||'').localeCompare(String(b.module||''))
  );

  const g2ModuleHtml=g2Mods.length
   ? g2Mods.map(m=>{
       const linked=m.linked_to||'Not linked';
       const active=!/^not linked$/i.test(String(linked));
       return `<span class="mod ${active&&currentStatus(r)==='online'?'active':''}"><b>${esc(m.module)}</b> · ${esc(linked)}</span>`;
     }).join('')
   : '<span class="muted">No g2_link module data published.</span>';

  const g2Heard=(r.g2_last_heard||[]).length
   ? (r.g2_last_heard||[]).slice(0,25).map(h=>
       `<tr>
        <td class="call">${esc(h.callsign||'')}</td>
        <td>${esc(h.module||'')}</td>
        <td>${esc(h.display_time||'Time unavailable')}</td>
        </tr>`
     ).join('')
   : '<tr><td colspan="3" class="muted">No current g2_link Last Heard data published.</td></tr>';

  g2Section=`
   <section>
    <h3>g2_link</h3>
    ${r.g2_error?`<p class="muted">${esc(r.g2_error)}</p>`:''}
    <div class="servicegrid">
     <div class="serviceitem">
      <span class="label">g2_link Version</span>
      <span class="value">${esc(r.g2_link_version||'Not published')}</span>
     </div>
     <div class="serviceitem">
      <span class="label">Dashboard Version</span>
      <span class="value">${esc(r.g2_dashboard_version||'Not published')}</span>
     </div>
    </div>
   </section>

   <section>
    <h3>g2_link Modules / Links</h3>
    <div class="modules">${g2ModuleHtml}</div>
   </section>

   <section>
    <h3>g2_link Last Heard</h3>
    <div class="table">
     <table>
      <thead>
       <tr><th>Callsign</th><th>Module</th><th>Time (Eastern)</th></tr>
      </thead>
      <tbody>${g2Heard}</tbody>
     </table>
    </div>
   </section>`;
 }

 return `<article class="card ${recentActivity.has(r.name)?'activity':''}">
  <div class="chead">
   <div>
    <div class="rname">${esc(r.name)}</div>
    <div class="rtype">DPLUS Gateway · ${esc(r.host)}</div>
   </div>
   <div class="status ${statusClass(r)}">
    <span class="dot ${statusDot(r)}"></span>${statusLabel(r)}
   </div>
  </div>

  ${observationNote(r)}
   <div class="metrics">
   <div class="metric">
    <b>${dplusMods.length}</b>
    <span>DPLUS Modules</span>
   </div>
   <div class="metric">
    <b>${linkedCount}</b>
    <span>Active Links</span>
   </div>
   <div class="metric">
    <b>${remoteUsers.length}</b>
    <span>Remote Users</span>
   </div>
   <div class="metric">
    <b>${r.response_ms??'—'}${r.response_ms!==null&&r.response_ms!==undefined?' ms':''}</b>
    <span>Response</span>
   </div>
  </div>

  <section>
   <h3>Service</h3>
   <div class="servicegrid">${serviceFields(r)}</div>
   ${r.admin_note?'<p><strong>Admin note</strong> · '+esc(r.admin_note)+'</p>':''}
  </section>

  <section>
   <h3>DPLUS Modules / Links</h3>
   <div class="modules">${dplusModules}</div>
  </section>

  <section>
   <h3>DPLUS Remote Users</h3>
   <div class="table">
    <table>
     <thead>
      <tr><th>Callsign</th><th>User Message</th><th>Module</th><th>Type</th></tr>
     </thead>
     <tbody>${remoteUsersHtml}</tbody>
    </table>
   </div>
  </section>

  <section>
   <h3>DPLUS Last Heard</h3>
   <div class="table">
    <table>
     <thead>
      <tr><th>Callsign</th><th>User Message</th><th>Module</th><th>Time (Eastern)</th></tr>
     </thead>
     <tbody>${dplusHeard}</tbody>
    </table>
   </div>
  </section>

  ${g2Section}

  <a class="button" href="${esc(r.url)}" target="_blank" rel="noopener">Open Dashboard ↗</a>
 </article>`;
}

function digitalCard(r){
 const bm=r.type==='BRANDMEISTER';
 const item=(label,value)=>`<div class="serviceitem"><span class="label">${esc(label)}</span><span class="value">${esc(value??'Not published')}</span></div>`;
 const radio=Object.entries(r.radio||{}).map(([k,v])=>item(k,v)).join('');
 const fields=item('Software',r.version)+item('Response',r.response_ms==null?null:r.response_ms+' ms')+
  (bm?item('DMR ID',r.device_id)+item('Last seen (Eastern)',r.last_seen_display):item('Dashboard',r.dashboard_version));
 let details='';
 if(bm){
  const slots=(r.slots||[]).map(s=>`<span class="mod ${currentStatus(r)==='online'&&s.linked?'active':''}"><b>TS${esc(s.slot)}</b> · ${esc(s.linked?'linked':'not linked')}</span>`).join('');
  const groups=(r.talkgroups||[]).map(t=>`<tr><td>TS${esc(t.slot)}</td><td>${esc(t.talkgroup)}</td><td>${esc(t.kind)}</td></tr>`).join('');
  const heard=(r.last_heard||[]).map(h=>`<tr><td class="call">${esc(h.callsign)}</td><td>${esc(h.mode)}</td><td>${esc(h.target)}</td><td>${esc(h.display_time||'Time unavailable')}</td><td>${esc(h.duration??'—')}</td><td>${esc(h.message)}</td></tr>`).join('');
  details=`<section><h3>Reported slot state</h3><div class="modules">${slots||'<span class="muted">Not published</span>'}</div>${currentStatus(r)!=='online'?'<p class="muted">Last reported state; current online status is not confirmed.</p>':''}</section>
   <section><h3>Talkgroups</h3><div class="table"><table><thead><tr><th>Slot</th><th>Talkgroup</th><th>Subscription</th></tr></thead><tbody>${groups||`<tr><td colspan="3" class="muted">${esc(r.profile_error||'No talkgroups published.')}</td></tr>`}</tbody></table></div></section>
   <section><h3>Last Heard</h3><div class="table"><table><thead><tr><th>Callsign / ID</th><th>Mode</th><th>Target</th><th>Time (Eastern)</th><th>Duration (s)</th><th>Talker alias</th></tr></thead><tbody>${heard||`<tr><td colspan="6" class="muted">${esc(r.last_heard_error||'No Last Heard activity returned.')}</td></tr>`}</tbody></table></div><p class="muted">Activity refreshes at most once per minute.</p></section>
   <a class="button" href="https://brandmeister.network/#/lh?ContextID=${encodeURIComponent(r.device_id||312543)}" target="_blank" rel="noopener">Open BrandMeister Last Heard ↗</a>`;
 }else{
  const modes=(r.modes||[]).map(m=>`<span class="mod ${currentStatus(r)==='online'?'active':''}">${esc(m)}</span>`).join('');
  const nets=(r.networks||[]).map(n=>`<span class="mod ${n.enabled&&currentStatus(r)==='online'?'active':''}">${esc(n.mode)} · ${n.enabled?'enabled':'disabled'}</span>`).join('');
  const heard=(r.last_heard||[]).map(h=>`<tr><td class="call">${esc(h.callsign)}</td><td>${esc(h.mode)}</td><td>${esc(h.target)}</td><td>${esc(h.via)}</td><td>${esc(h.display_time||'Time unavailable')}</td></tr>`).join('');
  const localRows=(r.local_rf_activity||[]).map(h=>`<tr><td class="call">${esc(h.callsign)}</td><td>${esc(h.mode)}</td><td>${esc(h.target)}</td><td>${esc(h.display_time||'Time unavailable')}</td><td>${esc(h.duration)}</td><td>${esc(h.ber)}</td><td>${esc(h.rssi)}</td></tr>`).join('');
  const localSection=`<section><h3>Local RF Activity</h3><div class="table"><table><thead><tr><th>Callsign</th><th>Mode</th><th>Target</th><th>Time (Eastern)</th><th>Duration (s)</th><th>BER</th><th>RSSI</th></tr></thead><tbody>${localRows||'<tr><td colspan="7" class="muted">No Local RF Activity published.</td></tr>'}</tbody></table></div></section>`;
  details=`<section><h3>Enabled modes</h3><div class="modules">${modes||'<span class="muted">Not published</span>'}</div></section>
   <section><h3>Network status</h3><div class="modules">${nets||'<span class="muted">Not published</span>'}</div></section>
   <section><h3>Gateway Activity</h3><div class="table"><table><thead><tr><th>Callsign</th><th>Mode</th><th>Target</th><th>Source</th><th>Time (Eastern)</th></tr></thead><tbody>${heard||'<tr><td colspan="5" class="muted">No Gateway Activity published.</td></tr>'}</tbody></table></div></section>${localSection}`;
 }
 return `<article class="card ${recentActivity.has(r.name)?'activity':''}">
  <div class="chead"><div><div class="rname">${esc(r.name)}</div><div class="rtype">${bm?'DMR / BrandMeister':'Multimode / Pi-Star'} · ${esc(r.host)}</div></div><div class="status ${statusClass(r)}"><span class="dot ${statusDot(r)}"></span>${statusLabel(r)}</div></div>
  ${observationNote(r)}
   <section><p class="muted">${esc(r.error||r.status_note||'Status unavailable')}</p><div class="servicegrid">${fields}${radio}</div></section>
  ${details}<a class="button" href="${esc(r.url)}" target="_blank" rel="noopener">Open Dashboard ↗</a></article>`;
}

function reconcileSnapshot(next){
 if(next.data_available===false){
  if(data.data_available===true){
   throw new Error('Server snapshot unavailable');
  }
  return next;
 }

 if(next.data_available!==true ||
    !Number.isFinite(next.snapshot_age_seconds) ||
    next.snapshot_age_seconds<0 ||
    !Number.isFinite(Date.parse(next.updated))){
  throw new Error('Invalid snapshot metadata');
 }

 if(data.data_available===true && data.updated){
  const before=Date.parse(data.updated);
  const after=Date.parse(next.updated);

  if(after<before){
   throw new Error('Older snapshot rejected');
  }

  if(after===before){
   next.snapshot_age_seconds=Math.max(
    snapshotAge()??0,
    next.snapshot_age_seconds
   );

   if(data.data_stale===true ||
      next.snapshot_age_seconds>=
       (next.stale_after_seconds??180)){
    next.data_stale=true;
    next.summary.online=0;
    next.summary.offline=0;
    next.summary.unknown=next.reflectors.length;

    for(const r of next.reflectors){
     r.current_status='unknown';
     r.data_stale=true;
     r.cache_age_seconds=next.snapshot_age_seconds;
    }
   }
  }
 }

 return next;
}
async function refresh(){
 if(refreshInProgress) return;
 refreshInProgress=true;

 const controller=new AbortController();
 const timer=setTimeout(()=>controller.abort(),5000);

 try{
  const r=await fetch('api.php?ts='+Date.now(),{
   cache:'no-store',
   signal:controller.signal
  });

  if(!r.ok) throw new Error('HTTP '+r.status);

  const next=await r.json();

  if(controller.signal.aborted){
   throw new Error('Request timed out');
  }

  if(!next || next.ok!==true ||
     !Array.isArray(next.reflectors) ||
     !Array.isArray(next.last_heard) ||
     !next.summary ||
     next.summary.total!==next.reflectors.length){
   throw new Error('Invalid monitoring response');
  }

  staleCheck();
  reconcileSnapshot(next);
  detectChanges(data,next);
  previous=data;
  data=next;
  lastSuccess=Date.now();
  snapshotReceivedAt=Date.now();

  render();
  staleCheck();

 }catch(e){
  staleCheck();

  const reason=controller.signal.aborted
   ? 'Request timed out'
   : e.message;

  const collected=data.updated
   ? 'Collected '+easternTime(data.updated)
   : 'Awaiting first collection';

  document.querySelector('#updated').textContent=
   collected+' | Update failed: '+reason;

 }finally{
  clearTimeout(timer);
  refreshInProgress=false;
 }
}

// Per-page random session; no tracking cookie or persistent browser identifier.
async function startViewers(){
 const el=document.querySelector('#viewers');
 try{
  const session=Array.from(crypto.getRandomValues(new Uint8Array(16)),b=>b.toString(16).padStart(2,'0')).join('');
  async function poll(){
   const controller=new AbortController(), timer=setTimeout(()=>controller.abort(),5000);
   try{
    const response=await fetch('viewers_api.php',{method:'POST',cache:'no-store',signal:controller.signal,body:new URLSearchParams({session})});
    if(!response.ok)throw new Error('Viewer request failed');
    const v=await response.json();if(!v.ok)throw new Error('Viewer data unavailable');
    el.innerHTML=`<p><b>${esc(v.active_sessions)}</b> active page sessions · <b>${esc(v.unique_ips)}</b> unique IP address${v.unique_ips===1?'':'es'}</p>
     <div class="table"><table><thead><tr><th>IP address</th><th>Sessions</th><th>Last seen</th></tr></thead><tbody>${v.addresses.map(a=>`<tr><td>${esc(a.ip)}</td><td>${esc(a.sessions)}</td><td>${esc(easternTime(a.last_seen))}</td></tr>`).join('')||'<tr><td colspan="3" class="muted">No active viewers currently reported.</td></tr>'}</tbody></table></div>`;
   }catch(e){el.textContent='Viewer information temporarily unavailable.';}
   finally{clearTimeout(timer);setTimeout(poll,30000);}
  }
  await poll();
 }catch(e){el.textContent='Viewer information temporarily unavailable.';}
}
startViewers();

document.querySelector('#filter').addEventListener('input',render);
document.querySelector('#type').addEventListener('change',render);
try { render(); } catch(e) { console.error('Initial render error:', e); }
loadHistory();
staleCheck();
if('Notification' in window && Notification.permission==='default') { document.addEventListener('click',()=>Notification.requestPermission(),{once:true}); }
setInterval(refresh,REFRESH_MS); setInterval(staleCheck,5000); setInterval(loadHistory,60000);
</script>
</body>
</html>
