#!/usr/bin/env python3
from pathlib import Path
import json,sys,tempfile
root=Path(__file__).resolve().parents[1]
sys.path.insert(0,str(root/'scripts'))
from validate_typographic_composition import check_plan,check_html
j=json.loads((root/'examples/typographic-directions.json').read_text('utf-8'))
assert not check_plan(j)[0]
bad=json.loads(json.dumps(j))
bad['candidates'][1]['type_architecture']=bad['candidates'][0]['type_architecture']
assert check_plan(bad)[0]
bad=json.loads(json.dumps(j))
for c in bad['candidates']:c['type_architecture']='serif-led-classic';c['hero_driver']='text';c['font_family_count']=2;c['has_colored_italic_interruption']=True;c['uses_generic_mono_kickers']=True
assert len(check_plan(bad)[0])>=3
html_bad='<h1>DAĞDA <em>AZALAN</em> GÜRÜLTÜ</h1><h2>SEKİZ KAPI <em>SEKİZ HİKAYE</em></h2>'
assert check_html(html_bad)[0]
html_good='<h1>Her şey biraz daha sade.</h1><h2>Odalar</h2><h2>Hikâyemiz</h2>'
assert not check_html(html_good)[0]
eiswerk_fixture='<h1>DIE WELT <em>UNTEN</em></h1><h2>HIER OBEN <em>IST WENIGER</em> MEHR.</h2><h2>ACHT TÜREN <em>ACHTMAL ANKOMMEN</em></h2><h2>RAUS <em>INS ECHTE</em></h2><h2>DER WALD <em>KOMMT</em> ZU TISCH</h2><h2>WANN <em>KOMMST DU</em> HOCH?</h2>'
assert check_html(eiswerk_fixture)[0], 'EISWERK case must detect repeated type interruptions'
assert len(list((root/'references/extended-research').glob('*.md')))>=14
assert (root/'references/TYPOGRAPHY_IS_COMPOSITION.md').is_file()
print('PASS typography composition tests: 5 scenarios + 14 source records')
