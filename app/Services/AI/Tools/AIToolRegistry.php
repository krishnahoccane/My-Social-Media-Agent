<?php

namespace App\Services\AI\Tools;

class AIToolRegistry
{
    /**
     * @return list<string>
     */
    public function allowedToolNames(): array
    {
        return array_column($this->declarations(), 'name');
    }

    public function exists(string $toolName): bool
    {
        return in_array($toolName, $this->allowedToolNames(), true);
    }

    /**
     * Gemini-compatible functionDeclarations.
     *
     * @return list<array<string, mixed>>
     */
    public function declarations(): array
    {
        return [
            [
                'name' => 'get_brand_profile',
                'description' => 'Retrieve the active brand profile, overview, target audience, tone, and restrictions.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => (object) [],
                ],
            ],
            [
                'name' => 'get_brand_products',
                'description' => 'List active products and services configured for the active brand.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'type' => [
                            'type' => 'STRING',
                            'description' => 'Optional filter: product or service.',
                        ],
                    ],
                ],
            ],
            [
                'name' => 'get_brand_guidelines',
                'description' => 'Retrieve brand voice, visual, messaging, and compliance guidelines for the active brand.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'category' => [
                            'type' => 'STRING',
                            'description' => 'Optional category filter (voice, visual, messaging, compliance, hashtag, general).',
                        ],
                    ],
                ],
            ],
            [
                'name' => 'get_brand_social_accounts',
                'description' => 'List configured social media accounts and connection statuses for the active brand.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => (object) [],
                ],
            ],
            [
                'name' => 'get_brand_automation_settings',
                'description' => 'Retrieve AI agent and brand automation settings for the active brand.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => (object) [],
                ],
            ],
            [
                'name' => 'create_ai_task',
                'description' => 'Create a draft AI marketing task for the active brand.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'task_type' => [
                            'type' => 'STRING',
                            'description' => 'Type of task (e.g., strategy_draft, campaign_plan, content_brief).',
                        ],
                        'title' => [
                            'type' => 'STRING',
                            'description' => 'Short descriptive task title.',
                        ],
                        'description' => [
                            'type' => 'STRING',
                            'description' => 'Detailed task instructions or scope.',
                        ],
                        'priority' => [
                            'type' => 'STRING',
                            'description' => 'Priority: low, medium, high, or urgent.',
                        ],
                    ],
                    'required' => ['task_type', 'title'],
                ],
            ],
            [
                'name' => 'list_ai_tasks',
                'description' => 'List recent AI tasks for the active brand or organization.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'status' => [
                            'type' => 'STRING',
                            'description' => 'Optional status filter: pending, running, completed, failed.',
                        ],
                    ],
                ],
            ],
            [
                'name' => 'get_content_calendar_summary',
                'description' => 'Get a summary of content calendar readiness for the active brand.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => (object) [],
                ],
            ],
            [
                'name' => 'search_brand_trends',
                'description' => 'Discover current trends for the active brand using the configured research provider.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'category' => ['type' => 'STRING', 'description' => 'Trend category (industry, content, hashtags_keywords, seasonal, etc.).'],
                        'topic' => ['type' => 'STRING', 'description' => 'Optional specific topic or keyword.'],
                    ],
                ],
            ],
            [
                'name' => 'get_saved_trends',
                'description' => 'Retrieve saved or active trends already stored for the active brand.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'saved_only' => ['type' => 'BOOLEAN', 'description' => 'Return only bookmarked/saved trends.'],
                    ],
                ],
            ],
            [
                'name' => 'get_brand_competitors',
                'description' => 'List monitored competitors for the active brand.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => (object) [],
                ],
            ],
            [
                'name' => 'research_competitor',
                'description' => 'Run public research on a specific competitor belonging to the active brand.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'competitor_id' => ['type' => 'INTEGER', 'description' => 'ID of the BrandCompetitor record.'],
                    ],
                    'required' => ['competitor_id'],
                ],
            ],
            [
                'name' => 'research_industry',
                'description' => 'Conduct industry-level research for the active brand.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'question' => ['type' => 'STRING', 'description' => 'Specific industry research question.'],
                    ],
                    'required' => ['question'],
                ],
            ],
            [
                'name' => 'find_seasonal_opportunities',
                'description' => 'Discover upcoming festivals, events, and seasonal marketing opportunities for the active brand.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'region' => ['type' => 'STRING', 'description' => 'Target country or region (e.g. India, US, Global).'],
                    ],
                ],
            ],
            [
                'name' => 'get_research_reports',
                'description' => 'List stored research reports for the active brand.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'report_type' => ['type' => 'STRING', 'description' => 'Optional report type filter.'],
                    ],
                ],
            ],
            [
                'name' => 'get_research_task_status',
                'description' => 'Check the execution status of a specific research task for the active brand.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'task_id' => ['type' => 'INTEGER', 'description' => 'ResearchTask ID.'],
                    ],
                    'required' => ['task_id'],
                ],
            ],
            [
                'name' => 'create_research_task',
                'description' => 'Create a pending research task for the active brand.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'task_type' => ['type' => 'STRING', 'description' => 'Task type (trends, competitor, industry, seasonal).'],
                        'title' => ['type' => 'STRING', 'description' => 'Task title.'],
                        'query' => ['type' => 'STRING', 'description' => 'Research query.'],
                    ],
                    'required' => ['task_type', 'title', 'query'],
                ],
            ],
            [
                'name' => 'get_content_project',
                'description' => 'Retrieve a Content Studio project and its variation/brief counts for the active brand.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'project_id' => ['type' => 'INTEGER', 'description' => 'ContentStudioProject ID.'],
                    ],
                    'required' => ['project_id'],
                ],
            ],
            [
                'name' => 'generate_caption_variations',
                'description' => 'Generate AI copywriting caption variations for a Content Studio project.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'project_id' => ['type' => 'INTEGER'],
                        'variation_type' => ['type' => 'STRING'],
                        'count' => ['type' => 'INTEGER'],
                    ],
                    'required' => ['project_id'],
                ],
            ],
            [
                'name' => 'create_creative_brief',
                'description' => 'Generate a creative brief for a Content Studio project.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'project_id' => ['type' => 'INTEGER'],
                    ],
                    'required' => ['project_id'],
                ],
            ],
            [
                'name' => 'generate_carousel_outline',
                'description' => 'Generate an ordered carousel slide outline for a Content Studio project.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'project_id' => ['type' => 'INTEGER'],
                        'slide_count' => ['type' => 'INTEGER'],
                    ],
                    'required' => ['project_id'],
                ],
            ],
            [
                'name' => 'generate_reel_script',
                'description' => 'Generate a short-form video / Reel script and storyboard scenes for a Content Studio project.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'project_id' => ['type' => 'INTEGER'],
                        'scene_count' => ['type' => 'INTEGER'],
                    ],
                    'required' => ['project_id'],
                ],
            ],
            [
                'name' => 'get_brand_assets',
                'description' => 'List brand media assets stored in Content Studio / Google Drive for the active brand.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => (object) [],
                ],
            ],
        ];
    }
}
