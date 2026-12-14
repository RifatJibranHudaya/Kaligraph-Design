<?php

namespace App\Http\Controllers;

use App\Models\HomeContent;
use App\Services\ActivityLogService;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class HomeManagerController extends Controller
{
    public function index(Request $request)
    {
        $activeTab = in_array($request->query('tab'), ['about', 'article', 'hero', 'location'], true)
            ? $request->query('tab')
            : 'about';

        $aboutItems = HomeContent::section('about')->ordered()->get();
        $articleItems = HomeContent::section('article')
            ->orderByDesc('published_at')
            ->orderBy('order_index')
            ->orderByDesc('id')
            ->get();
        $heroItems = HomeContent::section('hero')->ordered()->get();
        $locationItems = HomeContent::section('location')->ordered()->get();

        return view('home_manager.index', compact(
            'activeTab',
            'aboutItems',
            'articleItems',
            'heroItems',
            'locationItems'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'section'        => 'required|in:about,article,hero,location',
            'category_label' => 'nullable|string|max:100',
            'title'          => 'required|string|max:255',
            'slug'           => 'nullable|string|max:255',
            'subtitle'       => 'nullable|string|max:500',
            'content'        => 'nullable|string',
            'icon'           => 'nullable|string|max:100',
            'image'          => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'order_index'    => 'nullable|integer|min:1',
            'published_at'   => 'nullable|date',
        ]);

        $section = $validated['section'];

        if ($section === 'article') {
            $validated['slug'] = HomeContent::generateUniqueSlug(($validated['slug'] ?? null) ?: $validated['title']);
            $validated['published_at'] = ($validated['published_at'] ?? null) ?: now();
        } elseif (!empty($validated['slug'])) {
            $validated['slug'] = HomeContent::generateUniqueSlug($validated['slug']);
        }

        if ($request->hasFile('image')) {
            $filename = 'cms_' . Str::uuid() . '.webp';
            ImageUploadService::compressAndStore($request->file('image'), 'cms/' . $filename);
            $validated['image'] = $filename;
        }

        $validated['order_index'] = $validated['order_index']
            ?? ((int) HomeContent::where('section', $section)->max('order_index') + 1);
        $validated['is_active'] = $request->boolean('is_active');
        $validated['created_by'] = Auth::id();

        $content = HomeContent::create($validated);

        ActivityLogService::log(
            'create_home_content',
            'home_manager',
            "Konten CMS '{$content->section}' ({$content->title}) ditambahkan",
            $content->id
        );

        return redirect()
            ->route('home_manager.index', ['tab' => $section])
            ->with('success', 'Konten CMS berhasil ditambahkan.');
    }

    public function update(Request $request, HomeContent $homeContent)
    {
        $validated = $request->validate([
            'section'        => 'required|in:about,article,hero,location',
            'category_label' => 'nullable|string|max:100',
            'title'          => 'required|string|max:255',
            'slug'           => 'nullable|string|max:255',
            'subtitle'       => 'nullable|string|max:500',
            'content'        => 'nullable|string',
            'icon'           => 'nullable|string|max:100',
            'image'          => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'order_index'    => 'nullable|integer|min:1',
            'published_at'   => 'nullable|date',
        ]);

        $section = $validated['section'];

        if ($section === 'article') {
            $validated['slug'] = HomeContent::generateUniqueSlug(
                ($validated['slug'] ?? null) ?: $validated['title'],
                $homeContent->id
            );
            $validated['published_at'] = ($validated['published_at'] ?? null) ?: ($homeContent->published_at ?? now());
        } elseif (!empty($validated['slug'])) {
            $validated['slug'] = HomeContent::generateUniqueSlug($validated['slug'], $homeContent->id);
        }

        if ($request->boolean('remove_image') && $homeContent->image) {
            Storage::disk('public')->delete('cms/' . $homeContent->image);
            $validated['image'] = null;
        }

        if ($request->hasFile('image')) {
            if ($homeContent->image) {
                Storage::disk('public')->delete('cms/' . $homeContent->image);
            }
            $filename = 'cms_' . Str::uuid() . '.webp';
            ImageUploadService::compressAndStore($request->file('image'), 'cms/' . $filename);
            $validated['image'] = $filename;
        }

        $validated['order_index'] = $validated['order_index'] ?? $homeContent->order_index ?? 1;
        $validated['is_active'] = $request->boolean('is_active');
        $validated['updated_by'] = Auth::id();

        $homeContent->update($validated);

        ActivityLogService::log(
            'update_home_content',
            'home_manager',
            "Konten CMS ID #{$homeContent->id} ({$homeContent->section}) diperbarui",
            $homeContent->id
        );

        return redirect()
            ->route('home_manager.index', ['tab' => $section])
            ->with('success', 'Konten CMS berhasil diperbarui.');
    }

    public function destroy(HomeContent $homeContent)
    {
        $id = $homeContent->id;
        $section = $homeContent->section;
        $title = $homeContent->title;

        if ($homeContent->image) {
            Storage::disk('public')->delete('cms/' . $homeContent->image);
        }

        $homeContent->delete();

        ActivityLogService::log(
            'delete_home_content',
            'home_manager',
            "Konten CMS ID #{$id} ({$section}: {$title}) dihapus",
            $id
        );

        return redirect()
            ->route('home_manager.index', ['tab' => $section])
            ->with('success', 'Konten CMS berhasil dihapus.');
    }

    public function toggleActive(HomeContent $homeContent)
    {
        $homeContent->is_active = !$homeContent->is_active;
        $homeContent->updated_by = Auth::id();
        $homeContent->save();

        $status = $homeContent->is_active ? 'diaktifkan' : 'dinonaktifkan';
        ActivityLogService::log(
            'toggle_home_content',
            'home_manager',
            "Konten CMS ID #{$homeContent->id} ({$homeContent->section}) {$status}",
            $homeContent->id
        );

        return redirect()
            ->route('home_manager.index', ['tab' => $homeContent->section])
            ->with('success', "Konten berhasil {$status}.");
    }
}
