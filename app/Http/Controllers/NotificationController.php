<?php

namespace App\Http\Controllers;

use App\Actions\Notifications\ListNotificationsAction;
use App\Actions\Notifications\MarkAllNotificationsReadAction;
use App\Actions\Notifications\MarkNotificationReadAction;
use App\Http\Resources\NotificationResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NotificationController extends Controller
{
    public function index(Request $request, ListNotificationsAction $action)
    {
        return NotificationResource::collection($action($request->user()));
    }

    public function read(Request $request, int $id, MarkNotificationReadAction $action): Response
    {
        $action($request->user(), $id);

        return response()->noContent();
    }

    public function readAll(Request $request, MarkAllNotificationsReadAction $action): Response
    {
        $action($request->user());

        return response()->noContent();
    }
}
