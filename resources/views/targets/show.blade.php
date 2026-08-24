{{-- resources/views/targets/show.blade.php --}}
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Search: {{ $dto->name }}</title>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        body {
            font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: #f7fafc;
            color: #111827;
        }

        .container {
            max-width: 960px;
            margin: 0 auto;
            padding: 24px;
        }

        h1 {
            font-weight: 600;
            font-size: 24px;
            margin: 8px 0 16px;
        }

        .card {
            background: #fff;
            border-radius: 8px;
            padding: 16px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, .06);
            margin-bottom: 16px;
        }

        button {
            background: #2563eb;
            color: white;
            border: 0;
            border-radius: 6px;
            padding: 10px 14px;
            cursor: pointer;
        }

        button:hover {
            background: #1d4ed8;
        }

        .muted {
            color: #6b7280;
        }

        .tag {
            background: #eef2ff;
            color: #3730a3;
            padding: 2px 8px;
            border-radius: 9999px;
            font-size: 12px;
        }

        .tag-fun {
            background: #dcfce7;
            color: #065f46;
        }

        .tag-boring {
            background: #fef2f2;
            color: #991b1b;
        }

        .tag-ok {
            background: #fef3c7;
            color: #92400e;
        }

        ul {
            margin: 0;
            padding-left: 18px;
        }

        li {
            margin: 4px 0;
        }

        a.link {
            color: #2563eb;
            text-decoration: none;
        }

        .columns {
            display: grid;
            grid-template-columns: 1fr;
            gap: 16px;
        }

        @media (min-width: 900px) {
            .columns {
                grid-template-columns: 1fr 1fr;
            }
        }

        .highlight-fun {
            background: #fff3cd;
            color: #92400e;
            padding: 0 3px;
            border-radius: 3px;
        }

        .highlight-match {
            background: #dcfce7;
            color: #065f46;
            padding: 0 3px;
            border-radius: 3px;
            cursor: pointer;
        }

        .highlight-active {
            outline: 2px solid #10b981;
            box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.2) inset;
        }

        .filter-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #ecfeff;
            color: #0e7490;
            border: 1px solid #a5f3fc;
            border-radius: 9999px;
            padding: 2px 8px;
            font-size: 12px;
        }

        .filter-pill button {
            background: none;
            color: #0e7490;
            border: 0;
            cursor: pointer;
            padding: 0;
        }

        .star-btn {
            background: none;
            border: 0;
            font-size: 16px;
            cursor: pointer;
            color: #9ca3af;
            padding: 0 4px;
        }

        .star-btn.starred {
            color: #f59e0b;
        }

        .dragging-word {
            opacity: 0.6;
        }

        .drop-target {
            outline: 2px dashed #93c5fd;
        }

        .ph-block {
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .ph-part {
            display: inline-block;
            padding: 0 2px;
            cursor: grab;
        }

        .ph-part.dragging-word {
            opacity: 0.7;
        }

        .ph-sep {
            opacity: 0.6;
            user-select: none;
        }

        nav {
            background: #111827;
            color: #fff;
            padding: 8px 12px;
        }

        nav a {
            color: #fff;
            margin-right: 10px;
            text-decoration: none;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            align-items: center;
        }

        .patterns-row {
            margin-top: 6px;
        }

        .word-matches-header {
            margin-top: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .word-matches-toggle {
            margin-left: auto;
            font-weight: normal;
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 14px;
        }

        .words-table {
            width: 100%;
            border-collapse: collapse;
        }

        .words-table th {
            text-align: left;
            padding: 8px;
            background: #f3f4f6;
        }

        .words-table td {
            padding: 8px;
        }

        .words-table tr {
            border-bottom: 1px solid #e5e7eb;
        }

        .word-samples {
            display: block;
            max-height: 160px;
            overflow: auto;
        }

        .tok-word {
            display: inline-block;
            margin-right: 6px;
        }

        .tok-word-clickable {
            cursor: pointer;
            text-decoration: underline;
        }

        .tok-word-link {
            cursor: pointer;
            color: #2563eb;
            text-decoration: underline;
        }

        .btn-link {
            border: 0;
            background: none;
            color: #2563eb;
            cursor: pointer;
            padding: 0;
        }

        .alter-egos-controls {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: normal;
            font-size: 14px;
        }

        .control-label {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .word-filter-status {
            margin: 4px 0 8px 0;
            font-size: 14px;
        }

        .starred-section {
            margin-bottom: 10px;
            display: none;
        }

        .starred-list {
            margin-top: 6px;
        }

        .alter-ego-group {
            margin-bottom: 10px;
        }

        .alter-ego-list {
            margin-top: 6px;
            max-height: 240px;
            overflow: auto;
            border: 1px solid #eee;
            border-radius: 6px;
            padding: 4px 8px;
            list-style: none;
            padding-left: 0;
        }

        .add-word-form {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr auto;
            gap: 8px;
            align-items: end;
        }

        .form-field {
        }

        .form-label {
            display: block;
            font-size: 14px;
            margin-bottom: 4px;
        }

        .form-input {
            width: 100%;
            padding: 8px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
        }

        .form-errors {
            margin-top: 6px;
        }

        .header-action {
            margin-left: auto;
        }

        .toast {
            display: none;
            margin-top: 8px;
            font-size: 14px;
            color: #b91c1c;
        }

        .patterns-elapsed {
            margin-left: 6px;
            display: none;
        }

        .word-filter-controls {
            display: flex;
            gap: 12px;
            margin-bottom: 12px;
            flex-wrap: wrap;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .filter-label {
            font-size: 12px;
            font-weight: 600;
            color: #6b7280;
        }

        .filter-select {
            padding: 6px 10px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
        }

        .word-used {
            /* Removed background color */
        }

        .word-deferred {
            /* Removed background color */
            font-style: italic;
        }

        .word-fun {
            font-weight: bold;
        }


        .word-clickable {
            cursor: pointer;
            padding: 2px 6px;
            border-radius: 4px;
            transition: all 0.2s;
        }

        .word-item {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            margin: 1px;
        }

        .promote-btn {
            background: #10b981;
            color: white;
            border: none;
            border-radius: 4px;
            padding: 2px 6px;
            font-size: 11px;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        .demote-btn {
            background: red;
            color: white;
            border: none;
            border-radius: 4px;
            padding: 2px 6px;
            font-size: 11px;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .promote-btn:hover:not(:disabled) {
            background: #059669;
        }

        .demote-btn:hover:not(:disabled) {
            background: #059669;
        }

        .promote-btn:disabled {
            background: #9ca3af;
            cursor: not-allowed;
        }

        .demote-btn:disabled {
            background: #9ca3af;
            cursor: not-allowed;
        }

        .word-clickable:hover {
            background: #e0e7ff;
        }

        .word-selected {
            background: #818cf8;
            color: white;
        }

        .clear-filters-btn {
            background: #ef4444;
            color: white;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 14px;
            border: none;
            cursor: pointer;
        }

        .filter-status {
            font-size: 14px;
            padding: 8px;
            background: #eff6ff;
            border-radius: 6px;
            margin-bottom: 12px;
        }

        .phrase-fun {
            background: #dcfce7;
            color: #065f46;
            border-left: 4px solid #10b981;
        }

        .phrase-boring {
            background: #fef2f2;
            color: #991b1b;
            border-left: 4px solid #ef4444;
        }

        [x-cloak] { display: none !important; }

        .container.target-show {
            max-width: 1100px;
        }

        .target-show-layout {
            display: grid;
            gap: 16px;
            grid-template-columns: 1fr;
        }
        .target-show-layout.is-filter {
            grid-template-areas:
                "egos"
                "inventor"
                "matches"
                "deferred";
        }
        .target-show-layout.is-explorer {
            grid-template-areas:
                "inventor"
                "matches"
                "egos"
                "deferred";
        }
        .show-inventor { grid-area: inventor; min-width: 0; }
        .show-matches { grid-area: matches; min-width: 0; }
        .show-egos { grid-area: egos; min-width: 0; }
        .show-deferred { grid-area: deferred; min-width: 0; }

        @media (min-width: 900px) {
            .target-show-layout.is-filter {
                grid-template-columns: minmax(200px, 0.7fr) minmax(0, 2fr);
                grid-template-areas:
                    "egos inventor"
                    "egos matches"
                    "egos deferred";
            }
            .target-show-layout.is-explorer {
                grid-template-columns: minmax(0, 2fr) minmax(200px, 0.7fr);
                grid-template-areas:
                    "inventor inventor"
                    "matches egos"
                    "deferred deferred";
            }
        }

        .explorer-toggle {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            user-select: none;
        }
        .remainder-bag-label {
            font-size: 12px;
            font-weight: 600;
            color: #6b7280;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            margin-bottom: 6px;
        }
        .remainder-bag-letters {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
            min-height: 28px;
            align-items: center;
        }
        .remainder-bag-hint {
            font-weight: 400;
            letter-spacing: 0;
            text-transform: none;
            margin-left: 8px;
            color: #9ca3af;
        }
        .remainder-bag-tile {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 36px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-weight: 700;
            font-size: 18px;
            text-transform: uppercase;
            background: #111827;
            color: #fff;
            border-radius: 4px;
            cursor: grab;
            user-select: none;
        }
        .remainder-bag-tile:active { cursor: grabbing; }
        .remainder-bag-tile.is-dragging { opacity: 0.35; }
        .remainder-bag-tile.is-drag-over { outline: 2px solid #fbbf24; outline-offset: 1px; }
        .remainder-pins { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
        .remainder-pin-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #fffbeb;
            color: #92400e;
            border: 1px solid #fcd34d;
            border-radius: 9999px;
            padding: 2px 8px;
            font-size: 12px;
        }
        .remainder-pin-pill button {
            background: none;
            color: #92400e;
            border: 0;
            cursor: pointer;
            padding: 0;
            font-size: 14px;
        }
        .word-pinned {
            background: #fef3c7;
            color: #92400e;
            outline: 2px solid #f59e0b;
        }
        .word-dimmed {
            opacity: 0.35;
            cursor: not-allowed;
            text-decoration: none;
        }
        .word-dimmed:hover { background: transparent; }
        .input-overflow {
            border-color: #dc2626 !important;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.15);
        }
        .explorer-inventor {
            border: 2px solid #111827;
        }
        .explorer-inventor-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 12px;
        }
        .explorer-add-stack {
            display: grid;
            grid-template-columns: 1fr;
            gap: 8px;
            margin-top: 12px;
        }
        @media (min-width: 700px) {
            .explorer-add-stack {
                grid-template-columns: 1fr 160px 120px auto;
                align-items: end;
            }
        }

        .target-show .alter-egos-controls {
            margin-left: 0;
            flex-wrap: wrap;
            gap: 4px 10px;
            font-size: 12px;
        }
        .target-show .control-label {
            font-size: 12px;
            gap: 4px;
        }
        .target-show .alter-ego-list {
            max-height: 200px;
            font-size: 13px;
        }
        .target-show .word-samples {
            max-height: none;
            overflow: visible;
            line-height: 1.2;
        }
        .target-show .words-table {
            table-layout: fixed;
        }
        .target-show .words-table th.match-meta,
        .target-show .words-table td.match-meta {
            width: 132px;
            white-space: nowrap;
        }
        .target-show .words-table td {
            vertical-align: top;
            padding: 4px 6px;
        }
        .match-label {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 4px;
            font-size: 12px;
            line-height: 1.2;
        }
        .match-token {
            font-weight: 600;
            color: #111827;
        }
        .match-count {
            color: #6b7280;
            font-variant-numeric: tabular-nums;
        }
        .target-show .word-item {
            display: inline;
            margin: 0;
            gap: 0;
        }
        .target-show .word-clickable {
            font-size: 12px;
            padding: 0 2px;
            border-radius: 2px;
        }
        .target-show .promote-btn,
        .target-show .demote-btn {
            padding: 0 3px;
            font-size: 9px;
            margin: 0;
            vertical-align: middle;
        }
    </style>
</head>
<body x-data="targetApp()" x-init="init()">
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

<script>
    function targetApp() {
        return {
            // Data
            targetId: {{ $dto->targetId }},
            targetName: @js($dto->name),
            matchedWords: @js($dto->matchedWords),
            wordToPhraseMap: @js($dto->wordToPhraseMap),
            wordUsageCounts: @js($dto->wordUsageCounts),
            patternsFilled: @js($dto->patternsFilled->toArray()),
            starred: @js($dto->starred),
            starredSet: new Set(),
            alterEgosCount: {{ $dto->alterEgosCount }},

            explorerOn: false,
            pinnedWordIds: [],
            typedWord: '',
            addTokenType: 'surname',
            addListType: 'ok',
            addWordError: '',
            addingWord: false,
            targetLetterCounts: {},
            bagOrder: [],
            bagTileSeq: 1,
            bagDragFrom: null,
            bagDragOver: null,

            // Filters
            showOnlyUsed: false,
            showOnlyNonDeferred: false,
            selectedWords: [],
            // Phrase visibility controls
            showOnlyStarred: false,
            showOnlyFun: false,
            excludeBoring: false,
            excludeDeferred: false,
            // Promotion state
            promotingWords: new Set(),
            demotingWords: new Set(),
            usedWordsCount: {{ $dto->usedWordsCount }},
            totalWordsCount: {{ $dto->matchedWordsCount }},

            init() {
                this.initRemainderExplorer();
                // Initialize starred set
                if (Array.isArray(this.starred)) {
                    this.starredSet = new Set(this.starred);
                }
                // Sync phrase objects' starred flags
                this.syncPhraseStarredFlags();

                // Load saved preferences without overriding defaults
                const saved = localStorage.getItem('wordFilters');
                if (saved) {
                    const prefs = JSON.parse(saved);
                    if (prefs && typeof prefs === 'object') {
                        if ('showOnlyUsed' in prefs) this.showOnlyUsed = prefs.showOnlyUsed;
                        if ('showOnlyNonDeferred' in prefs) this.showOnlyNonDeferred = prefs.showOnlyNonDeferred;
                        if ('showOnlyStarred' in prefs) this.showOnlyStarred = prefs.showOnlyStarred;
                        if ('showOnlyFun' in prefs) this.showOnlyFun = prefs.showOnlyFun;
                        if ('excludeBoring' in prefs) this.excludeBoring = prefs.excludeBoring;
                        if ('excludeDeferred' in prefs) this.excludeDeferred = prefs.excludeDeferred;
                    }
                }

                // Persist preference changes (Alpine v3: use instance $watch inside component)
                this.$watch('showOnlyUsed', () => this.savePreferences());
                this.$watch('showOnlyNonDeferred', () => this.savePreferences());
                this.$watch('showOnlyStarred', () => this.savePreferences());
                this.$watch('showOnlyFun', () => this.savePreferences());
                this.$watch('excludeBoring', () => this.savePreferences());
                this.$watch('excludeDeferred', () => this.savePreferences());
            },

            initRemainderExplorer() {
                this.targetLetterCounts = this.letterCounts(this.targetName);
                this.syncBagOrder();
                this.$watch('typedWord', () => this.syncBagOrder());
                this.$watch('explorerOn', () => this.syncBagOrder());
                this.$watch(() => this.pinnedWordIds.join(','), () => this.syncBagOrder());
            },

            letterString(str) {
                return String(str || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z]/g, '');
            },

            letterCounts(str) {
                const counts = {};
                for (const ch of this.letterString(str)) {
                    counts[ch] = (counts[ch] || 0) + 1;
                }
                return counts;
            },

            subtractCounts(have, take) {
                const leftover = { ...have };
                const overflow = {};
                for (const ch of Object.keys(take)) {
                    const need = take[ch] || 0;
                    const got = leftover[ch] || 0;
                    if (need > got) {
                        overflow[ch] = need - got;
                        delete leftover[ch];
                    } else if (need === got) {
                        delete leftover[ch];
                    } else {
                        leftover[ch] = got - need;
                    }
                }
                return { leftover, overflow };
            },

            pinCounts() {
                const sum = {};
                for (const id of this.pinnedWordIds) {
                    const add = this.letterCounts(this.getWordText(id));
                    for (const ch of Object.keys(add)) {
                        sum[ch] = (sum[ch] || 0) + add[ch];
                    }
                }
                return sum;
            },

            remainderCounts() {
                return this.subtractCounts(this.targetLetterCounts, this.pinCounts()).leftover;
            },

            liveBagCounts() {
                if (!this.explorerOn) {
                    return this.remainderCounts();
                }
                return this.subtractCounts(this.remainderCounts(), this.letterCounts(this.typedWord)).leftover;
            },

            syncBagOrder() {
                const counts = { ...this.liveBagCounts() };
                const next = [];
                for (const tile of this.bagOrder) {
                    const ch = tile.ch;
                    if ((counts[ch] || 0) > 0) {
                        next.push(tile);
                        counts[ch] -= 1;
                        if (counts[ch] === 0) delete counts[ch];
                    }
                }
                for (const ch of 'abcdefghijklmnopqrstuvwxyz') {
                    const n = counts[ch] || 0;
                    for (let i = 0; i < n; i++) {
                        next.push({ id: 'bt-' + (this.bagTileSeq++), ch });
                    }
                }
                this.bagOrder = next;
            },

            bagDragStart(event, index) {
                this.bagDragFrom = index;
                if (event.dataTransfer) {
                    event.dataTransfer.effectAllowed = 'move';
                    event.dataTransfer.setData('text/plain', String(index));
                }
            },

            bagDragOverAt(index) {
                this.bagDragOver = index;
            },

            bagDrop(index) {
                const from = this.bagDragFrom;
                if (from === null || from === index) {
                    this.bagDragEnd();
                    return;
                }
                const next = [...this.bagOrder];
                const [tile] = next.splice(from, 1);
                const insertAt = from < index ? index - 1 : index;
                next.splice(insertAt, 0, tile);
                this.bagOrder = next;
                this.bagDragEnd();
            },

            bagDragEnd() {
                this.bagDragFrom = null;
                this.bagDragOver = null;
            },

            wordFitsRemainder(word) {
                const overflow = this.subtractCounts(this.remainderCounts(), this.letterCounts(word)).overflow;
                return Object.keys(overflow).length === 0;
            },

            isWordPinned(wordId) {
                return this.pinnedWordIds.includes(wordId);
            },

            isWordDimmed(word) {
                if (!this.explorerOn || !word || !word.id) return false;
                if (this.isWordPinned(word.id)) return false;
                return !this.wordFitsRemainder(word.word);
            },

            unpinWord(wordId) {
                const idx = this.pinnedWordIds.indexOf(wordId);
                if (idx > -1) this.pinnedWordIds.splice(idx, 1);
            },

            clickWord(word) {
                if (!word || !word.id) return;
                if (!this.explorerOn) {
                    this.toggleWordSelection(word.id);
                    return;
                }
                if (this.isWordPinned(word.id)) {
                    this.unpinWord(word.id);
                    return;
                }
                if (!this.wordFitsRemainder(word.word)) return;
                this.pinnedWordIds.push(word.id);
            },

            findWordId(tokenType, listType, wordText) {
                const want = this.letterString(wordText);
                const byList = (this.matchedWords || {})[tokenType] || {};
                const list = byList[listType] || [];
                const found = list.find((w) => this.letterString(w.word) === want);
                return found && found.id ? found.id : null;
            },

            applyProgress(progress) {
                if (!progress || typeof progress !== 'object') return;
                if (progress.matchedWords) this.matchedWords = progress.matchedWords;
                if (progress.wordToPhraseMap) this.wordToPhraseMap = progress.wordToPhraseMap;
                if (progress.wordUsageCounts) this.wordUsageCounts = progress.wordUsageCounts;
                if (progress.patternsFilled) this.patternsFilled = progress.patternsFilled;
                if (Array.isArray(progress.starred)) {
                    this.starred = progress.starred;
                    this.starredSet = new Set(this.starred);
                    this.syncPhraseStarredFlags();
                }
                if (typeof progress.usedWordsCount === 'number') this.usedWordsCount = progress.usedWordsCount;
                if (typeof progress.matchedWordsCount === 'number') this.totalWordsCount = progress.matchedWordsCount;
                if (typeof progress.alterEgosCount === 'number') this.alterEgosCount = progress.alterEgosCount;
            },

            async submitAddWord() {
                const word = (this.typedWord || '').trim();
                if (!word || this.addWordDisabled || this.addingWord) return;
                this.addWordError = '';
                this.addingWord = true;
                const tokenType = this.addTokenType;
                const listType = this.addListType;
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                try {
                    const response = await fetch(`/api/targets/${this.targetId}/add-word`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: JSON.stringify({ token_type: tokenType, word, list_type: listType })
                    });
                    const result = await response.json().catch(() => ({}));
                    if (!response.ok || !result.ok) {
                        this.addWordError = result.error || 'Failed to add word';
                        return;
                    }
                    this.applyProgress(result.progress);
                    if (this.explorerOn && this.wordFitsRemainder(word)) {
                        const id = this.findWordId(tokenType, listType, word);
                        if (id && !this.pinnedWordIds.includes(id)) {
                            this.pinnedWordIds.push(id);
                        }
                    }
                    this.typedWord = '';
                } catch (e) {
                    this.addWordError = 'Network error adding word';
                } finally {
                    this.addingWord = false;
                }
            },

            get remainderOverflow() {
                if (!this.explorerOn) return false;
                return Object.keys(this.subtractCounts(this.remainderCounts(), this.letterCounts(this.typedWord)).overflow).length > 0;
            },

            get remainderEmpty() {
                return Object.keys(this.remainderCounts()).length === 0;
            },

            get addWordDisabled() {
                const word = (this.typedWord || '').trim();
                if (!word || this.addingWord) return true;
                if (!this.explorerOn) return false;
                if (this.remainderEmpty) return true;
                return this.remainderOverflow;
            },

            // Word filtering
            shouldShowWord(word) {
                if (this.showOnlyUsed && !word.used) {
                    return false;
                }
                if (this.showOnlyNonDeferred && word.deferred) {
                    return false;
                }
                return true;
            },

            shouldShowRow(token, listType, words) {
                const list = Array.isArray(words) ? words : [];
                // Check if any words in this row would be visible
                return list.some(w => this.shouldShowWord(w));
            },

            getVisibleWordsCount(words) {
                const list = Array.isArray(words) ? words : [];
                return list.filter(w => this.shouldShowWord(w)).length;
            },

            // Word selection for phrase filtering
            toggleWordSelection(wordId) {
                const idx = this.selectedWords.indexOf(wordId);
                if (idx > -1) {
                    this.selectedWords.splice(idx, 1);
                } else {
                    this.selectedWords.push(wordId);
                }
            },

            isWordSelected(wordId) {
                return this.selectedWords.includes(wordId);
            },

            deselectWord(wordId) {
                const idx = this.selectedWords.indexOf(wordId);
                if (idx > -1) {
                    this.selectedWords.splice(idx, 1);
                }
            },

            getWordText(wordId) {
                // Find word text from matchedWords
                for (const token in (this.matchedWords || {})) {
                    const byList = this.matchedWords[token] || {};
                    for (const listType in byList) {
                        const list = byList[listType] || [];
                        const word = list.find(w => w.id === wordId);
                        if (word) {
                            return word.word;
                        }
                    }
                }
                return '';
            },

            // Star/unstar helpers
            syncPhraseStarredFlags() {
                try {
                    const set = this.starredSet || new Set();
                    this.patternsFilled.forEach(p => {
                        p.alterEgos.forEach(ae => {
                            ae.starred = set.has(ae.phrase);
                        });
                    });
                } catch (e) { /* ignore */ }
            },
            isStarred(phrase) {
                if (!phrase) { return false; }
                if (typeof phrase.starred === 'boolean') { return phrase.starred; }
                return this.starredSet.has(phrase.phrase);
            },
            async toggleStar(phrase) {
                if (!phrase || !phrase.phrase) { return; }
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const isStarred = this.isStarred(phrase);
                const url = `/api/targets/${this.targetId}/${isStarred ? 'unstar' : 'star'}`;
                try {
                    const response = await fetch(url, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: JSON.stringify({ phrase: phrase.phrase })
                    });
                    const result = await response.json();
                    if (!response.ok || !result.ok) {
                        alert(result.error || 'Failed to update star');
                        return;
                    }
                    // Update local starred list from server truth
                    if (Array.isArray(result.starred)) {
                        this.starred = result.starred;
                        this.starredSet = new Set(this.starred);
                        this.syncPhraseStarredFlags();
                    } else {
                        // Fallback: toggle locally if payload missing
                        phrase.starred = !isStarred;
                        if (phrase.starred) { this.starredSet.add(phrase.phrase); } else { this.starredSet.delete(phrase.phrase); }
                    }
                } catch (e) {
                    alert('Network error updating star');
                }
            },

            // Phrase filtering
            isPhraseVisible(phraseId) {
                if (this.explorerOn) {
                    return true;
                }
                if (this.selectedWords.length === 0) {
                    // No word filters active, phrase is visible for word filtering purposes
                    return true;
                }

                // Show phrase if it contains ANY selected word
                return this.selectedWords.some(wordId => {
                    return (this.wordToPhraseMap[wordId] || []).includes(phraseId);
                });
            },

            // Phrase visibility checks (fun/boring)
            shouldShowPhrase(phrase) {
                // Word filter
                if (!this.isPhraseVisible(phrase.id)) {
                    return false;
                }

                // Starred filter
                if (this.showOnlyStarred && !phrase.starred) {
                    return false;
                }

                // Fun filter
                if (this.showOnlyFun && !phrase.isFun) {
                    return false;
                }

                // Boring filter
                if (this.excludeBoring && phrase.hasBoring) {
                    return false;
                }

                // Deferred filter
                if (this.excludeDeferred && phrase.hasDeferred) {
                    return false;
                }

                return true;
            },

            getVisiblePhrasesForPattern(patternId) {
                const pattern = this.patternsFilled.find(p => p.id === patternId);
                if (!pattern) {
                    return 0;
                }
                return pattern.alterEgos.filter(p => this.shouldShowPhrase(p)).length;
            },

            clearFilters() {
                this.showOnlyUsed = false;
                this.showOnlyNonDeferred = false;
                if (!this.explorerOn) {
                    this.selectedWords = [];
                }
                this.savePreferences();
            },

            async promoteWord(wordId) {
                if (this.promotingWords.has(wordId)) return;

                this.promotingWords.add(wordId);

                try {
                    const response = await fetch(`/api/words/${wordId}/promote`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                        }
                    });

                    const result = await response.json();

                    if (result.ok) {
                        // Update the word in the matchedWords data
                        this.updateWordListType(wordId, 'fun');
                        // Remove from promoting set
                        this.promotingWords.delete(wordId);
                    } else {
                        alert(result.error || 'Failed to promote word');
                        this.promotingWords.delete(wordId);
                    }
                } catch (error) {
                    alert('Failed to promote word');
                    this.promotingWords.delete(wordId);
                }
            },

            async demoteWord(wordId) {
                if (this.demotingWords.has(wordId)) return;

                this.demotingWords.add(wordId);

                try {
                    const response = await fetch(`/api/words/${wordId}/demote`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                        }
                    });

                    const result = await response.json();

                    if (result.ok) {
                        // Update the word in the matchedWords data
                        this.updateWordListType(wordId, 'boring');
                        // Remove from demoting set
                        this.demotingWords.delete(wordId);
                    } else {
                        alert(result.error || 'Failed to demote word');
                        this.demotingWords.delete(wordId);
                    }
                } catch (error) {
                    alert('Failed to demote word');
                    this.demotingWords.delete(wordId);
                }
            },

            updateWordListType(wordId, newListType) {
                // Find and update the word in matchedWords
                for (const token in this.matchedWords) {
                    for (const listType in this.matchedWords[token]) {
                        const words = this.matchedWords[token][listType];
                        const wordIndex = words.findIndex(w => w.id === wordId);
                        if (wordIndex !== -1) {
                            // Update the word's listType
                            words[wordIndex].listType = newListType;
                            words[wordIndex].isPromotable = false;

                            // Move word to the new list type
                            const word = words.splice(wordIndex, 1)[0];
                            if (!this.matchedWords[token][newListType]) {
                                this.matchedWords[token][newListType] = [];
                            }
                            this.matchedWords[token][newListType].push(word);

                            return;
                        }
                    }
                }
            },

            savePreferences() {
                localStorage.setItem('wordFilters', JSON.stringify({
                    showOnlyUsed: this.showOnlyUsed,
                    showOnlyNonDeferred: this.showOnlyNonDeferred,
                    showOnlyStarred: this.showOnlyStarred,
                    showOnlyFun: this.showOnlyFun,
                    excludeBoring: this.excludeBoring,
                    excludeDeferred: this.excludeDeferred
                }));
            },

            // Computed properties
            get filteredWordsCount() {
                let count = 0;
                for (const token in this.matchedWords) {
                    for (const listType in this.matchedWords[token]) {
                        count += this.getVisibleWordsCount(this.matchedWords[token][listType]);
                    }
                }
                return count;
            },

            get filteredPhrasesCount() {
                let count = 0;
                this.patternsFilled.forEach(pattern => {
                    pattern.alterEgos.forEach(phrase => {
                        if (this.shouldShowPhrase(phrase)) {
                            count++;
                        }
                    });
                });
                return count;
            },

            get nonDeferredWordsCount() {
                let count = 0;
                for (const token in this.matchedWords) {
                    for (const listType in this.matchedWords[token]) {
                        const list = Array.isArray(this.matchedWords[token][listType]) ? this.matchedWords[token][listType] : [];
                        count += list.filter(w => !w.deferred).length;
                    }
                }
                return count;
            }
        }
    }

</script>

</body>
</html>
