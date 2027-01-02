@extends('layouts.primary', ['solidNavBar' => false])
@section('title', 'Training Availability - ')
@push('styles')
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.5/index.global.min.js'></script>
<style>
    /* Colours are set for both the background and the text, so the page stays readable on a light or a dark theme. */
    .zulu-banner { background: #eef3fb; color: #14233c; border-left: 4px solid #2a5fb0; }
    .zulu-banner strong { color: #14233c; }
    #availability-calendar { background: #fff; color: #212529; border-radius: .25rem; padding: .75rem;
        --fc-page-bg-color: #fff; --fc-neutral-bg-color: #f1f3f5; --fc-border-color: #ced4da;
        --fc-today-bg-color: #fff6cc; --fc-now-indicator-color: #d6336c; }
    #availability-calendar .fc-toolbar-title { color: #212529; }
    #availability-calendar .fc a,
    #availability-calendar .fc-col-header-cell-cushion,
    #availability-calendar .fc-timegrid-slot-label-cushion,
    #availability-calendar .fc-timegrid-axis-cushion,
    #availability-calendar .fc-daygrid-day-number { color: #212529; text-decoration: none; }
    #availability-calendar .fc-event, #availability-calendar .fc-event a { cursor: pointer; color: #fff; }
</style>
@endpush

@section('content')
    <div class="card card-image blue rounded-0">
        <div class="text-white text-left pb-2 pt-5 px-4">
            <div class="container">
                <div class="py-5">
                    <h1 class="font-weight-bold" style="font-size: 3em;">Training Availability</h1>
                    <p class="mb-0" style="font-size: 1.2em;">Students add the times they can train. Instructors pick one up.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="container py-4">
        <div class="zulu-banner rounded p-3 mb-4 d-flex flex-wrap align-items-center justify-content-between">
            <div><strong>Every time on this page is Zulu (UTC), not your local time.</strong> Work out your own time against Zulu before you add anything.</div>
            <div class="font-weight-bold" style="font-size: 1.3em;">Now: <span id="zulu-now">--:--:--</span>Z</div>
        </div>

        @if ($student)
            <div class="row">
                <div class="col-lg-5 mb-4">
                    @if (! $passed)
                        <div class="list-group-item rounded p-4 z-depth-1 shadow-none">
                            <h5 class="blue-text">Pass the entrance exam first</h5>
                            <p>You can add your availability once you have passed the entrance exam. Your place in the waiting list starts from the time you pass.</p>
                            <a href="{{ route('training.exam.show') }}" class="btn btn-primary mb-0">Go to the entrance exam</a>
                        </div>
                    @else
                        <div class="list-group-item rounded p-4 mb-4 z-depth-1 shadow-none">
                            @if ($position)
                                <h5 class="blue-text mb-1">Your place in the waiting list</h5>
                                <div class="font-weight-bold" style="font-size: 2.4em;">{{ $position }} <span class="text-muted" style="font-size: 0.45em;">of {{ $waitingCount }}</span></div>
                            @else
                                <h5 class="blue-text mb-1">You are not on the waiting list</h5>
                                <p class="mb-2">You already have an instructor or a session booked, so you are not waiting any more.</p>
                            @endif
                            <p class="small text-muted mb-0 mt-2">{{ $note }}</p>
                        </div>

                        <div class="list-group-item rounded p-4 z-depth-1 shadow-none" id="add-block">
                            <h5 class="blue-text">Add a block when you can train</h5>
                            <form method="POST" action="{{ route('training.availability-calendar.store') }}">
                                @csrf
                                <div class="form-group">
                                    <label for="av-date">Date (Zulu)</label>
                                    <input type="date" class="form-control" id="av-date" name="date" value="{{ old('date') }}" required>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col">
                                        <label for="av-from">From (Zulu)</label>
                                        <input type="time" class="form-control" id="av-from" name="from" value="{{ old('from') }}" required>
                                    </div>
                                    <div class="form-group col">
                                        <label for="av-to">Until (Zulu)</label>
                                        <input type="time" class="form-control" id="av-to" name="to" value="{{ old('to') }}" required>
                                    </div>
                                </div>
                                <p class="small text-muted">Use 24-hour Zulu times, for example 19:00 to 21:00. A block can run past 00:00Z. You can also click or drag on the calendar to fill this in.</p>
                                <div class="form-group">
                                    <label for="av-note">Note for instructors (optional)</label>
                                    <input type="text" class="form-control" id="av-note" name="note" maxlength="200" value="{{ old('note') }}" placeholder="For example: prefer CZQO_CTR, can stay late">
                                </div>
                                <button type="submit" class="btn btn-primary mb-0">Add to calendar</button>
                            </form>
                        </div>
                    @endif
                </div>

                <div class="col-lg-7 mb-4">
                    @if ($passed)
                        <div class="list-group-item rounded p-4 z-depth-1 shadow-none">
                            <h5 class="blue-text">Your blocks</h5>
                            @forelse ($mine as $m)
                                <div class="d-flex justify-content-between align-items-center py-2 {{ ! $loop->last ? 'border-bottom' : '' }}">
                                    <div>
                                        <div class="fw-500">{{ $m->starts_at->format('D j M H:i') }}Z &ndash; {{ $m->ends_at->format('H:i') }}Z</div>
                                        @if ($m->note)<div class="small text-muted">{{ $m->note }}</div>@endif
                                    </div>
                                    @if ($m->isPickedUp())
                                        <span class="badge badge-success">Session booked</span>
                                    @else
                                        <form method="POST" action="{{ route('training.availability-calendar.delete', $m->id) }}" class="mb-0">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-danger mb-0 py-1" type="submit">Remove</button>
                                        </form>
                                    @endif
                                </div>
                            @empty
                                <p class="text-muted mb-0">You have not added anything yet. An instructor can only pick you up from a block on the calendar.</p>
                            @endforelse
                            <p class="small text-muted mt-3 mb-0">Up to {{ $maxOpen }} blocks at a time. If an instructor has picked a block up, contact them in your training thread to change it.</p>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        @if ($isStaff)
            <div class="list-group-item rounded p-4 mb-4 z-depth-1 shadow-none">
                <h5 class="blue-text">Waiting list</h5>
                <p class="small text-muted">In the order they passed the entrance exam (longest wait first). Students with an instructor or a session are not listed.</p>
                @if (count($list))
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>#</th><th>Student</th><th>Passed the exam (Zulu)</th><th>Open blocks</th><th>Next block (Zulu)</th></tr></thead>
                            <tbody>
                            @foreach ($list as $r)
                                <tr>
                                    <td class="font-weight-bold">{{ $r['position'] }}</td>
                                    <td>{{ $r['name'] }}</td>
                                    <td>{{ $r['passed_at']->copy()->setTimezone('UTC')->format('j M Y H:i') }}Z</td>
                                    <td>{{ $r['open'] }}</td>
                                    <td>{{ $r['next'] ? $r['next']->copy()->setTimezone('UTC')->format('D j M H:i').'Z' : '-' }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-muted mb-0">Nobody is waiting.</p>
                @endif
            </div>
        @endif

        <div class="list-group-item rounded p-3 z-depth-1 shadow-none">
            <div id="availability-calendar"></div>
            <div id="slot-detail" class="border rounded p-3 mt-3" style="display:none;"></div>
        </div>
        <p class="small text-muted mt-2">
            @if ($isStaff)
                Blue blocks are open: the number is the student's place in the waiting list. Green blocks have been picked up. Click a blue block to pick it up{{ $canPick ? '' : ' (only instructors can pick up)' }}.
            @else
                Blue blocks are your own availability. Green blocks have been picked up by an instructor.
            @endif
        </p>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var pad = function (n) { return (n < 10 ? '0' : '') + n; };
        var clock = document.getElementById('zulu-now');
        var tick = function () { var d = new Date(); clock.textContent = pad(d.getUTCHours()) + ':' + pad(d.getUTCMinutes()) + ':' + pad(d.getUTCSeconds()); };
        tick(); setInterval(tick, 1000);

        var csrf = @json(csrf_token());
        var canPick = @json($canPick);
        var canAdd = @json((bool) ($student && $passed));
        var detail = document.getElementById('slot-detail');

        function el(tag, text, cls) { var e = document.createElement(tag); if (text) e.textContent = text; if (cls) e.className = cls; return e; }
        function postForm(url, fields, label, cls) {
            var f = document.createElement('form'); f.method = 'POST'; f.action = url; f.className = 'd-inline-block mr-2 mb-0';
            var add = function (n, v) { var i = document.createElement('input'); i.type = 'hidden'; i.name = n; i.value = v; f.appendChild(i); };
            add('_token', csrf);
            Object.keys(fields || {}).forEach(function (k) { add(k, fields[k]); });
            var b = el('button', label, cls); b.type = 'submit'; f.appendChild(b);
            return f;
        }

        var cal = new FullCalendar.Calendar(document.getElementById('availability-calendar'), {
            timeZone: 'UTC',
            initialView: 'timeGridWeek',
            firstDay: 1,
            nowIndicator: true,
            allDaySlot: false,
            height: 'auto',
            slotDuration: '00:30:00',
            slotLabelFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
            eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
            headerToolbar: { start: 'dayGridMonth,timeGridWeek,timeGridDay', center: 'title', right: 'today prev,next' },
            buttonText: { today: 'Today (Z)' },
            events: @json(route('training.availability-calendar.events')),
            selectable: canAdd,
            selectMirror: true,
            select: function (info) {
                var s = info.start.toISOString(), e = info.end.toISOString();
                document.getElementById('av-date').value = s.slice(0, 10);
                document.getElementById('av-from').value = s.slice(11, 16);
                document.getElementById('av-to').value = e.slice(11, 16);
                document.getElementById('add-block').scrollIntoView({ behavior: 'smooth', block: 'center' });
                cal.unselect();
            },
            eventClick: function (info) {
                var p = info.event.extendedProps;
                detail.innerHTML = '';
                detail.appendChild(el('h5', info.event.title, 'blue-text'));
                detail.appendChild(el('div', p.startsZ + ' - ' + p.endsZ + ' (Zulu)', 'fw-500 mb-2'));
                if (p.note) { detail.appendChild(el('div', 'Note: ' + p.note, 'mb-2')); }
                if (p.picked) { detail.appendChild(el('div', 'An instructor has picked this block up.', 'text-success')); }
                if (p.pickUrl && canPick) {
                    var pad = function (n) { return (n < 10 ? '0' : '') + n; };
                    var hhmm = function (ms) { var d = new Date(ms); return pad(d.getUTCHours()) + ':' + pad(d.getUTCMinutes()); };
                    var STEP = 15 * 60000, MIN = 30 * 60000, DEF = (p.sessionMinutes || 120) * 60000;
                    var f = document.createElement('form'); f.method = 'POST'; f.action = p.pickUrl; f.className = 'mb-0';
                    var t = document.createElement('input'); t.type = 'hidden'; t.name = '_token'; t.value = csrf; f.appendChild(t);
                    var mkSel = function (name) { var s = document.createElement('select'); s.name = name; s.className = 'form-control mr-2 mb-2'; s.style.display = 'inline-block'; s.style.width = 'auto'; s.style.minWidth = '6rem'; return s; };
                    var startSel = mkSel('start_time'), endSel = mkSel('end_time');
                    var fillStarts = function () {
                        var list = [];
                        for (var x = p.startMs; x <= p.endMs - MIN; x += STEP) { list.push(x); }
                        startSel.innerHTML = '';
                        list.forEach(function (x) { var o = document.createElement('option'); o.value = hhmm(x); o.textContent = hhmm(x) + 'Z'; o.dataset.ms = x; startSel.appendChild(o); });
                    };
                    var fillEnds = function () {
                        var s0 = parseInt(startSel.options[startSel.selectedIndex].dataset.ms, 10);
                        var list = [];
                        for (var x = s0 + MIN; x < p.endMs; x += STEP) { list.push(x); }
                        list.push(p.endMs);
                        endSel.innerHTML = '';
                        var want = Math.min(s0 + DEF, p.endMs);
                        list.forEach(function (x) { var o = document.createElement('option'); o.value = hhmm(x); o.textContent = hhmm(x) + 'Z'; o.dataset.ms = x; if (x === want) { o.selected = true; } endSel.appendChild(o); });
                    };
                    fillStarts(); fillEnds();
                    startSel.addEventListener('change', fillEnds);
                    var l1 = el('label', 'From (Zulu) ', 'mr-1'); var l2 = el('label', 'to ', 'mr-1');
                    f.appendChild(l1); f.appendChild(startSel); f.appendChild(l2); f.appendChild(endSel);
                    var b = el('button', 'Pick up this session', 'btn btn-primary mb-2'); b.type = 'submit'; f.appendChild(b);
                    detail.appendChild(f);
                    detail.appendChild(el('div', 'Choose the part of the student\'s block (' + p.startTime + 'Z - ' + p.endTime + 'Z) that you will train in. It is set to ' + ((p.sessionMinutes || 120) / 60) + ' hours from the start you choose; change the end if you need a different length. You become the instructor and the student is told.', 'small text-muted mt-1'));
                } else if (p.pickUrl) {
                    detail.appendChild(el('div', 'Only instructors can pick up a session.', 'text-muted'));
                }
                if (p.deleteUrl) { detail.appendChild(postForm(p.deleteUrl, {}, 'Remove this block', 'btn btn-sm btn-outline-danger mb-0')); }
                detail.style.display = 'block';
                detail.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        });
        cal.render();
    });
    </script>
@endsection
