<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\News;
use App\Models\NewsCategory;
use App\Models\NewsSubcategory;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Str;

class NewsController extends Controller
{
    public function index(NewsCategory $category, NewsSubcategory $subcategory)
    {
        $subcategory->load('category');
        $articles = $subcategory->news()->latest()->paginate(10);

        return Inertia::render('admin/news/articles/index', [
            'category' => $category,
            'subcategory' => $subcategory,
            'articles' => $articles,
        ]);

    }

    public function create(NewsCategory $category, NewsSubcategory $subcategory)
    {
        $subcategory->load('category');

        return Inertia::render('admin/news/articles/create', [
            'subcategory' => $subcategory,
        ]);
    }

    public function store(Request $request, NewsCategory $category, NewsSubcategory $subcategory)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'content' => 'required|string',
            'featured_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $validated['slug'] = $this->generateUniqueSlug($validated['title'], $subcategory);
        $validated['subcategory_id'] = $subcategory->id;

        if ($request->hasFile('featured_image')) {
            $validated['featured_image'] = $request->file('featured_image')->store('news/featured-images', 'public');
        }

        News::create($validated);

        return redirect()->route('admin.news.categories.subcategories.articles.index', [$category, $subcategory])
            ->with('success', 'Berita berhasil disimpan.');
    }

    public function edit(NewsCategory $category, NewsSubcategory $subcategory, News $news)
    {
        $news->load(['subcategory.category']);
        return Inertia::render('admin/news/articles/edit', [
            'subcategory' => $subcategory,
            'news' => $news,
        ]);
    }

    public function update(Request $request, NewsCategory $category, NewsSubcategory $subcategory, News $news)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'content' => 'required|string',
            'featured_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validated['title'] !== $news->title) {
            $validated['slug'] = $this->generateUniqueSlug($validated['title'], $subcategory, $news->id);
        }

        if ($request->hasFile('featured_image')) {
            if ($news->featured_image) {
                \Storage::disk('public')->delete($news->featured_image);
            }

            $validated['featured_image'] = $request->file('featured_image')->store('news/featured-images', 'public');
        }

        $news->update($validated);

        return redirect()->route('admin.news.categories.subcategories.articles.index', [$category, $subcategory])
            ->with('success', 'Berita berhasil diperbarui.');
    }

    public function destroy(NewsCategory $category, NewsSubcategory $subcategory, News $news)
    {
        if ($news->featured_image) {
            \Storage::disk('public')->delete($news->featured_image);
        }

        $news->delete();

        return redirect()->route('admin.news.categories.subcategories.articles.index', [$category, $subcategory])
            ->with('success', 'Berita berhasil dihapus.');
    }

    private function generateUniqueSlug($title, $subcategory, $excludeId = null)
    {
        $slug = Str::slug($title);
        $original = $slug;
        $count = 1;

        while (
            $subcategory->news()
                ->where('slug', $slug)
                ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
                ->exists()
        ) {
            $slug = $original . '-' . $count++;
        }

        return $slug;
    }

    public function show(NewsCategory $category, NewsSubcategory $subcategory, News $news)
    {
        $news->load(['subcategory.category']);
        return Inertia::render('admin/news/articles/show', [
            'news' => $news
        ]);
    }
}
