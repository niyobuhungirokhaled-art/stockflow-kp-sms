@php
    $typeBg = $tool->type === 'consumable' ? 'rgba(14, 165, 233, 0.1)' : 'rgba(168, 85, 247, 0.1)';
    $typeColor = $tool->type === 'consumable' ? '#0ea5e9' : '#a855f7';
    $typeText = ucfirst($tool->type);
    $maxAttr = $tool->type === 'consumable' ? 'max="' . $tool->stock_quantity . '"' : '';
@endphp

<div id="tool-row-{{ $tool->id }}" class="tool-row-item tool-row-anim card border p-3 rounded-4 d-flex flex-row flex-wrap align-items-center justify-content-between gap-3 shadow-sm mb-2">
    <div class="d-flex align-items-center gap-3">
        <div class="rounded-circle d-flex align-items-center justify-content-center bg-light text-secondary" style="width: 40px; height: 40px;">
            <i class="fas fa-wrench"></i>
        </div>
        <div>
            <h6 class="mb-0 text-slate-900 fw-bold">{{ $tool->name }}</h6>
            <small class="text-muted">
                Code: <code>{{ $tool->code }}</code> | 
                <span class="badge" style="background-color: {{ $typeBg }}; color: {{ $typeColor }};">{{ $typeText }}</span> | 
                Stock: {{ $tool->stock_quantity }} {{ $tool->unit }}
            </small>
        </div>
    </div>
    
    <div class="d-flex align-items-center gap-3">
        <input type="hidden" name="tools[{{ $tool->id }}][branch_tool_id]" value="{{ $tool->id }}">
        <div class="d-flex align-items-center gap-2">
            <span class="text-muted small fw-semibold">Qty:</span>
            <input type="number" name="tools[{{ $tool->id }}][quantity_used]" value="{{ $quantity ?? 1 }}" min="1" {!! $maxAttr !!} class="form-control form-control-sm rounded-3 text-center" style="width: 80px; border-color: #cbd5e1;" required>
        </div>
        <button type="button" class="btn btn-sm btn-outline-danger rounded-circle remove-tool-btn" style="width: 32px; height: 32px; padding: 0;">
            <i class="fas fa-times"></i>
        </button>
    </div>
</div>
