<?php

namespace App\Http\Controllers;

use App\Models\KnowledgeArticle;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function index(): View
    {
        $articles = KnowledgeArticle::active()->orderBy('sort_order')->get();

        return view('pages.support.index', compact('articles'));
    }

    public function show(KnowledgeArticle $article): View
    {
        abort_unless($article->is_active, 404);

        $others = KnowledgeArticle::active()->whereKeyNot($article->id)->orderBy('sort_order')->get();

        return view('pages.support.show', compact('article', 'others'));
    }
}
