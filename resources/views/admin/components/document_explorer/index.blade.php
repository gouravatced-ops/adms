@extends('admin.layouts.main')

@section('admin-content')
    <style>
        .doc-explorer-breadcrumb {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 16px;
        }

        .folder-card {
            border: 1px solid #e4e6ef;
            border-radius: 10px;
            background: #ffffff;
            transition: all 0.2s ease-in-out;
            cursor: pointer;
            text-decoration: none !important;
            color: inherit !important;
            display: block;
            height: 100%;
        }

        .folder-card:hover {
            border-color: #0380ec;
            box-shadow: 0 6px 18px rgba(3, 128, 236, 0.12);
            transform: translateY(-2px);
            background: #f8fbff;
        }

        .folder-icon-box {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            background: #fff8e5;
            color: #f59e0b;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            flex-shrink: 0;
        }

        .folder-card:hover .folder-icon-box {
            background: #fef3c7;
            color: #d97706;
        }

        .file-card {
            border: 1px solid #e4e6ef;
            border-radius: 10px;
            background: #ffffff;
            transition: all 0.2s ease-in-out;
            height: 100%;
        }

        .file-card:hover {
            border-color: #dc3545;
            box-shadow: 0 6px 18px rgba(220, 53, 69, 0.1);
        }

        .file-icon-box {
            width: 46px;
            height: 46px;
            border-radius: 10px;
            background: #fee2e2;
            color: #dc2626;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            flex-shrink: 0;
        }

        .folder-title {
            font-weight: 600;
            color: #1e293b;
            font-size: 0.95rem;
            word-break: break-word;
        }

        .explorer-stat-pill {
            font-size: 0.75rem;
            padding: 3px 8px;
            border-radius: 6px;
            background: #f1f5f9;
            color: #475569;
            font-weight: 500;
        }

        .explorer-size-pill {
            font-size: 0.75rem;
            padding: 3px 8px;
            border-radius: 6px;
            background: #eef2ff;
            color: #3730a3;
            font-weight: 600;
        }
    </style>

    <div class="container-xxl flex-grow-1 container-p-y">
        {{-- Top Header --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <h5 class="mb-1 fw-bold text-primary">
                    <i class="bx bxs-folder-open me-1"></i> Document Storage Explorer
                </h5>
                <small class="text-muted">
                    Protected Document Directory Browser (Council Office Access Only &bull; View-Only Mode)
                </small>
            </div>

            <div class="d-flex align-items-center gap-2">
                @if ($parentEncrypted !== null || $normalizedRelative !== '')
                    <a href="{{ route('admin.data.folder.index', $parentEncrypted ? ['folder' => $parentEncrypted] : []) }}"
                        class="btn btn-sm btn-outline-primary">
                        <i class="bx bx-up-arrow-alt me-1"></i> Up One Level
                    </a>
                    <a href="{{ route('admin.data.folder.index') }}" class="btn btn-sm btn-secondary">
                        <i class="bx bx-home me-1"></i> Root (documents)
                    </a>
                @endif
            </div>
        </div>

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- Breadcrumb & Filter Card --}}
        <div class="card mb-4">
            <div class="card-body py-3">
                <div class="row g-3 align-items-center">
                    {{-- Breadcrumb Navigation --}}
                    <div class="col-lg-8">
                        <div class="doc-explorer-breadcrumb d-flex align-items-center flex-wrap gap-1">
                            <i class="bx bxs-hdd text-primary me-1 fs-5"></i>
                            @foreach ($breadcrumbs as $bIndex => $crumb)
                                @if ($bIndex > 0)
                                    <i class="bx bx-chevron-right text-muted"></i>
                                @endif

                                @if ($bIndex === count($breadcrumbs) - 1)
                                    <span class="badge bg-primary px-2 py-1">
                                        <i class="bx bxs-folder-open me-1"></i>{{ $crumb['name'] }}
                                    </span>
                                @else
                                    <a href="{{ route('admin.data.folder.index', $crumb['encrypted'] ? ['folder' => $crumb['encrypted']] : []) }}"
                                        class="text-decoration-none fw-semibold text-dark px-1">
                                        {{ $crumb['name'] }}
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    {{-- Quick Filter & View Switcher --}}
                    <div class="col-lg-4">
                        <div class="d-flex gap-2">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-light"><i class="bx bx-search"></i></span>
                                <input type="text" id="explorerSearchInput" class="form-control"
                                    placeholder="Filter folders or files in this view...">
                            </div>
                            <div class="btn-group btn-group-sm" role="group" aria-label="View Mode">
                                <button type="button" class="btn btn-outline-primary active" id="btnGridView"
                                    title="Grid View">
                                    <i class="bx bx-grid-alt"></i>
                                </button>
                                <button type="button" class="btn btn-outline-primary" id="btnListView"
                                    title="Table List View">
                                    <i class="bx bx-list-ul"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Summary Bar (Counts + Overall Size in MB & GB + Current Folder Size in MB & GB) --}}
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <div class="d-flex align-items-center flex-wrap gap-2">
                <span class="badge bg-label-warning text-dark px-3 py-2">
                    <i class="bx bxs-folder me-1"></i> {{ count($folders) }} {{ count($folders) === 1 ? 'Folder' : 'Folders' }}
                </span>
                <span class="badge bg-label-danger text-dark px-3 py-2">
                    <i class="bx bxs-file-pdf me-1"></i> {{ count($files) }} {{ count($files) === 1 ? 'File' : 'Files' }}
                </span>
                <span class="badge bg-label-primary text-dark px-3 py-2">
                    <i class="bx bxs-data me-1 text-primary"></i>
                    <strong>Overall Storage (documents):</strong> {{ $overallSize['mb'] ?? '0.00' }} MB ({{ $overallSize['gb'] ?? '0.000' }} GB)
                </span>
                @if ($normalizedRelative !== '')
                    <span class="badge bg-label-info text-dark px-3 py-2">
                        <i class="bx bx-hdd me-1 text-info"></i>
                        <strong>Current Folder Size:</strong> {{ $currentFolderSize['mb'] ?? '0.00' }} MB ({{ $currentFolderSize['gb'] ?? '0.000' }} GB)
                    </span>
                @endif
            </div>
            <div class="small text-muted">
                Current Path: <code>documents{{ $normalizedRelative ? '/' . $normalizedRelative : '' }}</code>
            </div>
        </div>

        {{-- ================= GRID VIEW ================= --}}
        <div id="explorerGridView">
            {{-- FOLDERS SECTION --}}
            @if (count($folders) > 0)
                <div class="card mb-4">
                    <div class="card-header py-3 bg-light d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-bold text-dark">
                            <i class="bx bxs-folder text-warning me-1"></i> Folders ({{ count($folders) }})
                        </h6>
                        <small class="text-muted">Click any folder to open</small>
                    </div>
                    <div class="card-body pt-3">
                        <div class="row g-3" id="foldersGridContainer">
                            @foreach ($folders as $folder)
                                <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6 explorer-item"
                                    data-name="{{ strtolower($folder['name']) }}">
                                    <a href="{{ route('admin.data.folder.index', ['folder' => $folder['encrypted_path']]) }}"
                                        class="folder-card p-3">
                                        <div class="d-flex align-items-start gap-3">
                                            <div class="folder-icon-box">
                                                <i class="bx bxs-folder"></i>
                                            </div>
                                            <div class="flex-grow-1 overflow-hidden">
                                                <div class="folder-title text-truncate" title="{{ $folder['name'] }}">
                                                    {{ $folder['name'] }}
                                                </div>

                                                {{-- Subfolders & Total Files Count --}}
                                                <div class="d-flex flex-wrap gap-1 mt-2">
                                                    @if ($folder['subfolder_count'] > 0)
                                                        <span class="explorer-stat-pill">
                                                            <i class="bx bx-folder me-1"></i>{{ $folder['subfolder_count'] }}
                                                            {{ $folder['subfolder_count'] === 1 ? 'folder' : 'folders' }}
                                                        </span>
                                                    @endif
                                                    @if (($folder['recursive_file_count'] ?? 0) > 0)
                                                        <span class="explorer-stat-pill text-danger">
                                                            <i class="bx bx-file me-1"></i>{{ $folder['recursive_file_count'] }}
                                                            {{ $folder['recursive_file_count'] === 1 ? 'file' : 'files' }}
                                                        </span>
                                                    @endif
                                                    @if ($folder['total_items'] === 0 && ($folder['recursive_file_count'] ?? 0) === 0)
                                                        <span class="explorer-stat-pill text-muted">Empty</span>
                                                    @endif
                                                </div>

                                                {{-- Folder-wise Size in MB & GB --}}
                                                <div class="mt-2">
                                                    <span class="explorer-size-pill d-inline-block">
                                                        <i class="bx bx-hdd me-1"></i>{{ $folder['size_mb'] }} MB ({{ $folder['size_gb'] }} GB)
                                                    </span>
                                                </div>

                                                {{-- Folder Created Date & Modified Date --}}
                                                <div class="text-muted mt-2" style="font-size: 0.72rem; line-height: 1.4;">
                                                    <div>
                                                        <i class="bx bx-calendar-plus me-1 text-success"></i><strong>Created:</strong> {{ $folder['created_at'] }}
                                                    </div>
                                                    <div>
                                                        <i class="bx bx-time-five me-1 text-primary"></i><strong>Modified:</strong> {{ $folder['modified_at'] }}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            {{-- FILES SECTION --}}
            @if (count($files) > 0)
                <div class="card mb-4">
                    <div class="card-header py-3 bg-light d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-bold text-dark">
                            <i class="bx bxs-file-pdf text-danger me-1"></i> Document Files ({{ count($files) }})
                        </h6>
                        <span class="badge bg-label-info">
                            <i class="bx bx-lock-alt me-1"></i> View-Only (Download &amp; Print Disabled)
                        </span>
                    </div>
                    <div class="card-body pt-3">
                        <div class="row g-3" id="filesGridContainer">
                            @foreach ($files as $file)
                                <div class="col-xl-4 col-lg-6 col-md-6 explorer-item"
                                    data-name="{{ strtolower($file['name']) }}">
                                    <div class="file-card p-3 d-flex flex-column justify-content-between">
                                        <div class="d-flex align-items-start gap-3">
                                            <div class="file-icon-box">
                                                <i class="bx {{ $file['is_pdf'] ? 'bxs-file-pdf' : 'bxs-file' }}"></i>
                                            </div>
                                            <div class="flex-grow-1 overflow-hidden">
                                                <div class="folder-title text-break" title="{{ $file['name'] }}">
                                                    {{ $file['name'] }}
                                                </div>
                                                <div class="d-flex align-items-center gap-2 mt-2">
                                                    <span class="badge bg-label-danger">{{ $file['extension'] }}</span>
                                                    <span class="explorer-stat-pill">{{ $file['size'] }}</span>
                                                </div>
                                                <div class="text-muted mt-2" style="font-size: 0.72rem; line-height: 1.4;">
                                                    <div>
                                                        <i class="bx bx-calendar-plus me-1 text-success"></i><strong>Created:</strong> {{ $file['created_at'] }}
                                                    </div>
                                                    <div>
                                                        <i class="bx bx-calendar me-1 text-primary"></i><strong>Modified:</strong> {{ $file['modified_at'] }}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mt-3 pt-2 border-top d-flex justify-content-end">
                                            <a href="{{ route('admin.data.folder.view', ['file' => $file['encrypted_file']]) }}"
                                                target="_blank" rel="noopener noreferrer"
                                                class="btn btn-sm btn-primary w-100">
                                                <i class="bx bx-show me-1"></i> View PDF in New Tab
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>

        {{-- ================= TABLE LIST VIEW (HIDDEN BY DEFAULT) ================= --}}
        <div id="explorerListView" class="d-none">
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 55px;">#</th>
                                <th>Name</th>
                                <th style="width: 130px;">Type</th>
                                <th style="width: 170px;">Items</th>
                                <th style="width: 190px;">Size (MB / GB)</th>
                                <th style="width: 185px;">Created Date</th>
                                <th style="width: 185px;">Modified Date</th>
                                <th style="width: 140px;" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $rowCounter = 1; @endphp
                            @foreach ($folders as $folder)
                                <tr class="explorer-item" data-name="{{ strtolower($folder['name']) }}">
                                    <td>{{ $rowCounter++ }}</td>
                                    <td>
                                        <a href="{{ route('admin.data.folder.index', ['folder' => $folder['encrypted_path']]) }}"
                                            class="text-decoration-none fw-semibold text-dark d-flex align-items-center gap-2">
                                            <i class="bx bxs-folder text-warning fs-4"></i>
                                            <span>{{ $folder['name'] }}</span>
                                        </a>
                                    </td>
                                    <td><span class="badge bg-label-warning text-dark">Folder</span></td>
                                    <td>
                                        {{ $folder['subfolder_count'] }} folders, {{ $folder['recursive_file_count'] ?? 0 }} files
                                    </td>
                                    <td class="fw-semibold text-primary">
                                        {{ $folder['size_mb'] }} MB ({{ $folder['size_gb'] }} GB)
                                    </td>
                                    <td>{{ $folder['created_at'] }}</td>
                                    <td>{{ $folder['modified_at'] }}</td>
                                    <td class="text-center">
                                        <a href="{{ route('admin.data.folder.index', ['folder' => $folder['encrypted_path']]) }}"
                                            class="btn btn-sm btn-outline-primary">
                                            <i class="bx bx-folder-open me-1"></i> Open
                                        </a>
                                    </td>
                                </tr>
                            @endforeach

                            @foreach ($files as $file)
                                <tr class="explorer-item" data-name="{{ strtolower($file['name']) }}">
                                    <td>{{ $rowCounter++ }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2 fw-semibold">
                                            <i class="bx bxs-file-pdf text-danger fs-4"></i>
                                            <span class="text-break">{{ $file['name'] }}</span>
                                        </div>
                                    </td>
                                    <td><span class="badge bg-label-danger">{{ $file['extension'] }} Document</span></td>
                                    <td>1 File</td>
                                    <td class="fw-semibold">{{ $file['size'] }}</td>
                                    <td>{{ $file['created_at'] }}</td>
                                    <td>{{ $file['modified_at'] }}</td>
                                    <td class="text-center">
                                        <a href="{{ route('admin.data.folder.view', ['file' => $file['encrypted_file']]) }}"
                                            target="_blank" rel="noopener noreferrer"
                                            class="btn btn-sm btn-primary">
                                            <i class="bx bx-show me-1"></i> View PDF
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- EMPTY FOLDER STATE --}}
        @if (count($folders) === 0 && count($files) === 0)
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="bx bx-folder-open text-muted" style="font-size: 3.5rem;"></i>
                    <h6 class="mt-3 mb-1 fw-bold">This folder is empty</h6>
                    <p class="text-muted small mb-3">No subfolders or document files exist in this directory yet.</p>
                    @if ($parentEncrypted !== null || $normalizedRelative !== '')
                        <a href="{{ route('admin.data.folder.index', $parentEncrypted ? ['folder' => $parentEncrypted] : []) }}"
                            class="btn btn-sm btn-primary">
                            <i class="bx bx-arrow-back me-1"></i> Go Back
                        </a>
                    @endif
                </div>
            </div>
        @endif
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('explorerSearchInput');
            const items = document.querySelectorAll('.explorer-item');
            const btnGrid = document.getElementById('btnGridView');
            const btnList = document.getElementById('btnListView');
            const gridView = document.getElementById('explorerGridView');
            const listView = document.getElementById('explorerListView');

            if (searchInput) {
                searchInput.addEventListener('input', function() {
                    const query = this.value.trim().toLowerCase();
                    items.forEach(function(el) {
                        const name = el.getAttribute('data-name') || '';
                        el.style.display = name.includes(query) ? '' : 'none';
                    });
                });
            }

            if (btnGrid && btnList && gridView && listView) {
                btnGrid.addEventListener('click', function() {
                    btnGrid.classList.add('active');
                    btnList.classList.remove('active');
                    gridView.classList.remove('d-none');
                    listView.classList.add('d-none');
                });

                btnList.addEventListener('click', function() {
                    btnList.classList.add('active');
                    btnGrid.classList.remove('active');
                    listView.classList.remove('d-none');
                    gridView.classList.add('d-none');
                });
            }
        });
    </script>
@endsection
