<div class="card">
    <h3 class="word-matches-header">
        Word Matches - showing <span x-text="filteredWordsCount"></span> of <span x-text="totalWordsCount">{{ $dto->matchedWordsCount }}</span>
        <span class="word-matches-toggle" x-show="!explorerOn">
            @include('targets.show._remainder_toggle')
        </span>
    </h3>

    <div class="word-filter-controls">
        <div class="filter-group">
            <label class="filter-label">Show</label>
            <label style="display: flex; align-items: center; gap: 6px;">
                <input type="checkbox" x-model="showOnlyUsed">
                Only used (<span x-text="usedWordsCount"></span>)
            </label>
            <label style="display: flex; align-items: center; gap: 6px;">
                <input type="checkbox" x-model="showOnlyNonDeferred">
                Only non-deferred (<span x-text="nonDeferredWordsCount"></span>)
            </label>
        </div>
        <div class="filter-group" style="justify-content: flex-end;">
            <button type="button" @click="clearFilters()" class="clear-filters-btn">
                Clear Filters
            </button>
        </div>
    </div>

    <div x-show="!explorerOn && selectedWords.length > 0" class="filter-status">
        <strong>Filtering phrases by:</strong>
        <template x-for="wordId in selectedWords" :key="wordId">
            <span class="filter-pill">
                <span x-text="getWordText(wordId)"></span>
                <button type="button" @click="deselectWord(wordId)">×</button>
            </span>
        </template>
        <span x-text="'(' + filteredPhrasesCount + ' phrases)'"></span>
    </div>

    <div id="tokenMatchesContainer">
        <table class="words-table">
            <thead>
            <tr>
                <th class="match-meta">Token · list · n</th>
                <th>Sample</th>
            </tr>
            </thead>
            <tbody>
            <template x-for="(byList, token) in (matchedWords || {})" :key="token">
                <template x-for="(words, listType) in (byList || {})" :key="token + '-' + listType">
                    <tr x-show="shouldShowRow(token, listType, words)">
                        <td class="match-meta">
                            <div class="match-label">
                                <span class="match-token" x-text="token"></span>
                                <span class="tag"
                                      :class="{
                                          'tag-fun': listType === 'fun',
                                          'tag-boring': listType === 'boring',
                                          'tag-ok': listType === 'ok'
                                      }"
                                      x-text="listType"></span>
                                <span class="match-count" x-text="getVisibleWordsCount(words)"></span>
                            </div>
                        </td>
                        <td class="muted">
                            <div class="word-samples">
                                <template x-for="(word, idx) in (words || [])" :key="token + '-' + listType + '-' + idx + '-' + ((word && word.id) ? word.id : 'nil')">
                                    <div x-show="shouldShowWord(word)" class="word-item">
                                        <span
                                            class="word-clickable"
                                            :class="{
                                                'word-used': word.used,
                                                'word-deferred': word.deferred,
                                                'word-fun': word.listType === 'fun',
                                                'word-selected': !explorerOn && word.id && isWordSelected(word.id),
                                                'word-pinned': explorerOn && word.id && isWordPinned(word.id),
                                                'word-dimmed': explorerOn && word.id && isWordDimmed(word),
                                                'word-disabled': !(word && word.id)
                                            }"
                                            @click="clickWord(word)"
                                            x-text="word.word + (word.usageCount > 0 ? ' (' + word.usageCount + ')' : '')">
                                        </span>
                                        <button
                                            type="button"
                                            x-show="word.isPromotable && word.listType === 'ok'"
                                            @click.stop="promoteWord(word.id)"
                                            class="promote-btn"
                                            :disabled="promotingWords.has(word.id)"
                                            x-text="promotingWords.has(word.id) ? 'Promoting...' : '^'">
                                        </button>
                                        <button
                                            type="button"
                                            x-show="word.isPromotable && word.listType === 'ok'"
                                            @click.stop="demoteWord(word.id)"
                                            class="demote-btn"
                                            :disabled="demotingWords.has(word.id)"
                                            x-text="demotingWords.has(word.id) ? 'Demoting...' : 'v'">
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </td>
                    </tr>
                </template>
            </template>
            </tbody>
        </table>
    </div>
</div>
