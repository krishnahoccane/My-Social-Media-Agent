<?php

namespace App\Livewire\Organizations;

use App\Enums\OrganizationRole;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Services\Organization\OrganizationService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;

class OrganizationMembersManager extends Component
{
    public Organization $organization;

    public string $email = '';
    public string $role = 'editor';

    public function mount(Organization $organization): void
    {
        Gate::authorize('view', $organization);
        $this->organization = $organization;
    }

    public function addMember(OrganizationService $organizationService): void
    {
        Gate::authorize('manageMembers', $this->organization);

        $validated = $this->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'role' => ['required', Rule::in(['admin', 'editor', 'viewer'])],
        ], [
            'email.exists' => 'No registered user found with that email address.',
        ]);

        $user = User::where('email', $validated['email'])->firstOrFail();

        $organizationService->addMember(
            $this->organization,
            $user,
            OrganizationRole::from($validated['role']),
            auth()->user()
        );

        $this->reset('email');
        $this->role = 'editor';
        $this->dispatch('toast', type: 'success', message: "{$user->name} added to the organization.");
    }

    public function updateRole(int $memberId, string $role, OrganizationService $organizationService): void
    {
        Gate::authorize('manageMembers', $this->organization);

        $member = OrganizationMember::where('organization_id', $this->organization->id)
            ->findOrFail($memberId);

        if ($member->user_id === $this->organization->owner_id) {
            $this->dispatch('toast', type: 'warning', message: 'The organization owner role cannot be changed.');
            return;
        }

        $newRole = OrganizationRole::from($role);
        if ($newRole === OrganizationRole::Owner) {
            $this->dispatch('toast', type: 'warning', message: 'Cannot assign owner role directly.');
            return;
        }

        $organizationService->updateMemberRole($this->organization, $member, $newRole, auth()->user());
        $this->dispatch('toast', type: 'success', message: 'Member role updated.');
    }

    public function removeMember(int $memberId, OrganizationService $organizationService): void
    {
        Gate::authorize('manageMembers', $this->organization);

        $member = OrganizationMember::where('organization_id', $this->organization->id)
            ->findOrFail($memberId);

        try {
            $organizationService->removeMember($this->organization, $member, auth()->user());
            $this->dispatch('toast', type: 'success', message: 'Member removed.');
        } catch (\InvalidArgumentException $e) {
            $this->dispatch('toast', type: 'danger', message: $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.organizations.organization-members-manager', [
            'members' => $this->organization->members()->with('user')->orderBy('id')->get(),
            'canManage' => auth()->user()->can('manageMembers', $this->organization),
        ]);
    }
}
