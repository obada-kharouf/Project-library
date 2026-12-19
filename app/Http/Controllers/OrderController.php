<?php

namespace App\Http\Controllers;

use App\Actions\Orders\CancelOrderAction;
use App\Actions\Orders\PlaceOrderAction;
use App\Actions\Orders\UploadPaymentProofAction;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UploadPaymentProofRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        return OrderResource::collection(Order::with('items')->where('user_id', $request->user()->id)->latest('id')->get());
    }

    public function show(Order $order)
    {
        Gate::authorize('view', $order);

        return new OrderResource($order->load('items'));
    }

    public function store(StoreOrderRequest $request, PlaceOrderAction $action)
    {
        $order = $action($request->user(), $request->validated());

        return (new OrderResource($order))->response()->setStatusCode(201);
    }

    public function destroy(Order $order, CancelOrderAction $action)
    {
        Gate::authorize('cancel', $order);
        $action($order);

        return response()->noContent();
    }

    public function paymentProof(UploadPaymentProofRequest $request, Order $order, UploadPaymentProofAction $action)
    {
        return new OrderResource($action($order, $request->file('proof')));
    }
}
