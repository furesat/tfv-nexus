#!/usr/bin/env python3
"""Studio 2.3 Visual-First: real artboard provenance + screenshot audit. No image generation/browser claims."""
import argparse, hashlib, json, sys, datetime
from pathlib import Path

def stamp(): return datetime.datetime.now(datetime.timezone.utc).isoformat()
def sha(path): return hashlib.sha256(Path(path).read_bytes()).hexdigest()
def read(path): return json.loads(Path(path).read_text(encoding="utf8"))
def write(path,obj):
    p=Path(path);p.parent.mkdir(parents=True,exist_ok=True)
    p.write_text(json.dumps(obj,ensure_ascii=False,indent=2)+"\n",encoding="utf8")
def file(project): return Path(project).resolve()/"visual-first"/"visual-first.json"
def checked(project):
    p=file(project)
    if not p.exists(): raise ValueError("Visual-first manifest missing: run init after choosing direction.")
    data=read(p); plan=Path(data["plan"])
    if not plan.is_file() or sha(plan)!=data["plan_sha256"]:
        raise ValueError("Design plan changed or missing: reference must be regenerated.")
    if not any(d.get("id")==data["direction"] for d in read(plan).get("directions",[])):
        raise ValueError("Chosen direction no longer valid.")
    return data
def emit(out,rc=0):
    print(json.dumps(out,ensure_ascii=False,indent=2)); return rc
