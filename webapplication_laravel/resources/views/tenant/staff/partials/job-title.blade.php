<div class="col-12 mb-3">
    <label for="staff-job-title" class="form-label fw-semibold">{{ __('staff_titles.job_title') }}</label>
    <input id="staff-job-title" type="text" name="job_title" maxlength="100"
        list="staff-job-titles" aria-describedby="staff-job-title-help"
        class="form-control rounded-3 @error('job_title') is-invalid @enderror"
        value="{{ old('job_title', $staff->job_title ?? '') }}"
        placeholder="{{ __('staff_titles.placeholder') }}">
    <datalist id="staff-job-titles">
        @foreach($jobTitles ?? [] as $title)<option value="{{ $title }}"></option>@endforeach
    </datalist>
    <div id="staff-job-title-help" class="form-text">{{ __('staff_titles.help') }}</div>
    @error('job_title')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const title = document.getElementById('staff-job-title');
        const role = document.querySelector('select[name="role"]');
        if (!title || !role) return;
        function syncJobTitle() {
            const custom = title.value.trim().length > 0;
            if (custom && role.value !== 'manager') {
                role.value = 'manager';
                role.dispatchEvent(new Event('change', { bubbles: true }));
            }
            role.disabled = custom;
        }
        title.addEventListener('input', syncJobTitle);
        syncJobTitle();
    });
</script>
