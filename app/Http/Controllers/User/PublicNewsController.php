<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\News;
use App\Models\NewsCategory;
use App\Models\NewsSubcategory;
use App\Models\SavedNews;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PublicNewsController extends Controller
{
    public function index()
    {
        $mainNews = News::with(['subcategory.category'])
            ->latest()
            ->first();

        $sideNews = News::with(['subcategory.category'])
            ->latest()
            ->when($mainNews, function ($query) use ($mainNews) {
                return $query->where('id', '!=', $mainNews->id);
            })
            ->take(4)
            ->get();

        $weeklyTopNews = News::with(['subcategory.category'])
            ->latest()
            ->when($mainNews, function ($query) use ($mainNews) {
                return $query->where('id', '!=', $mainNews->id);
            })
            ->when($sideNews->isNotEmpty(), function ($query) use ($sideNews) {
                return $query->whereNotIn('id', $sideNews->pluck('id'));
            })
            ->take(6)
            ->get();

        $categories = NewsCategory::with('subcategories')->get();

        return Inertia::render('welcome', [
            'mainNews' => $mainNews,
            'sideNews' => $sideNews,
            'weeklyTopNews' => $weeklyTopNews,
            'categories' => $categories,
        ]);
    }

    public function category(NewsCategory $category, Request $request)
    {
        $subcategoryId = $request->get('subcategory');

        $newsQuery = News::with(['subcategory.category'])
            ->whereHas('subcategory', function ($query) use ($category) {
                $query->where('category_id', $category->id);
            });

        if ($subcategoryId && $subcategoryId !== 'all') {
            $newsQuery->where('subcategory_id', $subcategoryId);
        }

        $news = $newsQuery->latest()->paginate(12);

        $subcategories = $category->subcategories;

        $categories = NewsCategory::with('subcategories')->get();

        $featuredNews = News::with(['subcategory.category'])
            ->whereHas('subcategory', function ($query) use ($category) {
                $query->where('category_id', $category->id);
            })
            ->latest()
            ->take(3)
            ->get();

        return Inertia::render('news/category', [
            'category' => $category,
            'subcategories' => $subcategories,
            'news' => $news,
            'featuredNews' => $featuredNews,
            'categories' => $categories,
            'selectedSubcategory' => $subcategoryId,
        ]);
    }

    public function show(NewsCategory $category, NewsSubcategory $subcategory, News $news)
    {
        $news->load(['subcategory.category']);

        $relatedNews = News::with(['subcategory.category'])
            ->where('subcategory_id', $subcategory->id)
            ->where('id', '!=', $news->id)
            ->latest()
            ->take(4)
            ->get();

        $categories = NewsCategory::with('subcategories')->get();

        return Inertia::render('news/show', [
            'news' => $news,
            'relatedNews' => $relatedNews,
            'categories' => $categories,
        ]);
    }

    public function search(Request $request)
    {
        $query = $request->get('q');

        if (!$query) {
            return redirect()->route('home');
        }

        $news = News::with(['subcategory.category'])
            ->where(function ($q) use ($query) {
                $q->where('title', 'like', "%{$query}%")
                  ->orWhere('description', 'like', "%{$query}%")
                  ->orWhere('content', 'like', "%{$query}%");
            })
            ->latest()
            ->paginate(12);

        $categories = NewsCategory::with('subcategories')->get();

        return Inertia::render('news/search', [
            'news' => $news,
            'query' => $query,
            'categories' => $categories,
        ]);
    }

    public function saved()
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        // Option 1: Order by when news was saved (recommended)
        $savedNews = News::whereHas('savedByUsers', function($query) {
                $query->where('user_id', auth()->id());
            })
            ->with(['subcategory.category'])
            ->join('user_saved_news', 'news.id', '=', 'user_saved_news.news_id')
            ->where('user_saved_news.user_id', auth()->id())
            ->orderBy('user_saved_news.created_at', 'desc')
            ->select('news.*')
            ->paginate(12);

        $categories = NewsCategory::with('subcategories')->get();

        return Inertia::render('news/saved', [
            'savedNews' => $savedNews,
            'categories' => $categories,
        ]);
    }

    public function toggleSave(News $news)
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();

        $saved = SavedNews::toggle($user->id, $news->id);

        $message = $saved
            ? 'News saved successfully'
            : 'News removed from saved list';

        return back()->with([
            'saved' => $saved,
            'message' => $message
        ]);
    }
}
