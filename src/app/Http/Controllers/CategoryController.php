<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /** Daftar kategori (income + expense). */
    public function index(Request $request): View
    {
        $categories = $request->user()->categories()
            ->orderBy('type')
            ->orderBy('is_system', 'desc')
            ->orderBy('name')
            ->get();

        return view('categories.index', [
            'categories' => $categories,
        ]);
    }

    /** Tambah kategori kustom. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:income,expense'],
            'color' => ['nullable', 'string', 'max:10'],
        ]);

        $request->user()->categories()->create([
            'name' => $data['name'],
            'type' => $data['type'],
            'color' => $data['color'] ?? null,
            'is_system' => false,
        ]);

        return back()->with('status', 'Kategori berhasil ditambahkan.');
    }

    /** Update kategori kustom. */
    public function update(Request $request, Category $category): RedirectResponse
    {
        $this->authorizeCategory($request, $category);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:10'],
            'type' => ['required', 'in:income,expense'],
        ]);

        $category->update([
            'name' => $data['name'],
            'color' => $data['color'] ?? null,
            'type' => $data['type'],
        ]);

        return back()->with('status', 'Kategori berhasil diperbarui.');
    }

    /** Hapus kategori (soft delete). "Biaya Admin" dilindungi. */
    public function destroy(Request $request, Category $category): RedirectResponse
    {
        $this->authorizeCategory($request, $category);

        if ($category->isProtected()) {
            return back()->withErrors([
                'category' => 'Kategori "Biaya Admin" tidak dapat dihapus karena dipakai sistem.',
            ]);
        }

        $category->delete();

        return back()->with('status', 'Kategori berhasil dihapus.');
    }

    private function authorizeCategory(Request $request, Category $category): void
    {
        abort_unless($category->user_id === $request->user()->id, 403);
    }
}