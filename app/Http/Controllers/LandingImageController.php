<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLandingGalleryImageRequest;
use App\Http\Requests\UpdateLandingImageRequest;
use App\Models\LandingImage;
use App\Support\LandingCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LandingImageController extends Controller
{
    public function index(Request $request): View
    {
        $slug = $this->resolveSlug($request->query('produk'));
        $product = LandingCatalog::find($slug);

        LandingImage::seedDefaultsFor($slug);

        $hero = $this->slotOrCreate($slug, LandingImage::SECTION_HERO, 'main', [
            'path' => 'images/landing/hero-geotextile.jpg',
        ]);

        $aboutMain = $this->slotOrCreate($slug, LandingImage::SECTION_ABOUT, 'main', [
            'path' => 'images/landing/gallery-site-02.jpg',
            'alt' => $product['about_main_alt'] ?? 'Gulungan Woven Geotextile dan lembaran yang telah digelar di lokasi proyek',
        ]);

        $aboutSecondary = $this->slotOrCreate($slug, LandingImage::SECTION_ABOUT, 'secondary', [
            'path' => 'images/landing/gallery-site-04.jpg',
            'alt' => $product['about_secondary_alt'] ?? 'Detail sambungan tumpang tindih Woven Geotextile di lapangan',
        ]);

        $gallery = LandingImage::query()
            ->where('product_slug', $slug)
            ->where('section', LandingImage::SECTION_GALLERY)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('landing-images.index', [
            'slug' => $slug,
            'product' => $product,
            'productMenu' => LandingCatalog::adminMenu($slug, 'images'),
            'hero' => $hero,
            'aboutMain' => $aboutMain,
            'aboutSecondary' => $aboutSecondary,
            'gallery' => $gallery,
            'layouts' => LandingImage::GALLERY_LAYOUTS,
        ]);
    }

    public function storeGallery(StoreLandingGalleryImageRequest $request): RedirectResponse
    {
        $slug = $this->resolveSlug($request->query('produk'));
        $validated = $request->validated();

        $imagePath = $this->storeUploadedImage($request->file('image'));

        LandingImage::query()->create([
            'product_slug' => $slug,
            'section' => LandingImage::SECTION_GALLERY,
            'slot' => null,
            'path' => $imagePath,
            'alt' => $validated['alt'] ?? null,
            'title' => $validated['title'],
            'tag' => $validated['tag'] ?? null,
            'layout' => $validated['layout'] ?? '',
            'sort_order' => (int) LandingImage::query()
                ->where('product_slug', $slug)
                ->where('section', LandingImage::SECTION_GALLERY)
                ->max('sort_order') + 1,
        ]);

        return redirect()
            ->to($this->imagesUrl($slug))
            ->with('success', 'Gambar galeri berhasil ditambahkan.');
    }

    public function update(UpdateLandingImageRequest $request, LandingImage $landingImage): RedirectResponse
    {
        $validated = $request->validated();
        $oldPath = $landingImage->path;

        $data = [
            'alt' => $validated['alt'] ?? null,
        ];

        if ($landingImage->section === LandingImage::SECTION_GALLERY) {
            $data['title'] = $validated['title'];
            $data['tag'] = $validated['tag'] ?? null;
            $data['layout'] = $validated['layout'] ?? '';
        }

        if ($request->hasFile('image')) {
            $data['path'] = $this->storeUploadedImage($request->file('image'));
        }

        $landingImage->update($data);

        if (isset($data['path']) && $oldPath !== $data['path']) {
            $this->deleteUploadedImage($oldPath);
        }

        $message = match ($landingImage->section) {
            LandingImage::SECTION_HERO => 'Gambar hero berhasil diperbarui.',
            LandingImage::SECTION_ABOUT => 'Gambar bagian tentang berhasil diperbarui.',
            default => 'Gambar galeri berhasil diperbarui.',
        };

        return redirect()
            ->to($this->imagesUrl($landingImage->product_slug))
            ->with('success', $message);
    }

    public function move(Request $request, LandingImage $landingImage): RedirectResponse
    {
        if ($landingImage->section !== LandingImage::SECTION_GALLERY) {
            return redirect()
                ->to($this->imagesUrl($landingImage->product_slug))
                ->with('error', 'Hanya gambar galeri yang dapat diubah urutannya.');
        }

        $validated = $request->validate([
            'direction' => ['required', 'string', Rule::in(['up', 'down'])],
        ], [
            'direction.required' => 'Arah perpindahan urutan wajib diisi.',
            'direction.in' => 'Arah perpindahan urutan tidak dikenali.',
        ]);

        $images = LandingImage::query()
            ->where('product_slug', $landingImage->product_slug)
            ->where('section', LandingImage::SECTION_GALLERY)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->values();

        $index = $images->search(fn (LandingImage $image): bool => $image->is($landingImage));

        if ($index === false) {
            return redirect()->to($this->imagesUrl($landingImage->product_slug));
        }

        $target = $validated['direction'] === 'up' ? $index - 1 : $index + 1;

        if ($target < 0 || $target >= $images->count()) {
            return redirect()->to($this->imagesUrl($landingImage->product_slug));
        }

        DB::transaction(function () use ($images, $index, $target): void {
            $ordered = $images->all();
            [$ordered[$index], $ordered[$target]] = [$ordered[$target], $ordered[$index]];

            foreach ($ordered as $position => $image) {
                $image->update(['sort_order' => $position + 1]);
            }
        });

        return redirect()
            ->to($this->imagesUrl($landingImage->product_slug))
            ->with('success', 'Urutan gambar galeri berhasil diperbarui.');
    }

    public function destroy(LandingImage $landingImage): RedirectResponse
    {
        if ($landingImage->section !== LandingImage::SECTION_GALLERY) {
            return redirect()
                ->to($this->imagesUrl($landingImage->product_slug))
                ->with('error', 'Gambar hero dan bagian tentang tidak dapat dihapus; gunakan fitur ganti gambar.');
        }

        $slug = $landingImage->product_slug;
        $path = $landingImage->path;
        $landingImage->delete();
        $this->deleteUploadedImage($path);

        $remaining = LandingImage::query()
            ->where('product_slug', $slug)
            ->where('section', LandingImage::SECTION_GALLERY)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->values();

        foreach ($remaining as $position => $image) {
            if ($image->sort_order !== $position + 1) {
                $image->update(['sort_order' => $position + 1]);
            }
        }

        return redirect()
            ->to($this->imagesUrl($slug))
            ->with('success', 'Gambar galeri berhasil dihapus.');
    }

    private function resolveSlug(mixed $slug): string
    {
        $slug = is_string($slug) && $slug !== '' ? $slug : LandingCatalog::DEFAULT_SLUG;

        abort_if(LandingCatalog::find($slug) === null, 404);

        return $slug;
    }

    private function imagesUrl(string $slug): string
    {
        return LandingCatalog::adminUrl('landing-images.index', $slug);
    }

    /**
     * @param  array<string, mixed>  $fallback
     */
    private function slotOrCreate(string $slug, string $section, string $slot, array $fallback): LandingImage
    {
        $image = LandingImage::forSlot($slug, $section, $slot, $fallback);

        if (! $image->exists) {
            $image->save();
        }

        return $image;
    }

    private function storeUploadedImage(UploadedFile $file): string
    {
        $extension = strtolower($file->extension() ?: $file->guessExtension() ?: 'jpg');
        $filename = Str::uuid()->toString().'.'.$extension;

        Storage::disk('landing')->putFileAs('', $file, $filename);

        return LandingImage::UPLOAD_PREFIX.$filename;
    }

    private function deleteUploadedImage(?string $path): void
    {
        if (! $path || ! str_starts_with($path, LandingImage::UPLOAD_PREFIX)) {
            return;
        }

        $filename = basename($path);

        if ($filename !== '') {
            Storage::disk('landing')->delete($filename);
        }
    }
}
