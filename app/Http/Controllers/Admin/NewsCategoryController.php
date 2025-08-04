<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsCategory;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class NewsCategoryController extends Controller
{
    /**
     * Display a listing of the categories.
     */
    public function index(Request $request)
    {
        $search = $request->get('search');

        $query = NewsCategory::withCount(['subcategories', 'news']);

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $categories = $query->orderBy('name')->get();

        // Calculate stats
        $stats = [
            'total_categories' => NewsCategory::count(),
            'total_subcategories' => \App\Models\NewsSubcategory::count(),
            'total_news' => \App\Models\News::count(),
            'recent_news' => \App\Models\News::where('created_at', '>=', now()->subDays(30))->count(),
        ];

        return Inertia::render('admin/news/categories/index', [
            'categories' => $categories,
            'stats' => $stats,
            'search' => $search
        ]);
    }

    /**
     * Show the form for creating a new category.
     */
    public function create()
    {
        return Inertia::render('admin/news/categories/create');
    }

    /**
     * Store a newly created category in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:news_categories,name',
            'slug' => 'required|string|max:255|unique:news_categories,slug',
            'description' => 'nullable|string|max:1000',
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Nama kategori sudah digunakan.',
            'slug.required' => 'Slug wajib diisi.',
            'slug.unique' => 'Slug sudah digunakan.',
            'description.max' => 'Deskripsi maksimal 1000 karakter.',
        ]);

        // Ensure slug is properly formatted
        $validated['slug'] = Str::slug($validated['slug']);

        NewsCategory::create($validated);

        return redirect()->route('admin.news.categories.index')
            ->with('success', 'Kategori berhasil dibuat.');
    }

    /**
     * Display the specified category.
     */
    public function show(NewsCategory $category)
    {
        $category->load(['subcategories' => function($query) {
            $query->withCount('news')->orderBy('name');
        }]);

        return Inertia::render('admin/news/categories/show', [
            'category' => $category
        ]);
    }

    /**
     * Show the form for editing the specified category.
     */
    public function edit(NewsCategory $category)
    {
        return Inertia::render('admin/news/categories/edit', [
            'category' => $category
        ]);
    }

    /**
     * Update the specified category in storage.
     */
    public function update(Request $request, NewsCategory $category)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('news_categories', 'name')->ignore($category->id)
            ],
            'slug' => [
                'string',
                'max:255',
                Rule::unique('news_categories', 'slug')->ignore($category->id)
            ],
            'description' => 'nullable|string|max:1000',
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Nama kategori sudah digunakan.',
            'slug.required' => 'Slug wajib diisi.',
            'slug.unique' => 'Slug sudah digunakan.',
            'description.max' => 'Deskripsi maksimal 1000 karakter.',
        ]);

        // Ensure slug is properly formatted
        $validated['slug'] = Str::slug($validated['slug']);

        $category->update($validated);

        return redirect()->route('admin.news.categories.index')
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    /**
     * Remove the specified category from storage.
     */
    public function destroy(NewsCategory $category)
    {
        // Check if category has subcategories or news
        if ($category->subcategories()->count() > 0) {
            return back()->with('error', 'Kategori tidak dapat dihapus karena masih memiliki sub kategori.');
        }

        if ($category->news()->count() > 0) {
            return back()->with('error', 'Kategori tidak dapat dihapus karena masih memiliki berita.');
        }

        $category->delete();

        return redirect()->route('admin.news.categories.index')
            ->with('success', 'Kategori berhasil dihapus.');
    }

    /**
     * Display category page for public
     */
    public function publicShow(NewsCategory $category)
    {
        $news = $category->news()
            ->with(['subcategory', 'author'])
            ->where('status', 'published')
            ->latest('published_at')
            ->paginate(12);

        $subcategories = $category->subcategories()
            ->withCount(['news' => function($query) {
                $query->where('status', 'published');
            }])
            ->orderBy('name')
            ->get();

        return Inertia::render('public/news/category', [
            'category' => $category,
            'news' => $news,
            'subcategories' => $subcategories
        ]);
    }
}
