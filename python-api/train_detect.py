"""TraPic detector training (YOLOv8n object detection) - run on Google Colab (free GPU).

1. Download Philippine traffic sign / traffic light datasets from Roboflow Universe
   (Download Dataset -> format "YOLOv8" -> "download zip"), unzip each one into  datasets/<any-name>/
   (every folder must contain data.yaml). Or use --api-key + DATASETS below.
2. python train_detect.py            -> merges + maps class names to the `slug` values in the signs table,
                                        trains, copies best.pt to ../model/best.pt
   python train_detect.py --dry-run -> only merge and print the class report (no training)

Class names in each dataset are matched to slugs by KEYWORDS below. Anything not matched is dropped
(printed in the report) - edit KEYWORDS if a dataset uses different words.
"""
import argparse
import random
import re
import shutil
from pathlib import Path

import yaml

SLUGS = ["stop", "yield", "no-entry", "no-parking", "no-u-turn", "speed-limit", "no-jaywalking",
         "pedestrian-crossing", "school-zone", "slippery-road", "rotary",
         "red-light", "yellow-light", "green-light"]

# first match wins; patterns are matched against the lower-cased class name (separators -> spaces)
KEYWORDS = [
    ("no-u-turn", ["no u turn", "u turn", "uturn"]),
    ("no-entry", ["no entry", "do not enter", "dont enter", "wrong way"]),
    ("no-parking", ["no parking", "no stopping", "parking prohibited"]),
    ("no-jaywalking", ["jaywalk", "no pedestrian", "no crossing"]),
    ("school-zone", ["school", "children"]),
    ("pedestrian-crossing", ["pedestrian", "crosswalk", "cross walk", "crossing"]),
    ("slippery-road", ["slippery", "slippery when wet"]),
    ("speed-limit", ["speed", "maximum speed", "limit"]),
    ("rotary", ["rotary", "roundabout", "round about", "rotunda"]),
    ("yield", ["give way", "yield"]),
    ("stop", ["stop"]),
    ("red-light", ["red light", "redlight", "red"]),
    ("yellow-light", ["yellow light", "yellowlight", "yellow", "amber"]),
    ("green-light", ["green light", "greenlight", "green"]),
]

# Optional: Roboflow API download (needs `pip install roboflow` + free API key). (workspace, project, version)
DATASETS = [
    # ("johns-workspace-e3dzf", "philippine-traffic-sign-dataset-2-ykwa6-kgiii-uvayh", 1),
]


def norm(name):
    return re.sub(r"\s+", " ", re.sub(r"[_\-\.]+", " ", str(name).lower())).strip()


def map_name(name):
    n = norm(name)
    if n in {norm(s) for s in SLUGS}:
        return n.replace(" ", "-")
    for slug, pats in KEYWORDS:
        if any(p in n for p in pats):
            return slug
    return None


def class_names(yaml_path):
    d = yaml.safe_load(Path(yaml_path).read_text(encoding="utf-8"))
    names = d.get("names", [])
    if isinstance(names, dict):
        names = [names[k] for k in sorted(names, key=int)]
    return names


def collect(src, out, stats, sources):
    """Copy one YOLO-format dataset into `out`, rewriting class ids to our slug indices."""
    names = class_names(src / "data.yaml")
    idmap = {i: SLUGS.index(map_name(n)) for i, n in enumerate(names) if map_name(n)}
    for i, n in enumerate(names):
        stats["classes"].setdefault((src.name, n), map_name(n))
    for split in ("train", "valid", "val", "test"):
        imgdir, lbldir = src / split / "images", src / split / "labels"
        if not imgdir.is_dir():
            continue
        dest = "val" if split in ("valid", "val", "test") else "train"
        for img in imgdir.iterdir():
            if img.suffix.lower() not in {".jpg", ".jpeg", ".png", ".webp"}:
                continue
            lbl = lbldir / (img.stem + ".txt")
            if not lbl.exists():
                continue
            lines = []
            for ln in lbl.read_text().splitlines():
                p = ln.split()
                if len(p) >= 5 and p[0].isdigit() and int(p[0]) in idmap:
                    lines.append(" ".join([str(idmap[int(p[0])])] + p[1:]))
            if not lines:
                continue
            tag = f"{src.name}_{img.name}"
            (out / dest / "images").mkdir(parents=True, exist_ok=True)
            (out / dest / "labels").mkdir(parents=True, exist_ok=True)
            shutil.copy(img, out / dest / "images" / tag)
            (out / dest / "labels" / (Path(tag).stem + ".txt")).write_text("\n".join(lines))
            stats["images"][dest] += 1
            for ln in lines:
                stats["boxes"][SLUGS[int(ln.split()[0])]] = stats["boxes"].get(SLUGS[int(ln.split()[0])], 0) + 1


