@extends('admin.layouts.main')

@section('title', 'Part Labeled Files')

@section('admin-content')
<style>
    .part-badge-1 {
        background-color: #696cff !important;
        color: #ffffff !important;
        font-weight: 700;
        letter-spacing: 0.5px;
        font-size: 0.8rem;
        padding: 0.35rem 0.65rem;
    }
    .part-badge-2 {
        background-color: #ffab00 !important;
        color: #212529 !important;
        font-weight: 700;
        letter-spacing: 0.5px;
        font-size: 0.8rem;
        padding: 0.35rem 0.65rem;
    }
    .part-badge-3 {
        background-color: #71dd37 !important;
        color: #ffffff !important;
        font-weight: 700;
        letter-spacing: 0.5px;
        font-size: 0.8rem;
        padding: 0.35rem 0.65rem;
    }
    .part-badge-default {
        background-color: #03c3ec !important;
        color: #ffffff !important;
        font-weight: 700;
        letter-spacing: 0.5px;
        font-size: 0.8rem;
        padding: 0.35rem 0.65rem;
    }
    .lot-badge {
        background-color: #e7e7ff;
        color: #696cff;
        font-weight: 600;
        font-size: 0.82rem;
        padding: 0.3rem 0.6rem;
        border-radius: 4px;
        border: 1px solid #d4d4ff;
    }
    .prop-card-header {
        background: #f8fafc;
        border-bottom: 2px solid #edf2f7;
    }
</style>

