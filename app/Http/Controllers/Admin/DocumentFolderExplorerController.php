<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use FilesystemIterator;

class DocumentFolderExplorerController extends Controller
{
    /**
     * Strictly verify that the user is logged in as Admin with role === 'council_office'.
     */
    private function authorizeCouncilOffice(): void
    {
        if (!auth('admin')->check()) {
            abort(redirect()->route('admin.login'));
        }

        $admin = auth('admin')->user();
        if (!$admin || $admin->role !== 'council_office') {
            abort(403, 'Unauthorized access. Only council_office role is permitted.');
        }
    }

    /**
     * Resolve and validate a relative path inside public/documents to prevent directory traversal.
     */
    private function resolveSafeDocumentPath(?string $relativePath = ''): array
    {
        $baseRoot = realpath(public_path('documents'));
        if ($baseRoot === false) {
            File::ensureDirectoryExists(public_path('documents'), 0755, true);
            $baseRoot = realpath(public_path('documents'));
        }

        $cleaned = trim(str_replace(['\\', '..'], ['/', ''], (string) $relativePath), '/');
        $targetFull = $cleaned === ''
            ? $baseRoot
            : realpath($baseRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleaned));

        if ($targetFull === false || !str_starts_with($targetFull, $baseRoot)) {
            abort(404, 'Requested folder or file does not exist.');
        }

        $normalizedRelative = ltrim(str_replace('\\', '/', substr($targetFull, strlen($baseRoot))), '/');

