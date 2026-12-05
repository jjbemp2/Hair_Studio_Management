@extends('layouts.main')

@section('css')
<style>
    .cal-card {
        background: #fff;
        border: 1px solid #eae2d5;
        border-radius: 14px;
        box-shadow: 0 4px 18px rgba(0, 0, 0, 0.03);
        padding: 1.25rem;
    }
    .cal-filter-bar {
        background: #faf8f5;
        border: 1px solid #eae2d5;
        border-radius: 12px;
        padding: 1rem 1.15rem;
        margin-bottom: 1.25rem;
    }
    .cal-legend {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
        align-items: center;
        font-size: 0.78rem;
        font-weight: 600;
        color: #5c5144;
    }
    .cal-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        display: inline-block;
        margin-right: 5px;
    }
    .fc .fc-toolbar-title {
        font-size: 1.2rem;
        font-weight: 700;
        color: #121212;
    }
    .fc .fc-button-primary {
        background-color: #121212;
        border-color: #121212;
        font-size: 0.78rem;
        font-weight: 600;
        text-transform: capitalize;
        border-radius: 6px;
    }
    .fc .fc-button-primary:hover,
    .fc .fc-button-primary:not(:disabled).fc-button-active {
        background-color: #c6a34d;
        border-color: #c6a34d;
    }
    .fc-event {
        cursor: pointer;
        border-radius: 6px !important;
        border-width: 1px !important;
        border-left-width: 4px !important;
        padding: 3px 6px !important;
        font-size: 0.76rem !important;
        font-weight: 600 !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
    }
    .fc-timegrid-event .fc-event-main {
        padding: 2px 4px !important;
        overflow: hidden;
    }
    .fc-day-today {
        background-color: rgba(198, 163, 77, 0.06) !important;
    }
    .modal-detail-row {
        display: flex;
        justify-content: space-between;
        padding: 0.55rem 0;
        border-bottom: 1px solid #f3eee6;
        font-size: 0.88rem;
    }
    .modal-detail-row:last-child { border-bottom: 0; }
    .modal-detail-row .k { color: #8c7e6c; font-weight: 600; }
    .modal-detail-row .v { color: #121212; font-weight: 600; text-align: right; }
</style>
<!-- Google Calendar / Outlook Sync Modal -->
<div class="modal fade" id="calendarSyncModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="border-radius:12px; border:1px solid #eae2d5;">
            <div class="modal-header" style="background:#faf8f5; border-bottom:1px solid #eae2d5;">
                <h5 class="modal-title fw-bold">Sync with Google Calendar &amp; Outlook</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-2">
                    Copy this live calendar feed link and subscribe to it once in your studio's <strong>Google Calendar</strong> (Gmail) or <strong>Outlook</strong>. All confirmed &amp; upcoming bookings will sync automatically.
                </p>
                <div class="input-group mb-3">
                    <input type="text" id="ics-feed-url" class="form-control" value="{{ $feedUrl }}" readonly>
                    <button class="btn btn-dark" type="button" id="copy-ics-btn">
                        <i class="fe fe-copy"></i> Copy Link
                    </button>
                </div>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <a href="https://calendar.google.com/calendar/r/settings/addbyurl?url={{ urlencode($feedUrl) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-dark">
                        <i class="fe fe-external-link"></i> Open in Google Calendar
                    </a>
                </div>
                <div class="row g-3 small">
                    <div class="col-md-6">
                        <div class="p-3" style="background:#faf8f5; border:1px solid #eae2d5; border-radius:10px;">
                            <div class="fw-bold mb-1">Google Calendar (Gmail)</div>
                            <div class="text-muted">Open Google Calendar → Left sidebar <strong>Other calendars (+)</strong> → <strong>From URL</strong> → Paste the link above.</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3" style="background:#faf8f5; border:1px solid #eae2d5; border-radius:10px;">
                            <div class="fw-bold mb-1">Outlook</div>
                            <div class="text-muted">Open Outlook Calendar → <strong>Add calendar</strong> → <strong>Subscribe from web</strong> → Paste the link above.</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="border-top:1px solid #eae2d5;">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('content')
<div class="main-content app-content mt-0">
    <div class="side-app">
        <div class="page-header">
            <h1 class="page-title">Booking Calendar</h1>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <button type="button" class="btn btn-sm px-3" style="background:#c6a34d; color:#fff; font-weight:600;" data-bs-toggle="modal" data-bs-target="#calendarSyncModal">
                    <i class="fe fe-refresh-cw"></i> Sync Google / Outlook
                </button>
                <a href="{{ route('bookings.index') }}" class="btn btn-sm btn-outline-dark">
                    <i class="fe fe-list"></i> List View
                </a>
                <a href="{{ route('stylist.book') }}" class="btn btn-sm btn-dark">
                    <i class="fe fe-plus"></i> New Chair Booking
                </a>
            </div>
        </div>

        <div class="cal-filter-bar">
            <div class="row g-2 align-items-end">
                <div class="col-lg-3 col-md-4">
                    <label class="form-label small fw-bold text-muted text-uppercase mb-1">Booking Type</label>
                    <select id="cal-booking-type" class="form-select form-select-sm">
                        <option value="all">All (Chairs &amp; Studio Hire)</option>
                        <option value="chair">Chair Bookings Only</option>
                        <option value="studio_hire">Full Studio Hire Only</option>
                    </select>
                </div>
                <div class="col-lg-3 col-md-4">
                    <label class="form-label small fw-bold text-muted text-uppercase mb-1">Chair</label>
                    <select id="cal-chair-id" class="form-select form-select-sm">
                        <option value="">All Chairs</option>
                        @foreach($chairs as $chair)
                            <option value="{{ $chair->id }}">{{ $chair->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label small fw-bold text-muted text-uppercase mb-1">Status</label>
                    <select id="cal-status" class="form-select form-select-sm">
                        <option value="active">Active (Default)</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="pending_approval">Pending Approval</option>
                        <option value="pending_payment">Pending Payment</option>
                        <option value="all">All Statuses</option>
                    </select>
                </div>
                <div class="col-lg-4 col-md-12 d-flex justify-content-lg-end align-items-center pt-2 pt-lg-0">
                    <div class="cal-legend">
                        <span><span class="cal-dot" style="background:#2e7d32;"></span>Confirmed Chair</span>
                        <span><span class="cal-dot" style="background:#461111;"></span>Full Studio Hire</span>
                        <span><span class="cal-dot" style="background:#e67e22;"></span>Pending Approval</span>
                        <span><span class="cal-dot" style="background:#3498db;"></span>Pending Payment</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="cal-card">
            <div id="studio-calendar"></div>
        </div>
    </div>
</div>

<!-- Booking Quick Preview Modal -->
<div class="modal fade" id="bookingEventModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:12px; border:1px solid #eae2d5;">
            <div class="modal-header" style="background:#faf8f5; border-bottom:1px solid #eae2d5;">
                <h5 class="modal-title fw-bold" id="ev-title">Booking Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="modal-detail-row"><span class="k">Customer</span><span class="v" id="ev-customer">—</span></div>
                <div class="modal-detail-row"><span class="k">Email</span><span class="v" id="ev-email">—</span></div>
                <div class="modal-detail-row"><span class="k">Phone</span><span class="v" id="ev-phone">—</span></div>
                <div class="modal-detail-row"><span class="k">Space / Chair</span><span class="v" id="ev-space">—</span></div>
                <div class="modal-detail-row"><span class="k">Usage Time (UK)</span><span class="v" id="ev-usage">—</span></div>
                <div class="modal-detail-row"><span class="k">Duration</span><span class="v" id="ev-duration">—</span></div>
                <div class="modal-detail-row"><span class="k">Payment Date</span><span class="v" id="ev-paid">—</span></div>
                <div class="modal-detail-row"><span class="k">Status</span><span class="v" id="ev-status">—</span></div>
                <div class="modal-detail-row"><span class="k">Amount</span><span class="v text-success" id="ev-amount">—</span></div>
            </div>
            <div class="modal-footer" style="border-top:1px solid #eae2d5;">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Close</button>
                <a href="#" id="ev-show-link" class="btn btn-dark px-4">View / Manage Booking →</a>
            </div>
        </div>
    </div>
</div>
<!-- Google Calendar / Outlook Sync Modal -->
<div class="modal fade" id="calendarSyncModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="border-radius:12px; border:1px solid #eae2d5;">
            <div class="modal-header" style="background:#faf8f5; border-bottom:1px solid #eae2d5;">
                <h5 class="modal-title fw-bold">Sync with Google Calendar &amp; Outlook</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-2">
                    Copy this live calendar feed link and subscribe to it once in your studio's <strong>Google Calendar</strong> (Gmail) or <strong>Outlook</strong>. All confirmed &amp; upcoming bookings will sync automatically.
                </p>
                <div class="input-group mb-3">
                    <input type="text" id="ics-feed-url" class="form-control" value="{{ $feedUrl }}" readonly>
                    <button class="btn btn-dark" type="button" id="copy-ics-btn">
                        <i class="fe fe-copy"></i> Copy Link
                    </button>
                </div>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <a href="https://calendar.google.com/calendar/r/settings/addbyurl?url={{ urlencode($feedUrl) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-dark">
                        <i class="fe fe-external-link"></i> Open in Google Calendar
                    </a>
                </div>
                <div class="row g-3 small">
                    <div class="col-md-6">
                        <div class="p-3" style="background:#faf8f5; border:1px solid #eae2d5; border-radius:10px;">
                            <div class="fw-bold mb-1">Google Calendar (Gmail)</div>
                            <div class="text-muted">Open Google Calendar → Left sidebar <strong>Other calendars (+)</strong> → <strong>From URL</strong> → Paste the link above.</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3" style="background:#faf8f5; border:1px solid #eae2d5; border-radius:10px;">
                            <div class="fw-bold mb-1">Outlook</div>
                            <div class="text-muted">Open Outlook Calendar → <strong>Add calendar</strong> → <strong>Subscribe from web</strong> → Paste the link above.</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="border-top:1px solid #eae2d5;">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('JScript')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var calendarEl = document.getElementById('studio-calendar');
    var modalEl = document.getElementById('bookingEventModal');
    var eventModal = modalEl ? new bootstrap.Modal(modalEl) : null;

    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: window.innerWidth < 768 ? 'listWeek' : 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek'
        },
        height: 'auto',
        nowIndicator: true,
        eventDisplay: 'block',
        nextDayThreshold: '02:00:00',
        slotEventOverlap: false,
        dayMaxEvents: 4,
        slotMinTime: '07:00:00',
        slotMaxTime: '23:00:00',
        allDaySlot: false,
        eventTimeFormat: {
            hour: 'numeric',
            minute: '2-digit',
            meridiem: 'short'
        },
        events: {
            url: '{{ route("bookings.calendar.events") }}',
            extraParams: function () {
                return {
                    booking_type: document.getElementById('cal-booking-type').value,
                    chair_id: document.getElementById('cal-chair-id').value,
                    status: document.getElementById('cal-status').value
                };
            }
        },
        eventClick: function (info) {
            var p = info.event.extendedProps;
            document.getElementById('ev-title').textContent = 'Booking #' + p.booking_id;
            document.getElementById('ev-customer').textContent = p.customer;
            document.getElementById('ev-email').textContent = p.email;
            document.getElementById('ev-phone').textContent = p.phone;
            document.getElementById('ev-space').textContent = p.space;
            document.getElementById('ev-usage').textContent = p.usage_time;
            document.getElementById('ev-duration').textContent = p.duration;
            document.getElementById('ev-paid').textContent = p.paid_at;
            document.getElementById('ev-status').textContent = p.status;
            document.getElementById('ev-amount').textContent = p.amount;
            document.getElementById('ev-show-link').setAttribute('href', p.show_url);
            if (eventModal) eventModal.show();
        }
    });

    calendar.render();

    ['cal-booking-type', 'cal-chair-id', 'cal-status'].forEach(function (id) {
        document.getElementById(id).addEventListener('change', function () {
            calendar.refetchEvents();
        });
    });

    var copyBtn = document.getElementById('copy-ics-btn');
    if (copyBtn) {
        copyBtn.addEventListener('click', function () {
            var input = document.getElementById('ics-feed-url');
            input.select();
            navigator.clipboard?.writeText(input.value);
            copyBtn.innerHTML = '<i class="fe fe-check"></i> Copied!';
            setTimeout(function () {
                copyBtn.innerHTML = '<i class="fe fe-copy"></i> Copy Link';
            }, 2000);
        });
    }
});
</script>
<!-- Google Calendar / Outlook Sync Modal -->
<div class="modal fade" id="calendarSyncModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="border-radius:12px; border:1px solid #eae2d5;">
            <div class="modal-header" style="background:#faf8f5; border-bottom:1px solid #eae2d5;">
                <h5 class="modal-title fw-bold">Sync with Google Calendar &amp; Outlook</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-2">
                    Copy this live calendar feed link and subscribe to it once in your studio's <strong>Google Calendar</strong> (Gmail) or <strong>Outlook</strong>. All confirmed &amp; upcoming bookings will sync automatically.
                </p>
                <div class="input-group mb-3">
                    <input type="text" id="ics-feed-url" class="form-control" value="{{ $feedUrl }}" readonly>
                    <button class="btn btn-dark" type="button" id="copy-ics-btn">
                        <i class="fe fe-copy"></i> Copy Link
                    </button>
                </div>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <a href="https://calendar.google.com/calendar/r/settings/addbyurl?url={{ urlencode($feedUrl) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-dark">
                        <i class="fe fe-external-link"></i> Open in Google Calendar
                    </a>
                </div>
                <div class="row g-3 small">
                    <div class="col-md-6">
                        <div class="p-3" style="background:#faf8f5; border:1px solid #eae2d5; border-radius:10px;">
                            <div class="fw-bold mb-1">Google Calendar (Gmail)</div>
                            <div class="text-muted">Open Google Calendar → Left sidebar <strong>Other calendars (+)</strong> → <strong>From URL</strong> → Paste the link above.</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3" style="background:#faf8f5; border:1px solid #eae2d5; border-radius:10px;">
                            <div class="fw-bold mb-1">Outlook</div>
                            <div class="text-muted">Open Outlook Calendar → <strong>Add calendar</strong> → <strong>Subscribe from web</strong> → Paste the link above.</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="border-top:1px solid #eae2d5;">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection
