<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsCategory;
use App\Models\NewsSubcategory;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class NewsSubcategoryController extends Controller
{
    /**
     * Display a listing of subcategories for a category.
     */
    public function index(NewsCategory $category)
    {
        $subcategories = $category->subcategories()
            ->withCount('news')
            ->orderBy('name')
            ->get();

        return Inertia::render('admin/news/subcategories/index', [
            'category' => $category,
            'subcategories' => $subcategories
        ]);
    }

    /**
     * Show the form for creating a new subcategory.
     */
    public function create(NewsCategory $category)
    {
        return Inertia::render('admin/news/subcategories/create', [
            'category' => $category
        ]);
    }

    /**
     * Store a newly created subcategory in storage.
     */
    public function store(Request $request, NewsCategory $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('news_subcategories', 'slug')->where('category_id', $category->id)
            ],
            'description' => 'nullable|string|max:1000',
        ], [
            'name.required' => 'Nama sub kategori wajib diisi.',
            'slug.required' => 'Slug wajib diisi.',
            'slug.unique' => 'Slug sudah digunakan dalam kategori ini.',
            'description.max' => 'Deskripsi maksimal 1000 karakter.',
        ]);

        // Ensure slug is properly formatted
        $validated['slug'] = Str::slug($validated['slug']);
        $validated['category_id'] = $category->id;

        NewsSubcategory::create($validated);

        return redirect()->route('admin.news.categories.subcategories.index', $category)
            ->with('success', 'Sub kategori berhasil dibuat.');
    }

    /**
     * Display the specified subcategory.
     */
    public function show(NewsCategory $category, NewsSubcategory $subcategory)
    {
        $subcategory->load(['category']);

        $news = $subcategory->news()
            ->with('author')
            ->latest()
            ->paginate(10);

        return Inertia::render('admin/news/subcategories/show', [
            'category' => $category,
            'subcategory' => $subcategory,
            'news' => $news
        ]);
    }

    /**
     * Show the form for editing the specified subcategory.
     */
    public function edit(NewsCategory $category, NewsSubcategory $subcategory)
    {
        return Inertia::render('admin/news/subcategories/edit', [
            'category' => $category,
            'subcategory' => $subcategory
        ]);
    }

    /**
     * Update the specified subcategory in storage.
     */
    public function update(Request $request, NewsCategory $category, NewsSubcategory $subcategory)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('news_subcategories', 'slug')
                    ->where('category_id', $category->id)
                    ->ignore($subcategory->id)
            ],
            'description' => 'nullable|string|max:1000',
        ], [
            'name.required' => 'Nama sub kategori wajib diisi.',
            'slug.required' => 'Slug wajib diisi.',
            'slug.unique' => 'Slug sudah digunakan dalam kategori ini.',
            'description.max' => 'Deskripsi maksimal 1000 karakter.',
        ]);

        // Ensure slug is properly formatted
        $validated['slug'] = Str::slug($validated['slug']);

        $subcategory->update($validated);

        return redirect()->route('admin.news.categories.subcategories.index', $category)
            ->with('success', 'Sub kategori berhasil diperbarui.');
    }

    /**
     * Remove the specified subcategory from storage.
     */
    public function destroy(NewsCategory $category, NewsSubcategory $subcategory)
    {
        // Check if subcategory has news
        if ($subcategory->news()->count() > 0) {
            return back()->with('error', 'Sub kategori tidak dapat dihapus karena masih memiliki berita.');
        }

        $subcategory->delete();

        return redirect()->route('admin.news.categories.subcategories.index', $category)
            ->with('success', 'Sub kategori berhasil dihapus.');
    }

    /**
     * Display subcategory page for public
     */
    public function publicShow(NewsCategory $category, NewsSubcategory $subcategory)
    {
        $news = $subcategory->news()
            ->with('author')
            ->where('status', 'published')
            ->latest('published_at')
            ->paginate(12);

        return Inertia::render('public/news/subcategory', [
            'category' => $category,
            'subcategory' => $subcategory,
            'news' => $news
        ]);
    }

    /**
     * API endpoint to get subcategories for a category
     */
    public function apiIndex(NewsCategory $category)
    {
        $subcategories = $category->subcategories()
            ->select('id', 'name', 'slug')
            ->orderBy('name')
            ->get();

        return response()->json($subcategories);
    }
}
