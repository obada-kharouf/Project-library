<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class PaymentInfoController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json(config('library.payment'));
    }
}
