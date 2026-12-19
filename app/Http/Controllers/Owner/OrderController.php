<?php

namespace App\Http\Controllers\Owner;

use App\Actions\Orders\ListOwnerOrdersAction;
use App\Actions\Orders\MarkOrderPaidAction;
use App\Actions\Orders\UpdateOrderStatusAction;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\ListOrdersRequest;
use App\Http\Requests\Owner\UpdateOrderPaymentRequest;
use App\Http\Requests\Owner\UpdateOrderStatusRequest;
use App\Http\Resources\OwnerOrderResource;
use App\Models\Order;

class OrderController extends Controller
{
    public function index(ListOrdersRequest $request, ListOwnerOrdersAction $action)
    {
        return OwnerOrderResource::collection($action($request->validated('status')));
    }

    public function status(UpdateOrderStatusRequest $request, Order $order, UpdateOrderStatusAction $action)
    {
        return new OwnerOrderResource($action($order, $request->enum('status', OrderStatus::class)));
    }

    public function payment(UpdateOrderPaymentRequest $request, Order $order, MarkOrderPaidAction $action)
    {
        return new OwnerOrderResource($action($order));
    }
}
