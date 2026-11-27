@push('styles')
<style>
    .ap-correction-modal .modal-dialog { max-width: 600px; }
    .ap-correction-modal .modal-content {
        background: var(--ap-surface);
        color: var(--ap-text);
        border: 1px solid var(--ap-border);
        border-radius: 18px;
        overflow: hidden;
    }
    .ap-correction-modal .modal-header,
    .ap-correction-modal .modal-footer { border-color: var(--ap-border); padding: 20px 24px; }
    .ap-correction-modal .modal-body { padding: 24px; }
    .ap-correction-modal .ap-correction-icon {
        display: grid; place-items: center; width: 44px; height: 44px;
        flex-shrink: 0; border-radius: 12px; color: #b45309; background: #fef3c7;
    }
    .ap-correction-modal .ap-correction-context {
        background: var(--ap-surface-muted); border: 1px solid var(--ap-border);
        border-radius: 12px; padding: 16px; overflow-wrap: anywhere;
    }
    .ap-correction-modal .ap-correction-muted { color: var(--ap-muted); }
    .ap-correction-modal textarea.form-control {
        min-height: 150px; padding: 14px; line-height: 1.6; border-radius: 10px;
        background: var(--ap-surface-muted); border-color: var(--ap-border); color: var(--ap-text);
    }
    .ap-correction-modal textarea.form-control::placeholder { color: var(--ap-muted); }
    .ap-correction-modal textarea.form-control:focus {
        border-color: #d97706; box-shadow: 0 0 0 3px rgba(217, 119, 6, .16);
    }
    .ap-correction-modal .btn-outline-secondary { color: var(--ap-text); border-color: var(--ap-border); }
    html[data-bs-theme="dark"] .ap-correction-modal .ap-correction-icon { color: #fbbf24; background: rgba(245, 158, 11, .14); }
    @media (max-width: 575px) {
        .ap-correction-modal .modal-header, .ap-correction-modal .modal-body, .ap-correction-modal .modal-footer { padding: 18px; }
        .ap-correction-modal .modal-footer .btn { flex: 1 1 auto; }
    }
</style>
@endpush

<div class="modal fade coa-payables-shell ap-correction-modal" id="purchaseCorrectionModal" tabindex="-1" aria-labelledby="purchaseCorrectionModalLabel" aria-describedby="purchaseCorrectionDescription" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" id="purchaseCorrectionForm" class="modal-content shadow-lg">
            @csrf
            <div class="modal-header align-items-start gap-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="ap-correction-icon"><i class="bi bi-arrow-return-left fs-5" aria-hidden="true"></i></span>
                    <div>
                        <h5 class="modal-title fw-bold mb-1" id="purchaseCorrectionModalLabel">{{ __('accounting.purchase_correction_return') }}</h5>
                        <p class="ap-correction-muted small mb-0" id="purchaseCorrectionDescription">{{ __('accounting.purchase_correction_dialog_description') }}</p>
                    </div>
                </div>
                <button type="button" class="btn-close mt-1" data-bs-dismiss="modal" aria-label="{{ __('messages.cancel') }}"></button>
            </div>
            <div class="modal-body">
                <div class="ap-correction-context mb-4">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="ap-correction-muted small mb-1">{{ __('messages.purchase_no') }}</div>
                            <div class="fw-bold" id="correctionPurchaseNo"></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="ap-correction-muted small mb-1">{{ __('messages.supplier') }}</div>
                            <div class="fw-semibold" id="correctionSupplier"></div>
                        </div>
                        <div class="col-12 border-top pt-3">
                            <div class="ap-correction-muted small mb-1">{{ __('accounting.purchase_correction_recipient') }}</div>
                            <div class="fw-semibold"><i class="bi bi-person me-1" aria-hidden="true"></i><span id="correctionCreator"></span></div>
                        </div>
                    </div>
                </div>
                <label for="purchaseCorrectionReason" class="form-label fw-semibold">{{ __('accounting.purchase_correction_reason') }} <span class="text-danger" aria-hidden="true">*</span></label>
                <textarea id="purchaseCorrectionReason" name="reason" class="form-control" rows="5" maxlength="1000" required placeholder="{{ __('accounting.purchase_correction_placeholder') }}" aria-describedby="purchaseCorrectionHint purchaseCorrectionCount"></textarea>
                <div class="d-flex justify-content-between align-items-start gap-3 mt-2">
                    <small class="ap-correction-muted" id="purchaseCorrectionHint">{{ __('accounting.purchase_correction_delivery_hint') }}</small>
                    <small class="ap-correction-muted text-nowrap" id="purchaseCorrectionCount">0 / 1000</small>
                </div>
            </div>
            <div class="modal-footer gap-2">
                <button type="button" class="btn btn-outline-secondary rounded-3 px-4 py-2" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                <button type="submit" class="btn btn-warning fw-semibold rounded-3 px-4 py-2" id="purchaseCorrectionSubmit" disabled>
                    <i class="bi bi-send me-1" aria-hidden="true"></i>{{ __('accounting.purchase_correction_return') }}
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('purchaseCorrectionModal');
    const form = document.getElementById('purchaseCorrectionForm');
    const reason = document.getElementById('purchaseCorrectionReason');
    const submit = document.getElementById('purchaseCorrectionSubmit');
    const count = document.getElementById('purchaseCorrectionCount');
    modal.addEventListener('show.bs.modal', function (event) {
        const trigger = event.relatedTarget;
        form.reset();
        form.removeAttribute('action');
        reason.setCustomValidity('');
        count.textContent = '0 / 1000';
        submit.disabled = true;
        if (!trigger?.dataset.returnUrl) return;
        form.action = trigger.dataset.returnUrl;
        document.getElementById('correctionPurchaseNo').textContent = trigger.dataset.purchaseNo || '';
        document.getElementById('correctionSupplier').textContent = trigger.dataset.supplier || '';
        document.getElementById('correctionCreator').textContent = trigger.dataset.creator || '';
        submit.disabled = false;
    });
    modal.addEventListener('shown.bs.modal', () => reason.focus());
    reason.addEventListener('input', function () {
        reason.setCustomValidity('');
        count.textContent = `${reason.value.length} / 1000`;
    });
    form.addEventListener('submit', function (event) {
        if (!form.hasAttribute('action') || !reason.value.trim()) {
            event.preventDefault();
            reason.setCustomValidity(@json(__('accounting.purchase_correction_reason_required')));
            reason.reportValidity();
            return;
        }
        submit.disabled = true;
    });
});
</script>
@endpush
