#!/usr/bin/env python3
"""Evidence linkage and truth hygiene checks. NOT vision validation or copyright check."""
import argparse,json,sys
from pathlib import Path
ALLOWED={"OBSERVED","INFERRED","VERIFIED_EXTERNAL","UNKNOWN"}

def verify(d):
    errors=[];warn=[]
    photos=d.get("photos",[]); claims=d.get("claims",[])
    ids=[p.get("id") for p in photos]
    if not ids or len(ids)!=len(set(ids)):errors.append("photo ids must be present and unique")
    valid=set(ids)
    for p in photos:
        if not p.get('file') or not p.get('observed'):
            errors.append(f"photo {p.get('id')} must include filename and observations")
    claim_ids=[]
    for c in claims:
        cid=c.get('id','<missing>');claim_ids.append(cid)
        status=c.get('status')
        if status not in ALLOWED:errors.append(f"{cid}: invalid status {status}")
        unknown=set(c.get('evidence_ids',[]))-valid
        if unknown:errors.append(f"{cid}: unknown photo refs {sorted(unknown)}")
        if status=='OBSERVED' and not c.get('evidence_ids'):
            errors.append(f"{cid}: observed claims require at least one photo reference")
        if status=='VERIFIED_EXTERNAL' and not str(c.get('external_url','')).startswith('https://'):
            errors.append(f"{cid}: external verification requires actual https first-party URL")
        if status in {'UNKNOWN','INFERRED'} and c.get('publish_as_operational_fact'):
            errors.append(f"{cid}: uncertain claims cannot be published as operational fact")
    if len(claim_ids)!=len(set(claim_ids)):errors.append('claim IDs must be unique')
    for scene in d.get('scene_evidence',[]):
        invalid=set(scene.get('photo_ids',[]))-valid
        if invalid:errors.append(f"scene {scene.get('scene')} invalid photo refs {sorted(invalid)}")
        if not scene.get('distinct_design_detail'):
            errors.append(f"scene {scene.get('scene')} missing distinct design detail")
    if d.get('booking_mode')=='LIVE' and not d.get('verified_booking_integration'):
        errors.append('LIVE booking requires explicit verified provider/integration evidence')
    if d.get('verified_hotel_rates') is False and d.get('booking_mode')=='LIVE':
        errors.append('cannot claim verified live booking with unverified room rates')
    if len({s.get('distinct_design_detail') for s in d.get('scene_evidence',[])})<min(5,len(photos)):
        warn.append('fewer than five distinct photo-to-UI conversions; review all assets')
    return errors,warn

def main():
    ap=argparse.ArgumentParser();ap.add_argument('--input',required=True); a=ap.parse_args()
    d=json.loads(Path(a.input).read_text(encoding='utf-8'))
    errors,warn=verify(d)
    for e in errors:print('FAIL',e)
    for w in warn:print('NOTE',w)
    print(f"{'FAIL' if errors else 'PASS'}: {len(d.get('photos',[]))} photos, {len(d.get('claims',[]))} claims, {len(d.get('scene_evidence',[]))} scenes")
    return int(bool(errors))
if __name__=='__main__':sys.exit(main())
