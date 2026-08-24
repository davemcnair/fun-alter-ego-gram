@php use App\Models\Token; @endphp
<div class="card" id="addWordCard" :class="{ 'explorer-inventor': explorerOn }">
    <div class="explorer-inventor-head" x-show="explorerOn" x-cloak>
        <h3 style="margin:0">Invent a catalog word</h3>
        @include('targets.show._remainder_toggle')
    </div>
    <div x-show="explorerOn" x-cloak>
        @include('targets.show._remainder_bag')
        @include('targets.show._remainder_pins')
    </div>
    <form
        id="addWordForm"
        method="POST"
        action="#"
        aria-describedby="addWordErrors"
        :class="explorerOn ? 'explorer-add-stack' : 'add-word-form'"
        @submit.prevent="submitAddWord()"
    >
        @csrf
        <div class="form-field">
            <label for="wordInput" class="form-label">Word</label>
            <input
                id="wordInput"
                name="word"
                type="text"
                class="form-input"
                :class="{ 'input-overflow': explorerOn && remainderOverflow }"
                x-model="typedWord"
                :disabled="explorerOn && remainderEmpty"
                autocomplete="off"
            />
        </div>
        <div class="form-field">
            <label for="tokenType" class="form-label">Token type</label>
            <select id="tokenType" name="token_type" class="form-input" x-model="addTokenType">
                @foreach(Token::DROPDOWN as $token)
                    <option value="{{ $token }}">{{ $token }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-field">
            <label for="listType" class="form-label">List</label>
            <select id="listType" name="list_type" class="form-input" x-model="addListType">
                <option value="ok">ok</option>
                <option value="fun">fun</option>
            </select>
        </div>
        <div class="form-field">
            <button id="addWordBtn" type="submit" :disabled="addWordDisabled" :aria-busy="addingWord ? 'true' : 'false'">
                Add word
            </button>
        </div>
    </form>
    <div class="muted form-errors" x-show="explorerOn && remainderOverflow" x-cloak>Overflow — that word does not fit Remainder.</div>
    <div id="addWordErrors" class="muted form-errors" aria-live="polite" x-show="addWordError" x-cloak x-text="addWordError"></div>
</div>
