<?php

namespace App\Services\AI;

use App\Enums\AiTaskPriority;
use App\Enums\AiTaskStatus;
use App\Jobs\ExecuteAiTaskJob;
use App\Models\AiConversation;
use App\Models\AiTask;
use App\Models\Brand;
use App\Models\Organization;
use App\Models\User;
use App\Services\Activity\ActivityLogger;

class AITaskService
{
    public function __construct(
        protected ActivityLogger $activityLogger
    ) {}

    /**
     * @param  array{
     *   task_type: string,
     *   title: string,
     *   description?: ?string,
     *   priority?: string|AiTaskPriority,
     *   assigned_agent?: ?string
     * }  $data
     */
    public function createTask(
        Organization $organization,
        ?Brand $brand,
        User $user,
        array $data,
        ?AiConversation $conversation = null,
        bool $dispatchJob = true
    ): AiTask {
        $priority = ($data['priority'] ?? AiTaskPriority::Medium) instanceof AiTaskPriority
            ? $data['priority']
            : AiTaskPriority::from((string) ($data['priority'] ?? 'medium'));

        $task = AiTask::create([
            'organization_id' => $organization->id,
            'brand_id' => $brand?->id,
            'ai_conversation_id' => $conversation?->id,
            'created_by_user_id' => $user->id,
            'task_type' => $data['task_type'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'status' => AiTaskStatus::Pending->value,
            'priority' => $priority->value,
            'assigned_agent' => $data['assigned_agent'] ?? 'marketing_manager',
        ]);

        $this->activityLogger->log(
            $organization,
            'ai_task.created',
            "Created AI task \"{$task->title}\".",
            $user,
            $brand,
            $task
        );

        if ($dispatchJob) {
            ExecuteAiTaskJob::dispatch($task->id);
        }

        return $task;
    }
}
