<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;

class CategoryController extends Controller
{
    /**
     * عرض قائمة التصنيفات
     */
    public function index(Request $request): Response
    {
        $categories = Category::query()
            ->with([
                'parent:id,name',
                'children:id,parent_id,name',
            ])
            ->withCount(['products', 'children'])
            ->when($request->search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%");
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('categories/index', [
            'categories' => $categories,
            'filters' => [
                'search' => $request->search,
            ],
        ]);
    }

    /**
     * صفحة إنشاء تصنيف
     */
    public function create(): Response
    {
        $parents = Category::query()
            ->whereNull('parent_id')
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('categories/create', [
            'parents' => $parents,
        ]);
    }

    /**
     * حفظ تصنيف جديد
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ]);

        // منع اختيار تصنيف فرعي كأب
        if (!empty($validated['parent_id'])) {
            $parent = Category::findOrFail($validated['parent_id']);

            if ($parent->parent_id !== null) {
                return back()->withErrors([
                    'parent_id' => 'لا يمكن اختيار تصنيف فرعي كتصنيف رئيسي.',
                ])->withInput();
            }
        }

        Category::create($validated);

        return redirect()
            ->route('categories.index')
            ->with('success', 'تم إنشاء التصنيف بنجاح.');
    }

    /**
     * صفحة تعديل تصنيف
     */
    public function edit(Category $category): Response
    {
        $parents = Category::query()
            ->whereNull('parent_id')
            ->where('id', '!=', $category->id)
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('categories/edit', [
            'category' => $category,
            'parents' => $parents,
        ]);
    }

    /**
     * تحديث تصنيف
     */
    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ]);

        if (!empty($validated['parent_id'])) {
            $parent = Category::findOrFail($validated['parent_id']);

            // منع التصنيف من أن يكون أباً لنفسه
            if ($parent->id === $category->id) {
                return back()->withErrors([
                    'parent_id' => 'لا يمكن اختيار التصنيف نفسه كتصنيف رئيسي.',
                ])->withInput();
            }

            // منع اختيار تصنيف فرعي كأب
            if ($parent->parent_id !== null) {
                return back()->withErrors([
                    'parent_id' => 'لا يمكن اختيار تصنيف فرعي كتصنيف رئيسي.',
                ])->withInput();
            }

            // منع تحويل تصنيف لديه أبناء إلى تصنيف فرعي
            if ($category->children()->exists()) {
                return back()->withErrors([
                    'parent_id' => 'لا يمكن تحويل تصنيف يحتوي على تصنيفات فرعية إلى تصنيف فرعي.',
                ])->withInput();
            }
        }

        $category->update($validated);

        return redirect()
            ->route('categories.index')
            ->with('success', 'تم تحديث التصنيف بنجاح.');
    }

    /**
     * حذف تصنيف
     */
    public function destroy(Category $category): RedirectResponse
    {
        // منع حذف تصنيف لديه تصنيفات فرعية
        if ($category->children()->exists()) {
            return back()->withErrors([
                'category' => 'لا يمكن حذف تصنيف يحتوي على تصنيفات فرعية.',
            ]);
        }

        $category->delete();

        return redirect()
            ->route('categories.index')
            ->with('success', 'تم حذف التصنيف بنجاح.');
    }
}