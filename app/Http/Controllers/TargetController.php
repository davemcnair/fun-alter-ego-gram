<?php

namespace App\Http\Controllers;

use App\Dtos\TargetProgressQuery;
use App\Dtos\TargetShowDto;
use App\Enums\TargetPatternStatus;
use App\Models\Target;
use App\Models\TargetPattern;
use App\Services\TargetProgress;
use App\Services\TargetSearch;
use App\Services\WordCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class TargetController extends Controller
{
    public function addWord(Target $target, Request $request, WordCatalog $wordCatalog, TargetSearch $targetSearch)
    {
        // Perform explicit validation so we can return a consistent JSON error shape on failure
        $validator = Validator::make($request->all(), [
            'token_type' => ['required', 'string'],
            'word' => ['required', 'string', 'min:1'],
            'list_type' => ['nullable', 'string'],
        ]);
        if ($validator->fails()) {
            $errors = $validator->errors()->toArray();
            Log::warning('TargetController.addWord: validation failed', [
                'target_id' => $target->id,
                'errors' => $errors,
                'input' => $request->only(['token_type', 'word', 'list_type']),
            ]);

            return response()->json([
                'ok' => false,
                'error' => 'Validation failed.',
                'errors' => $errors,
            ], 422);
        }
        $data = $validator->validated();

        // Normalize and validate list type (default to ok)
        $listType = strtolower(trim((string) ($data['list_type'] ?? 'ok')));
        if (! in_array($listType, ['ok', 'fun'], true)) {
            return response()->json(['ok' => false, 'error' => 'Invalid list_type'], 422);
        }

        $wordCatalog->add($data['token_type'], $data['word'], $listType);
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

    public function store(Request $request, TargetSearch $targetSearch)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:100'],
            'allow_boring' => ['nullable', 'boolean'],
        ]);

        $target = $targetSearch->search($data['name']);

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
        try {
            \Log::info('ui.search.click', ['target_id' => $pattern->target_id, 'target_pattern_id' => $pattern->id, 'previous_status' => $prev]);
        } catch (Throwable $e) { /* ignore */
        }

        // If done or processing, return current stats
        if (in_array($pattern->status, [TargetPatternStatus::FILLED, TargetPatternStatus::PROCESSING], true)) {
            $payload = [
                'id' => $pattern->id,
                'status' => $pattern->status,
                'signaturedPatternsCount' => $pattern->signaturedPatterns()->count(),
                'alterEgosCount' => $pattern->alterEgos()->count(),
                'elapsed_ms' => $pattern->elapsed_ms,
                'started_at' => optional($pattern->started_at)?->toIso8601String(),
                'finished_at' => optional($pattern->finished_at)?->toIso8601String(),
            ];

            return response()->json(['ok' => true, 'pattern' => $payload]);
        }

        // Otherwise, kick off fill which will enqueue expand; mark started if not already
        if ($pattern->started_at === null) {
            $pattern->started_at = now();
            $pattern->save();
        }
        $targetSearch->fillPattern($pattern->id);

        $pattern->refresh();
        $payload = [
            'id' => $pattern->id,
            'status' => $pattern->status,
            'signaturedPatternsCount' => $pattern->signaturedPatterns()->count(),
            'alterEgosCount' => $pattern->alterEgos()->count(),
            'elapsed_ms' => $pattern->elapsed_ms,
            'started_at' => optional($pattern->started_at)?->toIso8601String(),
            'finished_at' => optional($pattern->finished_at)?->toIso8601String(),
        ];

        $elapsedMs = (int) round((microtime(true) - $start) * 1000);
        try {
            \Log::info('ui.search.complete', ['target_id' => $pattern->target_id, 'target_pattern_id' => $pattern->id, 'previous_status' => $prev, 'new_status' => $pattern->status, 'elapsed_ms' => $elapsedMs]);
        } catch (Throwable $e) { /* ignore */
        }

        return response()->json(['ok' => true, 'pattern' => $payload]);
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

    public function markMatchesSeen(Target $target)
    {
        try {
            $target->matches_seen_at = now();
            $target->save();
        } catch (Throwable $e) {
        }

        return response()->json(['ok' => true]);
    }

    public function star(Target $target, Request $request, TargetProgress $progress)
    {
        $data = $request->validate([
            'phrase' => ['required', 'string'],
        ]);
        $starred = $progress->setStarred($target, $data['phrase'], true);

        return response()->json(['ok' => true, 'starred' => $starred]);
    }

    public function unstar(Target $target, Request $request, TargetProgress $progress)
    {
        $data = $request->validate([
            'phrase' => ['required', 'string'],
        ]);
        $starred = $progress->setStarred($target, $data['phrase'], false);

        return response()->json(['ok' => true, 'starred' => $starred]);
    }

    public function apiDestroy(Target $target)
    {
        $id = $target->id;
        $target->delete();

        return response()->json(['ok' => true, 'id' => $id]);
    }

    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ]);
        $ids = array_values(array_unique(array_map('intval', $data['ids'])));
        if (empty($ids)) {
            return redirect()->route('targets.index')->with('status', 'No items selected.');
        }
        DB::transaction(function () use ($ids) {
            // Eagerly load to allow any model events if needed
            $toDelete = Target::whereIn('id', $ids)->get();
            foreach ($toDelete as $s) {
                $s->delete();
            }
        });

        return redirect()->route('targets.index')->with('status', 'Deleted '.count($ids).' target(s).');
    }

    public function apiBulkDestroy(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ]);
        $ids = array_values(array_unique(array_map('intval', $data['ids'])));
        $deleted = 0;
        DB::transaction(function () use ($ids, &$deleted) {
            $toDelete = Target::whereIn('id', $ids)->get();
            foreach ($toDelete as $s) {
                $s->delete();
                $deleted++;
            }
        });

        return response()->json(['ok' => true, 'deleted' => $deleted]);
    }
}
