/* TFV Dynamic Studio: recovered component editor. No bundler required. */
(function (wp) {
  'use strict';
  if (!wp || !wp.blocks || !wp.element || !wp.blockEditor || !wp.components) return;
  var h = wp.element.createElement;
  var be = wp.blockEditor;
  var c = wp.components;
  var defs = window.tfvStudioLibrary || {};
  var ServerSideRender = wp.serverSideRender && (wp.serverSideRender.default || wp.serverSideRender);
  var ICONS = ['','pin','clock','calendar','people','bed','size','car','route','food','sun','star','tag','flag','quote','camera','boat','mountain','wine','heart','check','arrow-right','arrow-left','chevron-down','expand','play'];
  var pairs = function(list) { return list.map(function (value) { return {label:value || 'None',value:value}; }); };
  var toValue = function(v, fallback) { return v === undefined || v === null ? fallback : v; };
  var GROUPS = {
    'tfv/counter':['label'],
    'tfv/pricing-plan':['name','price','period','description','buttonText'],
    'tfv/button':['text'],
    'tfv/icon-box':['title','text','linkText'],
    'tfv/flip-card':['frontTitle','frontText','backTitle','backText','buttonText'],
    'tfv/config-option':['label','description']
  };
  function renderer(field, value, change, tag) {
    var key = field.key, label = field.label || key, type = field.type;
    if (type === 'toggle') return h(c.ToggleControl,{key:key,label:label,checked:!!value,onChange:change});
    if (type === 'select' || type === 'icon' || type === 'ratio') {
      var options = type === 'icon' ? pairs(ICONS) : (type === 'ratio' ? pairs(['1/1','4/3','3/2','16/9','21/9','3/4','2/3','4/5']) : (field.options || []));
      return h(c.SelectControl,{key:key,label:label,value:toValue(value,''),options:options,onChange:change});
    }
    if (type === 'range') return h(c.RangeControl,{key:key,label:label,value:Number(toValue(value,field.min || 0)),min:field.min === undefined ? 0 : field.min,max:field.max || 100,step:field.step || 1,onChange:change,allowReset:false});
    if (type === 'number') return h(c.TextControl,{key:key,label:label,type:'number',value:toValue(value,0),onChange:function(v){change(v === '' ? 0 : Number(v));}});
    if (type === 'textarea') return h(c.TextareaControl,{key:key,label:label,value:toValue(value,''),onChange:change});
    if (type === 'lines') return h(c.TextareaControl,{key:key,label:label,help:'One entry per line.',value:Array.isArray(value)?value.join('\n'):toValue(value,''),onChange:function(v){change(v.split('\n').map(function(t){return t.trim();}).filter(Boolean));}});
    if (type === 'link') return h(c.TextControl,{key:key,label:label,type:'url',value:toValue(value,''),onChange:change});
    if (type === 'datetime') return h(c.TextControl,{key:key,label:label,type:'datetime-local',value:toValue(value,''),onChange:change});
    if (type === 'image') {
      return h('div',{className:'tfv-edit-media',key:key},h('label',{},label),
        h(be.MediaUploadCheck,{},h(be.MediaUpload,{allowedTypes:['image'],value:Number(value)||0,onSelect:function(media){change(media.id || 0,media.url || '');},render:function(obj){return h(c.Button,{variant:'secondary',onClick:obj.open},value?'Replace image':'Choose image');}})),
        value ? h(c.Button,{variant:'tertiary',isDestructive:true,onClick:function(){change(0,'');}},'Remove') : null);
    }
    if (type === 'gallery') {
      return h('div',{className:'tfv-edit-media',key:key},h('label',{},label),
        h(be.MediaUploadCheck,{},h(be.MediaUpload,{multiple:true,gallery:true,allowedTypes:['image'],value:(value||[]).map(function(img){return img.id;}).filter(Boolean),onSelect:function(media){change((Array.isArray(media)?media:[media]).map(function(m){return {id:m.id||0,url:m.url||'',alt:m.alt||''};}));},render:function(obj){return h(c.Button,{variant:'secondary',onClick:obj.open},'Select images ('+(Array.isArray(value)?value.length:0)+')');}})),
        h('p',{},'Images can be reordered in the media gallery.'));
    }
    if (type === 'repeater') {
      var rows = Array.isArray(value) ? value : [];
      return h('section',{key:key,className:'tfv-edit-repeater'},h('strong',{},label),
        rows.map(function(row,i){return h('div',{key:i,className:'tfv-edit-repeater__row'},
          h('div',{className:'tfv-edit-repeater__actions'},h('strong',{},'#'+(i+1)),
            h(c.Button,{variant:'tertiary',disabled:i===0,onClick:function(){var r=rows.slice();r[i]=r[i-1];r[i-1]=row;change(r);}},'↑'),
            h(c.Button,{variant:'tertiary',disabled:i===rows.length-1,onClick:function(){var r=rows.slice();r[i]=r[i+1];r[i+1]=row;change(r);}},'↓'),
            h(c.Button,{variant:'tertiary',isDestructive:true,onClick:function(){change(rows.filter(function(_,idx){return idx!==i;}));}},'Remove')),
          (field.fields || []).map(function(sub){return renderer(sub,row[sub.key],function(v){var next=rows.slice(); next[i]=Object.assign({},row,{[sub.key]:v});change(next);});}));}),
        h(c.Button,{variant:'secondary',disabled:rows.length>=20,onClick:function(){change(rows.concat([Object.assign({},field.defaults || {})]));}},field.addLabel || 'Add item'));
    }
    return h(c.TextControl,{key:key,label:label,value:toValue(value,''),onChange:change});
  }
  // Keep editor choices consistent with the frontend's locale-independent slugs.
  function normalizedOptionCode(value) {
    return String(value || '').replace(/<[^>]*>/g,'')
      .replace(/[ßẞ]/g,'ss').replace(/ı/g,'i')
      .normalize('NFKD').replace(/[\u0300-\u036f]/g,'')
      .toLowerCase().replace(/[^a-z0-9_-]+/g,'-').replace(/^-+|-+$/g,'');
  }
  // Collect real sibling option codes from the surrounding configurator.
  // This is an editor-only helper; published block attributes stay unchanged.
  function photoRuleChoices(select, clientId) {
    var store = select('core/block-editor');
    if (!store || !store.getBlockParents || !store.getBlock) return [];
    var parents = store.getBlockParents(clientId) || [];
    var root = null;
    parents.forEach(function(id) {
      var block = store.getBlock(id);
      if (block && block.name === 'tfv/configurator') root = block;
    });
    if (!root) return [];
    var steps = root.innerBlocks || (store.getBlocks ? store.getBlocks(root.clientId) : []) || [];
    var choices = [];
    steps.forEach(function(step) {
      if (step.name !== 'tfv/config-step') return;
      (step.innerBlocks || []).forEach(function(option) {
        if (option.name !== 'tfv/config-option') return;
        var code = normalizedOptionCode(option.attributes.code || option.attributes.label);
        if (!code) return;
        choices.push({
          code: code,
          label: (option.attributes.label || code).replace(/<[^>]*>/g, ''),
          step: (step.attributes.title || 'Step').replace(/<[^>]*>/g, ''),
          multiple: !!step.attributes.multiple,
          stepId: step.clientId
        });
      });
    });
    return choices;
  }
  function photoRulePicker(props) {
    var available = wp.data && wp.data.useSelect ?
      wp.data.useSelect(function(select) { return photoRuleChoices(select, props.clientId); }, [props.clientId]) :
      (wp.data && wp.data.select ? photoRuleChoices(wp.data.select, props.clientId) : []);
    // Codes typed by hand ("Carrera T", "Weiß") match on the frontend after the same
    // normalisation, so compare and save them normalised here too.
    var active = (Array.isArray(props.attributes.match) ? props.attributes.match : []).map(normalizedOptionCode)
      .filter(function(v,i,a) { return v && a.indexOf(v) === i; });
    var seen = {};
    var allCodes = available.map(function(item) { return item.code; });
    var missing = active.filter(function(code) { return allCodes.indexOf(code) === -1; });
    var repeated = [];
    available.forEach(function(item) {
      if (seen[item.code] && repeated.indexOf(item.code) === -1) repeated.push(item.code);
      seen[item.code] = true;
    });
    var conflicting = available.some(function(item) {
      return !item.multiple && active.indexOf(item.code) !== -1 &&
        available.some(function(other) {
          return other.stepId === item.stepId && other.code !== item.code &&
            active.indexOf(other.code) !== -1;
        });
    });
    return h(c.PanelBody, {key:'rule-picker',title:'Select matching options',initialOpen:true},
      h('p',{},'Pick the model, paint and other option codes this photo truly represents.'),
      available.length ? available.filter(function(item,i) {
        return available.findIndex(function(v) { return v.code === item.code; }) === i;
      }).map(function(item) {
        return h(c.CheckboxControl,{
          key:item.code,label:item.step+' → '+item.label+' ('+item.code+')',
          checked:active.indexOf(item.code) !== -1,
          onChange:function(checked) {
            props.setAttributes({match:checked ?
              active.concat(item.code).filter(function(v,i,a) { return a.indexOf(v) === i; }) :
              active.filter(function(code) { return code !== item.code; })});
          }
        });
      }) : h('p',{},'Add explicit option codes to the configurator steps to use the picker.'),
      missing.length ? h(c.Notice,{status:'warning',isDismissible:false},
        'Unknown option codes: '+missing.join(', ')+'. Check the manual code list below.') : null,
      repeated.length ? h(c.Notice,{status:'warning',isDismissible:false},
        'Duplicate option codes: '+repeated.join(', ')+'. Each code must identify one option.') : null,
      conflicting ? h(c.Notice,{status:'warning',isDismissible:false},
        'This rule selects two mutually exclusive options from the same step.') : null
    );
  }
  function blockEdit(name,def) {
    return function (props) {
      var attrs=props.attributes, set=props.setAttributes;
      function update(key,v,extra) {var obj={};obj[key]=v;if(extra && extra.key)obj[extra.key]=extra.value;set(obj);}
      var panels=(def.controls || []).map(function(panel,i){
        return h(c.PanelBody,{key:i,title:panel.title || 'Settings',initialOpen:i===0},
          (panel.fields || []).map(function(field){
            return renderer(field,attrs[field.key],function(v,url){
              update(field.key,v,field.urlKey?{key:field.urlKey,value:url||''}:null);
            });
          }));
      });
      if (name === 'tfv/config-photo') panels.unshift(photoRulePicker(props));
      var inspector=h(be.InspectorControls,{},panels);
      var body=[];
      if (def.titleAttr) {
        var k=def.titleAttr;
        body.push(h(be.RichText,{key:'t',tagName:'h3',className:'tfv-edit-title',placeholder:def.titleHint || 'Title…',value:attrs[k]||'',allowedFormats:['core/bold','core/italic','core/link'],onChange:function(v){update(k,v);}}));
      }
      if (def.mode === 'custom') {
        (GROUPS[name] || []).forEach(function(k){
          body.push(h('div',{key:k,className:'tfv-edit-field'},h('label',{},k.replace(/([A-Z])/g,' $1')),
            h(be.RichText,{tagName:k==='text'||k==='description'||k==='frontText'||k==='backText'?'p':'span',placeholder:'Type here…',value:attrs[k]||'',allowedFormats:['core/bold','core/italic','core/link'],onChange:function(v){update(k,v);}})));
        });
      }
      if (name === 'tfv/config-photo') {
        var codes = Array.isArray(attrs.match) ? attrs.match : [];
        var pictures = Array.isArray(attrs.images) ? attrs.images : [];
        body.push(h('p',{key:'match-preview',className:'tfv-edit-field'},
          codes.length ? ('Shows for: '+codes.join(' + ')+' · '+pictures.length+' photo(s)') :
            'Add required option codes in the sidebar to activate this photo match.'));
      }
      if (def.mode === 'inner' || def.mode === 'pane') {
        body.push(h(be.InnerBlocks,{key:'inner',allowedBlocks:def.allowed_blocks || undefined,template:def.template || undefined,templateLock:def.locked?'all':false,renderAppender:be.InnerBlocks.ButtonBlockAppender}));
      } else if (ServerSideRender) {
        body.push(h('div',{key:'preview',className:'tfv-edit-preview'},h(ServerSideRender,{block:name,attributes:attrs})));
      } else {
        body.push(h('div',{key:'fallback'},'Configure this component in the sidebar.'));
      }
      return h(wp.element.Fragment,{},inspector,h('div',Object.assign({},be.useBlockProps({className:'tfv-component-editor tfv-component-editor--'+name.replace('/','-')})),body));
    };
  }
  Object.keys(defs).forEach(function (name) {
    var d=defs[name];
    if (wp.blocks.getBlockType(name)) return;
    var settings={
      apiVersion:3,title:d.title,description:d.description,icon:d.icon||'layout',category:'tfv-studio',
      attributes:d.attributes||{},supports:d.supports||{},
      edit:blockEdit(name,d),
      save:function () {return d.mode === 'inner' || d.mode === 'pane' ? h(be.InnerBlocks.Content) : null;}
    };
    if (d.parent) settings.parent=d.parent;
    if (d.allowed_blocks) settings.allowedBlocks=d.allowed_blocks;
    if (d.provides_context) settings.providesContext=d.provides_context;
    if (d.uses_context) settings.usesContext=d.uses_context;
    wp.blocks.registerBlockType(name,settings);
  });
})(window.wp);
