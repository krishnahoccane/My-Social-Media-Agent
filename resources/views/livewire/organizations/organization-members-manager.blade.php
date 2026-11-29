<div>
    @if ($canManage)
        <form wire:submit="addMember" class="row g-2 align-items-end mb-4">
            <div class="col-md-6">
                <label class="form-label small fw-medium">Add existing user by email</label>
                <input type="email" wire:model="email" class="form-control @error('email') is-invalid @enderror" placeholder="teammate@company.com">
                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-medium">Role</label>
                <select wire:model="role" class="form-select">
                    <option value="admin">Admin</option>
                    <option value="editor">Editor</option>
                    <option value="viewer">Viewer</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">Add Member</button>
            </div>
        </form>
    @endif

    <x-ui.table :headers="['Member', 'Email', 'Role', 'Joined', 'Actions']">
        @forelse ($members as $member)
            <tr>
                <td class="fw-medium">{{ $member->user?->name ?? 'Unknown' }}</td>
                <td class="text-body-secondary small">{{ $member->user?->email ?? '—' }}</td>
                <td>
                    @if ($canManage && $member->user_id !== $organization->owner_id)
                        <select class="form-select form-select-sm" style="max-width: 130px;"
                            wire:change="updateRole({{ $member->id }}, $event.target.value)">
                            <option value="admin" @selected($member->role->value === 'admin')>Admin</option>
                            <option value="editor" @selected($member->role->value === 'editor')>Editor</option>
                            <option value="viewer" @selected($member->role->value === 'viewer')>Viewer</option>
                        </select>
                    @else
                        <span class="badge text-bg-primary">{{ $member->role->label() }}</span>
                    @endif
                </td>
                <td class="text-body-secondary small">{{ $member->joined_at?->format('M j, Y') ?? '—' }}</td>
                <td>
                    @if ($canManage && $member->user_id !== $organization->owner_id)
                        <button type="button" wire:click="removeMember({{ $member->id }})" class="btn btn-sm btn-outline-danger">Remove</button>
                    @else
                        <span class="text-body-secondary small">—</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="text-center text-body-secondary py-4">No members found.</td>
            </tr>
        @endforelse
    </x-ui.table>
</div>
