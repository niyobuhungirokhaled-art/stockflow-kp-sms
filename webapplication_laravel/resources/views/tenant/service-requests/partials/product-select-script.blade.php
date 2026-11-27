function enhanceProductSelect(select, onChange) {
    if (window.jQuery && window.jQuery.fn.select2) {
        window.jQuery(select).select2({
            theme: 'bootstrap-5',
            width: '100%',
            placeholder: @json(__('service_request_edit.select_product')),
            minimumResultsForSearch: 0,
            dropdownParent: window.jQuery(select.closest('.modal') || document.body),
        }).on('change.serviceRequestProduct', onChange);
    } else {
        select.addEventListener('change', onChange);
    }
}

function destroyProductSelect(select) {
    if (window.jQuery && window.jQuery.fn.select2) {
        const productSelect = window.jQuery(select);
        productSelect.off('.serviceRequestProduct');
        if (productSelect.hasClass('select2-hidden-accessible')) {
            productSelect.select2('destroy');
        }
    }
}
