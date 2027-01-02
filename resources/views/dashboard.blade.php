<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>
        {{ auth()->user()->role === 'company'
            ? 'Recruiter Dashboard | Talent Match'
            : 'Talent Dashboard | Talent Match'
        }}
    </title>

    @vite([
        'resources/css/app.css',
        'resources/js/dashboard.js'
    ])
</head>
<body>

    @php
        $userData = auth()->user()->only([
            'id',
            'name',
            'username',
            'email',
            'role',
            'avatar'
        ]);
    @endphp

    <div
        id="dashboard-app"
        data-user='{{ json_encode($userData, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}'
    ></div>

</body>
</html>
