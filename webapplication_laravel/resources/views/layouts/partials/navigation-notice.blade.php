@if(session('navigation_notice'))
    <div class="alert alert-info m-3" role="status" style="border-radius: 12px;">
        {{ session('navigation_notice') }}
    </div>
@endif
