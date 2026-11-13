/* Progressive enhancement for TFV Dynamic Studio advanced blocks. */
(function () {
  'use strict';
  document.documentElement.classList.add('tfv-ui-ready');
  function all(selector, root) { return Array.prototype.slice.call((root || document).querySelectorAll(selector)); }
  var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  function activateTabs(group, index, focus) {
    var tabs=all(':scope > .tfv-tabs__list > [data-tfv-tab-button]',group);
    var panels=all(':scope > .tfv-tabs__panels > [data-tfv-tab-panel]',group);
    if(!tabs.length||tabs.length!==panels.length) return;
    index=(index+tabs.length)%tabs.length;
    tabs.forEach(function(tab,i){tab.classList.toggle('is-active',i===index);tab.setAttribute('aria-selected',i===index?'true':'false');tab.tabIndex=i===index?0:-1;});
    panels.forEach(function(panel,i){if(i===index){panel.removeAttribute('hidden');panel.setAttribute('data-tfv-active','');}else{panel.setAttribute('hidden','');panel.removeAttribute('data-tfv-active');}});
    if(focus)tabs[index].focus();
  }
  var tabGroupIndex = 0;
  all('[data-tfv-tabs]').forEach(function(group){
    var tabs=all(':scope > .tfv-tabs__list > [data-tfv-tab-button]',group);
    var panels=all(':scope > .tfv-tabs__panels > [data-tfv-tab-panel]',group);
    if(!tabs.length || panels.length!==tabs.length)return;
    var uid='tfv-tabs-'+(++tabGroupIndex);
    group.querySelector(':scope > .tfv-tabs__list').setAttribute('role','tablist');
    tabs.forEach(function(tab,i){tab.setAttribute('role','tab');tab.id=uid+'-tab-'+i;tab.setAttribute('aria-controls',uid+'-panel-'+i);});
    panels.forEach(function(panel,i){panel.setAttribute('role','tabpanel');panel.setAttribute('tabindex','0');panel.id=uid+'-panel-'+i;panel.setAttribute('aria-labelledby',uid+'-tab-'+i);});
    group.classList.add('tfv-is-ready');activateTabs(group,0,false);
    tabs.forEach(function(tab,i){
      tab.addEventListener('click',function(){activateTabs(group,i,false);});
      tab.addEventListener('keydown',function(e){
        var target=null;
        if(e.key==='ArrowRight')target=i+1;else if(e.key==='ArrowLeft')target=i-1;
        else if(e.key==='Home')target=0;else if(e.key==='End')target=tabs.length-1;
        if(target!==null){e.preventDefault();activateTabs(group,target,true);}
      });
    });
  });
  all('[data-tfv-modal-open]').forEach(function(trigger){
    var dialog=document.getElementById(trigger.getAttribute('data-tfv-modal-open'));
    if(!dialog)return;
    function open(){if(typeof dialog.showModal==='function'){if(!dialog.open)dialog.showModal();}else{dialog.setAttribute('open','');} }
    trigger.addEventListener('click',function(e){e.preventDefault();open();});
    dialog.addEventListener('click',function(e){if(e.target===dialog && typeof dialog.close==='function')dialog.close();});
    var delay=parseInt(dialog.getAttribute('data-tfv-modal-auto')||'0',10);
    if(delay>0){
      var key='tfv-modal:'+location.pathname+':'+dialog.id;
      var seen=false;try{seen=sessionStorage.getItem(key)==='1';}catch(ignore){}
      if(!seen)window.setTimeout(function(){open();if(dialog.getAttribute('data-tfv-modal-once')==='1'){try{sessionStorage.setItem(key,'1');}catch(ignore){}}},Math.max(1,delay)*1000);
    }
  });
  all('[data-tfv-compare]').forEach(function(input){
    var wrap=input.closest('.tfv-compare');if(!wrap)return;
    function sync(){wrap.style.setProperty('--tfv-pos',Math.max(0,Math.min(100,Number(input.value)||0))+'%');}
    input.addEventListener('input',sync);sync();
  });
  all('[data-tfv-toggle]').forEach(function(button){
    var host=button.closest('.tfv-toggle');if(!host)return;
    var panes=all(':scope > .tfv-toggle__panes > .tfv-toggle__pane',host);
    if(panes.length<2)return;
    host.classList.add('tfv-is-ready');
    function sync(on){button.setAttribute('aria-checked',on?'true':'false');host.classList.toggle('is-alt',on);panes.forEach(function(p,i){p.hidden=i!==(on?1:0);});}
    sync(false);button.addEventListener('click',function(){sync(button.getAttribute('aria-checked')!=='true');});
  });
  all('[data-tfv-flip]').forEach(function(card){
    function flip(e){if(e.target && e.target.closest && e.target.closest('a, button'))return;card.classList.toggle('is-flipped');}
    card.addEventListener('click',flip);card.addEventListener('keydown',function(e){if(e.key==='Enter'||e.key===' '){e.preventDefault();flip(e);}});
  });
  all('[data-tfv-map]').forEach(function(btn){
    btn.addEventListener('click',function(){
      var url=btn.getAttribute('data-tfv-map')||'';if(!/^https:\/\/www\.openstreetmap\.org\/export\/embed\.html\?/.test(url))return;
      var wrap=btn.closest('.tfv-map');if(!wrap)return;
      var frame=document.createElement('iframe');frame.src=url;frame.loading='lazy';frame.referrerPolicy='strict-origin-when-cross-origin';
      frame.title=btn.getAttribute('data-tfv-map-title')||'OpenStreetMap';frame.setAttribute('allowfullscreen','');
      wrap.replaceChildren(frame);
    });
  });
  var countdowns=all('[data-tfv-countdown]');
  if(countdowns.length){
    function tick(){
      countdowns.forEach(function(root){
        var to=Date.parse(root.getAttribute('data-tfv-countdown'));
        if(!Number.isFinite(to))return;
        var seconds=Math.max(0,Math.floor((to-Date.now())/1000));
        if(seconds<=0){var expired=root.getAttribute('data-tfv-expired');if(expired){root.textContent=expired;}return;}
        var labels={d:'Days',h:'Hours',m:'Minutes',s:'Seconds'};
        try{labels=JSON.parse(root.getAttribute('data-tfv-labels')||'{}');}catch(ignore){}
        var units={d:Math.floor(seconds/86400),h:Math.floor(seconds%86400/3600),m:Math.floor(seconds%3600/60),s:seconds%60};
        var box=root.querySelector('.tfv-countdown__live');
        if(!box){box=document.createElement('div');box.className='tfv-countdown__live';root.appendChild(box);var old=root.querySelector('.tfv-countdown__fallback');if(old)old.hidden=true;}
        Object.keys(labels).forEach(function(key){if(!box.querySelector('[data-unit="'+key+'"]')){
          var item=document.createElement('span');item.className='tfv-countdown__unit';item.setAttribute('data-unit',key);
          var num=document.createElement('strong'),cap=document.createElement('small');cap.textContent=labels[key];item.append(num,cap);box.appendChild(item);
        }box.querySelector('[data-unit="'+key+'"] strong').textContent=String(units[key]).padStart(2,'0');});
      });
    }
    tick();window.setInterval(tick,1000);
  }
  if(!reduced && 'IntersectionObserver' in window){
    var observer=new IntersectionObserver(function(entries){entries.forEach(function(entry){
      if(!entry.isIntersecting)return;observer.unobserve(entry.target);
      var item=entry.target,goal=Number(item.getAttribute('data-tfv-count'));
      var duration=Math.max(400,Math.min(5000,Number(item.getAttribute('data-tfv-duration'))||1600));
      var digits=Number(item.getAttribute('data-tfv-decimals'))||0;
      if(!Number.isFinite(goal))return;
      var start=performance.now();
      function frame(now){var t=Math.min(1,(now-start)/duration),v=goal*(1-Math.pow(1-t,3));
        item.textContent=new Intl.NumberFormat(document.documentElement.lang||undefined,{minimumFractionDigits:digits,maximumFractionDigits:digits}).format(v);
        if(t<1)requestAnimationFrame(frame);
      }
      requestAnimationFrame(frame);
    });},{threshold:.25});
    all('[data-tfv-count]').forEach(function(item){observer.observe(item);});
  }
})();
