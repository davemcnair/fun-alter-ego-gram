{{-- resources/views/targets/show.blade.php --}}
{{-- Behaviour lives in resources/js/target-show.js, styles in resources/css/target-show.css. --}}
@php
    $initial = [
        'targetId' => $dto->targetId,
        'name' => $dto->name,
        'matchedWords' => $dto->matchedWords,
        'wordToPhraseMap' => $dto->wordToPhraseMap,
        'wordUsageCounts' => $dto->wordUsageCounts,
        'patternsFilled' => $dto->patternsFilled->toArray(),
        'starred' => $dto->starred,
        'alterEgosCount' => $dto->alterEgosCount,
        'usedWordsCount' => $dto->usedWordsCount,
        'matchedWordsCount' => $dto->matchedWordsCount,
    ];
@endphp
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Search: {{ $dto->name }}</title>
    @vite(['resources/css/target-show.css', 'resources/js/target-show.js'])
</head>
<body x-data="targetApp({{ Js::from($initial) }})">
<nav>
    <a href="{{ route('targets.index') }}"><strong>Targets</strong></a>
    <a href="{{ route('patterns.index') }}">Patterns</a>
    <a href="{{ route('words.index') }}">Words</a>
</nav>

<div class="container target-show">
    <h1>Alter Egos for: {{ $dto->name }}</h1>

    <div class="card">
        <div class="stats-grid">
            <div>
                <div class="patterns-row">
                    Patterns searched: <strong>{{ $dto->patternsFilledCount }}</strong> / <strong>{{ $dto->patternsCount }}</strong>
                    in <span class="tag">{{ $dto->elapsed }}s</span>
                </div>
            </div>
        </div>
    </div>

    <div class="target-show-layout" :class="explorerOn ? 'is-explorer' : 'is-filter'">
        <div class="show-inventor">
            @include('targets.show._add_word_form')
        </div>
        <div class="show-matches">
            @include('targets.show._word_matches')
        </div>
        <div class="show-egos">
            @include('targets.show._alter_egos')
        </div>
        <div class="show-deferred">
            @include('targets.show._deferred_patterns')
        </div>
    </div>
</div>
</body>
</html>
