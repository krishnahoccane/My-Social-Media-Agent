# Research & Trends Intelligence Architecture (Phase 3)

## Provider Abstraction

- `App\Services\Research\Contracts\SearchProviderInterface`: Contract for live web search/grounding providers (`providerKey()`, `isConfigured()`, `search()`).
- `App\Services\Research\Contracts\ResearchProviderInterface`: Contract for structured evidence analysis (`providerKey()`, `isConfigured()`, `analyze()`).
- `App\Services\Research\Providers\GroundedSearchProvider`: Uses Gemini's `google_search` grounding tool when configured, extracting `groundingMetadata.groundingChunks`. Never fabricates live search results when unconfigured.
- `App\Services\Research\Providers\GeminiResearchProvider`: Analyzes collected evidence using `AIRequestHandler` and structured JSON schemas, separating observed facts from AI interpretations.

## Execution Workflow & Source Verification

1. `ResearchContextBuilder` loads only the active brand's isolated profile, products, and restricted topics.
2. `ResearchOrchestrator` creates a `ResearchTask` (`pending` -> `running` -> `completed`/`failed`).
3. `SearchProviderInterface::search()` discovers public sources.
4. `ResearchSourceValidator` blocks non-HTTP(S) schemes, `localhost`, and private/reserved IP ranges (SSRF protection) and assigns `verification_status`.
5. `ResearchSourceCollector` deduplicates by SHA-256 `url_hash` and stores concise metadata/excerpts in `research_sources`.
6. `ResearchProviderInterface::analyze()` synthesizes findings.
7. `ResearchCitationService` attaches `citation_source_ids` to `research_findings`.
8. `ResearchScoringService` computes `relevance_score`, `confidence_score`, and `opportunity_score` with an explicit `scoring_methodology` note.

## Domain Services

- `TrendDiscoveryService`: Discovers, scores, saves, archives, and annotates `BrandTrend` records.
- `CompetitorResearchService`: Manages `BrandCompetitor` records and generates `CompetitorResearchSnapshot` reports from public information.
- `IndustryResearchService`: Executes custom industry research questions and stores `IndustryResearchReport`.
- `SeasonalOpportunityService`: Discovers brand-relevant festivals, shopping seasons, and events, plus custom recurring events.
- `ResearchReportService`: Manages immutable, versioned `ResearchReport` + `ResearchReportVersion` records and Google Drive synchronization.

## Automated Research & Google Drive Sync

- `RunDailyBrandResearchJob` & `GenerateWeeklyBrandReportJob` (`ShouldBeUnique`, 3 retries with backoff) execute via Laravel's database queue.
- `ResearchScheduleService` & `research:run-scheduled` (scheduled hourly in `routes/console.php`) respect each brand's configured timezone.
- `GoogleDriveService::provisionBrandResearchFolders()` creates `Research/{Trend Reports,Competitor Reports,Industry Reports,Weekly Reports,Seasonal Opportunities}` under each brand's Drive folder.
