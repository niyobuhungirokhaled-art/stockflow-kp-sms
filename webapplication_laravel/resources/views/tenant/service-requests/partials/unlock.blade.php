@if($lockedRequest->isCompleted() && $lockedRequest->canUnlock(auth()->user()))
    @if($lockedRequest->isUnlockedForOwner())
        <a href="{{ route('tenant.service-requests.edit', $lockedRequest->id) }}" class="{{ $unlockButtonClass }}">
            <i class="bi bi-pencil-square me-1"></i>{{ __('messages.edit_service_request') }}
        </a>
    @else
        <form method="POST" action="{{ route('tenant.service-requests.unlock', $lockedRequest->id) }}">
            @csrf
            <button type="submit" class="{{ $unlockButtonClass }}">
                <i class="bi bi-unlock me-1"></i>{{ __('service_request_show.unlock') }}
            </button>
        </form>
    @endif
@endif
