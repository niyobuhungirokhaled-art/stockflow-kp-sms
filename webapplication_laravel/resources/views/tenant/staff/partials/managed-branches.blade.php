@php
    $selectedManagedBranches = old('branch_ids', isset($staff) ? $staff->managedBranches->pluck('id')->all() : []);
@endphp
<div class="mt-3 managed-branches" hidden>
    <label class="form-label fw-semibold">{{ __('staff_branches.additional_branches') }}</label>
    <div class="border rounded-3 p-3">
        @foreach ($branches as $managedBranch)
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="branch_ids[]"
                    value="{{ $managedBranch->id }}" id="managed-branch-{{ $managedBranch->id }}"
                    @checked(in_array($managedBranch->id, (array) $selectedManagedBranches))>
                <label class="form-check-label" for="managed-branch-{{ $managedBranch->id }}">{{ $managedBranch->name }}</label>
            </div>
        @endforeach
    </div>
    <small class="text-muted">{{ __('staff_branches.help') }}</small>
    @error('branch_ids') <div class="text-danger">{{ $message }}</div> @enderror
    @error('branch_ids.*') <div class="text-danger">{{ $message }}</div> @enderror
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const role = document.querySelector('select[name="role"]');
        const branches = document.querySelector('.managed-branches');
        const primaryBranch = document.querySelector('select[name="branch_id"]');
        function toggleManagedBranches() {
            branches.hidden = !['manager', 'accountant'].includes(role.value);
            branches.querySelectorAll('input').forEach(input => input.disabled = branches.hidden);
            const checked = Array.from(branches.querySelectorAll('input:checked'));
            primaryBranch.required = branches.hidden || checked.length === 0;
            if (!branches.hidden && checked.length > 0 && !checked.some(input => input.value === primaryBranch.value)) {
                primaryBranch.value = checked[0].value;
            }
        }
        role.addEventListener('change', toggleManagedBranches);
        branches.addEventListener('change', toggleManagedBranches);
        toggleManagedBranches();
    });
</script>
