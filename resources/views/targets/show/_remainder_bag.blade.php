<div class="remainder-bag">
    <div class="remainder-bag-label">Remainder <span class="remainder-bag-hint">drag to reorder</span></div>
    <div class="remainder-bag-letters" @dragover.prevent>
        <template x-for="(tile, i) in bagOrder" :key="tile.id">
            <span
                class="remainder-bag-tile"
                draggable="true"
                :class="{ 'is-dragging': bagDragFrom === i, 'is-drag-over': bagDragOver === i }"
                @dragstart="bagDragStart($event, i)"
                @dragover.prevent="bagDragOverAt(i)"
                @dragend="bagDragEnd()"
                @drop.prevent="bagDrop(i)"
                x-text="tile.ch"
            ></span>
        </template>
    </div>
</div>
