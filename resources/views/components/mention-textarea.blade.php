@props(['model', 'id', 'label', 'rows' => 4, 'placeholder' => ''])
{{-- Textarea with @mention autocomplete. Needs a Livewire parent with searchMembers(). --}}
<div class="relative" x-data="mentionBox" @click.outside="close()">
    <label for="{{ $id }}" class="sr-only">{{ $label }}</label>
    <textarea
        id="{{ $id }}"
        x-ref="input"
        wire:model="{{ $model }}"
        @input.debounce.150ms="onInput()"
        @keydown="onKeydown($event)"
        rows="{{ $rows }}"
        maxlength="5000"
        placeholder="{{ $placeholder }}"
        class="input resize-y"
        role="combobox"
        aria-autocomplete="list"
        :aria-expanded="open"
        aria-controls="{{ $id }}-list"
        :aria-activedescendant="open ? '{{ $id }}-opt-' + active : null"
    ></textarea>
    <ul
        id="{{ $id }}-list"
        x-cloak
        x-show="open"
        role="listbox"
        aria-label="Mention suggestions"
        class="absolute top-full left-3 z-20 mt-1 w-72 overflow-hidden rounded-lg border border-slate-300 bg-white shadow-lg"
    >
        <template x-for="(user, index) in results" :key="user.username">
            <li
                :id="'{{ $id }}-opt-' + index"
                role="option"
                :aria-selected="index === active"
                @mousedown.prevent="pick(user)"
                @mouseenter="active = index"
                :class="index === active ? 'bg-brand-50' : 'bg-white'"
                class="flex min-h-11 cursor-pointer items-center gap-2.5 px-3 py-1.5 text-sm"
            >
                <span class="avatar size-7 text-xs" x-text="user.initials" aria-hidden="true"></span>
                <span><strong x-text="user.name"></strong> <span class="muted" x-text="'@' + user.username"></span><br><span class="muted text-xs" x-text="user.line"></span></span>
            </li>
        </template>
    </ul>
</div>
