{{-- Standalone on purpose: must render even when the database or session is the thing that failed. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Something went wrong | {{ config('app.name') }}</title>
    <style>
        body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f8fafc;color:#334155;font-family:system-ui,'Segoe UI','Noto Sans Bengali',sans-serif;text-align:center;padding:1.5rem}
        h1{color:#082a5e;margin:.5rem 0}.code{font-size:4rem;font-weight:800;color:#1363df;margin:0}
        a{display:inline-block;margin-top:1.5rem;background:#1363df;color:#fff;padding:.7rem 1.4rem;border-radius:.5rem;text-decoration:none;font-weight:600}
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
