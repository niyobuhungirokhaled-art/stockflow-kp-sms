@extends('layouts.superadmin')

@section('title', 'Send SMS')
@section('header_title', 'Send SMS')
@section('header_subtitle', 'Choose a user and send a message to their registered phone number.')

@section('content')
    @if($business)
        <div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>Unatuma SMS kwa mtumiaji wa <strong>{{ $business->name }}</strong>. Chagua mtu mmoja hapa chini.</span>
            <a href="{{ route('superadmin.businesses') }}" class="btn btn-sm btn-outline-primary">Rudi Businesses</a>
        </div>
    @endif
    @if(session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="card-header"><h4 class="card-title">Send a message</h4></div>
        <div class="card-body">
            <form action="{{ route('superadmin.sms.index') }}" method="GET" class="row g-2 mb-4">
                @if($business)<input type="hidden" name="business_id" value="{{ $business->id }}">@endif
                <div class="col-sm-9">
                    <label for="sms-search" class="form-label">Find a user</label>
                    <input id="sms-search" name="search" type="search" maxlength="100" class="form-control" value="{{ $search }}" placeholder="Name, email, phone, or business">
                </div>
                <div class="col-sm-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-outline-primary">Search</button>
                    @if($search !== '')
                        <a href="{{ route('superadmin.sms.index', array_filter(['business_id' => $business?->id])) }}" class="btn btn-link">Clear</a>
                    @endif
                </div>
            </form>

            <form action="{{ route('superadmin.sms.store') }}" method="POST" id="send-sms-form">
                @csrf
                @if($business)<input type="hidden" name="business_id" value="{{ $business->id }}">@endif
                <fieldset class="mb-4">
                    <legend class="h6">1. Select a recipient</legend>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead><tr><th scope="col">Select</th><th scope="col">User</th><th scope="col">Business</th><th scope="col">Phone</th></tr></thead>
                            <tbody>
                                @forelse($users as $user)
                                    @php($canReceiveSms = \App\Services\MshastraSmsService::formatPhoneNumber($user->phone) !== null)
                                    <tr>
                                        <td>
    <input
        class="form-check-input"
        type="checkbox"
        name="user_ids[]"
        value="{{ $user->id }}"
        id="sms-user-{{ $user->id }}"
        @disabled(!$canReceiveSms)
    >
</td>
                                        <td><label for="sms-user-{{ $user->id }}" class="fw-semibold">{{ $user->name }}</label><div class="small text-muted">{{ $user->email }}</div></td>
                                        <td>{{ $user->business?->name ?? '—' }}</td>
                                        <td>{{ $user->phone ?: 'No phone number' }}@unless($canReceiveSms)<div class="small text-danger">Valid phone number required</div>@endunless</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted">No users found. Try another search.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    {{ $users->links() }}
                </fieldset>

                <div class="mb-3">
                    <label for="sms-template" class="form-label">Message template</label>
                    <select id="sms-template" class="form-select mb-3">
                        <option value="">Write your own message</option>
                        <option value="introduction">Introduce StockFlow (Kiswahili)</option>
                        <option value="welcome">Welcome a registered user (Kiswahili)</option>
                    </select>
                    <label for="sms-message" class="form-label fw-semibold">2. Write your message</label>
                    <textarea id="sms-message" name="message" rows="5" class="form-control" maxlength="1600" required aria-describedby="sms-message-help">{{ old('message') }}</textarea>
                    <div id="sms-message-help" class="form-text"><span id="sms-character-count">0</span> / 1,600 characters. Long messages may use multiple SMS credits.</div>
                </div>
                <p class="text-muted small">New business owners and customers with valid phone numbers automatically receive a welcome SMS after successful registration.</p>
                <button type="submit" class="btn btn-primary" @disabled($users->isEmpty())><i class="fas fa-paper-plane me-2" aria-hidden="true"></i>Send SMS</button>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const smsForm = document.getElementById('send-sms-form');
    const smsMessage = document.getElementById('sms-message');
    const smsTemplate = document.getElementById('sms-template');
    const updateSmsCount = () => document.getElementById('sms-character-count').textContent = smsMessage.value.length;
    const applySmsTemplate = () => {
        const user = smsForm.querySelector('input[name="user_id"]:checked');
        if (user && smsTemplate.value) {
            smsMessage.value = user.dataset[smsTemplate.value];
            updateSmsCount();
        }
    };
    smsTemplate.addEventListener('change', applySmsTemplate);
    smsForm.querySelectorAll('input[name="user_ids[]"]').forEach(input => input.addEventListener('change', updateSmsCount));
    smsMessage.addEventListener('input', updateSmsCount);
    updateSmsCount();
    document.getElementById('send-sms-form').addEventListener('submit', function () {
        const button = this.querySelector('button[type="submit"]');
        button.disabled = true;
        button.textContent = 'Sending…';
    });
    const storageKey = 'stockflow_sms_selected_users';
const form = document.getElementById('send-sms-form');

function getSelectedIds() {
    try {
        const raw = JSON.parse(sessionStorage.getItem(storageKey) || '[]');
        return Array.isArray(raw) ? raw.map(String) : [];
    } catch (e) {
        return [];
    }
}

function saveSelectedIds(ids) {
    sessionStorage.setItem(storageKey, JSON.stringify([...new Set(ids.map(String))]));
}

if (form) {
    const checkboxes = Array.from(form.querySelectorAll('input[type="checkbox"][name="user_ids[]"]'));
    const savedIds = new Set(getSelectedIds());

    checkboxes.forEach((cb) => {
        if (!cb.disabled && savedIds.has(String(cb.value))) {
            cb.checked = true;
        }

        cb.addEventListener('change', () => {
            const current = new Set(getSelectedIds());
            if (cb.checked && !cb.disabled) {
                current.add(String(cb.value));
            } else {
                current.delete(String(cb.value));
            }
            saveSelectedIds(Array.from(current));
        });
    });

    form.addEventListener('submit', () => {
        form.querySelectorAll('input[type="hidden"][data-persisted-user="1"]').forEach((el) => el.remove());

        const visibleChecked = new Set(
            checkboxes.filter((cb) => cb.checked && !cb.disabled).map((cb) => String(cb.value))
        );

        getSelectedIds().forEach((id) => {
            if (!visibleChecked.has(id)) {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'user_ids[]';
                hidden.value = id;
                hidden.setAttribute('data-persisted-user', '1');
                form.appendChild(hidden);
            }
        });
    });
}
</script>
@endpush