def main():
    ap=argparse.ArgumentParser()
    sub=ap.add_subparsers(dest="action",required=True)
    init=sub.add_parser("init");init.add_argument("--plan",required=True);init.add_argument("--project",required=True)
    attach=sub.add_parser("attach");attach.add_argument("--project",required=True);attach.add_argument("--reference",required=True);attach.add_argument("--source",choices=("image_gen","human_upload","licensed_mockup"),required=True)
    gate=sub.add_parser("gate");gate.add_argument("--project",required=True);gate.add_argument("--phase",choices=("build","release"),required=True);gate.add_argument("--require-human",action="store_true")
    compare=sub.add_parser("compare");compare.add_argument("--project",required=True);compare.add_argument("--actual",required=True)
    review=sub.add_parser("review");review.add_argument("--project",required=True);review.add_argument("--decision",choices=("approve","revise"),required=True);review.add_argument("--notes",required=True)
    status=sub.add_parser("status");status.add_argument("--project",required=True)
    a=ap.parse_args()
    try:
        if a.action=="init":
            p=Path(a.plan).resolve(); plan=read(p)
            from design_plan import validate
            errors,_=validate(plan)
            if errors: raise ValueError("Design plan invalid: "+"; ".join(errors[:6]))
            chosen=(plan.get("selection") or {}).get("chosen")
            direction=next((d for d in plan.get("directions",[]) if d.get("id")==chosen),None)
            if not direction: raise ValueError("Choose a valid direction before rendering.")
            dest=file(a.project)
            if dest.exists(): raise ValueError("Existing visual-first evidence cannot be silently overwritten.")
            prompt=dest.parent/"generate-desktop.txt"
            prompt.parent.mkdir(parents=True,exist_ok=True)
            prompt.write_text("Create a realistic 1440x900 website UI artboard for the CHOSEN direction; design-first, not browser chrome.\n"+
                "Brief: "+str((plan.get("task") or {}).get("brief",""))+"\n"+
                "Direction: "+str(direction.get("thesis",""))+"\n"+
                "Axes: "+json.dumps(direction.get("axes",{}),ensure_ascii=False)+"\n"+
                "Scene order: "+json.dumps(direction.get("reading_path",[]),ensure_ascii=False)+"\n"+
                "Preserve meaningful first visitor decision and proof. No invented claims/prices. No generic card rows.\n"+
                "This is a VISUAL reference; implement as real responsive code, not raster wallpaper.\n",encoding="utf8")
            write(dest,{"schema":"visual-first/1.0","plan":str(p),"plan_sha256":sha(p),"direction":chosen,
                "prompt":str(prompt),"reference":None,"reference_sha256":None,"reference_source":None,
                "actual":None,"audit":None,"review":None,"stage":"AWAITING_REFERENCE","created_at":stamp()})
            return emit({"status":"CREATED","prompt":str(prompt),"gate":"BLOCKED_UNTIL_REAL_IMAGE"})
        m=checked(a.project)
        if a.action=="attach":
            p=Path(a.reference).resolve()
            if not p.is_file(): raise ValueError("Reference image not found. A text prompt is NOT an image.")
            from PIL import Image
            with Image.open(p) as im:
                im.verify()
            with Image.open(p) as im:
                if min(im.size)<320: raise ValueError("Artboard too small.")
                dims=list(im.size)
            m.update(reference=str(p),reference_sha256=sha(p),reference_source=a.source,
                size=dims,audit=None,review=None,stage="REFERENCE_READY")
            write(file(a.project),m);return emit({"status":"ATTACHED","sha256":m["reference_sha256"],"dimensions":dims})
        if a.action=="gate":
            errors=[]
            if not m.get("reference") or not Path(m["reference"]).is_file():errors.append("MISSING_REAL_REFERENCE")
            elif sha(m["reference"])!=m["reference_sha256"]:errors.append("REFERENCE_CHANGED")
            if a.phase=="release":
                if not m.get("audit"):errors.append("MISSING_BROWSER_SCREENSHOT_COMPARISON")
                if a.require_human and (not m.get("review") or m["review"]["decision"]!="approve"):errors.append("MISSING_REVIEW")
            return emit({"status":"BLOCKED" if errors else "PASS","errors":errors,
                "limits":"Pixel similarity cannot prove accessible or functional UX."},2 if errors else 0)
        if a.action=="compare":
            if not m.get("reference") or not Path(m["reference"]).is_file():raise ValueError("Reference missing.")
            if sha(m["reference"])!=m["reference_sha256"]:raise ValueError("Reference changed.")
            p=Path(a.actual).resolve()
            if not p.is_file():raise ValueError("No real browser screenshot was supplied.")
            from PIL import Image, ImageChops, ImageStat
            with Image.open(m["reference"]) as r, Image.open(p) as b:
                r=r.convert("RGB");b=b.convert("RGB")
                same_size=r.size==b.size;w=min(r.width,b.width);h=min(r.height,b.height)
                r=r.crop((0,0,w,h));b=b.crop((0,0,w,h))
                d=ImageChops.difference(r,b)
                delta=sum(ImageStat.Stat(d).mean)/3/255
                low_delta=sum(ImageStat.Stat(ImageChops.difference(
                    r.resize((16,16)),b.resize((16,16)))).mean)/3/255
                destination=file(a.project).parent
                d.save(destination/"diff-desktop.png")
                Image.blend(r,b,.5).save(destination/"overlay-desktop.png")
            m["actual"]=str(p)
            m["audit"]={"status":"REVIEW_REQUIRED","actual_sha256":sha(p),
              "dimensions_match":same_size,"mean_rgb_delta":round(delta,5),
              "composition_delta":round(low_delta,5),"suspicious_identical_files":sha(p)==m["reference_sha256"],
              "created_at":stamp(),"note":"Comparative diagnostics, NOT an automatic quality verdict."}
            m["review"]=None;m["stage"]="REVIEW_REQUIRED"
            write(file(a.project),m)
            write(destination/"comparison-desktop.json",m["audit"])
            return emit(m["audit"])
        if a.action=="review":
            if not m.get("audit"):raise ValueError("Capture and compare the site first.")
            if m["audit"]["suspicious_identical_files"] and a.decision=="approve":
                raise ValueError("Mockup and browser screenshot are identical files, cannot approve.")
            if len(a.notes.strip())<12:raise ValueError("Concrete review note required.")
            m["review"]={"decision":a.decision,"notes":a.notes.strip(),"at":stamp(),"basis":"DECLARED_REVIEW"}
            write(file(a.project),m)
            return emit({"status":"REVIEW_RECORDED","note":"Assertion is not independent human verification."})
        return emit(m)
    except (ValueError,OSError,ImportError,KeyError) as exc:
        print(json.dumps({"status":"ERROR","error":str(exc)}),file=sys.stderr)
        return 2
if __name__=="__main__":sys.exit(main())
