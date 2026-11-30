@extends('admin.layouts.main')

@section('admin-content')
<style>
    /* CARD FOOTER LINK */
    .card-footer-link {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;

        padding: 0.6rem 1rem;
        font-size: 0.85rem;
        font-weight: 500;

        color: #ffffff;
        text-decoration: none;

        border-top: 1px solid rgba(255, 255, 255, 0.3);
        background-color: var(--bs-primary);

        transition: all 0.2s ease;
    }

    /* SVG COLOR */
    .card-footer-link svg {
        stroke: #ffffff;
        transition: transform 0.2s ease;
    }

    /* HOVER EFFECT */
    .card-footer-link:hover {
        background-color: #0b5ed7;
    }

    .card-footer-link:hover svg {
        transform: translateX(4px);
    }
</style>
<style>
    .custom-card {
        border-radius: 10px;
        color: #1f2937;
        /* dark text */
    }

    /* Different soft background colors */
    .bg-soft-green {
        background-color: #e6f9f0;
    }

    .bg-soft-blue {
        background-color: #e7f1ff;
    }

    .bg-soft-yellow {
        background-color: #fff8e6;
    }

    .bg-soft-orange {
        background-color: #feefdd;
    }

    .bg-soft-pink {
        background-color: #ffeef3;
    }

    .bg-soft-purple {
        background-color: #f3e8ff;
    }
