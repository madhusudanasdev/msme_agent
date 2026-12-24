<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Upload too large</title>
    <link rel="stylesheet" href="{{ asset('cash-flow.css') }}">
</head>
<body>
    <main class="card narrow spaced">
        <h1>Upload too large</h1>
        <p>The document was not saved. Choose a smaller PDF and try again.</p>
        <a href="{{ route('admin.scheme-documents.index') }}">Return to scheme documents</a>
    </main>
</body>
</html>
