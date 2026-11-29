<div class="grid gap-4 xl:grid-cols-[300px_minmax(0,1fr)]" style="min-height: calc(100vh - 200px);">
    {{-- Conversation Sidebar --}}
    <div class="card flex flex-col overflow-hidden">
        <div class="flex items-center justify-between border-b hairline p-4">
            <span class="text-sm font-semibold text-white">Conversations</span>
            <button type="button" wire:click="newConversation" class="btn btn-primary btn-sm">
                <x-icon name="plus" class="size-3.5" /> New
            </button>
        </div>
        <div class="space-y-2.5 border-b hairline p-3.5">
            <div>
                <label class="eyebrow mb-1 block">Brand context</label>
                <select wire:model.live="selectedBrandId" class="input !py-2 text-xs">
                    <option value="">No brand selected</option>
                    @foreach ($brands as $brand)
                        <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                    @endforeach
                </select>
            </div>
            <input type="search" wire:model.live.debounce.300ms="search" class="input !py-2 text-xs" placeholder="Search conversations...">
        </div>

        <div class="flex-1 space-y-1 overflow-y-auto p-2.5">
            @forelse ($conversations as $conv)
                <div class="rounded-xl p-2.5 transition-colors {{ $activeConversationId === $conv->id ? 'bg-white/[0.06]' : 'hover:bg-white/[0.03]' }}">
                    @if ($renamingConversationId === $conv->id)
                        <form wire:submit="saveRename" class="flex gap-1.5">
                            <input type="text" wire:model="editingTitle" class="input !py-1 text-xs">
                            <button type="submit" class="btn btn-primary btn-sm">Save</button>
                        </form>
                    @else
                        <div class="flex items-start justify-between gap-2">
                            <button type="button" wire:click="selectConversation({{ $conv->id }})" class="flex-1 truncate text-left text-xs font-medium text-white hover:text-volt-300">
                                {{ $conv->title }}
                            </button>
                            <div class="flex gap-1">
                                <button type="button" wire:click="startRenaming({{ $conv->id }})" class="text-ink-400 hover:text-white" aria-label="Rename">
                                    <x-icon name="edit" class="size-3.5" />
                                </button>
                                <button type="button" wire:click="deleteConversation({{ $conv->id }})" class="text-ink-400 hover:text-coral-400" aria-label="Delete">
                                    <x-icon name="trash" class="size-3.5" />
                                </button>
                            </div>
                        </div>
                        <div class="mt-1 font-mono text-[10px] text-ink-500">
                            {{ $conv->brand?->name ?? 'No Brand' }} · {{ $conv->last_message_at?->diffForHumans() ?? 'Just now' }}
                        </div>
                    @endif
                </div>
            @empty
                <div class="py-8 text-center text-xs text-ink-500">No conversations yet.</div>
            @endforelse
        </div>
    </div>

    {{-- Chat Workspace --}}
    <div class="card flex flex-col overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b hairline p-4 sm:px-6">
            <div>
                <h2 class="text-base font-semibold text-white">{{ $activeConversation?->title ?? 'AI Marketing Manager' }}</h2>
                <div class="mt-0.5 text-xs text-ink-400">
                    @if ($selectedBrandId)
                        Brand context: <span class="text-volt-300">{{ $brands->firstWhere('id', $selectedBrandId)?->name }}</span>
                    @else
                        <span class="text-amber-glow">Select a brand for brand-specific strategy</span>
                    @endif
                </div>
            </div>
            @if ($usageSummary)
                <div class="font-mono text-[11px] text-ink-400">
                    {{ number_format((int) $usageSummary->input_tokens) }} in / {{ number_format((int) $usageSummary->output_tokens) }} out
                    @if ((float) $usageSummary->total_cost > 0)
                        · ${{ number_format((float) $usageSummary->total_cost, 6) }}
                    @endif
                </div>
            @endif
        </div>

        <div class="flex-1 space-y-4 overflow-y-auto p-5 sm:p-6" style="max-height: 540px;">
            @if (! $activeConversation || $activeConversation->messages->isEmpty())
                <x-empty-state
                    icon="sparkles"
                    title="Start a marketing strategy session"
                    description="Ask the Marketing Manager to review your brand profile, align with guidelines, or create draft tasks."
                >
                    <x-slot:action>
                        <div class="flex flex-wrap justify-center gap-2">
                            <button type="button" wire:click="useSuggestedPrompt('Summarize our brand positioning, target audience, and key products.')" class="btn btn-outline btn-sm">Summarize positioning</button>
                            <button type="button" wire:click="useSuggestedPrompt('Suggest a 2-week social media campaign strategy aligned with our brand guidelines.')" class="btn btn-outline btn-sm">Suggest campaign</button>
                        </div>
                    </x-slot:action>
                </x-empty-state>
            @else
                @foreach ($activeConversation->messages as $msg)
                    @if ($msg->role === 'user')
                        <div class="ml-auto max-w-[80%] rounded-2xl border border-volt-500/30 bg-volt-500/15 px-4 py-3 text-sm text-white">
                            <div class="whitespace-pre-wrap">{{ $msg->content }}</div>
                        </div>
                    @else
                        <div class="mr-auto max-w-[88%] rounded-2xl border border-white/[0.06] bg-ink-950/60 p-4 text-sm text-ink-200">
                            @if (! empty($msg->tool_calls))
                                <div class="mb-2 flex flex-wrap gap-1.5">
                                    @foreach ($msg->tool_calls as $tool)
                                        <span class="badge badge-volt">{{ $tool['name'] ?? 'tool' }}</span>
                                    @endforeach
                                </div>
                            @endif

                            @if ($msg->status === 'failed')
                                <x-notice tone="coral" title="Request failed:">{{ $msg->error_message }}</x-notice>
                                <button type="button" wire:click="retryFailedMessage({{ $msg->id }})" class="btn btn-danger btn-sm mt-2">Retry</button>
                            @else
                                <div class="prose prose-invert prose-sm max-w-none">
                                    {!! \Illuminate\Support\Str::markdown(e((string) $msg->content)) !!}
                                </div>
                                <div class="mt-3 flex items-center justify-between border-t hairline pt-2 font-mono text-[11px] text-ink-500">
                                    <span>{{ number_format($msg->input_tokens) }} in / {{ number_format($msg->output_tokens) }} out</span>
                                    <div class="flex gap-3">
                                        <button type="button" onclick="$copy(@js($msg->content))" class="hover:text-white">Copy</button>
                                        @if ($loop->last)
                                            <button type="button" wire:click="regenerateLastResponse" class="hover:text-white">Regenerate</button>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif
                @endforeach
            @endif

            <div wire:loading wire:target="sendMessage,regenerateLastResponse,retryFailedMessage" class="mr-auto w-72 rounded-2xl border hairline bg-ink-950/60 p-4">
                <div class="mb-2 text-xs text-ink-400">Marketing Manager is thinking…</div>
                <x-ui.skeleton :lines="2" />
            </div>
        </div>

        <div class="border-t hairline p-4">
            <form wire:submit="sendMessage" class="flex items-end gap-2">
                <textarea wire:model="prompt" rows="2" class="input flex-1" placeholder="Ask the Marketing Manager about your brand strategy, research, or content plan…"></textarea>
                <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="sendMessage">
                    <x-icon name="send" class="size-4" /> Send
                </button>
            </form>
            @error('prompt') <p class="mt-1 text-xs text-coral-400">{{ $message }}</p> @enderror
        </div>
    </div>
</div>
