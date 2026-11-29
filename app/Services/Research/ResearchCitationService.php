<?php

namespace App\Services\Research;

use App\Models\ResearchFinding;
use App\Models\ResearchSource;
use App\Models\ResearchTask;

class ResearchCitationService
{
    /**
     * @param  list<ResearchSource>  $sources
     * @param  list<array<string, mixed>>  $findingsData
     * @return list<ResearchFinding>
     */
    public function attachAndStoreFindings(ResearchTask $task, array $sources, array $findingsData): array
    {
        $sourceIds = array_map(static fn (ResearchSource $s): int => $s->id, $sources);
        $stored = [];

        foreach ($findingsData as $item) {
            $citedIndexes = is_array($item['source_indexes'] ?? null) ? $item['source_indexes'] : [];
            $citedIds = [];

            foreach ($citedIndexes as $idx) {
                if (isset($sourceIds[$idx])) {
                    $citedIds[] = $sourceIds[$idx];
                }
            }

            if (empty($citedIds) && ! empty($sourceIds)) {
                $citedIds = array_slice($sourceIds, 0, 2);
            }

            $stored[] = ResearchFinding::create([
                'organization_id' => $task->organization_id,
                'brand_id' => $task->brand_id,
                'research_task_id' => $task->id,
                'finding_type' => (string) ($item['finding_type'] ?? 'fact'),
                'title' => mb_substr((string) ($item['title'] ?? 'Research Finding'), 0, 250),
                'summary' => (string) ($item['summary'] ?? ''),
                'evidence_excerpt' => $item['evidence_excerpt'] ?? null,
                'confidence_score' => min(1, max(0, (float) ($item['confidence_score'] ?? 0.70))),
                'relevance_score' => min(1, max(0, (float) ($item['relevance_score'] ?? 0.70))),
                'is_ai_interpretation' => (bool) ($item['is_ai_interpretation'] ?? false),
                'citation_source_ids' => $citedIds,
            ]);
        }

        return $stored;
    }
}
