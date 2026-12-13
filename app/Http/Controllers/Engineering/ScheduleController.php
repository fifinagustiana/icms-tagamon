<?php

namespace App\Http\Controllers\Engineering;

use App\Domain\Core\Services\AuditService;
use App\Domain\Engineering\Models\ProjectTask;
use App\Domain\Engineering\Services\EngineeringService;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Models\Proyek;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function __construct(
        private readonly EngineeringService $engineeringService,
        private readonly AuditService $auditService
    ) {
    }

    public function index(Request $request, Proyek $proyek)
    {
        if (! $request->user()->canAccessProyek($proyek)) {
            abort(403);
        }

        $tasks = $proyek->tasks()->with(['wbsItem', 'predecessors'])->get();
        $wbsItems = $proyek->wbsItems()->get();

        // Calculate Gantt timeline window from tasks
        $minDate = $tasks->min('planned_start') ?? ($proyek->tanggal_mulai ?? now());
        $maxDate = $tasks->max('planned_end') ?? ($proyek->tanggal_selesai ?? now()->addMonth());
        $totalSpanDays = max(1, (int) $minDate->diffInDays($maxDate) + 1);

        $ganttBars = $tasks->map(function (ProjectTask $t) use ($minDate, $totalSpanDays) {
            $offsetDays = max(0, (int) $minDate->diffInDays($t->planned_start));
            $duration = $t->durationDays();

            return [
                'task'        => $t,
                'left_pct'    => round(($offsetDays / $totalSpanDays) * 100, 2),
                'width_pct'   => max(2, round(($duration / $totalSpanDays) * 100, 2)),
                'duration'    => $duration,
            ];
        });

        return view('engineering.schedule', compact(
            'proyek',
            'tasks',
            'wbsItems',
            'minDate',
            'maxDate',
            'totalSpanDays',
            'ganttBars'
        ));
    }

    public function storeTask(StoreTaskRequest $request, Proyek $proyek)
    {
        if (! $request->user()->canAccessProyek($proyek)) {
            abort(403);
        }

        $this->engineeringService->createTask($proyek, $request->validated(), $request->user());

        return redirect()->route('engineering.schedule', $proyek)
            ->with('success', 'Task jadwal pekerjaan berhasil ditambahkan.');
    }

    public function updateTask(Request $request, ProjectTask $task)
    {
        if (! $request->user()->canAccessProyek($task->proyek_id)) {
            abort(403);
        }

        $data = $request->validate([
            'status'          => ['required', 'in:planned,in_progress,completed,delayed'],
            'progress_persen' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $old = $task->only(['status', 'progress_persen']);
        $task->update($data);

        $this->auditService->log('project_task.updated', $task, $old, $data, $task->proyek_id, $request->user());

        return redirect()->route('engineering.schedule', $task->proyek_id)
            ->with('success', 'Status task berhasil diperbarui.');
    }

    public function addDependency(Request $request, ProjectTask $task)
    {
        if (! $request->user()->canAccessProyek($task->proyek_id)) {
            abort(403);
        }

        $data = $request->validate([
            'predecessor_task_id' => ['required', 'exists:project_tasks,id'],
            'type'                => ['required', 'in:FS,SS,FF'],
        ]);

        $predecessor = ProjectTask::findOrFail($data['predecessor_task_id']);

        $this->engineeringService->addDependency($task, $predecessor, $data['type'], $request->user());

        return redirect()->route('engineering.schedule', $task->proyek_id)
            ->with('success', 'Dependensi jadwal berhasil ditambahkan.');
    }
}
