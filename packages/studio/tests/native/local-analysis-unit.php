<?php
// Standalone algorithm tests. WordPress integration is deliberately separate.
define('ABSPATH', __DIR__ . '/');
require __DIR__ . '/../../includes/native/class-local-analysis.php';
use TFV\Studio\Native\Local_Analysis;
$passed=0; $failed=0; $total=0;
function test($name,$input,$check){global $passed,$failed,$total;$total++;try{$r=Local_Analysis::run($name,$input);if(!$check($r))throw new RuntimeException('Unexpected result: '.json_encode($r));$passed++;echo "PASS $name\n";}catch(Throwable $e){$failed++;echo "FAIL $name: ".$e->getMessage()."\n";}try{Local_Analysis::run($name,array('__invalid'=>true));$failed++;echo "FAIL $name accepts unknown input\n";}catch(InvalidArgumentException $e){$passed++;}}
test('csvdata_inspect_delimiter',array('csv'=>'name,price,sku
Tea,2,A
Coffee,3,A
,4,B
'),static function($r){return $r['delimiter'] === ',';});
test('csvdata_inspect_encoding',array('base64'=>'77u/YQ=='),static function($r){return $r['bom'] === 'UTF-8';});
test('csvdata_profile_columns',array('csv'=>'name,price,sku
Tea,2,A
Coffee,3,A
,4,B
'),static function($r){return $r['columns']['name']['empty'] === 1;});
test('csvdata_infer_column_types',array('csv'=>'name,price,sku
Tea,2,A
Coffee,3,A
,4,B
'),static function($r){return $r['types']['price'] === 'integer';});
test('csvdata_detect_duplicate_keys',array('csv'=>'name,price,sku
Tea,2,A
Coffee,3,A
,4,B
','key'=>'sku'),static function($r){return count($r['duplicates']) === 1;});
test('csvdata_detect_missing_required_columns',array('csv'=>'name,price,sku
Tea,2,A
Coffee,3,A
,4,B
','required'=>array('sku','email')),static function($r){return $r['missing'] === array('email');});
test('csvdata_validate_column_mapping',array('csv'=>'name,price,sku
Tea,2,A
Coffee,3,A
,4,B
','mapping'=>array('price'=>'cost','sku'=>'cost')),static function($r){return !$r['valid'] && $r['duplicate_targets'] === array('cost');});
test('csvdata_preview_row_transform',array('csv'=>'name,price,sku
Tea,2,A
Coffee,3,A
,4,B
','mapping'=>array('name'=>'title','sku'=>'identifier')),static function($r){return $r['preview'][0]['title'] === 'Tea';});
test('csvdata_quarantine_invalid_rows',array('csv'=>'name,price,sku
Tea,2,A
Coffee,3,A
,4,B
','required'=>array('name')),static function($r){return $r['rejected'][0]['row'] === 4;});
test('csvdata_generate_import_checkpoint',array('csv'=>'name,price,sku
Tea,2,A
Coffee,3,A
,4,B
','next_row'=>2),static function($r){return $r['next_row'] === 2 && strlen($r['sha256']) === 64;});
test('colorqa_calculate_relative_luminance',array('color'=>'#ffffff'),static function($r){return abs($r['luminance']-1)<1e-10;});
test('colorqa_calculate_palette_contrast_matrix',array('colors'=>array('#000000','#ffffff')),static function($r){return $r['ratios'][0][1] === 21.0;});
test('colorqa_convert_color_spaces',array('color'=>'#ffffff'),static function($r){return abs($r['oklab'][0]-1)<0.00001;});
test('colorqa_detect_out_of_gamut_colors',array('colors'=>array(array(0.5,0,0),array(0.5,1,1))),static function($r){return $r['outside_indices'] === array(1);});
test('colorqa_preview_oklch_palette_steps',array('lightness'=>array(0.25,0.5,0.75),'chroma'=>0,'hue'=>30),static function($r){return count($r['steps']) === 3 && $r['steps'][1]['hex'] !== null;});
test('colorqa_inspect_gradient_stop_contrast',array('foreground'=>'#000000','stops'=>array('#ffffff','#777777')),static function($r){return $r['minimum_sampled'] < 5 && $r['minimum_sampled'] > 4;});
test('colorqa_validate_color_token_references',array('tokens'=>array('primary'=>'#ff0000','link'=>'{primary}','bad'=>'{missing}')),static function($r){return $r['resolved']['link'] === '#ff0000' && isset($r['errors']['bad']);});
test('colorqa_compare_palette_perceptual_distance',array('first'=>'#000000','second'=>'#ffffff'),static function($r){return abs($r['delta_e_ok']-1)<0.00001;});
test('colorqa_preview_color_token_aliases',array('tokens'=>array('blue'=>'#123456'),'aliases'=>array('primary'=>'blue')),static function($r){return $r['resolved']['primary'] === '#123456';});
test('geodata_validate_geojson_geometry',array('geojson'=>array('type'=>'FeatureCollection','features'=>array(array('type'=>'Feature','geometry'=>array('type'=>'Point','coordinates'=>array(12,47)),'properties'=>array('name'=>'Alps')),array('type'=>'Feature','geometry'=>array('type'=>'Point','coordinates'=>array(12,47)),'properties'=>array('name'=>'Other'))))),static function($r){return $r['position_count']===2;});
test('geodata_inspect_geojson_properties',array('geojson'=>array('type'=>'FeatureCollection','features'=>array(array('type'=>'Feature','geometry'=>array('type'=>'Point','coordinates'=>array(12,47)),'properties'=>array('name'=>'Alps')),array('type'=>'Feature','geometry'=>array('type'=>'Point','coordinates'=>array(12,47)),'properties'=>array('name'=>'Other'))))),static function($r){return $r['properties']['name']===array('string');});
test('geodata_preview_marker_dataset',array('geojson'=>array('type'=>'FeatureCollection','features'=>array(array('type'=>'Feature','geometry'=>array('type'=>'Point','coordinates'=>array(12,47)),'properties'=>array('name'=>'Alps')),array('type'=>'Feature','geometry'=>array('type'=>'Point','coordinates'=>array(12,47)),'properties'=>array('name'=>'Other'))))),static function($r){return count($r['markers'])===2;});
test('geodata_preview_polyline_dataset',array('geojson'=>array('type'=>'LineString','coordinates'=>array(array(12,47),array(13,48)))),static function($r){return count($r['lines'][0])===2;});
test('geodata_preview_polygon_dataset',array('geojson'=>array('type'=>'Polygon','coordinates'=>array(array(array(0,0),array(1,0),array(1,1),array(0,0))))),static function($r){return count($r['polygons'])===1;});
test('geodata_calculate_dataset_bounds',array('geojson'=>array('type'=>'FeatureCollection','features'=>array(array('type'=>'Feature','geometry'=>array('type'=>'Point','coordinates'=>array(12,47)),'properties'=>array('name'=>'Alps')),array('type'=>'Feature','geometry'=>array('type'=>'Point','coordinates'=>array(12,47)),'properties'=>array('name'=>'Other'))))),static function($r){return $r['bounds']===array(12,47,12,47);});
test('geodata_validate_coordinate_ranges',array('positions'=>array(array(12,47),array(200,0))),static function($r){return $r['invalid_indices']===array(1);});
test('geodata_detect_duplicate_locations',array('geojson'=>array('type'=>'FeatureCollection','features'=>array(array('type'=>'Feature','geometry'=>array('type'=>'Point','coordinates'=>array(12,47)),'properties'=>array('name'=>'Alps')),array('type'=>'Feature','geometry'=>array('type'=>'Point','coordinates'=>array(12,47)),'properties'=>array('name'=>'Other')))),'decimals'=>5),static function($r){return count($r['duplicates'])===1;});
test('geodata_preview_map_accessible_list',array('geojson'=>array('type'=>'FeatureCollection','features'=>array(array('type'=>'Feature','geometry'=>array('type'=>'Point','coordinates'=>array(12,47)),'properties'=>array('name'=>'Alps')),array('type'=>'Feature','geometry'=>array('type'=>'Point','coordinates'=>array(12,47)),'properties'=>array('name'=>'Other'))))),static function($r){return $r['items'][0]['label']==='Alps';});
test('geodata_export_geojson_collection',array('geojson'=>array('type'=>'Point','coordinates'=>array(12,47))),static function($r){return $r['collection']['features'][0]['geometry']['type']==='Point';});
test('captionqa_parse_srt_cues',array('text'=>'1
00:00:01,000 --> 00:00:03,000
Hello

2
00:00:02,500 --> 00:00:04,000
World
'),static function($r){return count($r['cues'])===2;});
test('captionqa_parse_vtt_cues',array('text'=>'WEBVTT

00:00:01.000 --> 00:00:03.000
Hello
'),static function($r){return $r['cues'][0]['start_ms']===1000;});
test('captionqa_validate_cue_sequence',array('cues'=>array(array('start_ms'=>10,'end_ms'=>5,'text'=>'x'))),static function($r){return !$r['valid'];});
test('captionqa_detect_overlapping_cues',array('cues'=>array(array('start_ms'=>0,'end_ms'=>1000,'text'=>'a'),array('start_ms'=>500,'end_ms'=>1500,'text'=>'b'))),static function($r){return $r['overlaps'][0]['overlap_ms']===500;});
test('captionqa_detect_caption_reading_speed',array('cues'=>array(array('start_ms'=>0,'end_ms'=>1000,'text'=>'1234567890')),'max_cps'=>5),static function($r){return $r['flagged'][0]['cps']==10;});
test('captionqa_detect_caption_line_length',array('cues'=>array(array('start_ms'=>0,'end_ms'=>1000,'text'=>'abcde')),'max_chars'=>4),static function($r){return $r['flagged'][0]['characters']===5;});
test('captionqa_detect_missing_speaker_labels',array('cues'=>array(array('start_ms'=>0,'end_ms'=>1000,'text'=>'Hello'))),static function($r){return $r['unlabelled_indices']===array(0);});
test('captionqa_preview_caption_time_shift',array('cues'=>array(array('start_ms'=>1000,'end_ms'=>2000,'text'=>'a')),'offset_ms'=>-500),static function($r){return $r['cues'][0]['start_ms']===500;});
test('captionqa_preview_srt_to_vtt',array('text'=>'1
00:00:01,000 --> 00:00:03,000
Hello

2
00:00:02,500 --> 00:00:04,000
World
'),static function($r){return strpos($r['vtt'],'WEBVTT')===0;});
test('captionqa_preview_vtt_to_srt',array('text'=>'WEBVTT

00:00:01.000 --> 00:00:03.000
Hello
'),static function($r){return strpos($r['srt'],'00:00:01,000')!==false;});
test('captionqa_preview_transcript_html',array('cues'=>array(array('start_ms'=>0,'end_ms'=>1000,'text'=>'<script>x</script>'))),static function($r){return strpos($r['html'],'&lt;script&gt;')!==false;});
test('structured_inspect_jsonld_nodes',array('document'=>array('@context'=>'https://schema.org','@graph'=>array(array('@type'=>'Organization','@id'=>'https://example.com/#org','name'=>'Example','url'=>'https://example.com/'),array('@type'=>'Product','name'=>'Tea','offers'=>array('@type'=>'Offer','price'=>'5.00','priceCurrency'=>'EUR'))))),static function($r){return count($r['nodes'])===2;});
test('structured_validate_jsonld_context',array('document'=>array('@context'=>'https://schema.org','@graph'=>array(array('@type'=>'Organization','@id'=>'https://example.com/#org','name'=>'Example','url'=>'https://example.com/'),array('@type'=>'Product','name'=>'Tea','offers'=>array('@type'=>'Offer','price'=>'5.00','priceCurrency'=>'EUR'))))),static function($r){return $r['recognized']===true;});
test('structured_validate_jsonld_type_names',array('document'=>array('@type'=>'Bad type')),static function($r){return $r['invalid_node_indices']===array(0);});
test('structured_detect_duplicate_entity_ids',array('document'=>array('@graph'=>array(array('@id'=>'x'),array('@id'=>'x')))),static function($r){return count($r['repeated_ids'])===1;});
test('structured_validate_breadcrumb_schema',array('node'=>array('@type'=>'BreadcrumbList','itemListElement'=>array(array('@type'=>'ListItem','position'=>2,'name'=>'Home')))),static function($r){return !$r['valid'];});
test('structured_validate_organization_schema',array('node'=>array('@type'=>'Organization','name'=>'Example','url'=>'https://example.com')),static function($r){return $r['valid'];});
test('structured_validate_local_business_schema',array('node'=>array('@type'=>'LocalBusiness','name'=>'Shop','address'=>array('@type'=>'PostalAddress','streetAddress'=>'Street 1','addressLocality'=>'City'))),static function($r){return $r['valid'];});
test('structured_validate_article_schema',array('node'=>array('@type'=>'Article','headline'=>'Test','datePublished'=>'2026-02-30')),static function($r){return !$r['valid'];});
test('structured_validate_product_schema',array('node'=>array('@type'=>'Product','name'=>'Tea')),static function($r){return !$r['valid'];});
test('structured_validate_offer_schema',array('node'=>array('@type'=>'Offer','price'=>'5.00','priceCurrency'=>'EUR')),static function($r){return $r['valid'];});
test('structured_validate_event_schema',array('node'=>array('@type'=>'Event','name'=>'Concert','startDate'=>'2026-12-05','location'=>'Hall')),static function($r){return $r['valid'];});
test('structured_validate_faq_schema',array('node'=>array('@type'=>'FAQPage','mainEntity'=>array(array('@type'=>'Question','name'=>'Q','acceptedAnswer'=>array('@type'=>'Answer','text'=>'A'))))),static function($r){return $r['valid'];});
test('structured_validate_recipe_schema',array('node'=>array('@type'=>'Recipe','name'=>'Tea','recipeIngredient'=>array('Water','Tea'),'recipeInstructions'=>'Steep')),static function($r){return $r['valid'];});
test('structured_preview_schema_graph_merge',array('first'=>array('@graph'=>array(array('@id'=>'x','name'=>'A'))),'second'=>array('@graph'=>array(array('@id'=>'x','name'=>'B')))),static function($r){return !$r['ready']&&$r['graph']===null;});
test('structured_export_structured_data_findings',array('document'=>array('@context'=>'https://schema.org','@graph'=>array(array('@type'=>'Organization','@id'=>'https://example.com/#org','name'=>'Example','url'=>'https://example.com/'),array('@type'=>'Product','name'=>'Tea','offers'=>array('@type'=>'Offer','price'=>'5.00','priceCurrency'=>'EUR'))))),static function($r){return $r['node_count']===2&&$r['without_id']===array(1);});
test('themejson_validate_schema',array('theme'=>array('version'=>3,'settings'=>array('color'=>array('palette'=>array(array('slug'=>'primary','color'=>'#112233','name'=>'Primary'),array('slug'=>'accent','color'=>'#112233','name'=>'Accent'))),'spacing'=>array('spacingSizes'=>array(array('slug'=>'20','size'=>'1rem','name'=>'Small'))),'typography'=>array('fontSizes'=>array(array('slug'=>'small','size'=>'1rem','name'=>'Small')))))),static function($r){return $r['valid'];});
test('themejson_diff_theme_layers',array('before'=>array('version'=>2),'after'=>array('version'=>3)),static function($r){return $r['changes'][0]['path']==='/version';});
test('themejson_inspect_spacing_scale',array('theme'=>array('version'=>3,'settings'=>array('color'=>array('palette'=>array(array('slug'=>'primary','color'=>'#112233','name'=>'Primary'),array('slug'=>'accent','color'=>'#112233','name'=>'Accent'))),'spacing'=>array('spacingSizes'=>array(array('slug'=>'20','size'=>'1rem','name'=>'Small'))),'typography'=>array('fontSizes'=>array(array('slug'=>'small','size'=>'1rem','name'=>'Small')))))),static function($r){return $r['presets'][0]['value']==='1rem';});
test('themejson_inspect_typography_scale',array('theme'=>array('version'=>3,'settings'=>array('color'=>array('palette'=>array(array('slug'=>'primary','color'=>'#112233','name'=>'Primary'),array('slug'=>'accent','color'=>'#112233','name'=>'Accent'))),'spacing'=>array('spacingSizes'=>array(array('slug'=>'20','size'=>'1rem','name'=>'Small'))),'typography'=>array('fontSizes'=>array(array('slug'=>'small','size'=>'1rem','name'=>'Small')))))),static function($r){return $r['presets'][0]['slug']==='small';});
test('themejson_inspect_palette_collisions',array('theme'=>array('version'=>3,'settings'=>array('color'=>array('palette'=>array(array('slug'=>'primary','color'=>'#112233','name'=>'Primary'),array('slug'=>'accent','color'=>'#112233','name'=>'Accent'))),'spacing'=>array('spacingSizes'=>array(array('slug'=>'20','size'=>'1rem','name'=>'Small'))),'typography'=>array('fontSizes'=>array(array('slug'=>'small','size'=>'1rem','name'=>'Small')))))),static function($r){return $r['duplicate_hex_colors']===array('#112233');});
test('themejson_audit_font_fallbacks',array('theme'=>array('settings'=>array('typography'=>array('fontFamilies'=>array(array('slug'=>'display','fontFamily'=>'Custom')))))),static function($r){return $r['missing_generic_fallback']===array('display');});
test('themejson_export_style_token_map',array('theme'=>array('version'=>3,'settings'=>array('color'=>array('palette'=>array(array('slug'=>'primary','color'=>'#112233','name'=>'Primary'),array('slug'=>'accent','color'=>'#112233','name'=>'Accent'))),'spacing'=>array('spacingSizes'=>array(array('slug'=>'20','size'=>'1rem','name'=>'Small'))),'typography'=>array('fontSizes'=>array(array('slug'=>'small','size'=>'1rem','name'=>'Small')))))),static function($r){return $r['tokens']['color.primary']==='#112233';});
test('themejson_audit_unused_presets',array('theme'=>array('version'=>3,'settings'=>array('color'=>array('palette'=>array(array('slug'=>'primary','color'=>'#112233','name'=>'Primary'),array('slug'=>'accent','color'=>'#112233','name'=>'Accent'))),'spacing'=>array('spacingSizes'=>array(array('slug'=>'20','size'=>'1rem','name'=>'Small'))),'typography'=>array('fontSizes'=>array(array('slug'=>'small','size'=>'1rem','name'=>'Small'))))),'used'=>array('color.primary')),static function($r){return in_array('color.accent',$r['not_in_supplied_usage'],true);});
test('releaseqa_inspect_package_manifest',array('files'=>array(array('path'=>'plugin/main.php','sha256'=>'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa','bytes'=>100),array('path'=>'plugin/style.css','sha256'=>'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb','bytes'=>20))),static function($r){return $r['declared_bytes']===120;});
test('releaseqa_audit_archive_paths',array('paths'=>array('plugin/main.php','../bad','C:/secret')),static function($r){return $r['unsafe_indices']===array(1,2);});
test('releaseqa_audit_archive_duplicate_files',array('paths'=>array('a.php','A.php','a.php')),static function($r){return $r['exact_duplicates']===array('a.php');});
test('releaseqa_audit_build_artifact_hashes',array('expected'=>array('a.zip'=>'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa'),'actual'=>array('a.zip'=>'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb')),static function($r){return !$r['match'];});
test('releaseqa_audit_version_consistency',array('versions'=>array('plugin'=>'1.0','readme'=>'1.1')),static function($r){return !$r['consistent'];});
test('releaseqa_audit_asset_manifest',array('assets'=>array('a.js','b.css'),'files'=>array('a.js')),static function($r){return $r['missing']===array('b.css');});
test('releaseqa_audit_source_map_exposure',array('paths'=>array('index.js','index.js.map')),static function($r){return $r['source_maps']===array('index.js.map');});
test('releaseqa_audit_debug_artifacts',array('paths'=>array('plugin/main.php','plugin/debug.log','plugin/tests/a.php')),static function($r){return count($r['candidates'])===2;});
test('releaseqa_preview_release_diff',array('before'=>array(array('path'=>'plugin/main.php','sha256'=>'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa','bytes'=>100),array('path'=>'plugin/style.css','sha256'=>'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb','bytes'=>20)),'after'=>array(array('path'=>'plugin/main.php','sha256'=>'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa','bytes'=>100),array('path'=>'plugin/new.js','sha256'=>'cccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccc','bytes'=>40))),static function($r){return $r['added']===array('plugin/new.js')&&$r['removed']===array('plugin/style.css');});
test('releaseqa_audit_build_reproducibility',array('first'=>array(array('path'=>'plugin/main.php','sha256'=>'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa','bytes'=>100),array('path'=>'plugin/style.css','sha256'=>'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb','bytes'=>20)),'second'=>array(array('path'=>'plugin/main.php','sha256'=>'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa','bytes'=>100),array('path'=>'plugin/style.css','sha256'=>'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb','bytes'=>20))),static function($r){return $r['declared_files_match']&&!$r['rebuild_performed'];});
test('dataviz_infer_numeric_series',array('rows'=>array(array('label'=>'A','value'=>2),array('label'=>'B','value'=>3))),static function($r){return $r['columns']['value']['is_numeric_series']&&!$r['columns']['label']['is_numeric_series'];});
test('dataviz_validate_chart_data',array('labels'=>array('Jan','Feb','Mar'),'series'=>array(array('name'=>'Sales','values'=>array(1,3,2),'unit'=>'EUR'),array('name'=>'Cost','values'=>array(1,1,1),'unit'=>'EUR'))),static function($r){return $r['valid']&&$r['series']===2;});
test('dataviz_preview_line_chart',array('labels'=>array('Jan','Feb','Mar'),'series'=>array(array('name'=>'Sales','values'=>array(1,3,2),'unit'=>'EUR'),array('name'=>'Cost','values'=>array(1,1,1),'unit'=>'EUR'))),static function($r){return strpos($r['svg'],'<polyline')!==false;});
test('dataviz_preview_bar_chart',array('labels'=>array('Jan','Feb','Mar'),'series'=>array(array('name'=>'Sales','values'=>array(1,3,2),'unit'=>'EUR'),array('name'=>'Cost','values'=>array(1,1,1),'unit'=>'EUR'))),static function($r){return substr_count($r['svg'],'<rect')===6;});
test('dataviz_preview_scatter_chart',array('points'=>array(array(1,2),array(2,4))),static function($r){return substr_count($r['svg'],'<circle')===2;});
test('dataviz_preview_stacked_chart',array('labels'=>array('Jan','Feb','Mar'),'series'=>array(array('name'=>'Sales','values'=>array(1,3,2),'unit'=>'EUR'),array('name'=>'Cost','values'=>array(1,1,1),'unit'=>'EUR'))),static function($r){return substr_count($r['svg'],'<rect')===6;});
test('dataviz_preview_doughnut_chart',array('labels'=>array('Jan','Feb','Mar'),'values'=>array(1,3,2)),static function($r){return substr_count($r['svg'],'stroke-dasharray')===3;});
test('dataviz_preview_data_table',array('headers'=>array('Name'),'rows'=>array(array('<img src=x>'))),static function($r){return strpos($r['html'],'&lt;img')!==false;});
test('dataviz_preview_accessible_chart_summary',array('labels'=>array('Jan','Feb','Mar'),'series'=>array(array('name'=>'Sales','values'=>array(1,3,2),'unit'=>'EUR'),array('name'=>'Cost','values'=>array(1,1,1),'unit'=>'EUR'))),static function($r){return $r['series'][0]['max_label']==='Feb';});
test('dataviz_validate_chart_label_units',array('labels'=>array('Jan','Feb','Mar'),'series'=>array(array('name'=>'Sales','values'=>array(1,3,2),'unit'=>'EUR'),array('name'=>'Weight','values'=>array(1,2,3),'unit'=>'kg'))),static function($r){return !$r['single_unit']&&count($r['units'])===2;});
test('assetbuild_detect_circular_module_imports',array('graph'=>array('main.js'=>array('a.js'),'a.js'=>array('main.js','missing.js'))),static function($r){return count($r['cycles'])===1;});
test('assetbuild_detect_unresolved_imports',array('graph'=>array('main.js'=>array('a.js'),'a.js'=>array('main.js','missing.js')),'external'=>array()),static function($r){return $r['unresolved'][0]['missing']==='missing.js';});
test('assetbuild_preview_content_hash_filenames',array('assets'=>array('main.js'=>'alert(1)')),static function($r){return preg_match('/^main\.[0-9a-f]{12}\.js$/D',$r['mapping']['main.js']['filename'])===1;});
test('assetbuild_preview_asset_dependency_manifest',array('graph'=>array('main.js'=>array('a.js'),'a.js'=>array())),static function($r){return $r['load_order']===array('a.js','main.js');});
test('assetbuild_validate_asset_public_paths',array('paths'=>array('/assets/main.js','//evil.test/x','/../secret')),static function($r){return $r['invalid_indices']===array(1,2);});
test('assetbuild_export_bundle_analysis',array('graph'=>array('main.js'=>array('a.js'),'a.js'=>array()),'sizes'=>array('main.js'=>20,'a.js'=>30)),static function($r){return $r['known_bytes']===50&&!$r['bundler_executed'];});
test('semanticlocal_validate_embedding_input_limits',array('text'=>'Österreich','max_chars'=>5),static function($r){return $r['characters']===10&&!$r['within_limit'];});
test('semanticlocal_preview_content_chunking',array('text'=>'abcdefghij','chunk_chars'=>5,'overlap_chars'=>2),static function($r){return $r['chunks'][1]['text']==='defgh';});
test('semanticlocal_preview_heading_aware_chunking',array('text'=>'# Intro
Hello
## End
Bye','chunk_chars'=>20,'overlap_chars'=>0),static function($r){return count($r['chunks'])===2&&$r['chunks'][1]['heading']==='End';});
test('semanticlocal_compare_chunk_overlap_settings',array('text'=>'abcdefghij','chunk_chars'=>5,'first_overlap'=>0,'second_overlap'=>2),static function($r){return $r['settings'][1]['duplicated_characters']>0;});
test('design_generate_fluid_typography',array('min_px'=>16,'max_px'=>32,'min_viewport'=>320,'max_viewport'=>1280),static function($r){return strpos($r['css'],'clamp(1rem')===0;});
test('design_create_css_grid_system',array('class_name'=>'tfv-grid','columns'=>4,'gap_px'=>24,'breakpoint_px'=>768),static function($r){return strpos($r['css'],'repeat(4, minmax(0, 1fr))')!==false;});
test('staticweb_preview_static_url_rewrite',array('routes'=>array('/','/about/'),'mode'=>'directory'),static function($r){return $r['mapping']['/about/']==='about/index.html';});
test('staticweb_validate_static_relative_links',array('source'=>'about/index.html','links'=>array('../index.html','missing.html','#top'),'files'=>array('index.html','about/index.html')),static function($r){return $r['links'][0]['status']==='present'&&$r['links'][1]['status']==='missing';});
test('staticweb_validate_static_external_links',array('urls'=>array('https://example.com/','javascript:alert(1)','https://a:b@example.com/')),static function($r){return $r['invalid_indices']===array(1,2);});
test('staticweb_validate_static_canonical_urls',array('canonicals'=>array('/a/'=>'https://example.com/a/','/b/'=>'https://example.com/a/'),'host'=>'example.com'),static function($r){return $r['repeated_targets']===array('https://example.com/a/');});
test('csvdata_export_rejected_rows',array('csv'=>'name,price,sku
Tea,2,A
Coffee,3,A
,4,B
','rows'=>array(4)),static function($r){return $r['records']===1&&strpos($r['csv'],',4,B')!==false;});
echo json_encode(array("tools"=>$total,"passed"=>$passed,"failed"=>$failed))."\n";exit($failed?1:0);
