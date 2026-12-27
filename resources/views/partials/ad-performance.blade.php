<style>
#campaignList{padding-bottom:calc(95px + env(safe-area-inset-bottom))}
.ap-box {--accent:#007568;--ap-tint:#008f8312;border-radius:16px;border:1px solid #829ca638;background:var(--ap-tint);padding:13px;margin:14px 0;min-width:0;white-space:normal;text-align:right;font-size:13px;line-height:1.75}
.campaign-card .ap-box{--accent:var(--tg-theme-link-color,#43bff0);--ap-tint:#3daaf512}
.ap-head,.ap-numbers,.ap-tools,.ap-legend{display:flex;align-items:center;justify-content:space-between;gap:6px;flex-wrap:wrap}
.ap-box .ap-head{font-size:14px;font-weight:700}
.ap-box small{color:inherit;font-size:11px;opacity:.78}
.ap-box .ap-source{background:var(--ap-tint);border-radius:8px;padding:3px 8px;color:var(--accent);opacity:1}
.ap-box .ap-numbers{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));margin:15px 0 10px;text-align:center;align-items:end}
.ap-box .ap-numbers b{display:block;font-size:clamp(14px,4vw,20px);overflow-wrap:anywhere;line-height:1.7}
.ap-box .ap-rates{display:grid;grid-template-columns:1fr 1fr;gap:6px;margin:9px 0}
.ap-box .ap-rates div{background:#879ba31a;border-radius:11px;padding:8px;text-align:center}
.ap-box .ap-rates b{display:block;color:var(--accent);font-size:16px}
.ap-box details{border:none;border-top:1px solid #81979542;margin:10px 0 0;padding:9px 0 0;background:none;border-radius:0}
.ap-box summary{cursor:pointer;color:var(--accent);font-weight:600;font-size:13px}
.ap-box .ap-tools{margin:8px 0}
.ap-box .ap-tools select,.ap-box .ap-tools button,.ap-box .ap-bar{cursor:pointer;font:inherit;font-size:12px;color:inherit;min-height:0;min-width:0;box-shadow:none;background:transparent;border:0;margin:0;padding:4px;width:auto;height:auto}
.ap-box .ap-tools button:disabled{opacity:.35}
.ap-box .ap-tools select{background:#879ba31c;border-radius:9px;padding:7px;max-width:45%}
.ap-box .ap-tools option{color:#152e38;background:white}
.ap-bars{display:flex;direction:ltr;align-items:flex-end;justify-content:center;gap:2px;min-height:108px}
.ap-box .ap-bar{display:grid;justify-items:center;gap:4px;padding:0;flex:1;max-width:65px;font-size:10px;opacity:.65}
.ap-box .ap-bar[aria-pressed=true]{opacity:1;font-weight:800}
.ap-box .ap-bar i{display:block;width:60%;max-width:30px;background:var(--accent);border-radius:5px 5px 1px 1px}
.ap-box .ap-bar[aria-pressed=false] i{opacity:.48}
.ap-box .ap-read{padding:9px 0;text-align:center;font-weight:600;font-size:12px}
.ap-box .ap-foot{font-size:11px;opacity:.78;display:block}
</style>
<script>
window.performanceBox=function(r){
 if(!r)return '';
 const fmt=(v,p=false)=>v==null?'—':Number(v).toLocaleString('fa-IR',{maximumFractionDigits:2})+(p?'٪':'');
 const labels={'استارت ربات':'استارت ربات','عضویت کانال':'عضویت کانال'};
 const label=Object.prototype.hasOwnProperty.call(labels,r.label)?r.label:'اقدام';
 const names={views:'بازدید',clicks:'کلیک',actions:label,ctr:'نرخ کلیک',cvr:'نرخ تبدیل'};
 const when=r.updated?new Date(r.updated.includes('T')?r.updated:r.updated.replace(' ','T')+'Z').toLocaleString('fa-IR',{timeZone:'Asia/Tehran',dateStyle:'short',timeStyle:'short'}):'';
 if(r.source==='waiting')return '<div class="ap-box">در انتظار اولین گزارش عملکرد</div>';
 const chart=r.days?.length?`<details><summary>نمودار روزانه</summary><div class="ap-tools"><button type="button" data-step="1">قبلی</button><select aria-label="شاخص نمودار">${Object.entries(names).map(([k,v])=>`<option value="${k}">${v}</option>`).join('')}</select><button type="button" data-step="-1">بعدی</button></div><div class="ap-bars"></div><div class="ap-read" aria-live="polite"></div><small>روزها بر اساس UTC هستند.</small></details>`:'';
 return `<section class="ap-box"><div class="ap-head">عملکرد تبلیغ<small class="ap-source">${r.source==='manual'?'دستی':'خودکار'}</small></div>
 <div class="ap-numbers">${['views','clicks','actions'].map(k=>`<div><small>${names[k]}</small><b>${fmt(r[k])}</b></div>`).join('')}</div>
 <div class="ap-rates">${['ctr','cvr'].map(k=>`<div><small>${names[k]} · ${k.toUpperCase()}</small><b>${fmt(r[k],true)}</b></div>`).join('')}</div>
 <span class="ap-foot">به‌روزرسانی به وقت تهران · ${when||'—'}</span>${chart}</section>`
};
window.bindPerformanceBox=function(root,r){
 const box=root.querySelector('.ap-box details');if(!box||!r?.days?.length)return;
 const select=box.querySelector('select'),bars=box.querySelector('.ap-bars'),out=box.querySelector('.ap-read');
 let page=0,chosen=0;
 function render(){
 const end=r.days.length-page*7,items=r.days.slice(Math.max(0,end-7),end),k=select.value;
 const peak=Math.max(0.01,...items.map(x=>x[k]||0));
 box.querySelector('[data-step="1"]').disabled=end<=7;
 box.querySelector('[data-step="-1"]').disabled=page===0;
 bars.replaceChildren();
 items.forEach((v,i)=>{
 const b=document.createElement('button'),bar=document.createElement('i');
 b.type='button';b.className='ap-bar';bar.style.height=(v[k]?Math.max(3,83*v[k]/peak):1)+'px';
 const d=new Date(v.day+'T00:00:00Z');
 b.append(bar,d.toLocaleDateString('fa-IR',{month:'numeric',day:'numeric',timeZone:'UTC'}));
 b.onclick=()=>{chosen=i;for(const child of bars.children)child.setAttribute('aria-pressed',String(child===b));
 out.textContent=d.toLocaleDateString('fa-IR',{timeZone:'UTC'})+' · '+select.selectedOptions[0].text+' '+(v[k]==null?'—':Number(v[k]).toLocaleString('fa-IR')+(['ctr','cvr'].includes(k)?'٪':''))};
 bars.append(b)
 });
 bars.children[Math.min(chosen,items.length-1)].onclick()
 }
 box.querySelectorAll('[data-step]').forEach(b=>b.onclick=()=>{page+=Number(b.dataset.step);chosen=6;render()});
 select.onchange=render;chosen=6;render()
};
</script>
