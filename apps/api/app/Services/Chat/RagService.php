<?php

namespace App\Services\Chat;

use App\Models\ActivityReport;
use App\Models\Appraisal;
use App\Models\KnowledgeChunk;
use App\Models\KnowledgeDocument;
use App\Models\User;
use App\Policies\ActivityReportPolicy;
use App\Policies\AppraisalPolicy;
use Illuminate\Support\Str;

class RagService
{
    public function __construct(
        private readonly LlmClient $llmClient,
        private readonly ActivityReportPolicy $activityReportPolicy,
        private readonly AppraisalPolicy $appraisalPolicy,
    ) {}

    public function ingest(KnowledgeDocument $document): KnowledgeDocument
    {
        $document->update([
            'status' => KnowledgeDocument::STATUS_INDEXING,
        ]);

        $chunks = $this->chunkText($document->body);
        $document->chunks()->delete();

        $index = 0;
        foreach ($chunks as $chunkText) {
            $embedding = $this->llmClient->embed($chunkText);
            $document->chunks()->create([
                'chunk_index' => $index,
                'content' => $chunkText,
                'embedding' => $embedding,
                'token_estimate' => (int) ceil(strlen($chunkText) / 4),
            ]);
            $index++;
        }

        $document->update([
            'status' => KnowledgeDocument::STATUS_READY,
            'chunk_count' => $index,
            'indexed_at' => now(),
        ]);

        return $document->fresh('chunks') ?? $document;
    }

    /**
     * Knowledge-base only (admin search / tooling).
     *
     * @return list<array{document_id: int, title: string, content: string, score: float, source: string, individual?: bool}>
     */
    public function retrieve(string $query, int $topK = 5): array
    {
        return array_slice($this->scoreKnowledge($query), 0, max(1, $topK));
    }

    /**
     * Permission-aware retrieval across knowledge, activity reports, and appraisals.
     *
     * @return list<array{document_id: int, title: string, content: string, score: float, source: string, individual?: bool}>
     */
    public function retrieveForActor(User $actor, string $query, int $topK = 5): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        $scored = array_merge(
            $this->scoreKnowledge($query),
            $this->scoreActivityReports($actor, $query),
            $this->scoreAppraisals($actor, $query),
        );

        usort($scored, fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return array_slice($scored, 0, max(1, $topK));
    }

    /**
     * @param  list<array{document_id: int, title: string, content: string, score: float, source?: string, individual?: bool}>  $hits
     */
    public function formatContext(array $hits): string
    {
        if ($hits === []) {
            return '';
        }

        $parts = ['Relevant context excerpts (use only if they help; do not invent beyond them):'];
        foreach ($hits as $i => $hit) {
            $n = $i + 1;
            $source = $hit['source'] ?? 'knowledge';
            $parts[] = "[KB{$n}|{$source}] {$hit['title']}: ".Str::limit($hit['content'], 900);
        }

        return implode("\n\n", $parts);
    }

    /**
     * @return list<array{document_id: int, title: string, content: string, score: float, source: string}>
     */
    private function scoreKnowledge(string $query): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        $chunks = KnowledgeChunk::query()
            ->with('document:id,title,status')
            ->whereHas('document', fn ($q) => $q->where('status', KnowledgeDocument::STATUS_READY))
            ->limit(500)
            ->get();

        if ($chunks->isEmpty()) {
            return [];
        }

        $queryEmbedding = $this->llmClient->embed($query);
        $scored = [];

        foreach ($chunks as $chunk) {
            $score = 0.0;
            if ($queryEmbedding !== null && is_array($chunk->embedding) && $chunk->embedding !== []) {
                $score = $this->cosineSimilarity($queryEmbedding, $chunk->embedding);
            } else {
                $score = $this->keywordScore($query, $chunk->content);
            }

            if ($score <= 0) {
                continue;
            }

            $scored[] = [
                'document_id' => (int) $chunk->document_id,
                'title' => (string) ($chunk->document?->title ?? 'Knowledge'),
                'content' => $chunk->content,
                'score' => $score,
                'source' => 'knowledge',
            ];
        }

