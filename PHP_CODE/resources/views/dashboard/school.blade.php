@php
    $currentYear = $sessionYear->firstWhere('default', 1) ?? $sessionYear->first();
    $metrics = [
        ['students', 'school', __('Students'), $student, 'violet'],
        ['teachers', 'co_present', __('Teachers'), $teacher, 'teal'],
        ['guardian', 'family_restroom', __('Guardians'), $parent, 'orange'],
        ['class', 'meeting_room', __('Classes'), $classes_counter, 'blue'],
        ['stream', 'account_tree', __('Streams'), $streams, 'pink'],
    ];
    $feeGroups = [
        [__('Fully paid'), $fees_detail['fullPaidFees'], '#6845c5'],
        [__('Partly paid'), $fees_detail['partialPaidFees'], '#edac46'],
        [__('Unpaid'), $fees_detail['unPaidFees'], '#de5677'],
    ];
    $feeTotal = array_sum($fees_detail);
@endphp
<link rel="stylesheet" href="{{ asset('assets/css/school-overview.css') }}?v={{ filemtime(public_path('assets/css/school-overview.css')) }}">
<div id="school-overview" data-root="{{ url('/') }}" data-currency="{{ $schoolSettings['currency_symbol'] ?? $settings['currency_symbol'] ?? '₹' }}">
    <header class="so-hero">
        @include('dashboard.campus')
        <div>
            <time datetime="{{ now()->toDateString() }}"><span class="ms" aria-hidden="true">calendar_today</span>{{ now()->translatedFormat('l, j F Y') }}</time>
            <h1>{{ __('School overview') }}</h1>
            <nav aria-label="{{ __('Quick actions') }}">
                @canany(['attendance-create','class-teacher','attendance-list'])
                    <a href="{{ route('attendance.index') }}"><span class="ms" aria-hidden="true">fact_check</span>{{ Auth::user()->canany(['attendance-create','class-teacher']) ? __('Take attendance') : __('Attendance') }}</a>
                @endcanany
                @can('announcement-create')
                    <a href="{{ url('announcement') }}"><span class="ms" aria-hidden="true">campaign</span>{{ __('New announcement') }}</a>
                @endcan
                @can('timetable-list')
                    <a href="{{ route('timetable.index') }}"><span class="ms" aria-hidden="true">calendar_month</span>{{ __('Timetable') }}</a>
                @endcan
            </nav>
        </div>
    </header>
    @if(Auth::user()->hasRole('School Admin'))
        <nav class="so-metrics" aria-label="{{ __('School totals') }}">
            @foreach($metrics as [$path, $icon, $label, $count, $tone])
                <a class="{{ $tone }}" href="{{ url($path) }}">
                    <span class="ms so-tile" aria-hidden="true">{{ $icon }}</span>
                    <span>{{ $label }}<b>{{ number_format($count) }}</b></span>
                    <span class="ms so-arrow" aria-hidden="true">arrow_outward</span>
                </a>
            @endforeach
        </nav>
    @endif
    <div class="so-grid">
        <section class="so-wide so-chart" data-classes="{{ json_encode($classData) }}">
            <header>
                <h2 id="so-plot-title">{{ __('Students by class') }}</h2>
                @canany(['expense-list','expense-create'])
                    <div class="so-switch">
                        <button type="button" data-plot="students" aria-pressed="true">{{ __('Enrollment') }}</button>
                        <button type="button" data-plot="expenses" aria-pressed="false">{{ __('Expenses') }}</button>
                    </div>
                @endcanany
            </header>
            <div class="so-legend">
                <span id="so-total"></span>
                <select hidden id="so-year" aria-label="{{ __('Expense session') }}">
                    @foreach($sessionYear as $year)
                        <option value="{{ $year->id }}" @selected($year->default)>{{ $year->name }}</option>
                    @endforeach
                </select>
                <output id="so-detail"></output>
            </div>
            <div id="so-plot" aria-labelledby="so-plot-title"></div>
        </section>
        @can('attendance-list')
            <section class="so-attendance">
                <header><h2>{{ __('Attendance') }}</h2>
                    <select id="so-class" aria-label="{{ __('Attendance class') }}">
                        @foreach($class_names as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                    </select>
                </header>
                <p>{{ __('Session') }} {{ $currentYear?->name }} · {{ __('Attendance records') }}</p>
                <div id="so-att" aria-live="polite"></div>
            </section>
        @endcan
        <section>
            <header><h2><span class="ms" aria-hidden="true">assignment_turned_in</span>{{ __('Exam results') }}</h2>
                <select id="so-exam" aria-label="{{ __('Exam and session') }}">
                    @foreach($sessionYear->sortByDesc('default') as $year)
                        @foreach($exams->where('session_year_id', $year->id) as $exam)
                            <option data-year="{{ $year->id }}" value="{{ $exam->name }}">{{ $exam->name }} · {{ $year->name }}</option>
                        @endforeach
                    @endforeach
                </select>
            </header>
            <div class="so-list" id="so-results" aria-live="polite"></div>
        </section>
        @can('fees-paid')
            <section>
                <header><h2><span class="ms" aria-hidden="true">payments</span>{{ __('Fee status') }}</h2><small>{{ $currentYear?->name }}</small></header>
                @if($feeTotal)
                    <div class="so-track">@foreach($feeGroups as [$title,$value,$color])<i style="width:{{ 100*$value/$feeTotal }}%;background:{{ $color }}"></i>@endforeach</div>
                    @foreach($feeGroups as [$title,$value,$color])
                        <div class="so-line"><i style="background:{{ $color }}"></i>{{ $title }}<strong>{{ number_format($value) }}</strong></div>
                    @endforeach
                @else
                    <div class="so-empty">{{ __('No fee records for this session') }}</div>
                @endif
            </section>
            <section>
                <header><h2><span class="ms" aria-hidden="true">receipt_long</span>{{ __('Overdue fees') }}</h2>
                    <select id="so-section" aria-label="{{ __('Overdue class section') }}">
                        @foreach($class_section_names as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                    </select>
                </header>
                <form id="so-overdue" action="{{ route('deactivate-student-account') }}" method="post">
                    @csrf
                    <div class="so-list" id="so-debt" aria-live="polite"></div>
                    <button class="so-danger" disabled hidden>{{ __('Deactivate selected accounts') }}</button>
                </form>
            </section>
        @endcan
        <section>
            <header><h2><span class="ms" aria-hidden="true">campaign</span>{{ __('Announcements') }}</h2><a href="{{ url('announcement') }}">{{ __('View all') }}</a></header>
            <div class="so-list">
                @forelse($announcement as $item)
                    <a class="so-row" href="{{ url('announcement') }}"><span>{{ $item->title }}<small>{{ Str::limit(strip_tags($item->description), 85) }}</small></span></a>
                @empty
                    <div class="so-empty">{{ __('No announcements yet') }}</div>
                @endforelse
            </div>
        </section>
        <section>
            <header><h2><span class="ms" aria-hidden="true">event_busy</span>{{ __('Staff leave') }}</h2>
                <select id="so-leave" aria-label="{{ __('Leave period') }}">
                    @foreach(['Today','Tomorrow','Upcoming'] as $period)<option value="{{ $period }}">{{ __($period) }}</option>@endforeach
                </select>
            </header>
            <div class="so-list" id="so-absences" aria-live="polite"></div>
        </section>
        <section>
            <header><h2><span class="ms" aria-hidden="true">cake</span>{{ __('Birthdays') }}</h2>
                <select id="so-birthday" aria-label="{{ __('Birthday period') }}">
                    <option value="today">{{ __('Today') }}</option><option value="this_month">{{ __('This month') }}</option><option value="next_month">{{ __('Next month') }}</option>
                </select>
            </header>
            <div class="so-list" id="so-birthdays" aria-live="polite"></div>
        </section>
        <section class="so-wide">
            <header><h2><span class="ms" aria-hidden="true">beach_access</span>{{ __('Upcoming holidays') }}</h2></header>
            <div class="so-list">
                @forelse($holiday as $day)
                    <div class="so-row"><span>{{ $day->title }}</span><time>{{ $day->date }}</time></div>
                @empty
                    <div class="so-empty">{{ __('No upcoming holidays') }}</div>
                @endforelse
            </div>
        </section>
        <section>
            <header><h2><span class="ms" aria-hidden="true">groups</span>{{ __('Student breakdown') }}</h2></header>
            <div class="so-track"><i style="width:{{ $boys }}%;background:#6845c5"></i><i style="width:{{ $girls }}%;background:#20ac99"></i></div>
            <div class="so-line"><i style="background:#6845c5"></i>{{ __('Boys') }}<strong>{{ round($student*$boys/100) }}</strong></div>
            <div class="so-line"><i style="background:#20ac99"></i>{{ __('Girls') }}<strong>{{ round($student*$girls/100) }}</strong></div>
        </section>
    </div>
</div>
