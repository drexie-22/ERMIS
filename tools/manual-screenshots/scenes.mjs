// Discover controls from rendered DOM and the click handlers actually attached by
// this application. No form submission or record-changing request is permitted.
export async function sceneActions(page) {
  return page.evaluate(()=>{
    const result=[],seen=new Set();
    function selector(el){const id=el.getAttribute('id');if(id && document.querySelectorAll('#'+CSS.escape(id)).length===1)return '#'+CSS.escape(id);const parts=[];for(let p=el;p&&p!==document.body;p=p.parentElement){const siblings=[...p.parentElement.children].filter(x=>x.tagName===p.tagName);parts.unshift(p.tagName.toLowerCase()+`:nth-of-type(${siblings.indexOf(p)+1})`);const parentId=p.parentElement.getAttribute('id');if(parentId&&document.querySelectorAll('#'+CSS.escape(parentId)).length===1){parts.unshift('#'+CSS.escape(parentId));break;}}return parts.join(' > ');}
    for(const el of document.querySelectorAll('a,button,input[type=button],select,.select2-selection')){
      if(!el.getClientRects().length||el.disabled||el.closest('.disabled')||el.getAttribute('aria-disabled')==='true')continue;
      const label=(el.matches('.select2-selection')?'Open '+(el.closest('.form-group')?.querySelector('label')?.textContent||'selection'):(el.textContent||el.getAttribute('title')||el.getAttribute('aria-label')||el.id||'control')).trim().replace(/\s+/g,' ').slice(0,100)||(el.querySelector('.fa-bell')?'Notifications':'Control menu');
      const toggle=el.getAttribute('data-toggle')||el.getAttribute('data-bs-toggle');
      let handlers=el.getAttribute('onclick')||'';
      if(window.jQuery){const events=jQuery._data(el,'events');for(const event of events?.click||[])handlers+='\n'+event.handler.toString();}
      let kind=null;
      if(['tab','pill','collapse','dropdown'].includes(toggle)||el.matches('.login-tab,.nav-item.dropdown > a'))kind=toggle||'menu';
      else if(el.matches('.select2-selection'))kind='select-menu';
      else if(el.matches('[role=tab],[data-tab]'))kind='tab';
      else if(el.matches('.paginate_button') && !el.matches('.current,.active') && !el.closest('.active'))kind='pagination';
      else if(/\buni_modal\s*\(/.test(handlers))kind='form-modal';
      else if(/\b_conf\s*\(/.test(handlers))kind='confirmation';
      else if(/\.modal\(\s*['"]show['"]\s*\)/.test(handlers)&&!/(?:\.post\(|method\s*:\s*['"]POST)/i.test(handlers))kind='modal';
      else if(/window\.print\s*\(/.test(handlers))kind='print';
      else if(el.id==='edit-evaluation' && /setEditMode\(true\)/.test(handlers))kind='edit-mode';
      else if(el.id==='btn-preview'&&handlers.includes('progress_preview'))kind='read-preview';
      else if(el.matches('.view-details')&&handlers.includes('viewStudentDetails(')&&document.querySelector('#progression-page'))kind='modal';
      else if(/location\.(?:href\s*=|assign\(|replace\()/.test(handlers)&&!/(?:\.post\(|\.ajax\(|\.submit\()/i.test(handlers))kind='navigation';
      else if((el.matches('[type=submit]')||el.tagName==='BUTTON'&&!el.hasAttribute('type'))&&el.closest('form[method=get],form[method=GET]'))kind='get-filter';
      if(el.closest('.modal-footer')||(el.matches('[type=submit]')&&kind!=='get-filter')||/^(save|submit|confirm|yes|sign in|logout)$/i.test(label))continue;
      // Opening a confirmation is permitted; confirming it never is.
      if(kind && /(?:\.post\(|method\s*:\s*['"]POST)/i.test(handlers) && !['tab','pill','collapse','dropdown','read-preview'].includes(kind))continue;
      if(el.tagName==='SELECT'){
        // Filter widgets and form branches are local changes; request policy still
        // denies any mutation. Do not enumerate every course/year cross-product.
        if(el.closest('.dataTables_length')){
          const opt=[...el.options].find(o=>o.value==='-1');if(opt)result.push({kind:'select',selector:selector(el),value:opt.value,label:'All table rows',key:'table-length:'+selector(el)});
        }else if(/student.?type|filter|semester|academic|report|ddYearValue|dropdownValue/i.test(el.id+' '+el.name) || (el.closest('#enroll_form')&&/^(course|year)$/.test(el.name))){
          for(const opt of [...el.options].filter(o=>!o.disabled&&o.value&&o.value!==el.value))result.push({kind:'select',selector:selector(el),value:opt.value,label:(el.name||el.id)+' '+opt.text,key:'select:'+selector(el)+':'+opt.value});
        }
      }
      if(!kind)continue;
      const classes=String(el.className).split(/\s+/).filter(c=>!['active','show','focus','open','selected','hover','collapsed','menu-open'].includes(c)).join(' ');
      const key=kind+':'+(el.id||classes)+':'+label;
      if(seen.has(key))continue;seen.add(key);
      result.push({kind,selector:selector(el),label,key,global:!!el.closest('.main-sidebar,.main-header')});
    }
    let tableIndex=0;
    for(const el of document.querySelectorAll('.table-responsive,.dataTables_scrollBody,[style*="overflow"]')){
      if(!el.getClientRects().length || el.clientWidth<100 || el.clientHeight<30)continue;
      tableIndex++;
      for(let x=el.clientWidth-100;x<el.scrollWidth-10;x+=el.clientWidth-100){
        if(el.scrollWidth<=el.clientWidth+20)break;
        const target=Math.min(x,el.scrollWidth-el.clientWidth);
        result.push({kind:'scroll-table',selector:selector(el),value:target,label:`Table ${tableIndex} columns at ${target}`,key:`scroll:${selector(el)}:${target}`});
        if(target>=el.scrollWidth-el.clientWidth)break;
      }
    }
    return result;
  });
}
export async function applyScene(page,action){
  if(action.kind==='read-preview'){
    const year=page.locator('#prog-ay');
    if(!await year.inputValue()){const value=await year.locator('option').evaluateAll(o=>o.find(x=>x.value&&!x.disabled)?.value);if(value)await year.selectOption(value);}
  }
  if(action.kind==='print'){await page.emulateMedia({media:'print'});return;}
  if(action.kind==='select'){
    const el=page.locator(action.selector);
    const navigates=await el.evaluate(e=>/reloadPage|submit\(/.test(e.getAttribute('onchange')||''));
    if(navigates)await Promise.all([page.waitForEvent('framenavigated',{predicate:f=>f===page.mainFrame(),timeout:10000}),el.selectOption(action.value)]);
    else await el.selectOption(action.value);
  }
  else if(action.kind==='scroll-table'){await page.locator(action.selector).scrollIntoViewIfNeeded();await page.locator(action.selector).evaluate((el,x)=>{el.scrollLeft=x;},action.value);}
  else await page.locator(action.selector).click({timeout:5000});
}
export async function allPageLinks(page){
  return page.evaluate(()=>{
    const links=[...document.querySelectorAll('a[href]')].map(a=>a.href);
    if(window.jQuery?.fn?.dataTable)for(const table of jQuery.fn.dataTable.tables())for(const row of jQuery(table).DataTable().rows().nodes().toArray())for(const a of row.querySelectorAll('a[href]'))links.push(a.href);
    return [...new Set(links)];
  });
}
