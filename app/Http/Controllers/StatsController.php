<?php

namespace App\Http\Controllers;

use App\Actions\Reports\TrendingBooksAction;
use App\Http\Requests\PeriodRequest;
use App\Http\Resources\TrendingBookResource;

class StatsController extends Controller
{
    public function trending(PeriodRequest $request, TrendingBooksAction $action)
    {
        return TrendingBookResource::collection($action($request->validated('from'), $request->validated('to')));
    }
}
