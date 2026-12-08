<?php $active='upload'; $title='Upload / Scan'; require 'includes/header.php'; ?>
<h2>Upload or Capture Image</h2><small>Select an image from your device or use your camera.</small>
<div class="tabs"><button id="tabU" class="on">⬆ Upload Image</button><button id="tabC">Capture from Camera</button></div>
<div class="card">
  <div id="paneU"><div class="drop" id="drop"><div class="cam">📷</div><p><b>Drag and drop an image here</b></p><p>or</p>
    <button type="button" class="btn" id="choose">Choose File</button><input type="file" id="file" accept="image/jpeg,image/png,image/webp" hidden><p style="margin-top:16px">(JPG, PNG, WEBP)</p></div></div>
  <div id="paneC" hidden><video id="video" autoplay playsinline muted></video><p><button type="button" class="btn" id="snap">📸 Capture</button></p></div>
  <div style="text-align:center"><img id="preview" hidden alt="preview"><p id="status"></p>
    <p id="locationStatus" style="max-width:520px;margin:6px auto;color:#555">📍 Your current upload location will be requested when you click Recognize.</p>
    <button type="button" class="btn" id="go" hidden>Recognize</button></div>
  <p style="text-align:center">Supported formats: JPG, PNG, WEBP. Max size: 5MB</p>
</div>
<script src="assets/js/recognize.js?v=2"></script>
<?php require 'includes/footer.php'; ?>
