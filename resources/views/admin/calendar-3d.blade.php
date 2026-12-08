@extends('admin.master')

@push('styles')
    <link href="{{ asset('css/admin-calendar.css') }}?v={{ filemtime(public_path('css/admin-calendar.css')) }}" rel="stylesheet">
@endpush

@section('content')
    <div class="container-fluid result-calendar">
        @if (session('history_status'))
            <div class="alert alert-success" role="status">{{ session('history_status') }}</div>
        @endif
        <div class="admin-page-heading">
            <div><p class="eyebrow">LOTTERY CALENDAR</p><h1>MM 3D Calendar</h1></div>
            <span class="calendar-timezone"><i class="far fa-clock" aria-hidden="true"></i> Myanmar time (UTC+06:30)</span>
        </div>
        <nav class="report-draw-tabs" aria-label="Calendar type navigation">
            <a href="{{ route('admin.lotteries.records', ['type' => 2, 'year' => $selectedYear]) }}">MM 2D</a>
            <a class="active" aria-current="page" href="{{ route('admin.lotteries.records', ['type' => 3, 'year' => $selectedYear]) }}">MM 3D</a>
        </nav>
        <section class="panel calendar-panel" aria-labelledby="calendar-year-title">
            <div class="calendar-toolbar">
                <div class="calendar-title">
                    <p class="eyebrow">RESULT HISTORY</p>
                    <h2 id="calendar-year-title">{{ $selectedYear }}</h2>
                    <p>Two draws each month: 1st and 16th at 03:30 PM.</p>
                    <p>{{ $recordCount }} saved {{ $recordCount === 1 ? 'record' : 'records' }}</p>
                </div>
                <nav class="calendar-navigation" aria-label="Year navigation">
                    @if ($selectedYear > 1900)
                        <a class="calendar-arrow" href="{{ route('admin.lotteries.records', ['type' => 3, 'year' => $selectedYear - 1]) }}" aria-label="Previous year: {{ $selectedYear - 1 }}"><i class="fas fa-chevron-left" aria-hidden="true"></i></a>
                    @endif
                    <a class="calendar-current" href="{{ route('admin.lotteries.records', ['type' => 3, 'year' => $today->year]) }}">This year</a>
                    @if ($selectedYear < 9999)
                        <a class="calendar-arrow" href="{{ route('admin.lotteries.records', ['type' => 3, 'year' => $selectedYear + 1]) }}" aria-label="Next year: {{ $selectedYear + 1 }}"><i class="fas fa-chevron-right" aria-hidden="true"></i></a>
                    @endif
                </nav>
            </div>
            <div class="calendar-options">
                <span class="calendar-key">-- = no saved result</span>
                <form class="calendar-jump" method="GET" action="{{ route('admin.lotteries.records') }}" aria-label="Jump to year">
                    <input type="hidden" name="type" value="3">
                    <label class="sr-only" for="calendar-year">Year</label>
                    <input id="calendar-year" type="number" name="year" min="1900" max="9999" value="{{ $selectedYear }}" required>
                    <button type="submit">Go</button>
                </form>
            </div>
            <div class="calendar-months-grid" aria-label="3D results for {{ $selectedYear }}">
                @foreach ($months as $month)
                    <article class="calendar-month-card" aria-label="{{ $month['date']->format('F Y') }}">
                        <h3>{{ $month['date']->format('M') }}</h3>
                        @foreach ($month['draws'] as $draw)
                            <div class="calendar-month-draw" data-date="{{ $draw['date']->toDateString() }}">
                                <span class="calendar-draw-day">{{ $draw['date']->day }}</span>
                                <strong class="{{ $draw['number'] === null ? 'is-missing' : '' }}">{{ $draw['number'] ?? '--' }}</strong>
                                @if ($draw['due'])
                                    <button type="button" class="calendar-edit-day" data-toggle="modal" data-target="#history-edit-modal"
                                        data-history-url="{{ route('admin.lotteries.edit-day', ['type' => 3, 'date' => $draw['date']->toDateString(), 'source' => 'calendar']) }}"
                                        aria-label="Edit history for {{ $draw['date']->format('d M Y') }}" title="Edit history">
                                        <i class="fas fa-pencil-alt" aria-hidden="true"></i>
                                    </button>
                                @endif
                            </div>
                        @endforeach
                    </article>
                @endforeach
            </div>
        </section>
        @include('admin.components.history-edit-modal')
    </div>
@endsection
