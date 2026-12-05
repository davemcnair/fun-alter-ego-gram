{{-- Site nav; the current section's link is bold. Styled by .site-nav in resources/css/app.css (and the nav rules in target-show.css). --}}
@php
    $sections = [
        'targets' => 'Targets',
        'patterns' => 'Patterns',
        'words' => 'Words',
    ];
@endphp
<nav class="site-nav">
    @foreach ($sections as $section => $label)
        <a href="{{ route($section.'.index') }}">@if (request()->routeIs($section.'.*'))<strong>{{ $label }}</strong>@else{{ $label }}@endif</a>
    @endforeach
</nav>
