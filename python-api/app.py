"""TraPic recognition service (Python / Flask).

POST /predict   multipart form, field "image"
  -> {"label": "stop", "confidence": 93.4, "source": "model"}
  -> label is "" when nothing was recognized.

Model: a YOLOv8 .pt file at MODEL_PATH (default /models/best.pt).
Works with a classification model (yolov8n-cls) or a detection model (yolov8n).
Class names MUST equal the `slug` column in the `signs` table (stop, yield, red-light, ...).
If there is no model file yet, a colour-based detector still recognizes lit traffic lights.
"""
import io
import os

import numpy as np
from flask import Flask, jsonify, request
from PIL import Image

app = Flask(__name__)

MODEL_PATH = os.environ.get("MODEL_PATH", "/models/best.pt")
COLOR_FALLBACK = os.environ.get("COLOR_FALLBACK", "1") == "1"  # shape-checked lamp detector, used when the model finds nothing
CONF_MIN = float(os.environ.get("CONF_MIN", "0.60"))  # below this = "not recognized"
model = None


def load_model():
    global model
    if not os.path.exists(MODEL_PATH):
        print(f"[trapic] no model at {MODEL_PATH} -> colour detector only", flush=True)
        return
    try:
        from ultralytics import YOLO
        model = YOLO(MODEL_PATH)
        print(f"[trapic] model loaded: {MODEL_PATH} classes={list(model.names.values())}", flush=True)
    except Exception as exc:
        model = None
        print(f"[trapic] model could not be loaded ({exc}); using colour fallback if available", flush=True)


load_model()


def predict_model(img):
    """Returns (label, confidence 0-1) or (None, 0)."""
    r = model.predict(img, verbose=False)[0]
    if r.probs is not None:                      # classification model
        i = int(r.probs.top1)
        return r.names[i], float(r.probs.top1conf)
    if r.boxes is not None and len(r.boxes) > 0:  # detection model: take most confident box
        j = int(r.boxes.conf.argmax())
        return r.names[int(r.boxes.cls[j])], float(r.boxes.conf[j])
    return None, 0.0


def detect_light(img):
    """Fallback for lit traffic lamps. A lamp is a FILLED, roundish, bright blob with a dark housing around it.
    Red sign borders (hollow triangles/rings) fail the shape test, so they are not mistaken for red lights."""
    import cv2
    w = 320
    h = max(1, round(w * img.height / img.width))
    rgb = np.asarray(img.resize((w, h)).convert("RGB"))
    hsv = cv2.cvtColor(rgb, cv2.COLOR_RGB2HSV)
    hue = hsv[..., 0].astype(np.float32) * 2.0           # 0..360
    sat = hsv[..., 1].astype(np.float32) / 255.0
    val = hsv[..., 2].astype(np.float32) / 255.0
    lit = (val >= 0.75) & (sat >= 0.45)
    masks = {
        "red": lit & ((hue < 18) | (hue > 345)),
        "yellow": lit & (hue > 30) & (hue < 68),
        "green": lit & (hue > 95) & (hue < 175),
    }
    gray = val
    best, best_score = None, 0.0
    for name, m in masks.items():
        m8 = cv2.morphologyEx(m.astype(np.uint8), cv2.MORPH_CLOSE, np.ones((3, 3), np.uint8))
        n, _, stats, _ = cv2.connectedComponentsWithStats(m8, connectivity=8)
        for i in range(1, n):
            x, y, bw, bh, area = stats[i]
            frac = area / float(w * h)
            if not (0.0015 <= frac <= 0.20) or area < 25:
                continue
            fill = area / float(bw * bh)                     # disc ~0.78, ring/triangle border << 0.6
            aspect = bw / float(bh)
            if fill < 0.60 or not (0.7 <= aspect <= 1.4):
                continue
            pad = max(bw, bh) // 2 + 2                       # ring of pixels around the blob: housing must be dark
            y0, y1, x0, x1 = max(0, y - pad), min(h, y + bh + pad), max(0, x - pad), min(w, x + bw + pad)
            box = gray[y0:y1, x0:x1].copy()
            inner = m8[y0:y1, x0:x1] > 0
            around = box[~inner]
            if around.size == 0 or float(np.median(around)) > 0.45:
                continue
            score = area * fill
            if score > best_score:
                best, best_score = name, score
    if best is None:
        return None, 0.0
    return best + "-light", 0.80


@app.get("/health")
def health():
    return jsonify(status="ok", model_loaded=model is not None)


@app.post("/predict")
def predict():
    f = request.files.get("image")
    if not f:
        return jsonify(error="No image"), 400
    try:
        img = Image.open(io.BytesIO(f.read())).convert("RGB")
    except Exception:
        return jsonify(error="Invalid image"), 400

    label, conf, source = None, 0.0, "none"
    if model is not None:
        try:
            label, conf = predict_model(img)
            source = "model"
            if conf < CONF_MIN:
                label, conf = None, 0.0
        except Exception as exc:
            print(f"[trapic] inference failed: {exc}", flush=True)
            label, conf, source = None, 0.0, "none"
    if label == "other-sign":  # a sign we know nothing about -> "not recognized", no colour fallback
        return jsonify(label="", confidence=0, source="model")
    if label is None and (model is None or COLOR_FALLBACK):
        label, conf = detect_light(img)
        source = "color" if label else "none"

    return jsonify(label=label or "", confidence=round(conf * 100, 1), source=source)