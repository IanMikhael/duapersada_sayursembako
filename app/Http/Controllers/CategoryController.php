<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function store(Request $request)
    {
        $request->merge(['name' => trim((string) $request->name)]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Kategori tersebut sudah ada.',
            'name.max' => 'Nama kategori maksimal 100 karakter.',
        ]);

        $category = Category::create($validated);

        activity('Kategori')
            ->causedBy($request->user())
            ->performedOn($category)
            ->withProperties(['attributes' => ['name' => $category->name]])
            ->log('created');

        return back()->with('success', 'Kategori "' . $category->name . '" berhasil ditambahkan.');
    }

    public function update(Request $request, Category $category)
    {
        $request->merge(['name' => trim((string) $request->name)]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($category->id)],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Kategori tersebut sudah ada.',
            'name.max' => 'Nama kategori maksimal 100 karakter.',
        ]);

        $oldName = $category->name;
        $newName = $validated['name'];

        if ($oldName !== $newName) {
            $category->update(['name' => $newName]);

            activity('Kategori')
                ->causedBy($request->user())
                ->performedOn($category)
                ->withProperties([
                    'old' => ['name' => $oldName],
                    'attributes' => ['name' => $newName],
                ])
                ->log('updated');
        }

        return back()->with('success', 'Kategori berhasil diperbarui menjadi "' . $newName . '".');
    }

    public function destroy(Request $request, Category $category)
    {
        $usedCount = $category->products()->count();
        if ($usedCount > 0) {
            return back()->with('error', 'Kategori "' . $category->name . '" masih dipakai oleh ' . $usedCount . ' barang. Ubah kategori barang tersebut terlebih dahulu.');
        }

        $categoryName = $category->name;

        activity('Kategori')
            ->causedBy($request->user())
            ->performedOn($category)
            ->withProperties(['old' => ['name' => $categoryName]])
            ->log('deleted');

        $category->delete();

        return back()->with('success', 'Kategori "' . $categoryName . '" berhasil dihapus.');
    }
}
