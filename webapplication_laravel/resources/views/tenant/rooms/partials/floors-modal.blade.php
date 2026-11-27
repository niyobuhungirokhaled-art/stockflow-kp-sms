<div class="modal fade" id="manageFloorsModal" tabindex="-1" aria-labelledby="manageFloorsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title" id="manageFloorsModalLabel">{{ __('rooms.floors') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('rooms.close') }}"></button></div>
        <div class="modal-body">
            <form action="{{ route('tenant.floors.store') }}" method="POST" class="row g-2 align-items-end mb-4">
                @csrf
                <div class="col-md-5"><label for="new-floor-name" class="form-label">{{ __('rooms.floor_name') }}</label><input id="new-floor-name" type="text" name="name" value="{{ old('name') }}" class="form-control" maxlength="100" placeholder="{{ __('rooms.floor_hint') }}" required></div>
                <div class="col-md-3"><label for="new-floor-number" class="form-label">{{ __('rooms.floor_number') }}</label><input id="new-floor-number" type="text" name="floor_number" value="{{ old('floor_number') }}" maxlength="50" class="form-control"></div>
                <div class="col-md-4"><button type="submit" class="btn btn-primary w-100">{{ __('rooms.save_floor') }}</button></div>
            </form>
            <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>{{ __('rooms.floor_name') }}</th><th>{{ __('rooms.floor_number') }}</th><th>{{ __('rooms.title') }}</th><th class="text-end">{{ __('rooms.actions') }}</th></tr></thead><tbody>
                @forelse($floors as $floor)
                    <tr><td>{{ $floor->name }}</td><td>{{ $floor->floor_number ?? '—' }}</td><td>{{ $floor->rooms_count }}</td><td class="text-end"><form action="{{ route('tenant.floors.destroy', $floor->id) }}" method="POST" onsubmit="return confirm(@js(__('rooms.delete_floor_confirm', ['name' => $floor->name])))">@csrf @method('DELETE')<button type="submit" class="btn btn-sm btn-outline-danger">{{ __('rooms.delete') }}</button></form></td></tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">{{ __('rooms.no_floors') }}</td></tr>
                @endforelse
            </tbody></table></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('rooms.close') }}</button></div>
    </div></div>
</div>
