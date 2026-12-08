<?php require_once 'includes/bootstrap.php'; ?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>TraPic</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="assets/css/style.css"></head>
<body><div class="authbg">
<div class="nav"><a href="index.php">TraPic</a><div class="links"><a href="#">Home</a><a href="#about">About</a><a href="#features">Features</a><a href="#contact">Contact</a>
<?php if(user()): ?><a class="btn white" href="dashboard.php">Dashboard</a><?php else: ?><a class="btn white" href="login.php">Login</a><a class="btn" href="register.php">Register</a><?php endif; ?></div></div>
<div class="hero" id="about"><h1>Scan. Learn. Drive Safer.</h1><p>AI-powered traffic sign and light recognition system with a community for safer roads.</p>
<div class="btns"><a class="btn" href="<?= user()?'upload.php':'register.php' ?>">Get Started</a><a class="btn white" href="#features">Learn More</a></div></div>
<div class="features" id="features"><div><i>🔎</i><b>Recognize</b>Traffic Signs &amp; Lights</div><div><i>ℹ️</i><b>Get Information</b>and Warnings</div><div><i>💬</i><b>Share &amp; Discuss</b>with the Community</div><div><i>👥</i><b>Build Safer</b>Roads Together</div></div>
</div><span id="contact"></span></body></html>
