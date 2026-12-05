<?php

namespace App\Http\Controllers;

use App\Dtos\PatternCatalogQuery;
use App\Http\Requests\ReorderPatternsRequest;
use App\Http\Requests\UpdatePatternRequest;
use App\Http\Requests\UpdatePatternTypeRequest;
use App\Models\Pattern;
use App\Services\PatternCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatternController extends Controller
{
    public function index(Request $request, PatternCatalog $catalog)
    {
        $query = new PatternCatalogQuery(
            token: (string) $request->get('token', ''),
        );
        $snapshot = $catalog->list($query);

        return view('patterns.index', [
            'snapshot' => $snapshot,
            'token' => $query->token,
        ]);
    }

    public function edit(Pattern $pattern)
    {
        return view('patterns.edit', compact('pattern'));
    }

    public function update(UpdatePatternRequest $request, Pattern $pattern, PatternCatalog $catalog)
    {
        $catalog->update($pattern, $request->validated());

        return redirect()->route('patterns.index')->with('status', 'Pattern updated.');
    }

    public function updateType(UpdatePatternTypeRequest $request, Pattern $pattern, PatternCatalog $catalog): JsonResponse
    {
        $updated = $catalog->setType($pattern, $request->validated('pattern_type'));

        return response()->json([
            'ok' => true,
            'id' => $updated->id,
            'pattern_type' => $updated->pattern_type,
        ]);
    }

    public function reorder(ReorderPatternsRequest $request, PatternCatalog $catalog): JsonResponse
    {
        $count = $catalog->reorder($request->validated('ids'));

        return response()->json(['ok' => true, 'count' => $count]);
    }

    public function export(PatternCatalog $catalog): JsonResponse
    {
        $result = $catalog->export();

        return response()->json($result, ($result['ok'] ?? false) ? 200 : 500);
    }
}
