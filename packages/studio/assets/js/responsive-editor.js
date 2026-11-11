/* Responsive Studio and conditional visibility for Gutenberg, Kadence and TFV. */
(function(wp){
  'use strict';
  if(!wp || !wp.hooks || !wp.compose || !wp.components || !wp.blockEditor) return;
  var h=wp.element.createElement, c=wp.components, be=wp.blockEditor;
  wp.hooks.addFilter('blocks.registerBlockType','tfv-studio/responsive-schema',function(settings){
    return Object.assign({},settings,{attributes:Object.assign({},settings.attributes || {},{
      tfvResponsive:{type:'object'},tfvVisibility:{type:'object'}
    })});
  });
  var withStudio=wp.compose.createHigherOrderComponent(function(BlockEdit){
    return function(props){
      var device=wp.element.useState('desktop');
      if(!props || !props.isSelected || !props.setAttributes) return h(BlockEdit,props);
      var a=props.attributes||{},responsive=a.tfvResponsive||{},visibility=a.tfvVisibility||{},
          d=device[0],setDevice=device[1],
          setting=responsive[d]||{};
      function updateResponsive(next){props.setAttributes({tfvResponsive:Object.assign({},responsive,{[d]:Object.assign({},setting,next)})});}
      function hide(value){props.setAttributes({tfvResponsive:Object.assign({},responsive,{hide:Object.assign({},responsive.hide||{},{[d]:value})})});}
      function condition(key,value){props.setAttributes({tfvVisibility:Object.assign({},visibility,{[key]:value})});}
      var options=[{label:'Desktop',value:'desktop'},{label:'Tablet',value:'tablet'},{label:'Mobile',value:'mobile'}];
      var fields=['paddingTop','paddingBottom','paddingLeft','paddingRight','marginTop','marginBottom','minHeight','maxWidth'];
      var content=[
        h(c.SelectControl,{key:'device',label:'Device',options:options,value:d,onChange:setDevice}),
        h(c.ToggleControl,{key:'hide',label:'Hide on '+d,checked:!!(responsive.hide||{})[d],onChange:hide}),
        fields.map(function(key){return h(c.TextControl,{key:key,label:key.replace(/([A-Z])/g,' $1'),help:'CSS length: 16px, 2rem, 40%, etc.',value:setting[key]||'',onChange:function(value){updateResponsive({[key]:value});}});}),
        h(c.SelectControl,{key:'align',label:'Text alignment',value:setting.textAlign||'',options:[{label:'Inherit',value:''},{label:'Left',value:'left'},{label:'Center',value:'center'},{label:'Right',value:'right'}],onChange:function(value){updateResponsive({textAlign:value});}}),
        h(c.RangeControl,{key:'scale',label:'Font scale (%)',value:setting.fontScale||100,min:50,max:200,onChange:function(value){updateResponsive({fontScale:value});}}),
        h(c.RangeControl,{key:'order',label:'Flex/grid order',value:setting.order||0,min:-20,max:20,onChange:function(value){updateResponsive({order:value});}})
      ];
      var rules=[
        h(c.SelectControl,{key:'audience',label:'Audience',value:visibility.audience||'all',options:[{label:'Everyone',value:'all'},{label:'Logged in',value:'in'},{label:'Logged out',value:'out'}],onChange:function(value){condition('audience',value);}}),
        h(c.SelectControl,{key:'location',label:'Show on',value:visibility.location||'all',options:[{label:'All pages',value:'all'},{label:'Homepage only',value:'front'},{label:'Except homepage',value:'not-front'},{label:'Post type',value:'type'},{label:'Specific IDs',value:'ids'}],onChange:function(value){condition('location',value);}}),
        visibility.location==='type'?h(c.TextControl,{key:'posttype',label:'Post type slug',value:visibility.postType||'',onChange:function(value){condition('postType',value);}}):null,
        visibility.location==='ids'?h(c.TextControl,{key:'ids',label:'Page IDs (comma-separated)',value:Array.isArray(visibility.ids)?visibility.ids.join(','):visibility.ids||'',onChange:function(value){condition('ids',value);}}):null,
        h(c.TextControl,{key:'from',type:'datetime-local',label:'Visible from (site timezone)',value:visibility.from||'',onChange:function(value){condition('from',value);}}),
        h(c.TextControl,{key:'until',type:'datetime-local',label:'Visible until (site timezone)',value:visibility.until||'',onChange:function(value){condition('until',value);}})
      ];
      return h(wp.element.Fragment,{},h(BlockEdit,props),h(be.InspectorControls,{},
        h(c.PanelBody,{title:'Responsive Studio',initialOpen:false},content),
        h(c.PanelBody,{title:'Display rules',initialOpen:false},rules)));
    };
  },'withTfvResponsiveStudio');
  wp.hooks.addFilter('editor.BlockEdit','tfv-studio/responsive-controls',withStudio);
})(window.wp);
