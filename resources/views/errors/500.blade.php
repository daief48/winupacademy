{{-- Standalone on purpose: must render even when the database or session is the thing that failed. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Something went wrong | {{ config('app.name') }}</title>
    <style>
        body{margin:0;min-height:100vh;display:grid;place-items:center;background:radial-gradient(60% 55% at 88% 0%,rgba(34,211,238,.28),transparent 62%),linear-gradient(160deg,#051b3e,#082a5e 50%,#0b4fb8 125%);color:#cbd5e1;font-family:system-ui,'Segoe UI','Noto Sans Bengali',sans-serif;text-align:center;padding:1.5rem}
        h1{color:#fff;margin:.5rem 0;font-weight:800;letter-spacing:-.02em}.code{font-size:5rem;font-weight:800;margin:0;background:linear-gradient(100deg,#fff,#5cb3ff);-webkit-background-clip:text;background-clip:text;color:transparent}
        a{display:inline-block;margin-top:1.5rem;background:#f5b301;color:#051b3e;padding:.85rem 1.8rem;border-radius:999px;text-decoration:none;font-weight:700}
        a:focus-visible{outline:3px solid #67e8f9;outline-offset:3px}
    </style>
</head>
<body>
    <main>
        <p class="code">500</p>
        <h1>Something went wrong</h1>
        <p>We hit an unexpected problem on our side. Please try again in a moment.</p>
        <a href="{{ url('/') }}">Back to home</a>
    </main>
</body>
</html>
