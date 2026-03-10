<?php
/**
 * NontonFilm — 404 Page
 */
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 — NontonFilm</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <style>
        .error-page { display:flex; flex-direction:column; align-items:center; justify-content:center; min-height:100vh; text-align:center; padding:40px; }
        .error-code { font-size:120px; font-weight:800; background:linear-gradient(135deg,#667eea,#764ba2); -webkit-background-clip:text; -webkit-text-fill-color:transparent; line-height:1; }
        .error-msg { font-size:20px; color:var(--text-secondary); margin:16px 0 32px; }
        .error-btn { padding:12px 32px; background:linear-gradient(135deg,#667eea,#764ba2); color:#fff; text-decoration:none; border-radius:12px; font-weight:600; transition:all .3s; }
        .error-btn:hover { transform:translateY(-2px); box-shadow:0 8px 25px rgba(102,126,234,.3); }
    </style>
</head>
<body>
    <div class="error-page">
        <div class="error-code">404</div>
        <p class="error-msg">This page doesn't exist. Go back to explore amazing content!</p>
        <a href="<?= BASE_URL ?>/" class="error-btn">Go Home</a>
    </div>
</body>
</html>
