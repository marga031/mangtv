<!doctype html>
<html lang="en" @yield ('html-attributes')>
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="theme-color" content="#79502b" />
    <title>@yield ('title', 'Mang TV Laundry Shop')</title>
    @yield ('styles')
</head>
<body>
    @yield ('content')
    <script src="{{ asset('js/in-place-navigation.js') }}?v=2"></script>
    <script src="{{ asset('js/preserve-scroll.js') }}?v=2"></script>
    @yield ('scripts')
</body>
</html>
