<?php

namespace App\Http\Controllers;

use App\Dtos\TargetProgressQuery;
use App\Dtos\TargetShowDto;
use App\Enums\TargetPatternStatus;
use App\Http\Requests\AddWordRequest;
use App\Http\Requests\BulkDestroyTargetsRequest;
use App\Http\Requests\StarPhraseRequest;
use App\Http\Requests\StoreTargetRequest;
use App\Models\Target;
use App\Models\TargetPattern;
use App\Services\TargetProgress;
use App\Services\TargetSearch;
use App\Services\WordCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TargetController extends Controller
{
    public function addWord(Target $target, AddWordRequest $request, WordCatalog $wordCatalog, TargetSearch $targetSearch): JsonResponse
    {
        $data = $request->validated();

        $wordCatalog->add($data['token_type'], $data['word'], $data['list_type']);
        $targetSearch->resume($target);

        return response()->json([
            'ok' => true,
            'progress' => TargetShowDto::fromTarget($target->fresh())->toArray(),
        ]);
    }

    public function index(Request $request, TargetProgress $progress)
    {
        $query = new TargetProgressQuery(
            perPage: (int) $request->get('per_page', 25),
            page: (int) $request->get('page', 1),
        );
        $snapshot = $progress->list($query);
        $snapshot->items->appends([
            'per_page' => $snapshot->items->perPage(),
        ]);

        return view('targets.index', [
            'snapshot' => $snapshot,
        ]);
    }

    public function store(StoreTargetRequest $request, TargetSearch $targetSearch)
    {
        $target = $targetSearch->search($request->validated('name'));

        return redirect()->route('targets.show', $target);
    }

    // JSON-only Target detail for API v1
    public function apiShow(Target $target)
    {
        $progress = TargetShowDto::fromTarget($target);

        return response()->json([
            'ok' => true,
            'data' => [
                'id' => $progress->targetId,
                'name' => $progress->name,
                'status' => $progress->status,
                'completed' => $progress->completed,
                'metrics' => [
                    'patterns_processed' => $progress->patternsFilledCount,
                    'patterns_total' => $progress->patternsCount,
                    'alter_egos' => $progress->alterEgosCount,
                ],
                'starred' => $progress->starred,
            ],
        ]);
    }

    public function show(Target $target)
    {
        $start = microtime(true);
        $dto = TargetShowDto::fromTarget($target);
        $dtoMs = round((microtime(true) - $start) * 1000, 1);

        Log::info('Target.show timing', [
            'target_id' => $target->id,
            'name' => $target->name,
            'dto_build_ms' => $dtoMs,
        ]);

        return view('targets.show', [
            'dto' => $dto,
        ]);
    }

    /**
     * Run fill/expand for a single TargetPattern.
     * Idempotent: if already processing/done, returns current stats.
     */
    public function searchTargetPattern(
        TargetPattern $pattern,
        TargetSearch $targetSearch
    ): JsonResponse {
        $start = microtime(true);
        $prev = $pattern->status;
        Log::info('ui.search.click', ['target_id' => $pattern->target_id, 'target_pattern_id' => $pattern->id, 'previous_status' => $prev]);

        // Already filled or in progress: just report current stats.
        if (in_array($pattern->status, [TargetPatternStatus::FILLED, TargetPatternStatus::PROCESSING], true)) {
            return response()->json(['ok' => true, 'pattern' => $this->targetPatternPayload($pattern)]);
        }

        // Otherwise fill it (which enqueues expansion), marking it started if not already.
        if ($pattern->started_at === null) {
            $pattern->started_at = now();
            $pattern->save();
        }
        $targetSearch->fillPattern($pattern->id);
        $pattern->refresh();

        Log::info('ui.search.complete', [
            'target_id' => $pattern->target_id,
            'target_pattern_id' => $pattern->id,
            'previous_status' => $prev,
            'new_status' => $pattern->status,
            'elapsed_ms' => (int) round((microtime(true) - $start) * 1000),
        ]);

        return response()->json(['ok' => true, 'pattern' => $this->targetPatternPayload($pattern)]);
    }

    /**
     * @return array<string, mixed>
     */
    private function targetPatternPayload(TargetPattern $pattern): array
    {
        return [
            'id' => $pattern->id,
            'status' => $pattern->status,
            'signaturedPatternsCount' => $pattern->signaturedPatterns()->count(),
            'alterEgosCount' => $pattern->alterEgos()->count(),
            'elapsed_ms' => $pattern->elapsed_ms,
            'started_at' => $pattern->started_at?->toIso8601String(),
            'finished_at' => $pattern->finished_at?->toIso8601String(),
        ];
    }

    /**
     * "Fill with new words" on the Targets list: resume Target search so Token
     * words matched since the last run get filled, then mark those matches seen.
     */
    public function fillNewMatches(Target $target, TargetSearch $targetSearch): JsonResponse
    {
        $target = $targetSearch->resume($target);
        $target->matches_seen_at = now();
        $target->save();

        return response()->json([
            'ok' => true,
            'status' => $target->status->name,
        ]);
    }

    public function markMatchesSeen(Target $target): JsonResponse
    {
        $target->matches_seen_at = now();
        $target->save();

        return response()->json(['ok' => true]);
    }

    public function star(Target $target, StarPhraseRequest $request, TargetProgress $progress): JsonResponse
    {
        $starred = $progress->setStarred($target, $request->validated('phrase'), true);

        return response()->json(['ok' => true, 'starred' => $starred]);
    }

    public function unstar(Target $target, StarPhraseRequest $request, TargetProgress $progress): JsonResponse
    {
        $starred = $progress->setStarred($target, $request->validated('phrase'), false);

        return response()->json(['ok' => true, 'starred' => $starred]);
    }

    public function apiDestroy(Target $target): JsonResponse
    {
        $id = $target->id;
        $target->delete();

        return response()->json(['ok' => true, 'id' => $id]);
    }

    public function bulkDestroy(BulkDestroyTargetsRequest $request)
    {
        $deleted = $this->deleteTargets($request->targetIds());

        return redirect()->route('targets.index')->with('status', "Deleted {$deleted} target(s).");
    }

    public function apiBulkDestroy(BulkDestroyTargetsRequest $request): JsonResponse
    {
        return response()->json(['ok' => true, 'deleted' => $this->deleteTargets($request->targetIds())]);
    }

    /**
     * Delete Targets one by one (so model events fire); related rows cascade via FKs.
     *
     * @param  list<int>  $ids
     */
    private function deleteTargets(array $ids): int
    {
        return DB::transaction(function () use ($ids) {
            $targets = Target::whereIn('id', $ids)->get();
            $targets->each->delete();

            return $targets->count();
        });
    }
}
