<div class="relative" x-data @keydown.escape.window="$wire.set('open', false)">
    @if ($sent)
        <span class="text-[13px] text-green-800" role="status">Reported. Thank you, an admin will review it.</span>
    @else
        <button type="button" class="btn-link" wire:click="$toggle('open')" aria-expanded="{{ $open ? 'true' : 'false' }}">Report</button>
    @endif

    @if ($open)
        <form wire:submit="submit" class="absolute left-0 z-20 mt-1 flex w-72 flex-col gap-3 rounded-lg border border-slate-300 bg-white p-4 shadow-lg">
            <fieldset class="flex flex-col gap-1.5 text-sm">
                <legend class="mb-1 font-semibold">Why are you reporting this?</legend>
                @foreach ($reasons as $key => $label)
                    <label class="flex items-center gap-2"><input type="radio" wire:model="reason" value="{{ $key }}" class="accent-brand-600"> {{ $label }}</label>
                @endforeach
                @error('reason') <span class="error">{{ $message }}</span> @enderror
            </fieldset>
            <label class="field">Details (optional)
                <textarea wire:model="details" rows="2" class="input" maxlength="1000"></textarea>
            </label>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn btn-secondary min-h-9" wire:click="$set('open', false)">Cancel</button>
                <button type="submit" class="btn btn-primary min-h-9">Send report</button>
            </div>
        </form>
    @endif
</div>