</style>
<div class="container-xxl flex-grow-1 mt-3">
    <div class="row">
        <h5><i class="menu-icon tf-icons bx bx-layer"></i>Digitilization Stats</h5>
        @php
            $bgClasses = [
            'bg-soft-green',
            'bg-soft-blue',
            'bg-soft-yellow',
            'bg-soft-pink',
            'bg-soft-purple',
            'bg-soft-orange'
            ];
        @endphp

        @php
            $role = auth('admin')->user()->role;
            if($role == 'council_office') {
                $allowedStats = ['totalreceivingFile', 'totalscannedFile' , 'totalcheckedFile' , 'totalapprovedFile', 'totalhandoverreadyLots'];
                $specialStats = ['totalAllotteeFile' , 'totaltransferFile' , 'totalDataentryFile'];
            } else {
                 $allowedStats = ['totalreceivingFile', 'totalscannedFile' , 'totalcheckedFile' , 'totalapprovedFile'];
                 $specialStats = [];
            }
        @endphp

        @foreach($stats as $key => $value)
            @if(!in_array($key, $allowedStats))
                @continue
            @endif

            @php
                $bgClass = $bgClasses[$loop->index % count($bgClasses)];
            @endphp
        <div class="col-sm-4 col-xl-4 mb-4">
            <div class="card custom-card {{ $bgClass }} border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="avatar avatar-lg bg-primary-lt text-primary me-3">
                        {!! $icons[$key] ?? '' !!}
                    </div>

                    <div>
                        <div class="text-uppercase">{{ $labels[$key] ?? $key }}</div>
                        <h2 class="mb-0 fw-bold">{{ $value }}</h2>
                    </div>
                </div>
            </div>
        </div>
        @endforeach

        @if ($role == 'council_office')
        <h5 class="mt-2">
            <i class="menu-icon tf-icons bx bx-pulse text-danger"></i> LIVE WORK STATS
        </h5>
        <div class="col-sm-6 col-xl-6 mb-4">
            <div class="card custom-card bg-soft-orange border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="avatar avatar-lg bg-primary-lt text-warning me-3">
                        <i class="bx bx-time-five fs-2 text-warning"></i>
                    </div>
                    <div>
                        <div class="text-uppercase fw-semibold" style="font-size: 0.85rem; color: #475569;">Files pending for verification</div>
                        <h2 class="mb-0 fw-bold">{{ $pendingVerificationFile ?? ($stats['pendingVerificationFile'] ?? 0) }}</h2>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-6 mb-4">
            <div class="card custom-card bg-soft-purple border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="avatar avatar-lg bg-primary-lt text-info me-3">
                        <i class="bx bx-hourglass fs-2 text-info"></i>
                    </div>
                    <div>
                        <div class="text-uppercase fw-semibold" style="font-size: 0.85rem; color: #475569;">Files pending for approval</div>
                        <h2 class="mb-0 fw-bold">{{ $pendingApprovalFile ?? ($stats['pendingApprovalFile'] ?? 0) }}</h2>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <h5>
            <i class="menu-icon tf-icons bx bx-layer"></i> Users Statistics
        </h5>

        @php
        $role = auth('admin')->user()->role;

        $allowedstats = $role == 'council_office'
        ? ['todayChecked', 'totalChecked']
        : ['todayApproved', 'totalApproved'];

        $filteredStats = array_intersect_key($stats, array_flip($allowedstats));
        @endphp

        <div class="row">
            @foreach($filteredStats as $key => $value)
            @php
            $bgClass = $bgClasses[$loop->index % count($bgClasses)];
            @endphp
            <div class="col-sm-4 col-xl-4 mb-4">
                <div class="card custom-card {{$bgClass}} border-0 shadow-sm h-100">
                    <div class="card-body d-flex align-items-center">

                        <div class="avatar avatar-lg bg-primary-lt text-primary me-3">
                            {!! $icons[$key] ?? '' !!}
                        </div>

                        <div>
                            <div class="text-uppercase">
                                {{ $labels[$key] ?? $key }}
                            </div>
                            <h2 class="mb-0 fw-bold">
                                {{ $value }}
                            </h2>
                        </div>

                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @if (auth('admin')->user()->role == 'council_office')

    @if (isset($divisionWiseStats) && count($divisionWiseStats) > 0)
    <!-- DIVISION & SUB-DIVISION FILES ENTRY STATS -->
    <div class="row mt-4 mb-2">
        <div class="col-12">
            <h5 class="mb-1">
                <i class="menu-icon tf-icons bx bx-buildings text-primary"></i> DIVISION-WISE FILES ENTRY STATS
            </h5>
            <small class="text-muted">Total completed files entry breakdown across divisions and their sub-divisions</small>
        </div>
    </div>

    <!-- 1. Division Summary Cards Row -->
    <div class="row g-3 mb-4">
        @foreach ($divisionWiseStats as $division)
        @php
            $pct = ($totalCompletedAll ?? 0) > 0 ? round(($division->completed_files_count / $totalCompletedAll) * 100, 1) : 0;
            $colorClasses = [
                'RNC' => ['border' => '#696cff', 'badge' => 'bg-label-primary', 'bar' => 'bg-primary'],
                'JSR' => ['border' => '#03c3ec', 'badge' => 'bg-label-info', 'bar' => 'bg-info'],
                'DHN' => ['border' => '#ffab00', 'badge' => 'bg-label-warning', 'bar' => 'bg-warning'],
                'HZB' => ['border' => '#71dd37', 'badge' => 'bg-label-success', 'bar' => 'bg-success'],
                'DUM' => ['border' => '#8592a3', 'badge' => 'bg-label-secondary', 'bar' => 'bg-secondary'],
            ];
            $style = $colorClasses[$division->division_code] ?? ['border' => '#696cff', 'badge' => 'bg-label-primary', 'bar' => 'bg-primary'];
        @endphp
        <div class="col-sm-6 col-md-4 col-xl mb-2">
            <div class="card border-0 shadow-sm h-100" style="border-top: 3px solid {{ $style['border'] }} !important;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="badge {{ $style['badge'] }} fw-bold">{{ $division->division_code }}</span>
                        <small class="text-muted fw-semibold">{{ $pct }}%</small>
                    </div>
                    <h3 class="mb-0 fw-bold text-dark">{{ number_format($division->completed_files_count) }}</h3>
                    <div class="text-truncate fw-semibold text-muted mt-1" style="font-size: 0.82rem;" title="{{ $division->name }}">
                        {{ $division->name }}
                    </div>
                    <div class="progress mt-2" style="height: 4px;">
                        <div class="progress-bar {{ $style['bar'] }}" role="progressbar" style="width: {{ $pct }}%;" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <!-- 2. Detailed Sub-Division Breakdown Cards -->
    <!-- <div class="row g-3 mb-4">
        @foreach ($divisionWiseStats as $division)
        <div class="col-12 col-md-6 col-xl-4 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header d-flex justify-content-between align-items-center py-2 px-3 bg-light border-bottom">
                    <div class="d-flex align-items-center">
                        <i class="bx bx-map-pin text-primary me-2 fs-5"></i>
                        <div>
                            <span class="fw-bold text-dark" style="font-size: 0.95rem;">{{ $division->name }}</span>
                            <small class="badge bg-secondary-lt text-primary ms-1">{{ $division->division_code }}</small>
                        </div>
                    </div>
                    <span class="badge bg-primary">
                        {{ number_format($division->completed_files_count) }} Files
                    </span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0" style="font-size: 0.85rem;">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3 py-2">Sub-Division</th>
                                    <th class="text-center py-2">Completed</th>
                                    <th class="text-center py-2">Checked</th>
                                    <th class="text-center pe-3 py-2">Approved</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($division->subdivisions as $sub)
                                <tr>
                                    <td class="ps-3 py-2">
                                        <span class="fw-semibold text-dark">{{ $sub->name }}</span>
                                        @if(!empty($sub->subdivision_code))
                                            <br><small class="text-muted">Code: {{ $sub->subdivision_code }}</small>
                                        @endif
                                    </td>
                                    <td class="text-center py-2 align-middle">
                                        @if($sub->completed_files_count > 0)
                                            <span class="badge bg-primary fw-bold">{{ number_format($sub->completed_files_count) }}</span>
                                        @else
                                            <span class="text-muted">0</span>
                                        @endif
                                    </td>
                                    <td class="text-center py-2 align-middle">
                                        @if($sub->verified_files_count > 0)
                                            <span class="badge bg-success fw-bold">{{ number_format($sub->verified_files_count) }}</span>
                                        @else
                                            <span class="text-muted">0</span>
                                        @endif
                                    </td>
                                    <td class="text-center pe-3 py-2 align-middle">
                                        @if($sub->approved_files_count > 0)
                                            <span class="badge bg-info text-white fw-bold">{{ number_format($sub->approved_files_count) }}</span>
                                        @else
                                            <span class="text-muted">0</span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">No subdivisions found</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-white border-top py-2 px-3 d-flex justify-content-between align-items-center" style="font-size: 0.8rem;">
                    <span class="text-muted">
                        Total: <strong class="text-dark">{{ number_format($division->completed_files_count) }}</strong>
                    </span>
                    <span class="text-muted">
                        <span class="text-success fw-semibold">{{ number_format($division->verified_files_count) }}</span> Checked &bull;
                        <span class="text-info fw-semibold">{{ number_format($division->approved_files_count) }}</span> Approved
                    </span>
                </div>
            </div>
        </div>
        @endforeach
    </div> -->
    @endif

    <!-- RECENT ALLOTTY TABLE -->
    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center bg-primary">
                    <h5 class="card-title mb-0 text-white">Recent Added Allottees</h5>
                    <!-- <a href="" class="btn btn-sm btn-danger">
                        View All
                    </a> -->
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-nowrap mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Allottee Name</th>
                                <th>Division</th>
                                <th>Created On</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentAllotteeList ?? [] as $index => $item)
                            <tr>
                                <td>{{ $index + 1 }}</td>

                                <td class="fw-semibold">
                                    {{ $item->allottee_name }} {{ $item->allottee_middle_name }}
                                    {{ $item->allottee_surname }}
                                </td>

                                <td>{{ $item->division->name ?? '-' }}</td>

                                <td>{{ $item->created_at->format('d M Y') }}</td>

                                <td>
                                    <span class="badge bg-success">Active</span>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    No recent records found
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>

    <!-- special stats for council office -->
    <div class="row mt-3">
        @foreach($stats as $key => $value)
            @if(!in_array($key, $specialStats))
                @continue
            @endif
            @php
                $bgClass = $bgClasses[$loop->index % count($bgClasses)];
            @endphp
            <div class="col-sm-4 col-xl-4 mb-4">
                <div class="card custom-card {{$bgClass}} border-0 shadow-sm h-100">
                    <div class="card-body d-flex align-items-center">

                        <div class="avatar avatar-lg bg-primary-lt text-primary me-3">
                            {!! $icons[$key] ?? '' !!}
                        </div>

                        <div>
                            <div class="text-uppercase">
                                {{ $labels[$key] ?? $key }}
                            </div>
                            <h2 class="mb-0 fw-bold">
                                {{ $value }}
                            </h2>
                        </div>

                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @endif
    @if (auth('admin')->user()->role == 'approver')
    <div class="row">
        @foreach ($subdivisionStats as $item)
        <div class="col-sm-3 col-xl-4 mb-4">
            <div class="card custom-card border-0 shadow-sm h-100">
                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h5 class="mb-1 fw-bold">{{ $item->sub_division_name ?? $item->name }}</h5>
                            <small class="text-muted">
                                {{ $item->sub_division_code ?? $item->code ?? 'Subdivision' }}
                            </small>
                        </div>

                        <!-- <span class="badge bg-primary">
                            {{ $item->progress_percent }}%
                        </span> -->
                    </div>

                    <div class="row text-center mb-3">
                        <div class="col-4 border-end">
                            <div class="fw-bold fs-4 text-dark">
                                {{ $item->total_files_count }}
                            </div>
                            <small class="text-muted">Total</small>
                        </div>

                        <div class="col-4 border-end">
                            <div class="fw-bold fs-4 text-primary">
                                {{ $item->verified_files_count }}
                            </div>
                            <small class="text-muted">Checked</small>
                        </div>

                        <div class="col-4">
                            <div class="fw-bold fs-4 text-success">
                                {{ $item->approved_files_count }}
                            </div>
                            <small class="text-muted">Approved</small>
                        </div>

                        <!-- <div class="col-3">
                            <div class="fw-bold fs-4 text-warning">
                                {{ $item->pending_files_count }}
                            </div>
                            <small class="text-muted">Pending</small>
                        </div> -->
                    </div>

                    <!-- <div class="progress progress-sm mb-2" style="height: 8px;">
                        <div class="progress-bar bg-success"
                            role="progressbar"
                            style="width: {{ $item->progress_percent }}%"
                            aria-valuenow="{{ $item->progress_percent }}"
                            aria-valuemin="0"
                            aria-valuemax="100">
                        </div>
                    </div> -->

                    <!-- <div class="d-flex justify-content-between">
                        <small class="text-muted">
                            {{ $item->verified_files_count }} verified of {{ $item->total_files_count }}
                        </small>

                        <small class="fw-semibold text-success">
                            {{ $item->progress_percent }}% Completed
                        </small>
                    </div> -->
                </div>
            </div>
        </div>
        @endforeach
        <div class="col-sm-3 col-xl-4 mb-4">
            <div class="card custom-card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="avatar avatar-lg bg-primary-lt text-primary me-3">
                        <i class="bx bx-folder-open fs-2"></i>
                    </div>

                    <div>
                        <div class="text-uppercase">Division Files</div>
                        <h2 class="mb-0 fw-bold">{{ $allDivisionFileCount }}</h2>
                        <small class="text-muted">Total completed files in your division</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-sm-12 col-xl-12 mb-4">
            <div class="card custom-card border-0 shadow-sm h-100">
                <div class="card-body">

                    <!-- Header -->
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div>
                            <div class="text-muted small text-uppercase">Approved Files </div>
                            <h6 class="fw-bold mb-0">Last 30 Days ({{$monthRange}})</h6>
                        </div>
                        <div class="avatar avatar-md bg-success-lt text-success">
                            <i class="bx bx-line-chart fs-4"></i>
                        </div>
                    </div>

                    <!-- Chart -->
                    <canvas id="approvedFilesChart" height="50"></canvas>

                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        const ctx = document.getElementById('approvedFilesChart');
        const chartData = @json($chartData);
        new Chart(ctx, {
            type: 'line', // change to 'bar' if needed
            data: {
                labels: chartData.labels,
                datasets: [{
                    label: 'Approved Files',
                    data: chartData.data,
                    fill: true,
                    tension: 0.4,
                    borderWidth: 2,
                    pointRadius: 4
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>

    {{-- Recent verified files --}}
    <div class="row mt-2">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-success  d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0 text-white">Recently Checked Files</h5>
                        <small class="opacity-95 text-white">Latest checked files from your division</small>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Allottee Name</th>
                                <th>Property No.</th>
                                <th>Subdivision</th>
                                <th>Verified On</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($recentVerifyAllotteeList as $index => $file)
                            <tr>
                                <td>{{ $index + 1 }}</td>

                                <td>
                                    <div class="fw-semibold">
                                        {{ trim($file->allottee_name . ' ' . $file->allottee_middle_name . ' ' . $file->allottee_surname) }}
                                    </div>
                                    <small class="text-dark">
                                        {{ $file->division->name ?? '-' }}
                                    </small>
                                </td>

                                <td>
                                    <span class="badge bg-secondary-lt text-primary">
                                        <b>{{ $file->property_number ?? '-' }}</b>
                                    </span>
                                </td>

                                <td>
                                    {{ $file->subdivision->name ?? '-' }}
                                </td>

                                <td>
                                    {{ formatDateTime($file->sub_admin_checked_date , 'd/m/Y') }}
                                    <br>
                                    <small class="text-dark">
                                        {{ formatDateTime($file->sub_admin_checked_date , 'h:i A') }}
                                    </small>
                                </td>

                                <td>
                                    <span class="badge bg-success">
                                        <i class="bx bx-check-circle me-1"></i>
                                        Verified
                                    </span>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bx bx-folder-open fs-1 d-block mb-2"></i>
                                    No verified files found
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    @endif

    @if (auth('admin')->user()->role == 'divisional_admin')
    <div class="row">
        <div class="col-sm-3 col-xl-4 mb-4">
            <div class="card custom-card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="avatar avatar-lg bg-primary-lt text-primary me-3">
                        <i class="bx bx-folder-open fs-2"></i>
                    </div>

                    <div>
                        <div class="text-uppercase">All Files</div>
                        <h2 class="mb-0 fw-bold">{{ $allDivisionFileCount }}</h2>
                        <small class="text-muted">Total completed files in your division</small>
                    </div>
                </div>
            </div>
        </div>
        @foreach ($subdivisionStats as $item)
        <div class="col-sm-3 col-xl-4 mb-4">
            <div class="card custom-card border-0 shadow-sm h-100">
                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h5 class="mb-1 fw-bold">{{ $item->sub_division_name ?? $item->name }}</h5>
                            <small class="text-muted">
                                Division
                            </small>
                        </div>

                        <!-- <span class="badge bg-primary">
                            {{ $item->progress_percent }}%
                        </span> -->
                    </div>

                    <div class="row text-center mb-3">
                        <div class="col-3 border-end">
                            <div class="fw-bold fs-4 text-dark">
                                {{ $item->total_files_count }}
                            </div>
                            <small class="text-muted">Total</small>
                        </div>

                        <div class="col-3 border-end">
                            <div class="fw-bold fs-4 text-primary">
                                {{ $item->verified_files_count }}
                            </div>
                            <small class="text-muted">Checked</small>
                        </div>

                        <div class="col-3 border-end">
                            <div class="fw-bold fs-4 text-success">
                                {{ $item->approved_files_count }}
                            </div>
                            <small class="text-muted">Approved</small>
                        </div>

                        <div class="col-3">
                            <div class="fw-bold fs-4 text-warning">
                                {{ $item->pending_files_count }}
                            </div>
                            <small class="text-muted">Pending</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- Recent verified files --}}
    <div class="row mt-2">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-success  d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0 text-white">Recently Checked Files</h5>
                        <small class="opacity-95 text-white">Latest checked files from your division</small>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Allottee Name</th>
                                <th>Property No.</th>
                                <th>Subdivision</th>
                                <th>Verified On</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($recentVerifyAllotteeList as $index => $file)
                            <tr>
                                <td>{{ $index + 1 }}</td>

                                <td>
                                    <div class="fw-semibold">
                                        {{ trim($file->allottee_name . ' ' . $file->allottee_middle_name . ' ' . $file->allottee_surname) }}
                                    </div>
                                    <small class="text-dark">
                                        {{ $file->division->name ?? '-' }}
                                    </small>
                                </td>

                                <td>
                                    <span class="badge bg-secondary-lt text-primary">
                                        <b>{{ $file->property_number ?? '-' }}</b>
                                    </span>
                                </td>

                                <td>
                                    {{ $file->subdivision->name ?? '-' }}
                                </td>

                                <td>
                                    {{ formatDateTime($file->sub_admin_checked_date , 'd/m/Y') }}
                                    <br>
                                    <small class="text-dark">
                                        {{ formatDateTime($file->sub_admin_checked_date , 'h:i A') }}
                                    </small>
                                </td>

                                <td>
                                    <span class="badge bg-success">
                                        <i class="bx bx-check-circle me-1"></i>
                                        Verified
                                    </span>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bx bx-folder-open fs-1 d-block mb-2"></i>
                                    No verified files found
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

@if ($updatePasswordModal)
<div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalLabel"
    aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white" style="padding:10px !important;">
                <h5 class="modal-title text-white" id="changePasswordModalLabel">Change Password</h5>
            </div>
            <div class="modal-body">
                <form id="changePasswordForm" action="{{ route('update.dashboard-password') }}" method="POST">
                    @csrf
                    <div class="alert1 alert-warning mb-3 p-2">
                        Your password is 30 days old. Please reset your password now to continue.
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="oldPassword">Old Password</label>
                        <div class="input-group input-group-merge">
                            <input type="password" id="oldPassword" name="oldPassword"
                                autocomplete="current-password"
                                class="form-control @error('oldPassword') is-invalid @enderror"
                                placeholder="Enter current password" required>

                            <span class="input-group-text cursor-pointer toggle-password">
                                <i class="bx bx-hide"></i>
                            </span>

                            @error('oldPassword')
                            <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                    <div class="form-group mt-2">
                        <label class="form-label" for="newPassword">New Password</label>
                        <div class="input-group input-group-merge">
                            <input type="password" id="newPassword" name="newPassword"
                                autocomplete="new-password"
                                class="form-control @error('newPassword') is-invalid @enderror"
                                placeholder="Enter new password">

                            <span class="input-group-text cursor-pointer toggle-password">
                                <i class="bx bx-hide"></i>
                            </span>

                            @error('newPassword')
                            <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                    <div class="form-group mt-2">
                        <label class="form-label" for="newPassword_confirmation">Confirm New Password</label>
                        <div class="input-group input-group-merge">
                            <input type="password" id="newPassword_confirmation"
                                name="newPassword_confirmation" class="form-control" required
                                placeholder="Confirm new password">

                            <span class="input-group-text cursor-pointer toggle-password">
                                <i class="bx bx-hide"></i>
                            </span>
                        </div>
                    </div>
                    <div class="form-group mt-2">
                        <div class="d-flex justify-content-between">
                            <label class="form-label" for="captcha">Captcha</label>
                        </div>

                        <div class="input-group input-group-merge">
                            <!-- Captcha Image -->
                            <span class="input-group-text p-1" id="captcha-image">
                                {!! captcha_img('flat') !!}
                            </span>

                            <!-- Captcha Input -->
                            <input type="text" id="captcha" name="captcha" required
                                class="form-control @error('captcha') is-invalid @enderror" placeholder="Enter captcha"
                                aria-describedby="captcha" autocomplete="off" />

                            <!-- Refresh Button -->
                            <span class="input-group-text cursor-pointer" id="reload-captcha">
                                <i class="bx bx-refresh"></i>
                            </span>
                        </div>

                        @error('captcha')
                        <small class="invalid-feedback">{{ $message }}</small>
                        @enderror
                    </div>
                    <div id="error-message" class="text-danger"></div>
                </form>
            </div>
            <div class="modal-footer">
                <!-- <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button> -->
                <button type="submit" class="btn btn-primary" form="changePasswordForm" id="submitPasswordChange">Update Password</button>
            </div>
        </div>
    </div>
</div>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        var myModal = new bootstrap.Modal(document.getElementById('changePasswordModal'));
        myModal.show();
    });
</script>
<script>
    document.addEventListener("DOMContentLoaded", function() {

        const toggleButtons = document.querySelectorAll(".toggle-password");

        toggleButtons.forEach(function(button) {
            button.addEventListener("click", function() {

                const input = this.closest(".input-group").querySelector("input");
                const icon = this.querySelector("i");

                if (input.type === "password") {
                    input.type = "text";
                    icon.classList.remove("bx-hide");
                    icon.classList.add("bx-show");
                } else {
                    input.type = "password";
                    icon.classList.remove("bx-show");
                    icon.classList.add("bx-hide");
                }

            });
        });

    });
</script>
@endif
</div>
@endsection
@push('scripts')
<script>
    window.history.pushState(null, '', window.location.href);
    window.onpopstate = function() {
        window.history.go(1);
    };

    document.addEventListener('DOMContentLoaded', function() {
        var changePasswordModalElement = document.getElementById('changePasswordModal');
        if (changePasswordModalElement) {
            var passwordModal = new bootstrap.Modal(changePasswordModalElement, {
                backdrop: 'static',
                keyboard: false,
            });
            passwordModal.show();
        }
    });
</script>
@endpush
