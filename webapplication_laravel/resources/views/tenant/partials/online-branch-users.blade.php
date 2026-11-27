@php
    $authUser = auth()->user();
    $onlineUsers = $onlineBranchUsers ?? collect();
    $totalStaff = (int) ($totalBusinessUsersCount ?? $onlineUsers->count());
@endphp
@if($authUser && $authUser->isBusinessOwner())
<div class="{{ $cardClass ?? 'dash-card' }} p-3 p-md-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
            <span class="d-inline-block rounded-circle bg-success" style="width: 10px; height: 10px; box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.18);"></span>
            <h5 class="mb-0 fw-bold" style="font-size: 1rem;">Online Branch Users</h5>
            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1" style="font-size: 0.75rem;">
                {{ $onlineUsers->count() }} / {{ $totalStaff }} online
            </span>
        </div>
        @if($authUser->hasPermission('manage_users'))
            <a href="{{ route('tenant.staff.index') }}" class="small text-primary text-decoration-none fw-semibold">
                Manage Staff &rarr;
            </a>
        @endif
    </div>

    @if($onlineUsers->isEmpty())
        <div class="text-center py-4 text-muted small">
            <i class="bi bi-people fs-3 d-block mb-1 opacity-50"></i>
            No branch users active in the last 5 minutes.
        </div>
    @else
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr class="text-uppercase text-muted" style="font-size: 0.72rem;">
                        <th>User</th>
                        <th>Role</th>
                        <th>Branch</th>
                        <th class="text-end">Last Active</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($onlineUsers as $onlineUser)
                        @php
                            $branchNames = collect();
                            if ($onlineUser->branch) {
                                $branchNames->push($onlineUser->branch->name);
                            }
                            if ($onlineUser->relationLoaded('managedBranches') && $onlineUser->managedBranches->isNotEmpty()) {
                                foreach ($onlineUser->managedBranches as $managedBranch) {
                                    $branchNames->push($managedBranch->name);
                                }
                            }
                            $branchNames = $branchNames->filter()->unique()->values();
                            $branchLabel = $onlineUser->isBusinessOwner() && $branchNames->isEmpty()
                                ? 'All Branches'
                                : ($branchNames->isNotEmpty() ? $branchNames->implode(', ') : 'Unassigned');
                        @endphp
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary fw-bold flex-shrink-0" style="width: 32px; height: 32px; font-size: 0.78rem;">
                                        {{ strtoupper(substr(trim($onlineUser->name), 0, 1)) }}
                                    </span>
                                    <div>
                                        <span class="fw-semibold d-block small">
                                            {{ $onlineUser->name }}
                                            @if((int) $onlineUser->id === (int) $authUser->id)
                                                <span class="badge bg-secondary-subtle text-secondary ms-1" style="font-size: 0.68rem;">You</span>
                                            @endif
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill" style="font-size: 0.72rem;">
                                    {{ $onlineUser->display_role }}
                                </span>
                            </td>
                            <td class="small">{{ $branchLabel }}</td>
                            <td class="text-end small text-success fw-semibold text-nowrap">
                                <span class="d-inline-block rounded-circle bg-success me-1" style="width: 7px; height: 7px;"></span>
                                {{ $onlineUser->last_seen_at ? \Illuminate\Support\Carbon::parse($onlineUser->last_seen_at)->diffForHumans() : 'Online' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endif
