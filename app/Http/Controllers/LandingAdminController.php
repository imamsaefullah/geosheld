<?php

namespace App\Http\Controllers;

use App\Models\LandingImage;
use App\Models\LandingSetting;
use App\Support\LandingCatalog;
use Illuminate\View\View;

class LandingAdminController extends Controller
{
    public function index(): View
    {
        $settings = LandingSetting::query()
            ->get()
            ->keyBy('product_slug');

        $heroImages = LandingImage::query()
            ->where('section', LandingImage::SECTION_HERO)
            ->where('slot', 'main')
            ->get()
            ->keyBy('product_slug');

        $galleryCounts = LandingImage::query()
            ->where('section', LandingImage::SECTION_GALLERY)
            ->selectRaw('product_slug, COUNT(*) as total')
            ->groupBy('product_slug')
            ->pluck('total', 'product_slug');

        $cards = [];

        foreach (LandingCatalog::all() as $slug => $product) {
            $setting = $settings->get($slug);
            $isDefault = $slug === LandingCatalog::DEFAULT_SLUG;

            $cards[] = [
                'slug' => $slug,
                'label' => $product['label'],
                'short_name' => $product['short_name'],
                'theme' => $product['theme'],
                'theme_color' => $product['theme_color'],
                'tagline' => $setting?->hero_badge ?: $product['hero_badge'],
                'hero_image' => $heroImages->get($slug)?->path ?: 'images/landing/hero-geotextile.jpg',
                'gallery_count' => (int) ($galleryCounts->get($slug) ?? 0),
                'customized' => $setting !== null,
                'contact_email' => $setting?->contact_email ?: LandingSetting::defaults($slug)['contact_email'],
                'settings_url' => LandingCatalog::adminUrl('landing-settings.edit', $slug),
                'images_url' => LandingCatalog::adminUrl('landing-images.index', $slug),
                'public_url' => $isDefault ? route('home') : route('landing.product', ['slug' => $slug]),
            ];
        }

        return view('landing-admin.index', [
            'cards' => $cards,
            'totalProducts' => count($cards),
        ]);
    }
}
