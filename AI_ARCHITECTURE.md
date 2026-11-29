# AI Architecture (Phase 2)

## Provider Abstraction

- `App\Services\AI\Contracts\AIProviderInterface`: Contract for all AI providers (`driver()`, `generate()`, `stream()`).
- `App\Services\AI\Gemini\GeminiProvider`: Official Gemini REST API integration supporting system instructions, conversation history, function calling (`functionDeclarations`), structured JSON (`responseSchema`), SSE streaming, retries, and timeouts.
- `App\Services\AI\Gemini\GeminiConfigurationService`: Resolves organization-level `AiProvider` & `AiModelSetting` records with fallback to `config/ai.php` / `.env`. No API keys or model names are hardcoded.
- `App\Services\AI\AIRequestHandler` & `AIUsageTracker`: Wraps every AI call, tracks latency, token counts, and configurable model pricing in `ai_usage_logs`.

## Brand Context & Strict Isolation

- `App\Services\AI\BrandContextService` loads only the active organization and selected brand (`Brand`, `BrandProduct`, `BrandGuideline`, active `AiMemory`, `AiAgentSetting`, and `AiConversationSummary` + recent `AiMessage` records) within configurable character/message limits.
- If no brand is selected, the agent instructs the user to select a brand before brand-specific actions.

## Persistent Brand Memory

- `App\Services\AI\BrandMemoryService` manages validated memories across 8 categories (`business_facts`, `brand_preferences`, `marketing_objectives`, `campaign_decisions`, `content_preferences`, `restrictions`, `user_instructions`, `long_term_strategy`).
- Every memory is scoped to `organization_id` and `brand_id`, and users can view, add, edit, toggle, and delete memories in `/ai/memories`.

## Controlled Tool Execution

- `App\Services\AI\Tools\AIToolRegistry` exposes 17 allowlisted tools (8 Phase 2 core tools + 9 Phase 3 research tools: `search_brand_trends`, `get_saved_trends`, `get_brand_competitors`, `research_competitor`, `research_industry`, `find_seasonal_opportunities`, `get_research_reports`, `get_research_task_status`, `create_research_task`):
  - `get_brand_profile`
  - `get_brand_products`
  - `get_brand_guidelines`
  - `get_brand_social_accounts`
  - `get_brand_automation_settings`
  - `create_ai_task`
  - `list_ai_tasks`
  - `get_content_calendar_summary`
- `App\Services\AI\Tools\AIToolExecutor` validates tool names, organization membership, brand ownership, Laravel Policies, and input schemas. Arbitrary SQL, PHP, shell, and filesystem access are never exposed, and every attempt (`success`, `denied`, `failed`) is logged in `ai_tool_executions`.

## Asynchronous AI Tasks

- `App\Services\AI\AITaskService` creates `AiTask` records and dispatches `App\Jobs\ExecuteAiTaskJob` onto the configured Laravel queue (`database` by default, or `redis` when enabled).
