<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') — Admin</title>
@include('partials.favicon')
<script>try{document.documentElement.dataset.theme=localStorage.adminTheme||(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light')}catch(e){}</script>
<link rel="stylesheet" href="/css/admin.css?v={{ filemtime(public_path('css/admin.css')) }}">
<style>
body.auth{min-height:100vh;display:grid;place-items:center;margin:0;padding:24px;background:var(--bg)}
.auth-card{width:min(400px,100%);background:var(--card);border:1px solid var(--line);border-radius:16px;padding:32px;box-shadow:0 10px 40px rgba(0,0,0,.08)}
.auth-card h1{margin:0 0 4px;font-size:22px}
.auth-card .sub{margin:0 0 20px;color:var(--muted);font-size:14px}
.auth-card label{display:block;font-size:13px;font-weight:600;margin:0 0 14px}
.auth-card input.in{display:block;width:100%;margin-top:6px;box-sizing:border-box}
.auth-card .btn{width:100%;justify-content:center;padding:11px}
.auth-err{background:rgba(220,38,38,.1);color:#dc2626;border-radius:9px;padding:10px 12px;font-size:13px;margin-bottom:14px}
.auth-card .alt{display:block;text-align:center;margin-top:14px;font-size:13px;color:var(--muted)}
</style>
</head>
<body class="auth">
<div class="auth-card">
  @yield('card')
</div>
</body>
</html>
