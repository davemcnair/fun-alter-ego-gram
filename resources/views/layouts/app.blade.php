{{-- Shared page shell: head, base CSS (resources/css/app.css) and the site nav.
     Pages set @section('title') and @section('content'), and may @push('styles') / @push('scripts'). --}}
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title')</title>
    @vite('resources/css/app.css')
    @stack('styles')
</head>
<body>
@include('layouts._nav')

@yield('content')

@stack('scripts')
</body>
</html>
