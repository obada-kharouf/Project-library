<?php

namespace App\Http\Controllers\Owner;

use App\Actions\Orders\RemoveOrderItemAction;
use App\Actions\Orders\ReturnOrderItemAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\OwnerOrderResource;
use App\Models\Order;
use App\Models\OrderItem;

class OrderItemController extends Controller
{
    public function destroy(Order $order, OrderItem $item, RemoveOrderItemAction $action)
    {
        return new OwnerOrderResource($action($order, $item));
    }

    public function returned(Order $order, OrderItem $item, ReturnOrderItemAction $action)
    {
        return new OwnerOrderResource($action($order, $item));
    }
}
