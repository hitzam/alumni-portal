<x-layouts.app title="Ask a question">
    <x-page-header title="Ask a question" subtitle="Be specific. An admin reviews new questions before alumni see them." />

    <form method="POST" action="{{ route('questions.store') }}" class="card flex max-w-3xl flex-col gap-4 p-6">
        @csrf
        <label class="field">Your question
            <input class="input" type="text" name="title" value="{{ old('title') }}" required minlength="10" maxlength="200" placeholder="e.g. How do I prepare for a data science internship?">
            @error('title') <span class="error">{{ $message }}</span> @enderror
        </label>
        <label class="field">Details <span class="font-normal text-slate-500">Add background. You can mention alumni with @username.</span>
            <textarea class="input" name="body" rows="8" required maxlength="10000">{{ old('body') }}</textarea>
            @error('body') <span class="error">{{ $message }}</span> @enderror
        </label>
        <fieldset class="field">
            <legend class="mb-1.5">Topics (up to 3)</legend>
            <div class="flex flex-wrap gap-2">
                @foreach (\App\Models\Question::TAGS as $tag)
                    <label class="flex min-h-10 cursor-pointer items-center gap-2 rounded-full border border-slate-300 px-3.5 text-sm font-medium has-checked:border-brand-600 has-checked:bg-brand-50 has-checked:text-brand-600">
                        <input type="checkbox" name="tags[]" value="{{ $tag }}" @checked(in_array($tag, old('tags', []))) class="accent-brand-600"> {{ $tag }}
                    </label>
                @endforeach
            </div>
            @error('tags') <span class="error">{{ $message }}</span> @enderror
        </fieldset>
        <div class="flex justify-end gap-2">
            <a href="{{ route('questions.index') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Submit question</button>
        </div>
    </form>
</x-layouts.app>
