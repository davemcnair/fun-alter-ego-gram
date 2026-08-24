<div class="remainder-pins" x-show="explorerOn && pinnedWordIds.length > 0">
    <template x-for="id in pinnedWordIds" :key="id">
        <span class="remainder-pin-pill">
            <span x-text="getWordText(id)"></span>
            <button type="button" @click="unpinWord(id)" aria-label="Unpin">×</button>
        </span>
    </template>
</div>