def build(root, out):
    if out.exists():
        shutil.rmtree(out)
    stats = {"classes": {}, "images": {"train": 0, "val": 0}, "boxes": {}}
    sources = sorted(p.parent for p in Path(root).glob("*/data.yaml"))
    if not sources:
        raise SystemExit(f"No datasets found: put Roboflow YOLOv8 exports in {root}/<name>/ (each with data.yaml)")
    for s in sources:
        collect(s, out, stats, sources)
    if stats["images"]["val"] == 0 and stats["images"]["train"] > 1:  # no val split given -> carve 15% off
        imgs = sorted((out / "train" / "images").iterdir())
        random.Random(42).shuffle(imgs)
        (out / "val" / "images").mkdir(parents=True, exist_ok=True)
        (out / "val" / "labels").mkdir(parents=True, exist_ok=True)
        for img in imgs[: max(1, len(imgs) // 7)]:
            lbl = out / "train" / "labels" / (img.stem + ".txt")
            shutil.move(str(img), out / "val" / "images" / img.name)
            shutil.move(str(lbl), out / "val" / "labels" / lbl.name)
    (out / "data.yaml").write_text(yaml.safe_dump(
        {"path": str(out.resolve()), "train": "train/images", "val": "val/images", "names": dict(enumerate(SLUGS))}))
    return stats


def report(stats):
    print("\n== class mapping (dataset, class -> slug) ==")
    for (ds, n), slug in sorted(stats["classes"].items()):
        print(f"  {ds:30s} {n:30s} -> {slug or 'DROPPED'}")
    print("\n== boxes per slug ==")
    for s in SLUGS:
        c = stats["boxes"].get(s, 0)
        print(f"  {s:22s} {c:6d} {'  <-- no data (add a dataset or fix KEYWORDS)' if c == 0 else ''}")
    print(f"\nimages: train={stats['images']['train']} val={stats['images']['val']}")


def download_api(key, root):
    from roboflow import Roboflow
    rf = Roboflow(api_key=key)
    for ws, proj, ver in DATASETS:
        rf.workspace(ws).project(proj).version(ver).download("yolov8", location=str(Path(root) / proj))


if __name__ == "__main__":
    ap = argparse.ArgumentParser()
    ap.add_argument("--datasets", default="datasets")
    ap.add_argument("--api-key")
    ap.add_argument("--epochs", type=int, default=60)
    ap.add_argument("--imgsz", type=int, default=640)
    ap.add_argument("--dry-run", action="store_true")
    a = ap.parse_args()

    if a.api_key and DATASETS:
        download_api(a.api_key, a.datasets)
    st = build(a.datasets, Path("merged"))
    report(st)
    if a.dry_run:
        raise SystemExit(0)

    from ultralytics import YOLO
    model = YOLO("yolov8n.pt")
    model.train(data="merged/data.yaml", epochs=a.epochs, imgsz=a.imgsz, batch=16, project="runs", name="trapic",
                exist_ok=True, patience=15)
    best = Path("runs/trapic/weights/best.pt")
    target = Path("../model/best.pt")
    target.parent.mkdir(parents=True, exist_ok=True)
    shutil.copy(best, target)
    print("Done ->", target.resolve())
