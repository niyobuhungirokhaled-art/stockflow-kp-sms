<!-- Payment Proof Preview Lightbox Modal -->
<div class="modal fade" id="modalViewPaymentProof" tabindex="-1" aria-labelledby="modalViewPaymentProofLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bg-dark text-white border border-secondary border-opacity-30 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-secondary border-opacity-20 bg-black bg-opacity-40 p-3">
                <h5 class="modal-title fs-6 fw-bold text-white d-flex align-items-center gap-2" id="modalViewPaymentProofLabel">
                    <i class="bi bi-shield-check text-success fs-5"></i>
                    <span>Guest Payment Proof Screenshot</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center bg-black bg-opacity-20">
                <div class="row g-3 mb-3 text-start small border-bottom border-secondary border-opacity-20 pb-3">
                    <div class="col-md-3">
                        <span class="text-secondary font-micro d-block">Booking Reference:</span>
                        <strong id="modalPaymentProofBookingRef" class="text-warning font-mono">BK-00000000</strong>
                    </div>
                    <div class="col-md-3">
                        <span class="text-secondary font-micro d-block">Guest Name:</span>
                        <strong id="modalPaymentProofGuest" class="text-white">Guest</strong>
                    </div>
                    <div class="col-md-3">
                        <span class="text-secondary font-micro d-block">Transaction Code:</span>
                        <strong id="modalPaymentProofTransCode" class="text-info font-mono">N/A</strong>
                    </div>
                    <div class="col-md-3">
                        <span class="text-secondary font-micro d-block">Total Amount:</span>
                        <strong id="modalPaymentProofAmount" class="text-emerald font-mono">TZS 0</strong>
                    </div>
                </div>

                <!-- Proof Image Frame -->
                <div class="position-relative d-inline-block rounded-3 overflow-hidden border border-secondary border-opacity-30 shadow" style="max-height: 550px; max-width: 100%;">
                    <img id="modalPaymentProofImg" src="" alt="Payment Proof Screenshot" class="img-fluid rounded" style="max-height: 520px; object-fit: contain; background-color: #050b14;" />
                </div>
            </div>
            <div class="modal-footer border-secondary border-opacity-20 bg-black bg-opacity-40 p-3 d-flex justify-content-between">
                <span class="text-secondary font-micro">Verify the amount & transaction code against your merchant account.</span>
                <div class="d-flex gap-2">
                    <a id="modalPaymentProofDownload" href="#" target="_blank" class="btn btn-sm btn-outline-light rounded-pill px-3 font-micro">
                        <i class="bi bi-download"></i> Open Full Image
                    </a>
                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-4 font-micro" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>
