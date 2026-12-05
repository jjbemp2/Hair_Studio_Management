@extends('layouts.main')

@section('css')
<style>
    .bookings-toolbar {
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 1rem;
    }
    .bookings-toolbar .card-title {
        margin: 0;
    }
    .bookings-filter-bar {
        background: #faf8f5;
        border: 1px solid #eae2d5;
        border-radius: 10px !important;
        padding: 1rem 1.15rem;
        margin-bottom: 1.25rem;
    }
    #basic-datatable th,
    #basic-datatable td {
        padding: 0.6rem 0.55rem !important;
        font-size: 0.82rem;
        vertical-align: middle;
        white-space: normal;
    }
    #basic-datatable th {
        font-size: 0.72rem;
        letter-spacing: 0.4px;
    }
    #basic-datatable .btn-sm {
        padding: 0.28rem 0.45rem;
        font-size: 0.72rem;
        white-space: nowrap;
    }
</style>
@endsection

@section('content')
<div class="main-content app-content mt-0">
    <div class="side-app">
        <div class="page-header">
            <h1 class="page-title">Manage Bookings</h1>
            <div>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Bookings</li>
                </ol>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                <div class="card">
                    <div class="card-header border-bottom-0">
                        <div class="bookings-toolbar w-100">
                            <h3 class="card-title">All Bookings</h3>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="text-muted small">{{ $bookings->count() }} record(s)</span>
                                @if(auth()->user()?->canManageChairBookings())
                                    <a href="{{ route('bookings.calendar') }}" class="btn btn-outline-dark btn-sm">
                                        <i class="fe fe-calendar"></i> Calendar View
                                    </a>
                                    <button type="button" class="btn btn-sm px-3" style="background:#c6a34d; color:#fff; font-weight:600;" data-bs-toggle="modal" data-bs-target="#studioHireModal">
                                        <i class="fe fe-home"></i> Create Studio Hire
                                    </button>
                                    <a href="{{ route('stylist.book') }}" class="btn btn-dark btn-sm">
                                        <i class="fe fe-plus"></i> Add Chair Booking
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="{{ route('bookings.index') }}" class="bookings-filter-bar">
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-2 col-md-3">
                                    <label class="form-label small fw-bold text-muted text-uppercase mb-1">Booking Type</label>
                                    <select name="booking_type" class="form-select form-select-sm">
                                        <option value="all" {{ ($bookingType ?? 'all') === 'all' ? 'selected' : '' }}>All Bookings</option>
                                        <option value="chair" {{ ($bookingType ?? 'all') === 'chair' ? 'selected' : '' }}>Chair Bookings</option>
                                        <option value="studio_hire" {{ ($bookingType ?? 'all') === 'studio_hire' ? 'selected' : '' }}>Full Studio Hire</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-3">
                                    <label class="form-label small fw-bold text-muted text-uppercase mb-1">Date Type</label>
                                    <select name="date_mode" class="form-select form-select-sm">
                                        <option value="usage" {{ ($dateMode ?? 'usage') === 'usage' ? 'selected' : '' }}>Actual Usage Date</option>
                                        <option value="payment" {{ ($dateMode ?? 'usage') === 'payment' ? 'selected' : '' }}>Payment Date</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-3">
                                    <label class="form-label small fw-bold text-muted text-uppercase mb-1">From Date</label>
                                    <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $startDate ?? '' }}">
                                </div>
                                <div class="col-lg-2 col-md-3">
                                    <label class="form-label small fw-bold text-muted text-uppercase mb-1">To Date</label>
                                    <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $endDate ?? '' }}">
                                </div>
                                <div class="col-lg-4 col-md-12 d-flex flex-wrap gap-2 justify-content-lg-end">
                                    <button type="submit" class="btn btn-sm btn-dark px-3">Filter</button>
                                    <a href="{{ route('bookings.index', ['date_mode' => 'payment', 'start_date' => now()->toDateString(), 'end_date' => now()->toDateString()]) }}" class="btn btn-sm btn-outline-success">Paid Today</a>
                                    <a href="{{ route('bookings.index', ['date_mode' => 'usage', 'start_date' => now()->toDateString(), 'end_date' => now()->toDateString()]) }}" class="btn btn-sm btn-outline-secondary">Used Today</a>
                                    @if(!empty($startDate) || !empty($endDate) || ($bookingType ?? 'all') !== 'all')
                                        <a href="{{ route('bookings.index') }}" class="btn btn-sm btn-outline-danger">Reset</a>
                                    @endif
                                </div>
                            </div>
                        </form>

                        <div class="table-responsive" id="dt-wrapper">
                            <table class="table table-bordered border-bottom w-100" id="basic-datatable">
                                <thead>
                                    <tr>
                                        <th class="border-bottom-0">ID</th>
                                        <th class="border-bottom-0">Stylist</th>
                                        <th class="border-bottom-0">Usage Date &amp; Time</th>
                                        <th class="border-bottom-0">Payment Date</th>
                                        <th class="border-bottom-0">Duration</th>
                                        <th class="border-bottom-0">Amount</th>
                                        <th class="border-bottom-0">Chairs</th>
                                        <th class="border-bottom-0">Status</th>
                                        <th class="border-bottom-0">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($bookings as $b)
                                        <tr>
                                            <td data-order="{{ $b->id }}">
                                                @if(auth()->user()?->canManageChairBookings())
                                                    <a href="{{ route('bookings.show', $b->id) }}">#{{ $b->id }}</a>
                                                @else
                                                    #{{ $b->id }}
                                                @endif
                                            </td>
                                            <td>
                                                @if($b->user)
                                                    {{ $b->user->name }}
                                                    <br>
                                                    <small class="text-muted">{{ $b->user->email }}</small>
                                                @else
                                                    {{ $b->guest_name ?? 'Guest' }}
                                                    <span class="badge bg-secondary ms-1" style="font-size:0.6rem;">Guest</span>
                                                    <br>
                                                    <small class="text-muted">{{ $b->guest_email }}</small>
                                                @endif
                                                <br>
                                                @if($b->consent_photography)
                                                    <span class="badge bg-success mt-1" style="font-size: 0.65rem;"><i class="fe fe-camera"></i> Consented to Photography</span>
                                                @else
                                                    <span class="badge bg-light text-muted mt-1 border" style="font-size: 0.65rem;"><i class="fe fe-camera-off"></i> No Photo Consent</span>
                                                @endif
                                            </td>
                                            <td>
                                                <small>
                                                    <strong>Start:</strong> {{ optional($b->start_datetime)->format('d M Y, h:i A') ?? '—' }}<br>
                                                    <strong>End:</strong> {{ optional($b->end_datetime)->format('d M Y, h:i A') ?? '—' }}
                                                </small>
                                            </td>
                                            <td data-order="{{ optional($b->paid_at)->timestamp ?? 0 }}">
                                                @if($b->paid_at)
                                                    <small>
                                                        <strong class="text-success">{{ $b->paid_at->copy()->timezone(config('app.timezone'))->format('d M Y') }}</strong><br>
                                                        <span class="text-muted">{{ $b->paid_at->copy()->timezone(config('app.timezone'))->format('h:i A') }}</span>
                                                    </small>
                                                @else
                                                    <span class="badge bg-light text-muted border">Unpaid</span>
                                                @endif
                                            </td>
                                            <td>{{ $b->duration_hours }} hrs</td>
                                            <td>
                                                £{{ number_format((float) $b->total_amount, 2) }}
                                                @if($b->coupon_code)
                                                    <br><small class="text-success"><i class="fe fe-tag"></i> {{ $b->coupon_code }} (-£{{ number_format((float) $b->discount_amount, 2) }})</small>
                                                @endif
                                                @if($b->package_hours_used > 0)
                                                    <br><span class="badge bg-info mt-1" style="font-size: 0.65rem;"><i class="fe fe-package"></i> Bundle Used ({{ $b->package_hours_used }} hrs)</span>
                                                @endif
                                                @if($b->is_amendment)
                                                    <br><span class="badge bg-secondary mt-1" style="font-size: 0.65rem;"><i class="fe fe-edit"></i> Amended Booking</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($b->isStudioHire())
                                                    <span class="badge text-white" style="background:#461111;">Full Studio Hire</span>
                                                    <br><small class="text-muted">Exclusive Space</small>
                                                @else
                                                    @forelse($b->chairs as $c)
                                                        <span class="badge bg-light text-dark border">{{ $c->name }}</span>
                                                    @empty
                                                        <span class="text-muted">—</span>
                                                    @endforelse
                                                    @if($b->setup_type && $b->setup_type !== 'any')
                                                        <br><small class="text-muted"><strong>Setup:</strong> {{ $b->setup_type === 'makeup' ? 'Make-up Chair' : 'Hair Stylist Chair' }}</small>
                                                    @endif
                                                @endif
                                            </td>
                                            <td>
                                                @if($b->status === 'pending_approval')
                                                    <span class="badge bg-warning text-dark">Pending Approval</span>
                                                @elseif($b->status === 'pending_payment')
                                                    <span class="badge bg-info text-dark">Pending Payment</span>
                                                    @if($b->expires_at)
                                                        <br><small class="text-danger admin-timer" data-expires="{{ \Carbon\Carbon::parse($b->expires_at)->toIso8601String() }}">Wait: --:--</small>
                                                    @endif
                                                @elseif($b->status === 'confirmed')
                                                    <span class="badge bg-success">Confirmed</span>
                                                @elseif($b->status === 'cancelled')
                                                    <span class="badge bg-danger">Cancelled</span>
                                                @elseif($b->status === 'cancelled_late_response')
                                                    <span class="badge bg-danger">Cancelled (Late Response)</span>
                                                @else
                                                    <span class="badge bg-secondary">{{ $b->status }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                @php
                                                    $canStaffCancel = auth()->user()?->canManageChairBookings()
                                                        && !in_array($b->status, ['cancelled', 'cancelled_late_response'], true);
                                                    $canOpenRefund = auth()->user()?->canManageChairBookings()
                                                        && (float) $b->total_amount > 0;
                                                @endphp
                                                <div class="d-flex flex-column gap-2">
                                                    @if(auth()->user()?->canManageChairBookings())
                                                        <a href="{{ route('bookings.show', $b->id) }}" class="btn btn-sm btn-dark w-100">
                                                            <i class="fe fe-eye"></i> View / Refund
                                                        </a>
                                                    @endif

                                                    @if($b->status === 'pending_approval')
                                                        <form method="POST" action="{{ route('bookings.update_status', $b->id) }}">
                                                            @csrf
                                                            <input type="hidden" name="status" value="pending_payment">
                                                            <button type="submit" class="btn btn-sm btn-success w-100" title="Approve">
                                                                <i class="fe fe-check"></i> Approve
                                                            </button>
                                                        </form>
                                                        <form method="POST" action="{{ route('bookings.update_status', $b->id) }}">
                                                            @csrf
                                                            <input type="hidden" name="status" value="cancelled">
                                                            <button type="submit" class="btn btn-sm btn-danger w-100" title="Reject">
                                                                <i class="fe fe-x"></i> Reject
                                                            </button>
                                                        </form>
                                                    @elseif($canStaffCancel)
                                                        <form method="POST" action="{{ route('bookings.cancel', $b->id) }}" class="admin-cancel-booking-form" data-booking-id="{{ $b->id }}">
                                                            @csrf
                                                            <button type="submit" class="btn btn-sm btn-outline-danger w-100">
                                                                <i class="fe fe-slash"></i> Cancel Booking
                                                            </button>
                                                        </form>
                                                    @elseif(!$canOpenRefund)
                                                        <span class="text-muted">No actions</span>
                                                    @endif

                                                    @if($b->refunded_at)
                                                        <small class="text-success d-block" style="font-size:0.7rem;">
                                                            Refunded £{{ number_format((float) $b->refunded_amount, 2) }}
                                                        </small>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@if(auth()->user()?->canManageChairBookings())
<div class="modal fade" id="studioHireModal" tabindex="-1" aria-labelledby="studioHireModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="border-radius:12px; border:1px solid #eae2d5;">
            <div class="modal-header" style="background:#faf8f5; border-bottom:1px solid #eae2d5;">
                <h5 class="modal-title fw-bold" id="studioHireModalLabel">Create Exclusive Full Studio Hire</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="{{ route('bookings.studio_hire.store') }}">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-light border small mb-3">
                        <i class="fe fe-info"></i> Full Studio Hire blocks <strong>all chairs</strong> for the selected time window and cannot overlap any existing chair booking.
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Customer / Organiser Name *</label>
                            <input type="text" name="customer_name" class="form-control" required value="{{ old('customer_name') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Email Address *</label>
                            <input type="email" name="customer_email" class="form-control" required value="{{ old('customer_email') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Phone Number</label>
                            <input type="text" name="customer_phone" class="form-control" value="{{ old('customer_phone') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Start Date *</label>
                            <input type="date" name="start_date" class="form-control" required value="{{ old('start_date', now()->toDateString()) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Start Time *</label>
                            <input type="time" name="start_time" class="form-control" required value="{{ old('start_time', '09:00') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">End Date *</label>
                            <input type="date" name="end_date" class="form-control" required value="{{ old('end_date', now()->toDateString()) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">End Time *</label>
                            <input type="time" name="end_time" class="form-control" required value="{{ old('end_time', '17:00') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Total Studio Hire Fee (£) *</label>
                            <input type="number" step="0.01" min="0" name="total_amount" class="form-control" required value="{{ old('total_amount', '500.00') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Payment Status *</label>
                            <select name="payment_status" class="form-select" required>
                                <option value="confirmed">Paid &amp; Confirmed</option>
                                <option value="pending_payment">Pending Payment (Customer Pay Link)</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="border-top:1px solid #eae2d5;">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-dark px-4">Create Studio Hire</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@section('JScript')
<script>
    $(document).ready(function() {
        try {
            if ($.fn.DataTable.isDataTable('#basic-datatable')) {
                $('#basic-datatable').DataTable().destroy();
            }

            $('#basic-datatable').DataTable({
                order: [[0, 'desc']],
                pageLength: 25,
                deferRender: true,
                autoWidth: false,
                language: {
                    emptyTable: 'No bookings found.',
                    search: '',
                    searchPlaceholder: 'Search bookings...',
                    lengthMenu: 'Show _MENU_ bookings',
                    paginate: {
                        next: '<i class="fe fe-chevron-right"></i>',
                        previous: '<i class="fe fe-chevron-left"></i>'
                    }
                }
            });
        } catch (e) {
            console.error('Bookings DataTable init failed:', e);
        }

        $(document).on('submit', '.admin-cancel-booking-form', function(e) {
            e.preventDefault();
            var form = this;
            var id = $(form).data('booking-id');
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Cancel booking #' + id + '?',
                    text: 'This frees the chair. Paid bookings 24h+ before start will be refunded automatically.',
                    type: 'warning',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#461111',
                    confirmButtonText: 'Yes, cancel',
                    cancelButtonText: 'Keep'
                }).then(function(result) {
                    if (result.value || result.isConfirmed) form.submit();
                });
            } else if (confirm('Cancel booking #' + id + '?')) {
                form.submit();
            }
        });
    });

    document.addEventListener('DOMContentLoaded', function() {
        const timers = document.querySelectorAll('.admin-timer');
        if (!timers.length) return;

        setInterval(function() {
            const now = new Date().getTime();
            timers.forEach(function(timer) {
                const expiresAt = new Date(timer.getAttribute('data-expires')).getTime();
                const distance = expiresAt - now;

                if (distance <= 0) {
                    timer.innerHTML = 'Expired';
                    timer.classList.remove('text-danger');
                    timer.classList.add('text-muted');
                } else {
                    const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                    const seconds = Math.floor((distance % (1000 * 60)) / 1000);
                    timer.innerHTML = (minutes < 10 ? '0' : '') + minutes + ':' + (seconds < 10 ? '0' : '') + seconds;
                    if (minutes < 5) timer.style.fontWeight = 'bold';
                }
            });
        }, 1000);
    });
</script>
@endsection
