(function(){
'use strict';
function ready(fn){ if(document.readyState!=='loading'){fn();}else{document.addEventListener('DOMContentLoaded',fn);} }

/*
 * Bind all progressive-enhancement behaviours inside a container.
 * Runs once on page load and again after an AJAX tool action swaps
 * .acfcs-main, so dynamically injected markup stays interactive.
 * `initial` is true only for the first (full-page) bind.
 */
function acfcsEnhance(root, initial){
  var strings = window.acfcsAdmin || {};

  /* Copy buttons for generated code blocks */
  root.querySelectorAll('[data-acfcs-copy]').forEach(function(pre){
    /* Overlay the copy button on the code sheet instead of stacking above it */
    var wrap=document.createElement('div');
    wrap.className='acfcs-codewrap';
    pre.parentNode.insertBefore(wrap, pre);
    wrap.appendChild(pre);
    var btn=document.createElement('button');
    btn.type='button'; btn.className='button acfcs-copy-btn'; btn.title=strings.copy||'Copy code'; btn.setAttribute('aria-label', strings.copy||'Copy code');
    var icon=document.createElement('span'); icon.className='dashicons dashicons-clipboard'; btn.appendChild(icon);
    wrap.appendChild(btn);
    btn.addEventListener('click', function(){
      var text=pre.innerText||pre.textContent||'';
      function done(ok){ btn.textContent = ok ? (strings.copied||'Copied!') : (strings.error||'Copy failed'); setTimeout(function(){ btn.textContent=''; var i=document.createElement('span'); i.className='dashicons dashicons-clipboard'; btn.appendChild(i); },2000); }
      if(navigator.clipboard && navigator.clipboard.writeText){ navigator.clipboard.writeText(text).then(function(){done(true);},function(){done(false);}); }
      else {
        var ta=document.createElement('textarea'); ta.value=text; ta.style.position='fixed'; ta.style.opacity='0'; document.body.appendChild(ta); ta.select();
        var ok=false; try{ ok=document.execCommand('copy'); }catch(e){} document.body.removeChild(ta); done(ok);
      }
    });
  });

  /* Inventory live filter + type filter + Save Asset Rules (Smart Enqueue page) */
  var invFilter=root.querySelector('#acfcs-inventory-filter') || document.getElementById('acfcs-inventory-filter');
  if(invFilter){
    var invTable=invFilter.closest('.acfcs-card');
    var invCount=document.getElementById('acfcs-inventory-count');
    var invType=document.getElementById('acfcs-inventory-type');
    function invRowVisible(row){
      var q=(invFilter.value||'').toLowerCase();
      var t=invType?invType.value:'all';
      if(q && row.textContent.toLowerCase().indexOf(q)===-1) return false;
      if(t==='script' || t==='style') return row.getAttribute('data-type')===t;
      if(t==='duplicate') return row.getAttribute('data-duplicate')==='1';
      if(t==='over') return row.getAttribute('data-over')==='1';
      return true;
    }
    function applyInvFilter(){
      var visible=0;
      if(invTable){
        invTable.querySelectorAll('tbody tr').forEach(function(row){
          var show=invRowVisible(row);
          row.style.display=show?'':'none';
          if(show) visible++;
        });
      }
      if(invCount) invCount.textContent = (invFilter.value || (invType && invType.value!=='all')) ? (visible + ' matching') : (visible + ' assets');
    }
    invFilter.addEventListener('input', applyInvFilter);
    invFilter.addEventListener('zidan:input', applyInvFilter);
    if(invType) invType.addEventListener('change', applyInvFilter);
    applyInvFilter();

    /* Build an enqueue snippet from a row's strategy/scope selects */
    function buildRowSnippet(row){
      var handle=row.getAttribute('data-handle')||'asset';
      var type=row.getAttribute('data-type')||'script';
      var src=row.getAttribute('data-src')||'';
      var stratEl=row.querySelector('.acfcs-row-strategy');
      var scopeEl=row.querySelector('.acfcs-row-scope');
      var valEl=row.querySelector('.acfcs-row-scope-value');
      var strat=stratEl?stratEl.value:'header';
      var scope=scopeEl?scopeEl.value:'Global';
      var sval=valEl?valEl.value.trim():'';
      var call;
      if(type==='style'){
        call="wp_enqueue_style( '"+handle+"', '"+(src||('/assets/css/'+handle+'.css'))+"', array(), null );";
      } else {
        var fifth = strat==='header' ? 'false' : (strat==='footer' ? 'true' : "array( 'in_footer' => true, 'strategy' => '"+strat+"' )");
        call="wp_enqueue_script( '"+handle+"', '"+(src||('/assets/js/'+handle+'.js'))+"', array(), null, "+fifth+" );";
      }
      if(scope==='Front Page') return "if ( is_front_page() ) {\n\t"+call+"\n}";
      if(scope==='Page') return sval ? ("if ( is_page( "+(/^\d+$/.test(sval)?sval:("'"+sval+"'"))+" ) ) {\n\t"+call+"\n}") : ("// Set a page ID or slug in Scope value to wrap this call.\n"+call);
      if(scope==='Post Type') return "if ( is_singular( '"+(sval||'post')+"' ) ) {\n\t"+call+"\n}";
      if(scope==='Post Type Archive') return sval ? ("if ( is_post_type_archive( '"+sval+"' ) ) {\n\t"+call+"\n}") : ("// Set a post type slug in Scope value to wrap this call.\n"+call);
      if(scope==='Page Template') return sval ? ("if ( is_page_template( '"+sval+"' ) ) {\n\t"+call+"\n}") : ("// Set a page template path in Scope value to wrap this call.\n"+call);
      if(scope==='ACF Layout'){
        // Scope value: "field" or "field:layout".
        var bits=(sval||'').split(':');
        var field=(bits[0]||'').trim();
        var layout=(bits[1]||'').trim();
        if(!field) return "// ACF Layout scope needs a value like sections:hero (field:layout).\n"+call;
        var cond = layout
          ? ("if ( function_exists( 'have_rows' ) && have_rows( '"+field+"' ) ) {\n\t$acfcs_has_layout = false;\n\twhile ( have_rows( '"+field+"' ) ) {\n\t\tthe_row();\n\n\t\tif ( '"+layout+"' === get_row_layout() ) {\n\t\t\t$acfcs_has_layout = true;\n\t\t\tbreak;\n\t\t}\n\t}\n\tif ( function_exists( 'reset_rows' ) ) {\n\t\treset_rows();\n\t}\n\tif ( $acfcs_has_layout ) {\n\t\t"+call.replace(/\n/g,"\n\t\t")+"\n\t}\n}")
          : ("if ( function_exists( 'have_rows' ) && have_rows( '"+field+"' ) ) {\n\t"+call.replace(/\n/g,"\n\t")+"\n}");
        return cond;
      }
      return call;
    }
    window.acfcsBuildRowSnippet=buildRowSnippet;

    /* Dirty state: changing any row select/input highlights Save Asset Rules */
    var saveBtn=document.getElementById('acfcs-save-rules');
    if(saveBtn && invTable){
      invTable.addEventListener('change', function(){ saveBtn.classList.add('acfcs-save-dirty'); });
      invTable.addEventListener('input', function(){ saveBtn.classList.add('acfcs-save-dirty'); });
    }

    /* Styles have no loading strategy concept: disable their strategy select */
    if(invTable){
      invTable.querySelectorAll('tbody tr[data-type="style"]').forEach(function(row){
        var sel=row.querySelector('.acfcs-row-strategy');
        if(sel){ sel.disabled=true; sel.title='Stylesheets do not support defer/async strategies'; }
      });
    }

    /* Save Asset Rules: serialize visible rows into the hidden JSON field, then submit */
    var rulesForm=document.getElementById('acfcs-rules-form');
    var rulesJson=document.getElementById('acfcs-rules-json');
    if(rulesForm && rulesJson && invTable){
      rulesForm.addEventListener('submit', function(){
        var rules=[];
        invTable.querySelectorAll('tbody tr').forEach(function(row){
          var stratEl=row.querySelector('.acfcs-row-strategy');
          var scopeEl=row.querySelector('.acfcs-row-scope');
          var valEl=row.querySelector('.acfcs-row-scope-value');
          rules.push({
            handle: row.getAttribute('data-handle')||'',
            type: row.getAttribute('data-type')||'script',
            src: row.getAttribute('data-src')||'',
            strategy: stratEl?stratEl.value:'header',
            scope: scopeEl?scopeEl.value:'Global',
            scope_value: valEl?valEl.value.trim():''
          });
        });
        rulesJson.value=JSON.stringify(rules);
      });
    }
  }

  /* Dashboard: parent-theme select only for child themes; slug auto-fill */
  var parentSelect=document.getElementById('acfcs-parent-select');
  var parentLabel=document.getElementById('acfcs-parent-label');
  function syncParentState(){
    var checked=root.querySelector('input[name="theme_type"]:checked');
    var isChild=checked && checked.value==='child';
    if(parentSelect) parentSelect.disabled=!isChild;
    if(parentLabel) parentLabel.style.opacity=isChild?'1':'.45';
  }
  root.querySelectorAll('input[name="theme_type"]').forEach(function(r){ r.addEventListener('change', syncParentState); });
  if(parentSelect) syncParentState();

  function slugify(v){
    return (v||'').toLowerCase().trim().replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,'');
  }
  [['acfcs-theme-name','acfcs-theme-slug'],['acfcs-block-title','acfcs-block-slug']].forEach(function(pair){
    var src=document.getElementById(pair[0]); var dst=document.getElementById(pair[1]);
    if(!src||!dst) return;
    var touched=false;
    dst.addEventListener('input', function(){ touched=true; });
    src.addEventListener('input', function(){ if(!touched) dst.value=slugify(src.value); });
  });

  /* Auditor scope toggle: subfolder input only for Specific Subfolder */
  var scopeRadios=root.querySelectorAll('input[name="acfcs_scope"]');
  var subWrap=document.getElementById('acfcs-subfolder-wrap');
  if(scopeRadios.length && subWrap){
    var syncScope=function(){
      var checked=root.querySelector('input[name="acfcs_scope"]:checked');
      subWrap.style.display = (checked && checked.value==='subfolder') ? '' : 'none';
    };
    scopeRadios.forEach(function(r){ r.addEventListener('change', syncScope); });
    syncScope();
  }

  /* Generator: show WP_Query options only when Loop Type is Custom WP_Query */
  var loopSel=document.getElementById('acfcs-loop-type');
  if(loopSel){
    function syncWpQueryFields(){
      var show = loopSel.value === 'wp_query';
      root.querySelectorAll('.acfcs-wpquery-field').forEach(function(el){
        el.style.display = show ? '' : 'none';
      });
      root.querySelectorAll('.acfcs-wpquery-hint').forEach(function(el){
        el.style.display = show ? '' : 'none';
      });
    }
    loopSel.addEventListener('change', syncWpQueryFields);
    syncWpQueryFields();
  }

  /* Generic row filters (any .acfcs-row-filter with data-target tbody id) */
  root.querySelectorAll('.acfcs-row-filter').forEach(function(input){
    var target=document.getElementById(input.getAttribute('data-target')||'');
    var countEl=document.getElementById(input.getAttribute('data-count')||'');
    if(!target) return;
    var sevBtns=root.querySelectorAll('.acfcs-sev-filter');
    function activeSev(){
      var b=root.querySelector('.acfcs-sev-filter[aria-pressed="true"]');
      return b ? (b.getAttribute('data-sev')||'all') : 'all';
    }
    function applyRowFilter(){
      var q=(input.value||'').toLowerCase(); var sev=activeSev(); var visible=0;
      target.querySelectorAll('tr').forEach(function(row){
        var textShow=!q || row.textContent.toLowerCase().indexOf(q)!==-1;
        var sevShow=(sev==='all') || row.classList.contains('acfcs-sev-'+sev);
        var show=textShow && sevShow;
        row.style.display=show?'':'none';
        if(show) visible++;
      });
      if(countEl) countEl.textContent = (q || sev!=='all') ? (visible + ' matching') : (visible + ' findings');
    }
    input.addEventListener('input', applyRowFilter);
    input.addEventListener('zidan:input', applyRowFilter);
    sevBtns.forEach(function(btn){
      btn.addEventListener('click', function(){
        sevBtns.forEach(function(b){ b.setAttribute('aria-pressed', b===btn ? 'true' : 'false'); });
        applyRowFilter();
      });
    });
    applyRowFilter();
  });

  /* HTML mapper chips: insert sample markup into the textarea */
  var htmlInput=document.getElementById('acfcs-html-input');
  if(htmlInput){
    root.querySelectorAll('.acfcs-chip[data-insert]').forEach(function(chip){
      chip.addEventListener('click', function(){
        var snippet=chip.getAttribute('data-insert')||'';
        var start=(typeof htmlInput.selectionStart==='number')?htmlInput.selectionStart:htmlInput.value.length;
        var end=(typeof htmlInput.selectionEnd==='number')?htmlInput.selectionEnd:start;
        var before=htmlInput.value.slice(0,start);
        var after=htmlInput.value.slice(end);
        var prefix=(before && !/\s$/.test(before)) ? '\n' : '';
        var insertion=prefix+snippet+'\n';
        htmlInput.value=before+insertion+after;
        var caret=start+insertion.length;
        htmlInput.focus();
        try{ htmlInput.setSelectionRange(caret,caret); }catch(e){}
        htmlInput.dispatchEvent(new Event('input',{bubbles:true}));
      });
    });
    var clearBtn=document.getElementById('acfcs-html-clear');
    if(clearBtn){
      clearBtn.addEventListener('click', function(){
        htmlInput.value='';
        htmlInput.focus();
        htmlInput.dispatchEvent(new Event('input',{bubbles:true}));
      });
    }
    var mapOutput=document.getElementById('acfcs-map-output');
    if(initial && mapOutput){ mapOutput.scrollIntoView({behavior:'smooth', block:'start'}); }
  }

  /* Download buttons: save a generated code block as a .php file */
  root.querySelectorAll('.acfcs-download-btn').forEach(function(btn){
    btn.addEventListener('click', function(){
      var pre=document.getElementById(btn.getAttribute('data-target')||'');
      if(!pre) return;
      var text=pre.textContent||'';
      var name=btn.getAttribute('data-filename')||'snippet.php';
      var blob=new Blob([text],{type:btn.getAttribute('data-mime')||'text/x-php'});
      var url=URL.createObjectURL(blob);
      var a=document.createElement('a');
      a.href=url; a.download=name;
      document.body.appendChild(a); a.click(); a.remove();
      setTimeout(function(){ URL.revokeObjectURL(url); },4000);
    });
  });

  /* HTML mapper: sample loader + live tag counts */
  if(htmlInput){
    var sampleBtn=document.getElementById('acfcs-html-sample');
    if(sampleBtn){
      sampleBtn.addEventListener('click', function(){
        htmlInput.value =
'<section class="hero">\n' +
'  <h2>Welcome to our studio</h2>\n' +
'  <p>Short intro paragraph about the project and what we build for clients.</p>\n' +
'  <figure><img src="hero.jpg" alt=""><figcaption>Studio team at work</figcaption></figure>\n' +
'  <a href="/about">Read more</a>\n' +
'  <button>Book a call</button>\n' +
'  <ul><li>Design</li><li>Development</li><li>Support</li></ul>\n' +
'  <blockquote><p>They transformed our site.</p><cite>Happy client</cite></blockquote>\n' +
'</section>\n';
        htmlInput.focus();
        updateHtmlCounts();
      });
    }
    var countsEl=document.getElementById('acfcs-html-counts');
    function countTag(re){ var m=htmlInput.value.match(re); return m?m.length:0; }
    function updateHtmlCounts(){
      if(!countsEl) return;
      var v=htmlInput.value||'';
      if(!v.trim()){ countsEl.textContent='Paste or insert markup — tag counts appear here.'; return; }
      var parts=[];
      function add(label,n){ if(n>0) parts.push('<strong>'+n+'</strong> '+label); }
      add('headings', countTag(/<h[1-4]\b/gi));
      add('images', countTag(/<img\b/gi));
      add('links/buttons', countTag(/<(a|button)\b/gi));
      add('list items', countTag(/<li\b/gi));
      add('quotes', countTag(/<blockquote\b/gi));
      add('media', countTag(/<(video|iframe)\b/gi));
      countsEl.innerHTML = parts.length ? ('Detected: ' + parts.join(' · ')) : 'No mapped tags yet — try the insert chips above.';
    }
    htmlInput.addEventListener('input', updateHtmlCounts);
    updateHtmlCounts();
  }

  /* Auditor Inspect buttons -> fill the diff panel below the findings table */
  root.querySelectorAll('.acfcs-inspect-btn').forEach(function(btn){
    btn.addEventListener('click', function(){
      var idx=btn.getAttribute('data-idx')||'';
      var oldTpl=document.getElementById('acfcs-issue-old-'+idx);
      var newTpl=document.getElementById('acfcs-issue-new-'+idx);
      var oldPre=document.getElementById('acfcs-diff-old');
      var newPre=document.getElementById('acfcs-diff-new');
      if(oldPre && oldTpl && oldTpl.content) oldPre.textContent=(oldTpl.content.textContent||'').trim() || '—';
      if(newPre && newTpl && newTpl.content) newPre.textContent=(newTpl.content.textContent||'').trim() || '—';
      var panel=document.getElementById('acfcs-diff-panel');
      if(panel) panel.scrollIntoView({behavior:'smooth', block:'nearest'});
    });
  });

  /* Per-row Copy Enqueue: snippet rebuilt from the row's strategy/scope selects */
  root.querySelectorAll('.acfcs-row-copy-enqueue').forEach(function(btn){
    btn.addEventListener('click', function(){
      var row=btn.closest('tr');
      if(!row || typeof window.acfcsBuildRowSnippet!=='function') return;
      var text=window.acfcsBuildRowSnippet(row);
      var original=btn.textContent;
      function done(ok){ btn.textContent = ok ? (strings.copied||'Copied!') : (strings.error||'Copy failed'); setTimeout(function(){btn.textContent=original;},2000); }
      if(navigator.clipboard && navigator.clipboard.writeText){ navigator.clipboard.writeText(text).then(function(){done(true);},function(){done(false);}); }
      else {
        var ta=document.createElement('textarea'); ta.value=text; ta.style.position='fixed'; ta.style.opacity='0'; document.body.appendChild(ta); ta.select();
        var ok=false; try{ ok=document.execCommand('copy'); }catch(e){} document.body.removeChild(ta); done(ok);
      }
    });
  });

  /* Per-row snippet copy buttons (Assets inventory) */
  root.querySelectorAll('.acfcs-row-copy').forEach(function(btn){
    btn.addEventListener('click', function(){
      var tpl=document.getElementById(btn.getAttribute('data-target')||'');
      var text=tpl && tpl.content ? (tpl.content.textContent||'').trim() : '';
      var original=btn.textContent;
      function done(ok){ btn.textContent = ok ? (strings.copied||'Copied!') : (strings.error||'Copy failed'); setTimeout(function(){btn.textContent=original;},2000); }
      if(!text){ done(false); return; }
      if(navigator.clipboard && navigator.clipboard.writeText){ navigator.clipboard.writeText(text).then(function(){done(true);},function(){done(false);}); }
      else {
        var ta=document.createElement('textarea'); ta.value=text; ta.style.position='fixed'; ta.style.opacity='0'; document.body.appendChild(ta); ta.select();
        var ok=false; try{ ok=document.execCommand('copy'); }catch(e){} document.body.removeChild(ta); done(ok);
      }
    });
  });

  /*
   * Zidan Select (full build, pinned CDN) — CraftStudio admin inputs only.
   * Repo: https://github.com/akhtar1985/zidan-select
   * Mapping (see docs/ZIDAN.md):
   *  - selects: plain mode for short lists, searchable combobox for long ones,
   *    remote/AJAX (fetchOptions) for [data-zidan-remote] large lists
   *  - checkboxes/radios: only where markup opts in (switch / radio-group)
   *  - text inputs: icon + clear on suitable fields; number: stacked stepper
   *  - textarea: standard field
   * Native controls stay in the DOM, so WP submission/reset is unchanged.
   * If the CDN fails, everything simply stays native.
   */
  function remoteOptions(source){
    return async function(query, signal, ctx){
      var url = (strings.zidanAjaxUrl||'/wp-admin/admin-ajax.php')
        + '?action=acfcs_zidan_options&source=' + encodeURIComponent(source)
        + '&q=' + encodeURIComponent(query||'')
        + '&page=' + encodeURIComponent(ctx.page||1)
        + '&nonce=' + encodeURIComponent(strings.zidanNonce||'');
      var res = await fetch(url, { signal: signal, credentials: 'same-origin' });
      if(!res.ok) throw new Error('HTTP '+res.status);
      var data = await res.json();
      var payload = data.data || data;
      return {
        items: payload.items || [],
        hasMore: (payload.page||1) < (payload.pages||1)
      };
    };
  }

  function initZidan(scope){
    if(!strings.zidan) return;
    var root=scope||document.querySelector('.acfcs-wrap');
    if(!root || root.getAttribute('data-initialized')==='zidan') return;
    var hasSelects = typeof window.initZidanSelects==='function';
    var hasForms = typeof window.initZidanForms==='function';
    if(!hasSelects && !hasForms) return;

    /* selects: remote ones are initialised individually below */
    var remoteSelects = [];
    root.querySelectorAll('select').forEach(function(el){
      if(el.closest('[data-no-zidan]')) return;
      var remote = el.getAttribute('data-zidan-remote');
      if(remote){
        remoteSelects.push({ el: el, source: remote });
        el.setAttribute('data-zidan-select','combobox');
        return;
      }
      if(el.hasAttribute('data-zidan-select')) return;
      /* Short lists: plain select (non-searchable). Long lists: searchable combobox. */
      var mode = (!el.multiple && el.options.length <= 4) ? 'select' : 'combobox';
      el.setAttribute('data-zidan-select', mode);
      if(el.options.length > 4) el.setAttribute('data-zidan-clearable','true');
    });

    /*
     * Text inputs/textareas stay NATIVE (full-width WP styling): the Zidan
     * text-field wrapper collapses label-wrapped inputs in these forms,
     * leaving blank gaps where fields should be. Number inputs keep only
     * the Zidan stepper (no full field enhancement).
     */
    root.querySelectorAll('input[type="number"]').forEach(function(el){
      if(el.closest('[data-no-zidan]')) return;
      if(el.name && el.name.indexOf('_wpnonce')!==-1) return;
      if(!el.hasAttribute('data-zidan-stepper')) el.setAttribute('data-zidan-stepper','stacked');
      if(!el.hasAttribute('data-zidan')) el.setAttribute('data-zidan','input');
    });

    /* File inputs: Zidan button variant (native input stays in DOM) */
    root.querySelectorAll('input[type="file"]').forEach(function(el){
      if(el.closest('[data-no-zidan]') || el.hasAttribute('data-zidan')) return;
      el.setAttribute('data-zidan','file');
      if(!el.hasAttribute('data-zidan-file-variant')) el.setAttribute('data-zidan-file-variant','button');
    });

    try{
      if(hasSelects) window.initZidanSelects(root);
      if(hasForms) window.initZidanForms(root);

      /* Remote AJAX selects via WP admin-ajax (nonce + manage_options server-side) */
      remoteSelects.forEach(function(r){
        if(typeof window.zidanSelect==='function'){
          window.zidanSelect(r.el, {
            mode: 'combobox',
            clearable: true,
            searchable: true,
            fetchPageSize: 20,
            debounce: 250,
            fetchOptions: remoteOptions(r.source)
          });
        }
      });

      /* Settings import: compact Zidan file field with AJAX upload (progress);
         the classic form submit on the same input remains the fallback. */
      var importFile=document.getElementById('acfcs-settings-file');
      if(importFile && typeof window.zidanField==='function'){
        window.zidanField(importFile, {
          variant: 'compact',
          upload: function(file, ctx){
            var fd=new FormData();
            fd.append('action','acfcs_import_settings_ajax');
            fd.append('_wpnonce', strings.importNonce||'');
            fd.append('settings_file', file);
            var xhr=new XMLHttpRequest();
            xhr.open('POST', strings.zidanAjaxUrl||'/wp-admin/admin-ajax.php');
            xhr.onload=function(){
              try{
                var d=JSON.parse(xhr.responseText);
                if(d && d.success){ ctx.complete(d.data); }
                else { ctx.fail((d && d.data && d.data.message) ? d.data.message : 'Import failed'); }
              }catch(e){ ctx.fail('Import failed'); }
            };
            xhr.onerror=function(){ ctx.fail('Upload error'); };
            if(xhr.upload){
              xhr.upload.onprogress=function(ev){ if(ev.lengthComputable) ctx.onProgress(Math.round(ev.loaded/ev.total*100)); };
            }
            xhr.send(fd);
          }
        });
      }

      root.setAttribute('data-initialized','zidan');
    }catch(e){ /* leave native controls functional */ }
  }

  /* Re-init Zidan on freshly swapped .acfcs-main content only (header/sidenav
     keep their first-load enhancement). */
  window.acfcsInitZidan = function(){
    var m=document.querySelector('.acfcs-main');
    if(m) initZidan(m);
  };

  if(initial){
    initZidan();
    window.addEventListener('load', initZidan);
  }
}
window.acfcsEnhance = acfcsEnhance;

ready(function(){
  var main=document.querySelector('.acfcs-main') || document;
  acfcsEnhance(main, true);

  /*
   * AJAX submit for CraftStudio tool forms (any form inside .acfcs-main that
   * carries acfcs_action or the auditor's acfcs_scope scanbar). Posts via
   * admin-ajax, swaps .acfcs-main with the re-rendered view, re-binds.
   * Native submit remains the fallback on network/parse failure.
   */
  document.addEventListener('submit', function(ev){
    if(ev.defaultPrevented) return;
    var form=ev.target;
    if(!(form instanceof HTMLFormElement)) return;
    var mainEl=form.closest('.acfcs-main');
    if(!mainEl) return;
    var isTool = !!(form.querySelector('[name="acfcs_action"]') || form.querySelector('[name="acfcs_scope"]'));
    if(!isTool) return;
    var wrap=form.closest('.acfcs-wrap');
    var page='';
    if(wrap){ wrap.classList.forEach(function(c){ if(c.indexOf('acfcs-page-')===0) page=c.slice(11); }); }
    var nonces=(window.acfcsAdmin&&window.acfcsAdmin.nonces)||{};
    if(!page || !nonces[page]) return; /* settings/info/admin-post forms: native */
    ev.preventDefault();

    var fd = ev.submitter ? new FormData(form, ev.submitter) : new FormData(form);
    if(!fd.has('acfcs_action')){
      /* No hidden action and no submitter: implicit submission uses the first
         submit button in tree order — mirror that for button-carried actions. */
      var defBtn=form.querySelector('button[name="acfcs_action"],input[name="acfcs_action"][type="submit"]');
      if(defBtn) fd.append(defBtn.name, defBtn.value);
    }
    if((form.getAttribute('method')||'post').toLowerCase()==='get'){ fd.append('acfcs_via_get','1'); }
    fd.append('action','acfcs_tool_action');
    fd.append('acfcs_page',page);
    fd.append('acfcs_nonce',nonces[page]);

    var url=(window.acfcsAdmin&&window.acfcsAdmin.zidanAjaxUrl)||'/wp-admin/admin-ajax.php';
    fetch(url,{method:'POST',credentials:'same-origin',body:fd})
      .then(function(r){ return r.json(); })
      .then(function(res){
        if(res && res.success && res.data && res.data.html){
          var doc=new DOMParser().parseFromString(res.data.html,'text/html');
          var nm=doc.querySelector('.acfcs-main');
          if(nm && mainEl.isConnected){
            mainEl.innerHTML=nm.innerHTML;
            mainEl.removeAttribute('data-initialized');
            acfcsEnhance(mainEl,false);
            if(window.acfcsInitZidan) window.acfcsInitZidan();
          }
        }else if(window.console){
          console.warn('acfcs tool action failed:', (res&&res.data&&res.data.message)||res);
        }
      })
      .catch(function(){
        try{ form.submit(); }catch(e){}
      });
  });
});
}());
