<?php
// Displays a saved invoice snapshot PNG with a manual "Download" button.
// The raw PNG file itself is never opened directly from the WhatsApp
// message anymore — this page wraps it so there's always a clear,
// one-tap way to save the image on both mobile and desktop, without
// relying on browser-default behavior for opening image URLs (which
// varies by browser/OS and doesn't reliably trigger a download).

$file = basename($_GET['file'] ?? '');

// Only allow filenames matching the exact pattern this app generates
// (invoice_<id>_<timestamp>.png) — never allow this page to become a
// generic file server for arbitrary paths.
if (!preg_match('/^invoice_\d+_\d+\.png$/', $file)) {
    http_response_code(400);
    die('Invalid file.');
}

$path = __DIR__ . '/uploads/invoice_snapshots/' . $file;
if (!file_exists($path)) {
    http_response_code(404);
    die('Image not found.');
}

$publicSrc = 'uploads/invoice_snapshots/' . $file;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Invoice Image</title>
<style>
    body { background:#F4F7FE; font-family:-apple-system,'Segoe UI',Roboto,sans-serif; margin:0; padding:20px; display:flex; flex-direction:column; align-items:center; }
    .toolbar { width:100%; max-width:640px; display:flex; justify-content:flex-end; margin-bottom:14px; }
    .btn-download { background:#001a40; color:#fff; border:none; padding:12px 22px; border-radius:10px; font-weight:700; font-size:14.5px; cursor:pointer; display:inline-flex; align-items:center; gap:8px; text-decoration:none; }
    .btn-download:active { opacity:0.85; }
    .img-wrap { max-width:640px; width:100%; background:#fff; border-radius:12px; padding:10px; box-shadow:0 10px 30px rgba(0,26,64,.08); }
    .img-wrap img { width:100%; height:auto; display:block; border-radius:6px; }
</style>
</head>
<body>

<div class="toolbar">
    <a class="btn-download" href="<?php echo htmlspecialchars($publicSrc); ?>" download="<?php echo htmlspecialchars($file); ?>">⬇ Download</a>
</div>

<div class="img-wrap">
    <img src="<?php echo htmlspecialchars($publicSrc); ?>" alt="Invoice">
</div>

</body>
</html>
