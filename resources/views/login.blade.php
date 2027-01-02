<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign In | Talent Match</title>

    @vite(['resources/css/app.css', 'resources/js/login.js'])
</head>
<body>
    <div id="login-app"></div>
</body>
</html>