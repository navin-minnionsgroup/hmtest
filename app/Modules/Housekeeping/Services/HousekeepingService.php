<?php

namespace App\Modules\Housekeeping\Services;

use App\Modules\Housekeeping\Models\HousekeepingTask;
use App\Modules\Housekeeping\Models\HousekeepingTaskLog;
use App\Modules\Reservations\Models\Reservation;
use App\Modules\Rooms\Models\Room;
use App\Modules\Rooms\Services\RoomService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HousekeepingService
{
    public function __construct(private RoomService $rooms) {}

    /** Called on guest check-out: room is dirty, so a cleaning task is raised (§12). */
    public function createTaskForRoom(Room $room, ?Reservation $reservation = null, string $type = 'checkout_cleaning'): HousekeepingTask
    {
        return DB::transaction(function () use ($room, $reservation, $type) {
            $task = HousekeepingTask::withoutGlobalScopes()->create([
                'tenant_id' => $room->tenant_id, 'property_id' => $room->property_id,
                'room_id' => $room->id, 'reservation_id' => $reservation?->id,
                'task_type' => $type, 'status' => 'pending', 'priority' => 'normal',
            ]);
            foreach (HousekeepingTask::DEFAULT_CHECKLIST as $item) {
                $task->checklistItems()->create([
                    'tenant_id' => $room->tenant_id, 'property_id' => $room->property_id, 'item' => $item, 'is_checked' => false,
                ]);
            }
            $this->log($task, 'created', 'Cleaning task created (room dirty after check-out).');

            return $task;
        });
    }

    public function assign(HousekeepingTask $task, int $userId): HousekeepingTask
    {
        return DB::transaction(function () use ($task, $userId) {
            $task->update(['assigned_to' => $userId, 'status' => $task->status === 'pending' ? 'assigned' : $task->status]);
            $this->log($task, 'assigned', "Assigned to user #{$userId}.");

            return $task->fresh();
        });
    }

    public function startCleaning(HousekeepingTask $task): HousekeepingTask
    {
        $this->assertStatus($task, ['pending', 'assigned'], 'start cleaning');
        return DB::transaction(function () use ($task) {
            $task->update(['status' => 'cleaning', 'started_at' => now()]);
            $this->rooms->updateStatus($task->room, 'housekeeping_status', 'cleaning');
            $this->log($task, 'cleaning_started');
            return $task->fresh();
        });
    }

    public function markCleaned(HousekeepingTask $task): HousekeepingTask
    {
        $this->assertStatus($task, ['cleaning', 'assigned'], 'mark cleaned');
        return DB::transaction(function () use ($task) {
            $task->update(['status' => 'cleaned', 'completed_at' => now()]);
            $this->rooms->updateStatus($task->room, 'housekeeping_status', 'clean');
            $this->log($task, 'cleaned');
            return $task->fresh();
        });
    }

    public function inspect(HousekeepingTask $task, int $inspectorId): HousekeepingTask
    {
        $this->assertStatus($task, ['cleaned'], 'inspect');
        return DB::transaction(function () use ($task, $inspectorId) {
            $task->update(['status' => 'inspected', 'inspected_at' => now(), 'inspected_by' => $inspectorId]);
            $this->rooms->updateStatus($task->room, 'housekeeping_status', 'inspected');
            $this->log($task, 'inspected');
            return $task->fresh();
        });
    }

    public function markReady(HousekeepingTask $task): HousekeepingTask
    {
        $this->assertStatus($task, ['inspected'], 'mark ready');
        return DB::transaction(function () use ($task) {
            $task->update(['status' => 'ready']);
            $this->rooms->updateStatus($task->room, 'housekeeping_status', 'ready');
            $this->log($task, 'ready');
            return $task->fresh();
        });
    }

    public function rejectInspection(HousekeepingTask $task, ?string $note = null): HousekeepingTask
    {
        $this->assertStatus($task, ['cleaned'], 'reject inspection');
        return DB::transaction(function () use ($task, $note) {
            $task->update(['status' => 'cleaning']);
            $this->rooms->updateStatus($task->room, 'housekeeping_status', 'cleaning');
            $this->log($task, 'inspection_rejected', $note);
            return $task->fresh();
        });
    }

    private function assertStatus(HousekeepingTask $task, array $allowed, string $action): void
    {
        if (! in_array($task->status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => "Cannot {$action} a task in status '{$task->status}' (expected: ".implode(', ', $allowed).').']);
        }
    }

    private function log(HousekeepingTask $task, string $action, ?string $note = null): void
    {
        HousekeepingTaskLog::withoutGlobalScopes()->create([
            'tenant_id' => $task->tenant_id, 'property_id' => $task->property_id,
            'housekeeping_task_id' => $task->id, 'action' => $action, 'note' => $note, 'user_id' => auth()->id(),
        ]);
    }
}
