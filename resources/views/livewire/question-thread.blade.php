<div class="flex flex-col gap-5">
    <h2 class="text-xl font-bold">{{ $answers->count() }} {{ str('answer')->plural($answers->count()) }}</h2>

    @if (session('thread-status'))
        <p role="status" class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800">{{ session('thread-status') }}</p>
    @endif

    @foreach ($answers as $answer)
        <article id="comment-{{ $answer->id }}" class="card flex gap-3.5 px-5 py-5 sm:px-6" wire:key="answer-{{ $answer->id }}">
            <x-avatar :user="$answer->user" />
            <div class="flex min-w-0 flex-1 flex-col gap-2">
                <div class="text-sm"><a href="{{ route('members.show', $answer->user) }}" class="font-bold text-ink">{{ $answer->user->name }}</a> <span class="muted">· {{ $answer->user->roleLine() }} · {{ $answer->created_at->diffForHumans() }}</span></div>
                {{-- Sanitised with HTMLPurifier on save; @mentions are linked after. --}}
                <div class="prose-content">{!! \App\Support\Html::linkMentions($answer->body) !!}</div>
                <div class="flex flex-wrap items-center gap-1">
                    @if ($canComment)
                        <button type="button" class="btn-link" wire:click="startReply({{ $answer->id }})">Reply</button>
                    @endif
                    <livewire:report-button type="comment" :target-id="$answer->id" wire:key="report-{{ $answer->id }}" />
                    @can('delete', $answer)
                        <button type="button" class="btn-link text-red-700" wire:click="deleteComment({{ $answer->id }})" wire:confirm="Delete this answer and its replies?">Delete</button>
                    @endcan
                </div>

                @foreach ($answer->replies as $reply)
                    <div id="comment-{{ $reply->id }}" class="mt-2 flex gap-3 border-l-2 border-slate-100 pl-4" wire:key="reply-{{ $reply->id }}">
                        <x-avatar :user="$reply->user" size="sm" />
                        <div class="flex min-w-0 flex-1 flex-col gap-1">
                            <div class="text-[13px]"><a href="{{ route('members.show', $reply->user) }}" class="font-bold text-ink">{{ $reply->user->name }}</a> <span class="muted">· {{ $reply->user->roleLine() }} · {{ $reply->created_at->diffForHumans() }}</span></div>
                            <div class="prose-content text-sm">{!! \App\Support\Html::linkMentions($reply->body) !!}</div>
                            <div class="flex flex-wrap items-center gap-1">
                                <livewire:report-button type="comment" :target-id="$reply->id" wire:key="report-{{ $reply->id }}" />
                                @can('delete', $reply)
                                    <button type="button" class="btn-link text-red-700" wire:click="deleteComment({{ $reply->id }})" wire:confirm="Delete this reply?">Delete</button>
                                @endcan
                            </div>
                        </div>
                    </div>
                @endforeach

                @if ($replyTo === $answer->id)
                    <form wire:submit="postReply" class="mt-2 flex flex-col gap-2">
                        <x-mention-textarea model="replyBody" id="reply-{{ $answer->id }}" label="Your reply" rows="3" placeholder="Write a reply… type @ to mention someone" />
                        @error('replyBody') <span class="error">{{ $message }}</span> @enderror
                        <div class="flex justify-end gap-2">
                            <button type="button" class="btn btn-secondary" wire:click="cancelReply">Cancel</button>
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">Post reply</button>
                        </div>
                    </form>
                @endif
            </div>
        </article>
    @endforeach

    @if ($canComment)
        <form wire:submit="postAnswer" class="card flex flex-col gap-3 px-5 py-5 sm:px-6">
            <p class="text-[15px] font-semibold" id="answer-label">Your answer</p>
            <p class="muted text-[13px]">Type @ to mention a member. They get an email notification.</p>
            <x-mention-textarea model="body" id="answer" label="Your answer" placeholder="Share your experience…" />
            @error('body') <span class="error">{{ $message }}</span> @enderror
            <div class="flex justify-end">
                <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">Post answer</button>
            </div>
        </form>
    @elseif (! $question->isApproved())
        <p class="muted card p-5 text-sm">Answers open once an admin approves this question.</p>
    @endif
</div>
