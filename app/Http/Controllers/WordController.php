<?php

namespace App\Http\Controllers;

use App\Dtos\WordCatalogQuery;
use App\Http\Requests\SaveWordRequest;
use App\Models\TokenSignatureWord;
use App\Services\WordCatalog;
use App\Support\NameNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class WordController extends Controller
{
    public function index(Request $request, WordCatalog $catalog)
    {
        $query = new WordCatalogQuery(
            q: (string) $request->get('q', ''),
            exact: $request->boolean('exact', false),
            token: (string) $request->get('token', ''),
            list: (string) $request->get('list', ''),
            hasAnagrams: $request->boolean('has_anags', false),
            perPage: (int) $request->get('per_page', 25),
            page: (int) $request->get('page', 1),
        );
        $snapshot = $catalog->list($query);
        $snapshot->items->appends([
            'q' => $query->q,
            'exact' => $query->exact ? 1 : 0,
            'token' => $query->token,
            'list' => $query->list,
            'per_page' => $snapshot->items->perPage(),
            'has_anags' => $query->hasAnagrams ? 1 : 0,
        ]);

        return view('words.index', [
            'snapshot' => $snapshot,
            'q' => $query->q,
            'exact' => $query->exact,
            'token' => $query->token,
            'list' => $query->list,
            'perPage' => $snapshot->items->perPage(),
            'hasAnags' => $query->hasAnagrams,
        ]);
    }

    public function create()
    {
        // minimal placeholder for form binding
        $word = (object) ['word' => '', 'token_type' => '', 'list_type' => ''];

        return view('words.create', compact('word'));
    }

    public function store(SaveWordRequest $request, WordCatalog $catalog)
    {
        $data = $request->validated();
        $signature = NameNormalizer::anagramSignature($data['word'] ?? '')->signature;
        if ($signature === '') {
            return back()->withErrors(['word' => 'Please include at least one letter.'])->withInput();
        }
        $token = strtolower((string) $data['token_type']);
        $list = (string) $data['list_type'];

        if (! $request->boolean('confirm', false)) {
            [$existing, $selectedId] = $catalog->existingAnagrams($token, $signature);
            if ($existing->isNotEmpty()) {
                return view('words.confirm_anagrams', [
                    'token_type' => $token,
                    'signature' => $signature,
                    'candidate' => ['word' => $data['word'], 'list_type' => $list],
                    'existing' => $existing,
                    'selected_id' => $selectedId,
                ]);
            }
            $catalog->add($token, $data['word'], $list);

            return redirect()->route('words.index')->with('status', 'Word created.');
        }

        $choice = (string) $request->get('search_choice', 'new');
        $selectedExistingId = null;
        if (str_starts_with($choice, 'existing:')) {
            $selectedExistingId = (int) substr($choice, strlen('existing:'));
        }

        $created = null;
        if ($selectedExistingId === null && $choice === 'new') {
            $created = $catalog->add($token, $data['word'], $list);
        }

        $catalog->chooseRepresentative($token, $signature, $selectedExistingId, $created);

        return redirect()->route('words.index')->with('status', 'Word saved.');
    }

    public function edit(TokenSignatureWord $word)
    {
        // attach token_type for the form
        $ts = $word->tokenSignature()->with('token')->first();
        $word->token_type = $ts?->token?->name ?? '';

        return view('words.edit', compact('word'));
    }

    public function update(SaveWordRequest $request, TokenSignatureWord $word, WordCatalog $catalog)
    {
        $data = $request->validated();

        $catalog->replace($word, strtolower($data['token_type']), $data['word'], $data['list_type']);

        return redirect()->route('words.index')->with('status', 'Word updated.');
    }

    public function destroy(TokenSignatureWord $word, WordCatalog $catalog)
    {
        $catalog->delete($word);

        return redirect()->route('words.index')->with('status', 'Word deleted.');
    }

    /**
     * Promote a Token word to the fun list.
     */
    public function promote(TokenSignatureWord $word, WordCatalog $catalog): JsonResponse
    {
        return $this->catalogResult($catalog->promote($word));
    }

    /**
     * Demote a Token word to the boring list.
     */
    public function demote(TokenSignatureWord $word, WordCatalog $catalog): JsonResponse
    {
        return $this->catalogResult($catalog->demote($word));
    }

    /**
     * Write uncommitted catalog words back to resources/token_words (one commit at a time).
     */
    public function commitResources(WordCatalog $catalog): JsonResponse
    {
        $lock = Cache::lock('words:commit-resources', 600);
        if (! $lock->get()) {
            return response()->json(['ok' => false, 'error' => 'Commit already in progress'], 409);
        }

        try {
            $result = $catalog->commit();

            return response()->json([
                'ok' => true,
                'committed_count' => (int) ($result['committed_count'] ?? 0),
                'backup' => $result['backup'] ?? null,
                'sample_changes' => array_slice($result['changes'] ?? [], 0, 5),
            ]);
        } finally {
            $lock->release();
        }
    }

    /**
     * @param  array{ok?: bool, error?: string}  $result  A Word catalog result ({ok, error} on failure)
     */
    private function catalogResult(array $result): JsonResponse
    {
        return response()->json($result, ($result['ok'] ?? false) ? 200 : 422);
    }
}
