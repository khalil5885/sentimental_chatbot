<?php

namespace App\Http\Controllers;

use App\Models\KnowledgeBase;
use Illuminate\Http\Request;

class KnowledgeBaseController extends Controller
{
    public function index()
    {
        return response()->json(
            KnowledgeBase::all()
        );
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string',
            'content' => 'required|string',
            'category' => 'nullable|string',
        ]);

        $kb = KnowledgeBase::create($request->all());

        return response()->json($kb, 201);
    }

    public function search(Request $request)
    {
        $query = $request->validate(['q' => 'required|string'])['q'];

        $results = KnowledgeBase::where('title', 'like', "%{$query}%")
            ->orWhere('content', 'like', "%{$query}%")
            ->get();

        return response()->json($results);
    }

    public function update(Request $request, KnowledgeBase $knowledgeBase)
    {
        $request->validate([
            'title' => 'required|string',
            'content' => 'required|string',
            'category' => 'nullable|string',
        ]);

        $knowledgeBase->update($request->only(['title', 'content', 'category']));

        return response()->json($knowledgeBase);
    }

    public function destroy(KnowledgeBase $knowledgeBase)
    {
        $knowledgeBase->delete();

        return response()->noContent();
    }
}