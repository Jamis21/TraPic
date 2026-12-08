"""Train the TraPic sign classifier (YOLOv8-cls). Run on Google Colab (free GPU) or your PC.

Folder layout BEFORE running (folder names = slug in the `signs` table):
    raw/stop/*.jpg   raw/yield/*.jpg   raw/red-light/*.jpg   ...
Usage:
    pip install ultralytics
    python train.py            # splits raw/ -> dataset/, trains, copies best.pt to ../model/best.pt
"""
import random
import shutil
from pathlib import Path

from ultralytics import YOLO

RAW, DS = Path("raw"), Path("dataset")
EXT = {".jpg", ".jpeg", ".png", ".webp"}
random.seed(42)

if DS.exists():
    shutil.rmtree(DS)
for cls in sorted(p for p in RAW.iterdir() if p.is_dir()):
    imgs = [f for f in cls.iterdir() if f.suffix.lower() in EXT]
    random.shuffle(imgs)
    cut = max(1, int(len(imgs) * 0.8))
    for split, files in (("train", imgs[:cut]), ("val", imgs[cut:] or imgs[:1])):
        out = DS / split / cls.name
        out.mkdir(parents=True, exist_ok=True)
        for f in files:
            shutil.copy(f, out / f.name)
    print(f"{cls.name}: {len(imgs)} images")

model = YOLO("yolov8n-cls.pt")
model.train(data=str(DS), epochs=30, imgsz=224, batch=32, project="runs", name="trapic", exist_ok=True)

best = Path("runs/trapic/weights/best.pt")
target = Path("../model/best.pt")
target.parent.mkdir(parents=True, exist_ok=True)
shutil.copy(best, target)
print("Done ->", target.resolve())
