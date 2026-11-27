@extends('layouts.business')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-sm-12">
            <div class="card shadow-sm border-0">
                <div class="card-header d-flex justify-content-between align-items-center bg-white py-3">
                    <div class="header-title">
                        <h4 class="card-title mb-0">
                            <i class="fas fa-envelope text-primary me-2"></i> Jumbe za Wateja (Storefront Messages)
                        </h4>
                        <p class="text-muted small mb-0 mt-1">Soma na kusimamia meseji kutoka kwa wateja waliotembelea duka lako la mtandaoni.</p>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Mteja</th>
                                    <th>Mawasiliano</th>
                                    <th>Kichwa cha Habari</th>
                                    <th>Ujumbe</th>
                                    <th>Tarehe</th>
                                    <th class="text-end">Vitendo</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($messages as $msg)
                                    <tr class="{{ $msg->is_read ? '' : 'fw-bold bg-light' }}">
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-40 bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3 shadow-sm">
                                                    {{ strtoupper(substr($msg->name, 0, 1)) }}
                                                </div>
                                                <div>
                                                    <h6 class="mb-0">{{ $msg->name }}</h6>
                                                    <small class="text-muted">
                                                        @if($msg->branch)
                                                            <span class="badge bg-soft-info text-info">{{ $msg->branch->name }}</span>
                                                        @else
                                                            <span class="badge bg-soft-secondary text-secondary">Duka Kuu</span>
                                                        @endif
                                                    </small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="small">
                                                <i class="far fa-envelope text-muted me-1"></i> <a href="mailto:{{ $msg->email }}">{{ $msg->email }}</a><br>
                                                @if($msg->phone)
                                                    <i class="fas fa-phone-alt text-muted me-1 mt-1"></i> <a href="tel:{{ $msg->phone }}">{{ $msg->phone }}</a>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            {{ \Illuminate\Support\Str::limit($msg->subject, 30) }}
                                        </td>
                                        <td>
                                            <span class="text-muted">{{ \Illuminate\Support\Str::limit($msg->message, 40) }}</span>
                                        </td>
                                        <td>
                                            <span class="small text-muted" title="{{ $msg->created_at->format('d M Y, H:i') }}">
                                                {{ $msg->created_at->diffForHumans() }}
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <button type="button" class="btn btn-sm btn-icon btn-soft-primary" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#viewMessageModal{{ $msg->id }}" title="Soma Ujumbe">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            
                                            <form action="{{ route('tenant.storefront-messages.destroy', $msg->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-icon btn-soft-danger" onclick="return confirm('Una uhakika unataka kufuta ujumbe huu?')" title="Futa">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>

                                    <!-- Read Message Modal -->
                                    <div class="modal fade" id="viewMessageModal{{ $msg->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content border-0 shadow">
                                                <div class="modal-header bg-light border-0 pb-0">
                                                    <div class="d-flex align-items-center">
                                                        <div class="avatar-50 bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3">
                                                            <i class="fas fa-user"></i>
                                                        </div>
                                                        <div>
                                                            <h5 class="modal-title mb-0">{{ $msg->name }}</h5>
                                                            <p class="text-muted small mb-0">{{ $msg->email }} {{ $msg->phone ? ' | ' . $msg->phone : '' }}</p>
                                                        </div>
                                                    </div>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body pt-4">
                                                    <h6 class="fw-bold mb-3">Kuhusu: {{ $msg->subject }}</h6>
                                                    <div class="p-3 bg-light rounded" style="white-space: pre-wrap; font-size: 15px; color: #475569;">{{ $msg->message }}</div>
                                                    <div class="mt-3 text-end text-muted small">
                                                        Iliingia: {{ $msg->created_at->format('d M Y, H:i') }}
                                                    </div>
                                                </div>
                                                <div class="modal-footer border-0 bg-light">
                                                    @if(!$msg->is_read)
                                                        <form action="{{ route('tenant.storefront-messages.mark-read', $msg->id) }}" method="POST">
                                                            @csrf
                                                            <button type="submit" class="btn btn-primary">Weka Alama Imesomwa</button>
                                                        </form>
                                                    @else
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Funga</button>
                                                    @endif
                                                    <a href="mailto:{{ $msg->email }}?subject=Re: {{ $msg->subject }}" class="btn btn-success"><i class="fas fa-reply me-2"></i> Jibu kwa Email</a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-5">
                                            <div class="mb-3">
                                                <i class="far fa-envelope-open text-muted fa-3x"></i>
                                            </div>
                                            <h6 class="text-muted">Hakuna jumbe zozote kutoka kwa wateja kwa sasa.</h6>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($messages->hasPages())
                <div class="card-footer bg-white">
                    {{ $messages->links() }}
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
