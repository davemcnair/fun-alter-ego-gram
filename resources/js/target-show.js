import Alpine from 'alpinejs';

/**
 * Target show page: one Alpine component covering Word Matches filtering,
 * AlterEgo starring, word promote/demote and the Remainder explorer.
 *
 * `initial` is the server-rendered Target progress (see targets/show.blade.php).
 */
function targetApp(initial) {
    return {
        // Data
        targetId: initial.targetId,
        targetName: initial.name,
        matchedWords: initial.matchedWords,
        wordToPhraseMap: initial.wordToPhraseMap,
        wordUsageCounts: initial.wordUsageCounts,
        patternsFilled: initial.patternsFilled,
        starred: initial.starred,
        starredSet: new Set(),
        alterEgosCount: initial.alterEgosCount,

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
        showReorderings: false,
        // Promotion state
        promotingWords: new Set(),
        demotingWords: new Set(),
        usedWordsCount: initial.usedWordsCount,
        totalWordsCount: initial.matchedWordsCount,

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
                    if ('showReorderings' in prefs) this.showReorderings = prefs.showReorderings;
                }
            }

            // Persist preference changes (Alpine v3: use instance $watch inside component)
            this.$watch('showOnlyUsed', () => this.savePreferences());
            this.$watch('showOnlyNonDeferred', () => this.savePreferences());
            this.$watch('showOnlyStarred', () => this.savePreferences());
            this.$watch('showOnlyFun', () => this.savePreferences());
            this.$watch('excludeBoring', () => this.savePreferences());
            this.$watch('excludeDeferred', () => this.savePreferences());
            this.$watch('showReorderings', () => this.savePreferences());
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

            // Reorderings (same words as a shown AlterEgo, another order): hidden unless asked
            // for. A starred one stays visible, since the lead is only re-chosen on reload.
            if (!this.showReorderings && phrase.isReordering && !phrase.starred) {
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
                excludeDeferred: this.excludeDeferred,
                showReorderings: this.showReorderings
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

Alpine.data('targetApp', targetApp);
window.Alpine = Alpine;
Alpine.start();
