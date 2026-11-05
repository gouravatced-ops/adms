<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Allottee;
use App\Models\RegisterAllottee;

class ScannerPropertySearchController extends Controller
{
    public function index()
    {
        return view('applicant.scanner.property_search');
    }

    public function search(Request $request)
    {
        $request->validate([
            'property_number' => 'required|string|max:255',
        ]);

        $propertyNumber = trim($request->input('property_number'));
        $divisionId = $request->input('division_id');
        $subDivisionId = $request->input('sub_division_id');

        $baseRelations = [
            'division',
            'subDivision',
            'propertyCategory',
            'propertyType',
            'quarterType',
            'masterDocuments',
            'documentData.document',
            'registration',
            'accountLedger'
        ];

        $allotteesQuery = Allottee::with($baseRelations);

        if (!empty($divisionId)) {
            $allotteesQuery->where('property_number', $propertyNumber)
                ->where('division_id', $divisionId);
        } else {
            $allotteesQuery->where(function ($q) use ($propertyNumber) {
                $q->where('property_number', $propertyNumber)
                  ->orWhere('allottee_name', 'LIKE', '%' . $propertyNumber . '%')
                  ->orWhere('allottee_middle_name', 'LIKE', '%' . $propertyNumber . '%')
                  ->orWhere('allottee_surname', 'LIKE', '%' . $propertyNumber . '%')
                  ->orWhereRaw("TRIM(CONCAT_WS(' ', NULLIF(prefix, ''), NULLIF(allottee_name, ''), NULLIF(allottee_middle_name, ''), NULLIF(allottee_surname, ''))) LIKE ?", ['%' . $propertyNumber . '%'])
                  ->orWhereRaw("TRIM(CONCAT_WS(' ', NULLIF(allottee_name, ''), NULLIF(allottee_middle_name, ''), NULLIF(allottee_surname, ''))) LIKE ?", ['%' . $propertyNumber . '%']);
            });
        }

        if (!empty($subDivisionId)) {
            $allotteesQuery->where('subdivision_id', $subDivisionId);
        }

        $allottees = $allotteesQuery->orderBy('id', 'desc')->get();

        // Also fetch RegisterAllottee records (received / scanned) where Data Entry has not started yet
        $registerRelations = [
            'division',
            'subDivision',
            'propertyCategory',
            'propertyType',
            'quarterType',
            'masterDocuments',
            'registration',
        ];

        $registerQuery = RegisterAllottee::with($registerRelations)
            ->where('is_active', 1)
            ->doesntHave('allottee');

        if (!empty($divisionId)) {
            $registerQuery->where('property_number', $propertyNumber)
                ->where('division_id', $divisionId);
        } else {
            $registerQuery->where(function ($q) use ($propertyNumber) {
                $q->where('property_number', $propertyNumber)
                  ->orWhere('allottee_name', 'LIKE', '%' . $propertyNumber . '%')
                  ->orWhere('allottee_middle_name', 'LIKE', '%' . $propertyNumber . '%')
                  ->orWhere('allottee_surname', 'LIKE', '%' . $propertyNumber . '%')
                  ->orWhereRaw("TRIM(CONCAT_WS(' ', NULLIF(prefix, ''), NULLIF(allottee_name, ''), NULLIF(allottee_middle_name, ''), NULLIF(allottee_surname, ''))) LIKE ?", ['%' . $propertyNumber . '%'])
                  ->orWhereRaw("TRIM(CONCAT_WS(' ', NULLIF(allottee_name, ''), NULLIF(allottee_middle_name, ''), NULLIF(allottee_surname, ''))) LIKE ?", ['%' . $propertyNumber . '%']);
            });
        }

        if (!empty($subDivisionId)) {
            $registerQuery->where('sub_division_id', $subDivisionId);
        }

        $registerAllottees = $registerQuery->orderBy('id', 'desc')->get();

        return view('applicant.scanner.property_search', [
            'allottees' => $allottees,
            'registerAllottees' => $registerAllottees,
            'propertyNumber' => $propertyNumber,
            'selectedDivisionId' => $divisionId,
            'selectedSubDivisionId' => $subDivisionId,
        ]);
    }

