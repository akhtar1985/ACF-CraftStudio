(function(){
'use strict';
function ready(fn){ if(document.readyState!=='loading'){fn();}else{document.addEventListener('DOMContentLoaded',fn);} }
ready(function(){
  var root=document.getElementById('acfcs-devbar');
  if(!root) return;
  var cfg=window.acfcsDevBar||{};
  var toggle=root.querySelector('.acfcs-devbar-toggle');
  var panel=root.querySelector('.acfcs-devbar-panel');
  var tabs=root.querySelectorAll('[data-tab]');
  var panels=root.querySelectorAll('[data-panel]');
  function setTab(name){
    var found=false;
    tabs.forEach(function(b){
      var active=b.getAttribute('data-tab')===name;
      if(active) found=true;
      b.setAttribute('aria-selected', active?'true':'false');
      b.setAttribute('tabindex', active?'0':'-1');
    });
    if(!found && tabs.length){
      name=tabs[0].getAttribute('data-tab');
      tabs[0].setAttribute('aria-selected','true');
      tabs[0].setAttribute('tabindex','0');
    }
    panels.forEach(function(p){ p.hidden = p.getAttribute('data-panel')!==name; });
    save();
  }
  function setOpen(open){
    panel.hidden=!open;
    toggle.setAttribute('aria-expanded', open?'true':'false');
    root.setAttribute('data-open', open?'1':'0');
    save();
  }
  function save(){
    try{
      var body='action=acfcs_devbar_state&nonce='+encodeURIComponent(cfg.nonce||'')+'&open='+(panel.hidden?'0':'1');
      var active=root.querySelector('[data-tab][aria-selected="true"]');
      if(active) body+='&tab='+encodeURIComponent(active.getAttribute('data-tab'));
      fetch(cfg.ajaxUrl||'/wp-admin/admin-ajax.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:body}).catch(function(){});
    }catch(e){}
  }
  // restore
  if(cfg.open){ panel.hidden=false; toggle.setAttribute('aria-expanded','true'); }
  if(cfg.tab){ setTab(cfg.tab); } else { setTab('template'); }
  toggle.addEventListener('click',function(){ setOpen(panel.hidden); });
  tabs.forEach(function(b, idx){
    b.addEventListener('click',function(){ setTab(b.getAttribute('data-tab')); });
    b.addEventListener('keydown',function(ev){
      if(ev.key==='ArrowRight' || ev.key==='ArrowLeft'){
        ev.preventDefault();
        var nextIdx = ev.key==='ArrowRight' ? (idx+1)%tabs.length : (idx-1+tabs.length)%tabs.length;
        var nextTab = tabs[nextIdx];
        setTab(nextTab.getAttribute('data-tab'));
        nextTab.focus();
      }
    });
  });
  var copyBtn=root.querySelector('[data-acfcs-copy-report]');
  var reportSource=document.getElementById('acfcs-devbar-report');
  if(copyBtn&&reportSource){
    var copyStatus=root.querySelector('.acfcs-devbar-copy-status');
    var originalLabel=copyBtn.textContent;
    function fallbackCopy(text){
      var ta=document.createElement('textarea');
      ta.value=text;
      ta.setAttribute('readonly','');
      ta.style.position='fixed'; ta.style.left='-9999px'; ta.style.top='0';
      document.body.appendChild(ta);
      ta.select();
      var ok=false;
      try{ ok=document.execCommand('copy'); }catch(e){}
      ta.remove();
      return ok;
    }
    copyBtn.addEventListener('click',function(){
      var text=reportSource.value||'';
      function done(ok){
        copyBtn.textContent=ok?'Copied':'Copy failed';
        if(copyStatus) copyStatus.textContent=ok?'Diagnostics report copied to clipboard.':'Clipboard unavailable — select the report text manually.';
        setTimeout(function(){ copyBtn.textContent=originalLabel; if(copyStatus) copyStatus.textContent=''; },1800);
      }
      if(navigator.clipboard&&navigator.clipboard.writeText){
        navigator.clipboard.writeText(text).then(function(){done(true);},function(){done(fallbackCopy(text));});
      }else{
        done(fallbackCopy(text));
      }
    });
  }
  root.setAttribute('data-initialized','true');
});
}());