        return $scored;
    }

    /**
     * @return list<array{document_id: int, title: string, content: string, score: float, source: string, individual: bool}>
     */
    private function scoreActivityReports(User $actor, string $query): array
    {
        /** @var \Illuminate\Database\Eloquent\Collection<int, ActivityReport> $reports */
        $reports = ActivityReport::query()
            ->with('user:id,name,department_id')
            ->orderByDesc('generated_at')
            ->limit(100)
            ->get();

        $scored = [];
        foreach ($reports as $report) {
            if (! $report instanceof ActivityReport) {
                continue;
            }

            if (! $this->activityReportPolicy->view($actor, $report)) {
                continue;
            }

            $summary = is_array($report->summary) ? $report->summary : [];
            $narrative = (string) ($summary['narrative'] ?? '');
            $totals = $summary['totals'] ?? [];
            $userName = (string) ($report->user?->name ?? 'User #'.$report->user_id);

            $content = implode("\n", array_filter([
                "Activity report ({$report->range_type}) for {$userName}",
                "Period: {$report->period_start?->toDateString()} to {$report->period_end?->toDateString()}",
                $narrative !== '' ? "Narrative: {$narrative}" : null,
                'Totals: '.json_encode($totals),
            ]));

            $score = $this->keywordScore($query, $content.' report activity '.$userName);
            if ($score <= 0 && ! $this->queryLooksOperational($query)) {
                continue;
            }
            if ($score <= 0 && $this->queryLooksOperational($query)) {
                $score = 0.35;
            }

            $scored[] = [
                'document_id' => (int) $report->id,
                'title' => "Activity report · {$userName} · {$report->range_type}",
                'content' => $content,
                'score' => $score,
                'source' => 'report',
                'individual' => true,
            ];
        }

        return $scored;
    }

    /**
     * @return list<array{document_id: int, title: string, content: string, score: float, source: string, individual: bool}>
     */
    private function scoreAppraisals(User $actor, string $query): array
    {
        /** @var \Illuminate\Database\Eloquent\Collection<int, Appraisal> $appraisals */
        $appraisals = Appraisal::query()
            ->with(['user:id,name,department_id', 'cycle:id,name'])
            ->orderByDesc('updated_at')
            ->limit(100)
            ->get();

        $scored = [];
        foreach ($appraisals as $appraisal) {
            if (! $appraisal instanceof Appraisal) {
                continue;
            }

            if (! $this->appraisalPolicy->view($actor, $appraisal)) {
                continue;
            }

            $userName = (string) ($appraisal->user?->name ?? 'User #'.$appraisal->user_id);
            $cycleName = (string) ($appraisal->cycle?->name ?? 'Cycle #'.$appraisal->cycle_id);
            $summary = trim((string) ($appraisal->summary ?? ''));

            // Include structured appraisal fields + summary. Omit dispute_reason (sensitive free text).
            $content = implode("\n", array_filter([
                "Appraisal for {$userName} in {$cycleName}",
                "Status: {$appraisal->status}",
                $appraisal->total_score !== null ? "Total score: {$appraisal->total_score}" : null,
                $summary !== '' ? "Summary: {$summary}" : null,
            ]));

            $score = $this->keywordScore($query, $content.' appraisal review '.$userName);
            if ($score <= 0 && ! $this->queryLooksAppraisal($query)) {
                continue;
            }
            if ($score <= 0 && $this->queryLooksAppraisal($query)) {
                $score = 0.4;
            }

            $scored[] = [
                'document_id' => (int) $appraisal->id,
                'title' => "Appraisal · {$userName} · {$cycleName}",
                'content' => $content,
                'score' => $score,
                'source' => 'appraisal',
                'individual' => true,
            ];
        }

        return $scored;
    }

    private function queryLooksOperational(string $query): bool
    {
        $normalized = strtolower($query);

        return str_contains($normalized, 'report')
            || str_contains($normalized, 'activity')
            || str_contains($normalized, 'weekly')
            || str_contains($normalized, 'monthly')
            || str_contains($normalized, 'narrative');
    }

    private function queryLooksAppraisal(string $query): bool
    {
        $normalized = strtolower($query);

        return str_contains($normalized, 'appraisal')
            || str_contains($normalized, 'review score')
            || str_contains($normalized, 'performance review')
            || str_contains($normalized, 'finalized');
    }

    /**
     * @return list<string>
     */
    private function chunkText(string $body, int $size = 900, int $overlap = 120): array
    {
        $normalized = preg_replace("/\r\n|\r/", "\n", $body) ?? $body;
        $normalized = trim(preg_replace("/\n{3,}/", "\n\n", $normalized) ?? $normalized);
        if ($normalized === '') {
            return [];
        }

        if (strlen($normalized) <= $size) {
            return [$normalized];
        }

        $chunks = [];
        $offset = 0;
        $length = strlen($normalized);
        while ($offset < $length) {
            $slice = substr($normalized, $offset, $size);
            $chunks[] = trim($slice);
            $offset += max(1, $size - $overlap);
            if (count($chunks) >= 80) {
                break;
            }
        }

        return array_values(array_filter($chunks, fn (string $c): bool => $c !== ''));
    }

    /**
     * @param  list<float>  $a
     * @param  list<float>  $b
     */
    private function cosineSimilarity(array $a, array $b): float
    {
        $n = min(count($a), count($b));
        if ($n === 0) {
            return 0.0;
        }

        $dot = 0.0;
        $na = 0.0;
        $nb = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $dot += $a[$i] * $b[$i];
            $na += $a[$i] * $a[$i];
            $nb += $b[$i] * $b[$i];
        }

        if ($na <= 0.0 || $nb <= 0.0) {
            return 0.0;
        }

        return $dot / (sqrt($na) * sqrt($nb));
    }

    private function keywordScore(string $query, string $content): float
    {
        $tokens = preg_split('/[^a-z0-9]+/i', strtolower($query)) ?: [];
        $tokens = array_values(array_filter($tokens, fn (string $t): bool => strlen($t) > 2));
        if ($tokens === []) {
            return 0.0;
        }

        $hay = strtolower($content);
        $hits = 0;
        foreach ($tokens as $token) {
            if (str_contains($hay, $token)) {
                $hits++;
            }
        }

        return $hits / count($tokens);
    }
}
