<?php

namespace App\Http\Resources;

use App\Enums\NotificationType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = $this->data;
        $key = $this->type === NotificationType::Due && $data['overdue'] ? 'due_overdue' : $this->type->value;
        $values = [
            'code' => 'RF-'.($data['order_id'] ?? ''),
            'name' => $data['name'] ?? '',
            'date' => $data['date'] ?? '',
        ];

        return [
            'id' => $this->id,
            'title' => __("notifications.$key.title", $values),
            'body' => __("notifications.$key.body", $values),
            'type' => $this->type->value,
            'read' => $this->read_at !== null,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
