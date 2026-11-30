<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Allottee;
use App\Models\Division;
use App\Models\SubDivision;
use Illuminate\Support\Facades\DB;

class PartFilesController extends Controller
{
    /**
     * Display a listing of files labeled as Part-1, Part-2, etc.
     * according to their chronological allotment dates for same property.
     * Restricted to admins with role == council_office.
     */
    public function index(Request $request)
    {
        $divisions = Division::where('status', 1)->orderBy('name')->get();

        $selectedDivisionId = $request->input('division_id');
        $selectedSubDivisionId = $request->input('subdivision_id');
        $search = trim($request->input('search', ''));

        $subDivisions = [];
        if (!empty($selectedDivisionId)) {
            $subDivisions = SubDivision::where('division_id', $selectedDivisionId)
                ->where('status', 1)
                ->orderBy('name')
                ->get();
        } else {
            $subDivisions = SubDivision::where('status', 1)->orderBy('name')->get();
        }

        // Base query to find properties with multiple independent files and different allottee names
        $query = Allottee::select(
                'division_id',
                'subdivision_id',
                'property_number',
                DB::raw('COUNT(DISTINCT allottee_name) as diff_names'),
                DB::raw('COUNT(*) as total_files')
            )
            ->where('is_step_completed', 1)
            ->whereNull('parent_id')
            ->whereNotNull('property_number')
            ->where('property_number', '!=', '');

        if (!empty($selectedDivisionId)) {
            $query->where('division_id', $selectedDivisionId);
        }

        if (!empty($selectedSubDivisionId)) {
            $query->where('subdivision_id', $selectedSubDivisionId);
        }

        if (!empty($search)) {
            // Check if search matches lot_no in registration_files
            $matchingRegisterNos = DB::table('file_registrations')
                ->where('lot_no', 'LIKE', "%{$search}%")
                ->pluck('register_no');

            $query->where(function ($q) use ($search, $matchingRegisterNos) {
                $q->where('property_number', 'LIKE', "%{$search}%")
                  ->orWhere('allottee_name', 'LIKE', "%{$search}%")
                  ->orWhere('allottee_middle_name', 'LIKE', "%{$search}%")
                  ->orWhere('allottee_surname', 'LIKE', "%{$search}%")
                  ->orWhere('register_id', 'LIKE', "%{$search}%")
                  ->orWhereIn('register_id', $matchingRegisterNos);
            });
        }

        $duplicateProperties = $query
            ->groupBy('division_id', 'subdivision_id', 'property_number')
            ->havingRaw('COUNT(DISTINCT allottee_name) > 1')
            ->orderBy('property_number', 'asc')
            ->get();

        $propertyGroups = [];
        $totalPartFilesCount = 0;

        foreach ($duplicateProperties as $prop) {
            $files = Allottee::with([
                    'division:id,name,division_code',
                    'subDivision:id,name,subdivision_code',
                    'registration:id,register_no,lot_no'
                ])
                ->where('division_id', $prop->division_id)
                ->where('subdivision_id', $prop->subdivision_id)
                ->where('property_number', $prop->property_number)
                ->whereNull('parent_id')
                ->where('is_step_completed', 1)
                ->orderByRaw("
                    CAST(COALESCE(NULLIF(allotment_year, ''), '9999') AS UNSIGNED) ASC,
                    CAST(COALESCE(NULLIF(allotment_month, ''), '99') AS UNSIGNED) ASC,
                    CAST(COALESCE(NULLIF(allotment_day, ''), '99') AS UNSIGNED) ASC,
                    id ASC
                ")
                ->get();

            if ($files->count() < 2) {
                continue;
            }

            // Assign part numbers chronologically
            $partItems = [];
            foreach ($files as $index => $file) {
                $partNumber = $index + 1;
                $file->part_number = $partNumber;
                $file->part_label  = 'Part-' . $partNumber;
                $file->lot_no      = $file->registration->lot_no ?? 'N/A';
                $file->encrypted_id = encrypt($file->id);

                $day   = $file->allotment_day ?: '--';
                $month = $file->allotment_month ?: '--';
                $year  = $file->allotment_year ?: '----';
                $file->formatted_allotment_date = "{$day}-{$month}-{$year}";

                $partItems[] = $file;
                $totalPartFilesCount++;
            }

            $firstFile = $files->first();
            $propertyGroups[] = (object)[
                'property_number'   => $prop->property_number,
                'division_name'     => $firstFile->division->name ?? 'N/A',
                'division_code'     => $firstFile->division->division_code ?? '',
                'subdivision_name'  => $firstFile->subDivision->name ?? 'N/A',
                'subdivision_code'  => $firstFile->subDivision->subdivision_code ?? '',
                'total_parts'       => count($partItems),
                'files'             => $partItems,
                'lots_involved'     => collect($partItems)->pluck('lot_no')->unique()->filter(fn($l) => $l !== 'N/A')->implode(', ') ?: 'N/A',
            ];
        }

        $totalProperties = count($propertyGroups);
        $totalPart1Count = $totalProperties;
        $totalPart2Count = collect($propertyGroups)->sum(fn($g) => $g->total_parts >= 2 ? 1 : 0);
        $totalPart3Count = collect($propertyGroups)->sum(fn($g) => $g->total_parts >= 3 ? 1 : 0);

        return view('admin.modules.part_files.index', compact(
            'divisions',
            'subDivisions',
            'selectedDivisionId',
            'selectedSubDivisionId',
            'search',
            'propertyGroups',
            'totalProperties',
            'totalPartFilesCount',
            'totalPart1Count',
            'totalPart2Count',
            'totalPart3Count'
        ));
    }
}
