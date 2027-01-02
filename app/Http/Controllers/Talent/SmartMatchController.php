<?php

namespace App\Http\Controllers\Talent;

use App\Http\Controllers\Controller;
use App\Services\MatchingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SmartMatchController extends Controller
{
    public function index(
        Request $request,
        MatchingService $matchingService
    ): JsonResponse {
        $recommendations = $matchingService
            ->getTalentRecommendations($request->user());

        $connectionStatuses = \App\Models\CompanyConnection::where(
            'user_id',
            $request->user()->id
        )->pluck('status', 'company_id');

        $data = $recommendations->map(function ($item) use ($connectionStatuses) {
            $item['connection_status'] = $connectionStatuses->get(
                $item['company_id']
            );

            return $item;
        });

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }
}