    public function autocomplete(Request $request)
    {
        $query = trim($request->input('query', ''));

        if ($query === '') {
            return response()->json([]);
        }

        $results = collect();

        // 1. Allottee records (Data Entry)
        $allotteeMatches = Allottee::with(['division:id,name', 'subDivision:id,name'])
            ->where(function ($q) use ($query) {
                $q->where('property_number', 'LIKE', '%' . $query . '%')
                  ->orWhere('allottee_name', 'LIKE', '%' . $query . '%')
                  ->orWhere('allottee_middle_name', 'LIKE', '%' . $query . '%')
                  ->orWhere('allottee_surname', 'LIKE', '%' . $query . '%')
                  ->orWhereRaw("TRIM(CONCAT_WS(' ', NULLIF(prefix, ''), NULLIF(allottee_name, ''), NULLIF(allottee_middle_name, ''), NULLIF(allottee_surname, ''))) LIKE ?", ['%' . $query . '%'])
                  ->orWhereRaw("TRIM(CONCAT_WS(' ', NULLIF(allottee_name, ''), NULLIF(allottee_middle_name, ''), NULLIF(allottee_surname, ''))) LIKE ?", ['%' . $query . '%']);
            })
            ->select('id', 'property_number', 'prefix', 'allottee_name', 'allottee_middle_name', 'allottee_surname', 'division_id', 'subdivision_id')
            ->orderBy('id', 'desc')
            ->limit(15)
            ->get();

        foreach ($allotteeMatches as $item) {
            $divName = $item->division->name ?? 'N/A';
            $subDivName = $item->subDivision->name ?? 'N/A';
            $fullName = trim(implode(' ', array_filter([$item->prefix, $item->allottee_name, $item->allottee_middle_name, $item->allottee_surname])));
            $status = 'Data Entry';
            $key = strtolower($item->property_number) . '|' . strtolower($fullName) . '|' . $item->division_id . '|' . $item->subdivision_id . '|' . $status;

            if (!$results->has($key)) {
                $results->put($key, [
                    'property_number' => $item->property_number,
                    'allottee_name' => $fullName,
                    'division_id' => $item->division_id,
                    'sub_division_id' => $item->subdivision_id,
                    'division_name' => $divName,
                    'sub_division_name' => $subDivName,
                    'status' => $status,
                    'source' => 'allottee',
                    'label' => "{$item->property_number} | {$fullName} | {$divName} | Sub Division : {$subDivName} | {$status}",
                ]);
            }
        }

        // 2. RegisterAllottee records (Received / Scanned) not yet in Allottee
        $registerMatches = RegisterAllottee::with(['division:id,name', 'subDivision:id,name'])
            ->where(function ($q) use ($query) {
                $q->where('property_number', 'LIKE', '%' . $query . '%')
                  ->orWhere('allottee_name', 'LIKE', '%' . $query . '%')
                  ->orWhere('allottee_middle_name', 'LIKE', '%' . $query . '%')
                  ->orWhere('allottee_surname', 'LIKE', '%' . $query . '%')
                  ->orWhereRaw("TRIM(CONCAT_WS(' ', NULLIF(prefix, ''), NULLIF(allottee_name, ''), NULLIF(allottee_middle_name, ''), NULLIF(allottee_surname, ''))) LIKE ?", ['%' . $query . '%'])
                  ->orWhereRaw("TRIM(CONCAT_WS(' ', NULLIF(allottee_name, ''), NULLIF(allottee_middle_name, ''), NULLIF(allottee_surname, ''))) LIKE ?", ['%' . $query . '%']);
            })
            ->where('is_active', 1)
            ->doesntHave('allottee')
            ->select('id', 'property_number', 'prefix', 'allottee_name', 'allottee_middle_name', 'allottee_surname', 'division_id', 'sub_division_id', 'allottee_status')
            ->orderBy('id', 'desc')
            ->limit(15)
            ->get();

        foreach ($registerMatches as $item) {
            $divName = $item->division->name ?? 'N/A';
            $subDivName = $item->subDivision->name ?? 'N/A';
            $fullName = trim(implode(' ', array_filter([$item->prefix, $item->allottee_name, $item->allottee_middle_name, $item->allottee_surname])));
            $status = ucfirst(strtolower($item->allottee_status ?? 'received'));
            $key = strtolower($item->property_number) . '|' . strtolower($fullName) . '|' . $item->division_id . '|' . $item->sub_division_id . '|' . $status;

            if (!$results->has($key)) {
                $results->put($key, [
                    'property_number' => $item->property_number,
                    'allottee_name' => $fullName,
                    'division_id' => $item->division_id,
                    'sub_division_id' => $item->sub_division_id,
                    'division_name' => $divName,
                    'sub_division_name' => $subDivName,
                    'status' => $status,
                    'source' => 'register_allottee',
                    'label' => "{$item->property_number} | {$fullName} | {$divName} | Sub Division : {$subDivName} | {$status}",
                ]);
            }
        }

        return response()->json($results->values()->take(15));
    }
}
