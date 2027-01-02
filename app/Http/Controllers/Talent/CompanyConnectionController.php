<?php

namespace App\Http\Controllers\Talent;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyConnection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanyConnectionController extends Controller
{
    public function store(Request $request, Company $company): JsonResponse
    {
        $connection = CompanyConnection::firstOrCreate(
            [
                'user_id' => $request->user()->id,
                'company_id' => $company->id,
            ],
            [
                'status' => 'pending',
            ]
        );

        if ($connection->status === 'rejected') {
            $connection->update(['status' => 'pending']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Connection request sent.',
            'status' => $connection->fresh()->status,
        ]);
    }

    public function destroy(Request $request, Company $company): JsonResponse
    {
        CompanyConnection::where('user_id', $request->user()->id)
            ->where('company_id', $company->id)
            ->where('status', 'pending')
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'Connection request cancelled.',
        ]);
    }
}
