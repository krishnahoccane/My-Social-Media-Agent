<?php

namespace App\Jobs;

use App\Enums\AiTaskStatus;
use App\Models\AiTask;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ExecuteAiTaskJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $taskId
    ) {}

    public function handle(): void
    {
        $task = AiTask::find($this->taskId);
        if (! $task || $task->status === AiTaskStatus::Completed) {
            return;
        }

        $task->update([
            'status' => AiTaskStatus::Running->value,
            'started_at' => now(),
            'error_message' => null,
        ]);

        try {
            // Phase 2 executes planning/draft preparation tasks safely without premature publishing/research engines.
            $result = [
                'summary' => "Prepared {$task->task_type} draft task for {$task->assigned_agent}.",
                'brand_id' => $task->brand_id,
                'task_type' => $task->task_type,
                'prepared_at' => now()->toIso8601String(),
            ];

            $task->update([
                'status' => AiTaskStatus::Completed->value,
                'execution_result' => $result,
                'completed_at' => now(),
            ]);
        } catch (Throwable $e) {
            $task->update([
                'status' => AiTaskStatus::Failed->value,
                'error_message' => $e->getMessage(),
                'completed_at' => now(),
            ]);

            throw $e;
        }
    }
}
