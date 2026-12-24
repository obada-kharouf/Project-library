<?php

namespace App\Http\Controllers\Owner;

use App\Actions\Reports\OrdersReportAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\PeriodRequest;
use Illuminate\Http\JsonResponse;

class ReportController extends Controller
{
    public function orders(PeriodRequest $request, OrdersReportAction $action): JsonResponse
    {
        return response()->json($action($request->validated('from'), $request->validated('to')));
    }
}
