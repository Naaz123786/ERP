<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Logging out…</title></head>
<body onload="document.getElementById('f').submit()" style="background:#F4F7FE;display:flex;justify-content:center;align-items:center;height:100vh;margin:0;">
  <form id="f" method="POST" action="{{ route('logout') }}">@csrf<noscript><button type="submit">Log out</button></noscript></form>
  <h3 style="color:#001a40;font-family:sans-serif;">Signing out securely...</h3>
</body>
</html>
