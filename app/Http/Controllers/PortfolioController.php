<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePortfolioRequest;
use App\Http\Requests\UpdatePortfolioRequest;
use App\Models\Category;
use App\Models\Portfolio;
use App\Services\ActivityLogService;
use App\Services\ImageUploadService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PortfolioController extends Controller
{
    public function index()
    {
        $portfolios = Portfolio::with('category')->ordered()->get();
        $categories = Category::ordered()->get();
        return view('portfolio.index', compact('portfolios', 'categories'));
    }

    public function store(StorePortfolioRequest $request)
    {
        $validated = $request->validated();

        if (!isset($validated['urutan'])) {
            $validated['urutan'] = Portfolio::max('urutan') + 1;
        }

        $validated['is_active'] = $request->has('is_active');

        // Secure Photo Upload via Storage facade with UUID filename
        if ($request->hasFile('foto')) {
            $file = $request->file('foto');
            $filename = 'port_' . Str::uuid() . '.webp';
            ImageUploadService::compressAndStore($file, 'portfolios/' . $filename);
            $validated['foto'] = $filename;
        }

        $portfolio = Portfolio::create($validated);

        ActivityLogService::log('create_portfolio', 'portfolio', "Portofolio '{$portfolio->nama}' ditambahkan", $portfolio->id);

        return back()->with('success', "Portofolio '{$portfolio->nama}' berhasil ditambahkan.");
    }

    public function update(UpdatePortfolioRequest $request, Portfolio $portfolio)
    {
        $validated = $request->validated();

        $validated['is_active'] = $request->has('is_active');

        // Secure Photo Upload via Storage facade with UUID filename
        if ($request->hasFile('foto')) {
            // Delete old photo
            if ($portfolio->foto) {
                Storage::disk('public')->delete('portfolios/' . $portfolio->foto);
                $legacyPath = public_path('uploads/portfolios/' . $portfolio->foto);
                if (file_exists($legacyPath)) {
                    @unlink($legacyPath);
                }
            }

            $file = $request->file('foto');
            $filename = 'port_' . Str::uuid() . '.webp';
            ImageUploadService::compressAndStore($file, 'portfolios/' . $filename);
            $validated['foto'] = $filename;
        }

        $portfolio->update($validated);

        ActivityLogService::log('update_portfolio', 'portfolio', "Portofolio '{$portfolio->nama}' diperbarui", $portfolio->id);

        return back()->with('success', "Portofolio '{$portfolio->nama}' berhasil diperbarui.");
    }

    public function destroy(Portfolio $portfolio)
    {
        $nama = $portfolio->nama;
        $id = $portfolio->id;

        if ($portfolio->foto) {
            Storage::disk('public')->delete('portfolios/' . $portfolio->foto);
            $legacyPath = public_path('uploads/portfolios/' . $portfolio->foto);
            if (file_exists($legacyPath)) {
                @unlink($legacyPath);
            }
        }

        $portfolio->delete();

        ActivityLogService::log('delete_portfolio', 'portfolio', "Portofolio '{$nama}' dihapus", $id);

        return back()->with('success', "Portofolio '{$nama}' berhasil dihapus.");
    }

    public function toggleActive(Portfolio $portfolio)
    {
        $portfolio->is_active = !$portfolio->is_active;
        $portfolio->save();

        $status = $portfolio->is_active ? 'diaktifkan' : 'dinonaktifkan';
        ActivityLogService::log('toggle_portfolio', 'portfolio', "Portofolio '{$portfolio->nama}' {$status}", $portfolio->id);

        return back()->with('success', "Portofolio '{$portfolio->nama}' berhasil {$status}.");
    }
}
