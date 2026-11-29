<?php

namespace App\Livewire\AI;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\AiUsageLog;
use App\Models\Brand;
use App\Models\Organization;
use App\Services\AI\MarketingManagerAgent;
use App\Services\Context\TenantContext;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class MarketingChat extends Component
{
    public Organization $organization;
    public ?int $selectedBrandId = null;
    public ?int $activeConversationId = null;

    public string $search = '';
    public string $prompt = '';
    public string $editingTitle = '';
    public ?int $renamingConversationId = null;
    public bool $isGenerating = false;

    public function mount(TenantContext $tenantContext): void
    {
        $user = auth()->user();
        $organization = $tenantContext->currentOrganization($user);
        abort_if(! $organization, 404);

        $this->organization = $organization;
        $this->selectedBrandId = $tenantContext->currentBrand($user)?->id;

        $latest = AiConversation::forOrganization($organization)
            ->where('user_id', $user->id)
            ->when($this->selectedBrandId, fn ($q) => $q->where('brand_id', $this->selectedBrandId))
            ->latest('last_message_at')
            ->latest('id')
            ->first();

        $this->activeConversationId = $latest?->id;
    }

    public function updatedSelectedBrandId(): void
    {
        if ($this->selectedBrandId) {
            $brand = Brand::forOrganization($this->organization)->find($this->selectedBrandId);
            if (! $brand) {
                $this->selectedBrandId = null;
            }
        }

        if ($this->activeConversationId) {
            $conversation = AiConversation::forOrganization($this->organization)->find($this->activeConversationId);
            if ($conversation && $conversation->brand_id !== $this->selectedBrandId) {
                $this->activeConversationId = null;
            }
        }
    }

    public function newConversation(): void
    {
        $conversation = AiConversation::create([
            'organization_id' => $this->organization->id,
            'brand_id' => $this->selectedBrandId,
            'user_id' => auth()->id(),
            'title' => 'New Conversation',
            'status' => 'active',
            'last_message_at' => now(),
        ]);

        $this->activeConversationId = $conversation->id;
        $this->prompt = '';
    }

    public function selectConversation(int $conversationId): void
    {
        $conversation = AiConversation::forOrganization($this->organization)->findOrFail($conversationId);
        Gate::authorize('view', $conversation);

        $this->activeConversationId = $conversation->id;
        $this->selectedBrandId = $conversation->brand_id;
    }

    public function startRenaming(int $conversationId): void
    {
        $conversation = AiConversation::forOrganization($this->organization)->findOrFail($conversationId);
        Gate::authorize('update', $conversation);

        $this->renamingConversationId = $conversation->id;
        $this->editingTitle = $conversation->title;
    }

    public function saveRename(): void
    {
        if (! $this->renamingConversationId) {
            return;
        }

        $this->validate([
            'editingTitle' => ['required', 'string', 'max:255'],
        ]);

        $conversation = AiConversation::forOrganization($this->organization)->findOrFail($this->renamingConversationId);
        Gate::authorize('update', $conversation);

        $conversation->update(['title' => trim($this->editingTitle)]);
        $this->reset(['renamingConversationId', 'editingTitle']);
    }

    public function deleteConversation(int $conversationId): void
    {
        $conversation = AiConversation::forOrganization($this->organization)->findOrFail($conversationId);
        Gate::authorize('delete', $conversation);

        $conversation->delete();

        if ($this->activeConversationId === $conversationId) {
            $this->activeConversationId = null;
        }

        $this->dispatch('toast', type: 'success', message: 'Conversation deleted.');
    }

    public function useSuggestedPrompt(string $text): void
    {
        $this->prompt = $text;
    }

    public function sendMessage(MarketingManagerAgent $agent): void
    {
        $validated = $this->validate([
            'prompt' => ['required', 'string', 'max:8000'],
        ]);

        $user = auth()->user();

        if (! $this->activeConversationId) {
            $this->newConversation();
        }

        $conversation = AiConversation::forOrganization($this->organization)->findOrFail($this->activeConversationId);
        Gate::authorize('update', $conversation);

        if ($conversation->brand_id !== $this->selectedBrandId) {
            $conversation->update(['brand_id' => $this->selectedBrandId]);
        }

        $this->isGenerating = true;
        $promptText = trim($validated['prompt']);
        $this->prompt = '';

        $agent->reply($conversation->refresh(), $user, $promptText);
        $this->isGenerating = false;
    }

    public function regenerateLastResponse(MarketingManagerAgent $agent): void
    {
        if (! $this->activeConversationId) {
            return;
        }

        $conversation = AiConversation::forOrganization($this->organization)->findOrFail($this->activeConversationId);
        Gate::authorize('update', $conversation);

        $this->isGenerating = true;
        $agent->regenerateLastResponse($conversation, auth()->user());
        $this->isGenerating = false;
    }

    public function retryFailedMessage(int $messageId, MarketingManagerAgent $agent): void
    {
        if (! $this->activeConversationId) {
            return;
        }

        $conversation = AiConversation::forOrganization($this->organization)->findOrFail($this->activeConversationId);
        Gate::authorize('update', $conversation);

        $failed = AiMessage::where('ai_conversation_id', $conversation->id)->findOrFail($messageId);
        if ($failed->status === 'failed') {
            $failed->delete();
        }

        $this->isGenerating = true;
        $agent->regenerateLastResponse($conversation, auth()->user());
        $this->isGenerating = false;
    }

    public function stopGeneration(): void
    {
        $this->isGenerating = false;
    }

    public function render()
    {
        $brands = Brand::forOrganization($this->organization)->orderBy('name')->get();

        $conversations = AiConversation::forOrganization($this->organization)
            ->where('user_id', auth()->id())
            ->when($this->search !== '', fn ($q) => $q->where('title', 'like', '%' . $this->search . '%'))
            ->latest('last_message_at')
            ->latest('id')
            ->limit(40)
            ->get();

        $activeConversation = $this->activeConversationId
            ? AiConversation::forOrganization($this->organization)
                ->with(['brand', 'messages'])
                ->find($this->activeConversationId)
            : null;

        $usageSummary = $activeConversation
            ? AiUsageLog::where('ai_conversation_id', $activeConversation->id)
                ->selectRaw('COALESCE(SUM(input_tokens), 0) as input_tokens, COALESCE(SUM(output_tokens), 0) as output_tokens, COALESCE(SUM(estimated_cost), 0) as total_cost')
                ->first()
            : null;

        return view('livewire.ai.marketing-chat', [
            'brands' => $brands,
            'conversations' => $conversations,
            'activeConversation' => $activeConversation,
            'usageSummary' => $usageSummary,
        ]);
    }
}
