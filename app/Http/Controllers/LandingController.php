<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateLandingSettingRequest;
use App\Models\LandingImage;
use App\Models\LandingSetting;
use App\Support\LandingCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(): View
    {
        return $this->renderPage(LandingCatalog::DEFAULT_SLUG);
    }

    public function show(string $slug): View
    {
        return $this->renderPage($slug);
    }

    public function edit(Request $request): View
    {
        $slug = $this->resolveSlug($request->query('produk'));
        $product = LandingCatalog::find($slug);

        return view('landing-settings.edit', [
            'landing' => LandingSetting::forProduct($slug),
            'product' => $product,
            'productMenu' => LandingCatalog::adminMenu($slug, 'settings'),
        ]);
    }

    public function update(UpdateLandingSettingRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $slug = $this->resolveSlug($validated['produk'] ?? $request->query('produk'));
        unset($validated['produk']);

        $settings = LandingSetting::query()->firstOrNew(['product_slug' => $slug]);
        $settings->fill($validated)->save();

        return redirect()
            ->to(LandingCatalog::adminUrl('landing-settings.edit', $slug))
            ->with('success', 'Konten landing page berhasil diperbarui.');
    }

    private function renderPage(string $slug): View
    {
        $product = LandingCatalog::find($slug);

        abort_if($product === null, 404);

        $landing = LandingSetting::forProduct($slug);

        $product = array_merge($product, [
            'meta_title' => $landing->meta_title,
            'meta_description' => $landing->meta_description,
            'topbar_tagline' => $landing->topbar_tagline,
            'hero_badge' => $landing->hero_badge,
            'hero_title' => $landing->hero_title,
            'hero_highlight' => $landing->hero_highlight,
            'hero_lead' => $landing->hero_lead,
            'hero_cta_label' => $landing->hero_cta_label,
            'footer_description' => $landing->footer_description,
        ]);

        LandingImage::seedDefaultsFor($slug);

        $heroImage = LandingImage::forSlot($slug, LandingImage::SECTION_HERO, 'main', [
            'path' => 'images/landing/hero-geotextile.jpg',
            'alt' => null,
        ]);

        $aboutMain = LandingImage::forSlot($slug, LandingImage::SECTION_ABOUT, 'main', [
            'path' => 'images/landing/gallery-site-02.jpg',
            'alt' => 'Gulungan '.$product['short_name'].' dan lembaran yang telah digelar di lokasi proyek',
        ]);

        $aboutSecondary = LandingImage::forSlot($slug, LandingImage::SECTION_ABOUT, 'secondary', [
            'path' => 'images/landing/gallery-site-04.jpg',
            'alt' => 'Detail pemasangan '.$product['short_name'].' di lapangan',
        ]);

        $gallery = LandingImage::query()
            ->where('product_slug', $slug)
            ->where('section', LandingImage::SECTION_GALLERY)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $productMenu = array_map(
            static fn (array $item): array => [
                'label' => $item['label'],
                'slug' => $item['slug'],
                'url' => $item['slug'] === LandingCatalog::DEFAULT_SLUG
                    ? route('home')
                    : route('landing.product', ['slug' => $item['slug']]),
                'active' => $item['slug'] === $slug,
            ],
            array_values(LandingCatalog::all()),
        );

        return view('landing', [
            'landing' => $landing,
            'product' => $product,
            'heroImage' => $heroImage,
            'aboutMain' => $aboutMain,
            'aboutSecondary' => $aboutSecondary,
            'aboutMainAlt' => $aboutMain->alt ?: ($product['about_main_alt'] ?? $aboutMain->alt),
            'aboutSecondaryAlt' => $aboutSecondary->alt ?: ($product['about_secondary_alt'] ?? $aboutSecondary->alt),
            'gallery' => $gallery,
            'products' => LandingSetting::products(),
            'productMenu' => $productMenu,
            'defaultProduct' => $product['label'],
        ]);
    }

    private function resolveSlug(mixed $slug): string
    {
        $slug = is_string($slug) && $slug !== '' ? $slug : LandingCatalog::DEFAULT_SLUG;

        abort_if(LandingCatalog::find($slug) === null, 404);

        return $slug;
    }
}
