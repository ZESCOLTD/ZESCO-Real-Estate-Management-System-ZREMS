<div class="modal fade" id="role-members" tabindex="-1" role="dialog"
     aria-labelledby="role-members-title" wire:ignore.self>
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="role-members-title">Users assigned to {{ $membersRole?->name ?? 'this role' }}</h2>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                @if ($members?->total())
                    <p class="small text-muted">Showing {{ $members->firstItem() }}&ndash;{{ $members->lastItem() }} of {{ $members->total() }} users</p>
                    <div class="table-responsive">
                        <table class="table mb-0 app-register__table" aria-labelledby="role-members-title">
                            <thead>
                                <tr>
                                    <th scope="col">Name</th>
                                    <th scope="col">Email</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($members as $member)
                                    <tr wire:key="role-member-{{ $member->id }}">
                                        <td class="app-register__name">{{ $member->name }}</td>
                                        <td>{{ $member->email ?: '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($members->hasPages())
                        <div class="app-register__footer mt-3 p-0">
                            {{ $members->links('livewire::simple-bootstrap') }}
                        </div>
                    @endif
                @elseif ($membersRole)
                    <p class="text-muted mb-0">No users are assigned to this role.</p>
                @endif
            </div>

            <div class="modal-footer">
                <button type="button" class="btn app-register__button" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