<div class="container-xxl flex-grow-1 container-p-y">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="menu-icon tf-icons bx bx-copy-alt text-primary"></i> Part Labeled Files
            </h4>
            <p class="text-muted mb-0" style="font-size: 0.9rem;">
                Files with the same property, division, and subdivision labeled chronologically (<strong>Part-1, Part-2, ...</strong>) according to their allotment date.
            </p>
        </div>
    </div>

    <!-- Quick Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #696cff !important;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-muted text-uppercase fw-semibold">Multi-Part Properties</small>
                            <h3 class="mb-0 fw-bold text-dark mt-1">{{ number_format($totalProperties) }}</h3>
                        </div>
                        <div class="avatar avatar-md bg-primary-lt text-primary">
                            <i class="bx bx-buildings fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #03c3ec !important;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-muted text-uppercase fw-semibold">Total Part Files</small>
                            <h3 class="mb-0 fw-bold text-dark mt-1">{{ number_format($totalPartFilesCount) }}</h3>
                        </div>
                        <div class="avatar avatar-md bg-primary-lt text-info">
                            <i class="bx bx-file fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #71dd37 !important;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-muted text-uppercase fw-semibold">Earliest (Part-1)</small>
                            <h3 class="mb-0 fw-bold text-dark mt-1">{{ number_format($totalPart1Count) }}</h3>
                        </div>
                        <div class="avatar avatar-md bg-primary-lt text-success">
                            <i class="bx bx-time fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #ffab00 !important;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-muted text-uppercase fw-semibold">Subsequent (Part-2+)</small>
                            <h3 class="mb-0 fw-bold text-dark mt-1">{{ number_format($totalPart2Count) }}</h3>
                        </div>
                        <div class="avatar avatar-md bg-primary-lt text-warning">
                            <i class="bx bx-layer fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Search Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.part.files.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-semibold" style="font-size: 0.85rem;">Division</label>
                    <select name="division_id" id="filter_division_id" class="form-select form-select-sm">
                        <option value="">All Divisions</option>
                        @foreach ($divisions as $div)
                            <option value="{{ $div->id }}" {{ $selectedDivisionId == $div->id ? 'selected' : '' }}>
                                {{ $div->name }} ({{ $div->division_code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold" style="font-size: 0.85rem;">Sub-Division</label>
                    <select name="subdivision_id" id="filter_subdivision_id" class="form-select form-select-sm">
                        <option value="">All Sub-Divisions</option>
                        @foreach ($subDivisions as $sub)
                            <option value="{{ $sub->id }}" {{ $selectedSubDivisionId == $sub->id ? 'selected' : '' }}>
                                {{ $sub->name }} ({{ $sub->subdivision_code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold" style="font-size: 0.85rem;">Search</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="bx bx-search"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Property No, or Lot No (e.g. Lot-128)" value="{{ $search }}">
                    </div>
                </div>

                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="bx bx-filter-alt me-1"></i> Filter
                    </button>
                    @if (!empty($selectedDivisionId) || !empty($selectedSubDivisionId) || !empty($search))
                        <a href="{{ route('admin.part.files.index') }}" class="btn btn-outline-secondary btn-sm" title="Clear Filters">
                            <i class="bx bx-reset"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Property Groups List -->
    @forelse ($propertyGroups as $group)
        <div class="card border-0 shadow-sm mb-4">
            <!-- Property Header -->
            <div class="card-header prop-card-header py-3 px-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <span class="badge bg-dark fs-6 px-3 py-2">
                            <i class="bx bx-home-alt me-1"></i> Property: {{ $group->property_number }}
                        </span>
                        <span class="badge bg-secondary-lt text-primary fw-semibold">
                            <i class="bx bx-map-pin me-1"></i> {{ $group->division_name }}
                        </span>
                        <span class="badge bg-secondary-lt text-dark fw-semibold">
                            {{ $group->subdivision_name }}
                        </span>
                        <span class="badge bg-label-info fw-bold">
                            {{ $group->total_parts }} Parts
                        </span>
                    </div>
                    <div>
                        <span class="lot-badge">
                            <i class="bx bx-layer me-1"></i> <strong>Lots Involved:</strong> {{ $group->lots_involved }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Parts Table -->
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.88rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3" style="width: 100px;">Part</th>
                                <th>Allottee Name</th>
                                <th>Allotment Date</th>
                                <th>Lot Number</th>
                                <th>Register No</th>
                                <th>Verification Status</th>
                                <th class="text-center pe-3" style="width: 130px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($group->files as $file)
                            @php
                                $badgeClass = match($file->part_number) {
                                    1 => 'part-badge-1',
                                    2 => 'part-badge-2',
                                    3 => 'part-badge-3',
                                    default => 'part-badge-default'
                                };
                            @endphp
                            <tr>
                                <td class="ps-3">
                                    <span class="badge {{ $badgeClass }}">
                                        {{ $file->part_label }}
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark">
                                        {{ trim($file->prefix . ' ' . $file->allottee_name . ' ' . $file->allottee_middle_name . ' ' . $file->allottee_surname) }}
                                    </div>
                                    @if (!empty($file->allottee_name_hindi))
                                        <small class="text-muted">{{ trim($file->allottee_prefix_hindi . ' ' . $file->allottee_name_hindi . ' ' . $file->allottee_middle_hindi . ' ' . $file->allottee_surname_hindi) }}</small>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <i class="bx bx-calendar text-primary me-1 fs-5"></i>
                                        <span class="fw-semibold text-dark">{{ $file->formatted_allotment_date }}</span>
                                    </div>
                                    @if (!empty($file->allotment_no))
                                        <small class="text-muted d-block">No: {{ $file->allotment_no }}</small>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-primary fs-7">
                                        <i class="bx bx-layer me-1"></i> {{ $file->lot_no }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-secondary-lt text-dark">
                                        {{ $file->register_id ?? '-' }}
                                    </span>
                                </td>
                                <td>
                                    @if ($file->divisional_approval == 1)
                                        <span class="badge bg-success">
                                            <i class="bx bx-check-double me-1"></i> Approved
                                        </span>
                                    @elseif ($file->sub_admin_allottee_verify == 1)
                                        <span class="badge bg-info text-white">
                                            <i class="bx bx-check-circle me-1"></i> Checked
                                        </span>
                                    @else
                                        <span class="badge bg-warning text-dark">
                                            <i class="bx bx-time-five me-1"></i> Pending Verification
                                        </span>
                                    @endif
                                </td>
                                <td class="text-center pe-3">
                                    <a href="{{ route('admin.file.preview', $file->encrypted_id) }}" target="_blank" class="btn btn-sm btn-outline-primary" title="View File Preview">
                                        <i class="bx bx-show me-1"></i> View File
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @empty
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <i class="bx bx-folder-open text-muted" style="font-size: 3rem;"></i>
                <h5 class="mt-3 text-dark fw-bold">No Part Labeled Files Found</h5>
                <p class="text-muted mb-0">No properties matched the selected division, sub-division, or search criteria.</p>
            </div>
        </div>
    @endforelse
</div>
@endsection
