const checkoutEl=id=>document.getElementById(id);
let checkoutPlans=[],receiptState=null,checkoutBusy=false,checkoutFromList=false,checkoutBanner=false;
const toman=n=>formatMoney(n)+' تومان';
const checkoutViews=n=>formatMoney(Math.floor(n*(checkoutBanner?5000:10000)/minimumToman));
function paintPlans(plans){
    if(Array.isArray(plans))checkoutPlans=plans;
    for(const campaign of [true,false]){
        const root=checkoutEl(campaign?'budgetPlans':'walletPlans');
        const field=checkoutEl(campaign?'campaignBudgetInput':'amountInput');
        root.replaceChildren();
        checkoutPlans.forEach(plan=>{
            const button=document.createElement('button');
            button.type='button';
            button.className='plan-tile';
            button.style.setProperty('--tone',['#b9ccdf','#62e0f3','#ffba66','#c8abff'][(plan.id-1)%4]);
            button.dataset.amount=plan.amount;
            button.disabled=plan.amount<minimumToman;
            const title=document.createElement('span'),price=document.createElement('b'),note=document.createElement('small');
            title.textContent=plan.name;
            price.textContent=toman(plan.amount);
            note.textContent=button.disabled?'زیر حداقل مجاز':campaign?checkoutViews(plan.amount)+' بازدید تخمینی':'';
            button.append(title,price,note);
            button.onclick=()=>{
                if(checkoutBusy)return;
                field.value=plan.amount;
                field.dispatchEvent(new Event('input'));
            };
            root.append(button);
        });
    }
    updateCheckoutSummary();
}
function updateCheckoutSummary(){
    for(const [grid,input] of [['budgetPlans','campaignBudgetInput'],['walletPlans','amountInput']]){
        const n=Number(checkoutEl(input).value);
        checkoutEl(grid).querySelectorAll('button').forEach(button=>button.setAttribute('aria-pressed',String(Number(button.dataset.amount)===n && !button.disabled)));
    }
    const n=Number(campaignBudgetInput.value),ok=Number.isSafeInteger(n)&&n>=minimumToman;
    const short=ok?Math.max(n-availableWalletBalance,0):0;
    checkoutEl('budgetTotal').textContent=ok?toman(n):'—';
    checkoutEl('budgetEstimate').textContent=ok?checkoutViews(n):'—';
    checkoutEl('budgetDebit').textContent=ok?toman(Math.min(n,availableWalletBalance)):'—';
    checkoutEl('budgetDue').textContent=ok?toman(short):'—';
    campaignAvailableBalance.textContent=toman(availableWalletBalance);
    if(!checkoutBusy)confirmCampaignBudgetButton.textContent=short?'پرداخت '+toman(short)+' و ثبت تبلیغ':'ثبت کمپین از کیف پول';
}
function startBudget(amount,banner,fromList){
    checkoutFromList=fromList;
    checkoutBanner=banner;
    campaignBudgetBackButton.textContent=fromList?'→ بازگشت به تبلیغات من':'→ بازگشت به پیش‌نمایش';
    campaignBudgetInput.value=amount||'';
    checkoutEl('budgetKind').textContent=banner?'بنری':'متنی';
    campaignBudgetError.textContent='';
    paintPlans();
    refreshPrice();
}
for(const input of [campaignBudgetInput,checkoutEl('amountInput')]){
    input.addEventListener('input',()=>{
        input.value=input.value.replace(/[۰-۹٠-٩]/g,d=>String(d.charCodeAt(0)%16)).replace(/[,٬\s]/g,'');
        campaignBudgetError.textContent='';
        updateCheckoutSummary();
    });
}
function clearCheckoutPages(){
    checkoutEl('receiptPage').classList.add('hidden');
    campaignBudgetPage.classList.add('hidden');
}
function checkoutMessage(text){
    if(tg?.showAlert)tg.showAlert(text);
    else window.alert(text);
}
async function checkoutApi(action,values){
    const body=new FormData();
    body.append('init_data',initData||'');
    for(const [key,value] of Object.entries(values))body.append(key,value);
    const response=await fetch('/api/telegram/mini-app/checkout/'+action,{method:'POST',headers:{Accept:'application/json'},body});
    const result=await response.json().catch(()=>({}));
    if(!response.ok)throw new Error(response.status===413?'حجم تصویر بیش از حد مجاز است.':response.status>=500?'وضعیت درخواست را از تبلیغات من بررسی کنید.':result.message||'ارسال انجام نشد. تبلیغات من را بررسی کنید.');
    return result;
}
function displayReceipt(id,r){
    receiptState={campaign_id:id,tracking:r.tracking};
    checkoutEl('receiptError').textContent='';
    checkoutEl('receiptTitle').textContent=r.title+' • بودجه '+toman(r.budget);
    checkoutEl('receiptAmount').textContent=toman(r.amount);
    checkoutEl('receiptCard').textContent=r.card_number.replace(/(.{4})(?=.)/g,'$1 ');
    checkoutEl('receiptCopy').textContent='کپی شماره کارت';
    checkoutEl('receiptOwner').textContent='به نام '+r.card_holder;
    checkoutEl('receiptCode').textContent='کد پیگیری '+r.tracking;
    campaignListPage.classList.add('hidden');
    campaignBudgetPage.classList.add('hidden');
    checkoutEl('receiptPage').classList.remove('hidden');
    window.scrollTo(0,0);
}
checkoutEl('receiptCopy').onclick=async function(){
    try{await navigator.clipboard.writeText(checkoutEl('receiptCard').textContent.replace(/ /g,''));this.textContent='کپی شد ✓';}
    catch{this.textContent='برای کپی، شماره کارت را لمس و نگه دارید';}
};
function finishCheckout(){
    clearCheckoutPages();
    receiptState=null;editingCampaignId=null;campaignIdForPublishing=null;
    showCampaignList();
}
checkoutEl('receiptBack').onclick=finishCheckout;
checkoutEl('budgetSave').onclick=finishCheckout;
checkoutEl('receiptSubmit').onclick=async function(){
    if(!receiptState || checkoutBusy)return;
    checkoutBusy=true;
    const buttons=['receiptSubmit','receiptCancel','receiptBack'].map(checkoutEl);
    buttons.forEach(b=>b.disabled=true);
    this.textContent='در حال ارسال پیام ربات…';
    const notice=checkoutEl('receiptError');
    notice.textContent='';
    try{
        const r=await checkoutApi('prompt',receiptState);
        if(!r.success)throw new Error('ارسال پیام تأیید نشد. چت ربات را بررسی کنید.');
        notice.textContent='پیام ارسال شد. در چت ربات به آخرین پیام کد پیگیری پاسخ دهید.';
        if(tg?.initData && tg.close)tg.close();
        else window.location.assign('https://t.me/'+encodeURIComponent(this.dataset.bot));
    }catch(e){notice.textContent=e.message;}
    finally{
        checkoutBusy=false;
        this.textContent='ارسال رسید در تلگرام';
        buttons.forEach(b=>b.disabled=false);
    }
};
checkoutEl('receiptCancel').onclick=async function(){
    if(checkoutBusy||!receiptState||!window.confirm('فقط اگر واریز نکرده‌اید این درخواست را لغو کنید. ادامه می‌دهید؟'))return;
    checkoutBusy=true;
    const buttons=['receiptSubmit','receiptCancel','receiptBack'].map(checkoutEl);
    buttons.forEach(b=>b.disabled=true);
    try{
        await checkoutApi('cancel',receiptState);
        finishCheckout();
        checkoutMessage('درخواست لغو شد و کمپین در پیش‌نویس‌هاست.');
    }catch(e){checkoutEl('receiptError').textContent=e.message;}
    finally{checkoutBusy=false;buttons.forEach(b=>b.disabled=false);}
};
function addCheckoutAction(card,campaign){
    const resume=campaign.status==='awaiting_payment';
    if(!resume && !(campaign.status==='draft'&&campaign.budget>0))return;
    const b=document.createElement('button');
    b.type='button';b.className='pay-secondary';
    b.textContent=resume?'مشاهده پرداخت و ارسال رسید':'ادامه پرداخت و ثبت تبلیغ';
    b.onclick=async event=>{
        event.stopPropagation();
        if(checkoutBusy)return;
        checkoutBusy=true;b.disabled=true;
        try{
            if(resume){
                displayReceipt(campaign.id,await checkoutApi('resume',{campaign_id:campaign.id}));
            }else{
                campaignIdForPublishing=campaign.id;
                editingCampaignId=campaign.id;
                campaignListPage.classList.add('hidden');
                campaignBudgetPage.classList.remove('hidden');
                startBudget(campaign.budget,Boolean(campaign.image_path),true);
                window.scrollTo(0,0);
            }
        }catch(e){campaignListError.textContent=e.message;}
        finally{checkoutBusy=false;b.disabled=false;updateCheckoutSummary();}
    };
    card.append(b);
}
confirmCampaignBudgetButton.onclick=async()=>{
    if(checkoutBusy)return;
    const n=Number(campaignBudgetInput.value),id=campaignIdForPublishing;
    campaignBudgetError.textContent='';
    if(!id||!/^[0-9]+$/.test(campaignBudgetInput.value)||!Number.isSafeInteger(n)||n<minimumToman){
        campaignBudgetError.textContent='حداقل بودجه '+toman(minimumToman)+' است.';return;
    }
    const short=Math.max(0,n-availableWalletBalance),base=minimumToman;
    checkoutBusy=true;
    const controls=[campaignBudgetInput,confirmCampaignBudgetButton,campaignBudgetBackButton,checkoutEl('budgetSave')];
    controls.forEach(node=>node.disabled=true);
    confirmCampaignBudgetButton.textContent='در حال بررسی…';
    try{
        await refreshPrice();
        if(base!==minimumToman)throw new Error('تعرفه تغییر کرد. مبلغ را دوباره بررسی کنید.');
        if(short){
            const r=await checkoutApi('open',{campaign_id:id,budget:n,expected:short,tariff:base});
            if(r.changed){
                availableWalletBalance=r.balance;
                throw new Error('موجودی یا تعرفه تغییر کرد. مبلغ را دوباره بررسی و تأیید کنید.');
            }
            displayReceipt(id,r);
        }else{
            const response=await fetch('/api/telegram/mini-app/campaigns/publish',{method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json'},body:JSON.stringify({campaign_id:id,init_data:initData||'',budget:n,tariff:base})});
            const data=await response.json();
            if(!response.ok||!data.success){
                if(Number.isSafeInteger(data.available_balance))availableWalletBalance=data.available_balance;
                applyMinimum(data.minimum_amount);
                throw new Error(data.message||'وضعیت ثبت را از تبلیغات من بررسی کنید.');
            }
            clearCheckoutPages();
            editingCampaignId=null;campaignIdForPublishing=null;
            await authenticate();
            showCampaignList();
            checkoutMessage(data.message||'کمپین برای بررسی ارسال شد.');
        }
    }catch(e){campaignBudgetError.textContent=e.message;}
    finally{checkoutBusy=false;controls.forEach(node=>node.disabled=false);updateCheckoutSummary();}
};
for(const id of ['homeNav','walletNav','campaignNav','createAdNav']){
    checkoutEl(id)?.addEventListener('click',event=>{
        if(checkoutBusy){event.preventDefault();event.stopImmediatePropagation();return;}
        clearCheckoutPages();
    },true);
}
