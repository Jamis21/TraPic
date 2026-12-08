# TraPic + Python recognition

Browser -> api/scan.php -> Python service (python-api/) -> result saved in MySQL -> result.php

## Files in this package (copy into your trapic-v1 folder, replace when asked)
- docker-compose.yml        (adds the `python` service)
- python-api/               (NEW: app.py, Dockerfile, requirements.txt, train.py)
- api/scan.php              (now calls the Python service)
- assets/js/recognize.js    (TensorFlow.js removed)
- upload.php                (TensorFlow.js <script> tags removed)

## Run
    docker compose up -d --build
First build takes several minutes (PyTorch download). Check http://localhost:5000/health
Without a model it already detects red/yellow/green lights by colour.

## Train the model (Google Colab or your PC)
1. Make python-api/raw/<slug>/ folders (stop, yield, no-entry, ... red-light, yellow-light, green-light)
   with 50-200 photos each. Folder names must equal the `slug` in the `signs` table.
2. cd python-api && pip install ultralytics && python train.py
3. It creates model/best.pt  ->  docker compose restart python

## Training with Philippine datasets (detection model, recommended)
1. Roboflow Universe (free account) -> search "Philippine Traffic Sign" (e.g. Ateneo CSCI11803, Johns Workspace)
   -> Download Dataset -> **YOLOv8** -> download zip. Do the same for a traffic light dataset.
2. Open `python-api/TraPic_Train_Colab.ipynb` in Google Colab (T4 GPU), upload `train_detect.py` + the zips, run the cells.
3. Check the class-mapping report; classes with 0 boxes need another dataset or your own photos.
4. Download `best.pt` -> put in `model/best.pt` -> `docker compose restart python`.
Make sure each dataset's license allows use and cite it in your paper/documentation.