        return [$baseRoot, $targetFull, $normalizedRelative];
    }

    /**
     * Calculate recursive directory size in bytes and total file count.
     */
    private function getDirectoryStats(string $dirPath): array
    {
        $totalBytes = 0;
        $totalFiles = 0;

        if (!is_dir($dirPath)) {
            return [
                'bytes' => 0,
                'files_count' => 0,
                'mb' => '0.00',
                'gb' => '0.000',
                'formatted' => '0.00 MB (0.000 GB)',
            ];
        }

        try {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($dirPath, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::LEAVES_ONLY
            );

            foreach ($iterator as $fileInfo) {
                if ($fileInfo->isFile()) {
                    $totalBytes += $fileInfo->getSize();
                    $totalFiles++;
                }
            }
        } catch (\Throwable $e) {
            // Ignore unreadable entries if any
        }

        $mb = number_format($totalBytes / (1024 * 1024), 2);
        $gb = number_format($totalBytes / (1024 * 1024 * 1024), 3);

        return [
            'bytes' => $totalBytes,
            'files_count' => $totalFiles,
            'mb' => $mb,
            'gb' => $gb,
            'formatted' => "{$mb} MB ({$gb} GB)",
        ];
    }

    /**
     * Browse folders & files inside public/documents.
     */
    public function index(Request $request)
    {
        $this->authorizeCouncilOffice();

        $relativePath = '';
        if ($request->filled('folder')) {
            try {
                $relativePath = decrypt($request->query('folder'));
            } catch (\Throwable $e) {
                return redirect()->route('admin.data.folder.index')
                    ->with('error', 'Invalid or expired folder link.');
            }
        }

        [$baseRoot, $targetFull, $normalizedRelative] = $this->resolveSafeDocumentPath($relativePath);

        if (!File::isDirectory($targetFull)) {
            return redirect()->route('admin.data.folder.index')
                ->with('error', 'Selected path is not a folder.');
        }

        // Build breadcrumbs
        $breadcrumbs = [
            [
                'name' => 'documents',
                'encrypted' => null,
                'relative' => '',
            ],
        ];

        if ($normalizedRelative !== '') {
            $parts = explode('/', $normalizedRelative);
            $accumulated = [];
            foreach ($parts as $part) {
                $accumulated[] = $part;
                $rel = implode('/', $accumulated);
                $breadcrumbs[] = [
                    'name' => $part,
                    'encrypted' => encrypt($rel),
                    'relative' => $rel,
                ];
            }
        }

        $parentEncrypted = null;
        if (count($breadcrumbs) > 1) {
            $parentBreadcrumb = $breadcrumbs[count($breadcrumbs) - 2];
            $parentEncrypted = $parentBreadcrumb['encrypted'];
        }

        // List subdirectories with folder-wise size (MB & GB) and creation date
        $folders = [];
        $currentDirSubfoldersBytes = 0;

        foreach (File::directories($targetFull) as $dirPath) {
            $dirName = basename($dirPath);
            $dirRel = $normalizedRelative === '' ? $dirName : ($normalizedRelative . '/' . $dirName);

            $subFolderCount = count(File::directories($dirPath));
            $directFileCount = count(File::files($dirPath));
            $dirStats = $this->getDirectoryStats($dirPath);
            $currentDirSubfoldersBytes += $dirStats['bytes'];

            $createdTimestamp = @filectime($dirPath) ?: (@filemtime($dirPath) ?: time());
            $modifiedTimestamp = @filemtime($dirPath) ?: time();

            $folders[] = [
                'name' => $dirName,
                'relative_path' => $dirRel,
                'encrypted_path' => encrypt($dirRel),
                'subfolder_count' => $subFolderCount,
                'file_count' => $directFileCount,
                'recursive_file_count' => $dirStats['files_count'],
                'total_items' => $subFolderCount + $directFileCount,
                'size_bytes' => $dirStats['bytes'],
                'size_mb' => $dirStats['mb'],
                'size_gb' => $dirStats['gb'],
                'size_formatted' => $dirStats['formatted'],
                'created_at' => date('d M Y, h:i A', $createdTimestamp),
                'modified_at' => date('d M Y, h:i A', $modifiedTimestamp),
            ];
        }

        usort($folders, fn($a, $b) => strnatcasecmp($a['name'], $b['name']));

        // List files in current directory
        $files = [];
        $currentDirDirectFilesBytes = 0;

        foreach (File::files($targetFull) as $fileObj) {
            $fileName = $fileObj->getFilename();
            $ext = strtolower($fileObj->getExtension());
            $fileRel = $normalizedRelative === '' ? $fileName : ($normalizedRelative . '/' . $fileName);
            $sizeBytes = $fileObj->getSize();
            $currentDirDirectFilesBytes += $sizeBytes;

            $sizeFormatted = $sizeBytes >= 1048576
                ? number_format($sizeBytes / 1048576, 2) . ' MB'
                : number_format(max(1, $sizeBytes / 1024), 0) . ' KB';

            $createdTimestamp = @$fileObj->getCTime() ?: $fileObj->getMTime();

            $files[] = [
                'name' => $fileName,
                'extension' => strtoupper($ext ?: 'FILE'),
                'is_pdf' => $ext === 'pdf',
                'size' => $sizeFormatted,
                'created_at' => date('d M Y, h:i A', $createdTimestamp),
                'modified_at' => date('d M Y, h:i A', $fileObj->getMTime()),
                'encrypted_file' => encrypt($fileRel),
            ];
        }

        usort($files, fn($a, $b) => strnatcasecmp($a['name'], $b['name']));

        // Current folder total size (MB & GB)
        $currentTotalBytes = $currentDirSubfoldersBytes + $currentDirDirectFilesBytes;
        $currentFolderSize = [
            'bytes' => $currentTotalBytes,
            'mb' => number_format($currentTotalBytes / (1024 * 1024), 2),
            'gb' => number_format($currentTotalBytes / (1024 * 1024 * 1024), 3),
        ];

        // Overall root `documents` folder size (MB & GB)
        $overallSize = $normalizedRelative === ''
            ? $currentFolderSize
            : $this->getDirectoryStats($baseRoot);

        return view('admin.components.document_explorer.index', compact(
            'breadcrumbs',
            'parentEncrypted',
            'normalizedRelative',
            'folders',
            'files',
            'currentFolderSize',
            'overallSize'
        ));
    }

    /**
     * Render Secure New-Tab PDF/File Viewer (No Download, No Print / No Ctrl+P).
     */
    public function viewFile(Request $request)
    {
        $this->authorizeCouncilOffice();

        if (!$request->filled('file')) {
            abort(404, 'File parameter missing.');
        }

        try {
            $relativePath = decrypt($request->query('file'));
        } catch (\Throwable $e) {
            abort(403, 'Invalid file token.');
        }

        [, $targetFull, $normalizedRelative] = $this->resolveSafeDocumentPath($relativePath);

        if (!File::isFile($targetFull)) {
            abort(404, 'File not found.');
        }

        $fileName = basename($targetFull);
        $extension = strtolower(pathinfo($targetFull, PATHINFO_EXTENSION));
        $sizeBytes = File::size($targetFull);
        $sizeFormatted = $sizeBytes >= 1048576
            ? number_format($sizeBytes / 1048576, 2) . ' MB'
            : number_format(max(1, $sizeBytes / 1024), 0) . ' KB';

        // Generate a short-lived stream token bound to the current admin ID
        $streamToken = encrypt([
            'path' => $normalizedRelative,
            'admin_id' => auth('admin')->id(),
            'exp' => now()->addMinutes(30)->timestamp,
        ]);

        return response()
            ->view('admin.components.document_explorer.viewer', compact(
                'fileName',
                'normalizedRelative',
                'extension',
                'sizeFormatted',
                'streamToken'
            ))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Stream raw PDF/image bytes to the secure canvas viewer only.
     */
    public function streamFile(Request $request)
    {
        $this->authorizeCouncilOffice();

        if (!$request->filled('token')) {
            abort(403, 'Missing stream token.');
        }

        try {
            $payload = decrypt($request->query('token'));
        } catch (\Throwable $e) {
            abort(403, 'Invalid stream token.');
        }

        if (
            !is_array($payload) ||
            empty($payload['path']) ||
            ($payload['admin_id'] ?? null) !== auth('admin')->id() ||
            ($payload['exp'] ?? 0) < now()->timestamp
        ) {
            abort(403, 'Expired or unauthorized stream token.');
        }

        // Block direct browser navigation / manual download attempts in address bar
        $secFetchDest = strtolower((string) $request->header('Sec-Fetch-Dest', ''));
        $requestedWith = strtolower((string) $request->header('X-Requested-With', ''));
        if ($secFetchDest === 'document' && $requestedWith !== 'xmlhttprequest') {
            abort(403, 'Direct file download is disabled.');
        }

        [, $targetFull] = $this->resolveSafeDocumentPath($payload['path']);

        if (!File::isFile($targetFull)) {
            abort(404, 'File not found.');
        }

        $mimeType = File::mimeType($targetFull) ?: 'application/pdf';

        return response()->file($targetFull, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="protected-document"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
