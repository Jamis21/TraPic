// TraPic upload / camera page.
// Sends the selected or captured image to api/scan.php for YOLO recognition.
const $ = id => document.getElementById(id);
let blob = null;
let previewUrl = null;
let stream = null;

function setStatus(message) {
  $('status').textContent = message;
}

function setImage(file) {
  if (!file) return;
  if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
    blob = null;
    $('go').hidden = true;
    setStatus('Please choose a JPG, PNG, or WEBP image.');
    return;
  }
  if (file.size > 5 * 1024 * 1024) {
    blob = null;
    $('go').hidden = true;
    setStatus('File too large (maximum 5MB).');
    return;
  }
  blob = file;
  if (previewUrl) URL.revokeObjectURL(previewUrl);
  previewUrl = URL.createObjectURL(file);
  $('preview').src = previewUrl;
  $('preview').hidden = false;
  $('go').hidden = false;
  $('go').disabled = false;
  setStatus('');
}

$('choose').addEventListener('click', () => $('file').click());
$('file').addEventListener('change', event => setImage(event.target.files[0]));

const drop = $('drop');
['dragover', 'dragenter'].forEach(type => drop.addEventListener(type, event => {
  event.preventDefault();
  drop.classList.add('over');
}));
['dragleave', 'drop'].forEach(type => drop.addEventListener(type, event => {
  event.preventDefault();
  drop.classList.remove('over');
}));
drop.addEventListener('drop', event => setImage(event.dataTransfer.files[0]));

function stopCamera() {
  if (stream) {
    stream.getTracks().forEach(track => track.stop());
    stream = null;
  }
  $('video').srcObject = null;
}

$('tabC').addEventListener('click', async () => {
  $('tabC').classList.add('on');
  $('tabU').classList.remove('on');
  $('paneU').hidden = true;
  $('paneC').hidden = false;
  if (!navigator.mediaDevices?.getUserMedia) {
    setStatus('Camera access requires HTTPS or localhost. Use Upload Image instead.');
    return;
  }
  try {
    stopCamera();
    stream = await navigator.mediaDevices.getUserMedia({video: {facingMode: {ideal: 'environment'}}, audio: false});
    $('video').srcObject = stream;
    await $('video').play();
    setStatus('');
  } catch (error) {
    setStatus('Camera permission was denied or the camera is unavailable. Use Upload Image instead.');
  }
});

$('tabU').addEventListener('click', () => {
  $('tabU').classList.add('on');
  $('tabC').classList.remove('on');
  $('paneC').hidden = true;
  $('paneU').hidden = false;
  stopCamera();
});

$('snap').addEventListener('click', () => {
  const video = $('video');
  if (!video.videoWidth || !video.videoHeight) {
    setStatus('Wait for the camera preview, then capture again.');
    return;
  }
  const canvas = document.createElement('canvas');
  canvas.width = video.videoWidth;
  canvas.height = video.videoHeight;
  canvas.getContext('2d').drawImage(video, 0, 0);
  canvas.toBlob(file => {
    if (file) setImage(new File([file], 'camera-capture.jpg', {type: 'image/jpeg'}));
    else setStatus('Could not capture the image. Please try again.');
  }, 'image/jpeg', 0.92);
});

function getUploadCoordinates() {
  return new Promise((resolve, reject) => {
    if (!navigator.geolocation) {
      reject(new Error('This browser does not support location access.'));
      return;
    }
    navigator.geolocation.getCurrentPosition(
      position => resolve(position.coords),
      error => {
        const messages = {
          1: 'Location permission was denied. Allow location access in your browser and try again.',
          2: 'Your current location is unavailable. Check your device location settings and try again.',
          3: 'Getting your location took too long. Please try again.'
        };
        reject(new Error(messages[error.code] || 'Could not get your current location.'));
      },
      { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 }
    );
  });
}

$('go').addEventListener('click', async () => {
  if (!blob) return;
  $('go').disabled = true;
  setStatus('Getting your current upload location...');
  $('locationStatus').textContent = '📍 Waiting for location permission...';

  try {
    const coords = await getUploadCoordinates();
    const form = new FormData();
    form.append('image', blob, blob.name || 'scan.jpg');
    form.append('latitude', String(coords.latitude));
    form.append('longitude', String(coords.longitude));
    form.append('accuracy', String(coords.accuracy || ''));
    setStatus('Location found. Recognizing image... Please wait.');

    const response = await fetch('api/scan.php', {method: 'POST', body: form, credentials: 'same-origin'});
    const result = await response.json();
    if (response.ok && result.id) {
      stopCamera();
      window.location.href = 'result.php?id=' + encodeURIComponent(result.id);
      return;
    }
    setStatus(result.error || 'Recognition failed. Please try again.');
  } catch (error) {
    setStatus(error.message || 'Network error. Check your connection and try again.');
    $('locationStatus').textContent = '📍 Location is required to save the scan location.';
  }
  $('go').disabled = false;
});

window.addEventListener('beforeunload', () => {
  stopCamera();
  if (previewUrl) URL.revokeObjectURL(previewUrl);
});
