<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Services\StoreImage;
use Illuminate\Validation\Rule;
use App\Models\Setting;
use App\Models\Testimonial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ContentManagementController extends Controller
{
    public function banners()
    {
        return redirect(route('admin.settings.edit').'#page-banners');
    }

    public function storeBanner(Request $request)
    {
        return $this->saveBanner($request, new Banner());
    }

    public function updateBanner(Request $request, Banner $banner)
    {
        return $this->saveBanner($request, $banner);
    }

    private function saveBanner(Request $request, Banner $banner)
    {
        $data = $request->validate([
            'page' => ['required', Rule::in(array_keys(Banner::PAGES))],
            'title' => ['nullable', 'string', 'max:255'],
            'image' => [$banner->exists ? 'nullable' : 'required', 'image', 'max:5120'],
            'link' => ['nullable', 'url:http,https', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'status' => ['sometimes', 'boolean'],
        ]);
        $previous = $banner->image;
        unset($data['image']);
        if ($request->hasFile('image')) {
            $data['image'] = StoreImage::upload($request->file('image'), 'banners', 'image');
        }
        $data['status'] = $request->boolean('status');
        $banner->fill($data)->saveOrFail();
        if ($previous && $previous !== $banner->image) {
            $this->removeUnusedBanner($previous);
        }

        return redirect(route('admin.settings.edit').'#page-banners')
            ->with('status', Banner::PAGES[$banner->page].' banner saved.');
    }

    public function destroyBanner(Banner $banner)
    {
        $banner->delete();
        $this->removeUnusedBanner($banner->image);

        return redirect(route('admin.settings.edit').'#page-banners')->with('status', 'Banner removed.');
    }

    private function removeUnusedBanner(string $path): void
    {
        if (str_starts_with($path, 'banners/') && !Banner::where('image', $path)->exists()) {
            Storage::disk('public')->delete($path);
        }
    }

    public function testimonials()
    {
        $testimonials = Testimonial::query()->latest()->get();

        return view('admin.content.testimonials', compact('testimonials'));
    }

    public function storeTestimonial(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:2000'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'image' => ['nullable', 'image', 'max:5120'],
            'status' => ['sometimes', 'boolean'],
        ]);
        $data['status'] = $request->boolean('status');
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('testimonials', 'public');
        }
        Testimonial::create($data);

        return back()->with('status', 'Testimonial created.');
    }

    public function updateTestimonial(Request $request, Testimonial $testimonial)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:2000'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'image' => ['nullable', 'image', 'max:5120'],
            'status' => ['sometimes', 'boolean'],
        ]);
        $data['status'] = $request->boolean('status');
        if ($request->hasFile('image')) {
            if ($testimonial->image) {
                Storage::disk('public')->delete($testimonial->image);
            }
            $data['image'] = $request->file('image')->store('testimonials', 'public');
        } else {
            unset($data['image']);
        }
        $testimonial->update($data);

        return back()->with('status', 'Testimonial updated.');
    }

    public function destroyTestimonial(Testimonial $testimonial)
    {
        if ($testimonial->image) {
            Storage::disk('public')->delete($testimonial->image);
        }
        $testimonial->delete();

        return back()->with('status', 'Testimonial removed.');
    }

    public function settings()
    {
        $settings = Setting::firstOrCreate([], ['site_name' => 'Gosgmart']);

        $banners = Banner::orderBy('page')->orderBy('sort_order')->orderBy('id')->get();

        return view('admin.content.settings', compact('settings', 'banners'));
    }

    public function updateSettings(Request $request)
    {
        $settings = Setting::firstOrCreate([], ['site_name' => 'Gosgmart']);
        $fontFamilies = config('store.font_families', ['system' => 'System default']);
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:100'],
            'theme_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'font_family' => ['required', 'string', 'in:'.implode(',', array_keys($fontFamilies))],
            'custom_font_name' => ['nullable', 'required_if:font_family,custom', 'string', 'max:60', 'regex:/^[A-Za-z0-9][A-Za-z0-9 _-]*$/'],
            'custom_font_file' => [
                'nullable',
                'file',
                'mimes:woff,woff2,ttf,otf',
                'max:4096',
                function (string $attribute, mixed $value, \Closure $fail) use ($request, $settings) {
                    if ($request->input('font_family') === 'custom' && ! $settings->custom_font_path && ! $value) {
                        $fail('Upload a WOFF, WOFF2, TTF, or OTF font file to use a custom font.');
                    }
                },
            ],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'logo' => ['nullable', 'image', 'max:5120'],
            'footer_logo' => ['nullable', 'image', 'max:5120'],
        ]);

        $oldCustomFontPath = $settings->custom_font_path;
        if ($request->hasFile('custom_font_file')) {
            $data['custom_font_path'] = $request->file('custom_font_file')->store('branding/fonts', 'public');
        }
        unset($data['custom_font_file']);

        $previousLogos = [$settings->logo, $settings->footer_logo];
        foreach (['logo', 'footer_logo'] as $field) {
            if ($request->hasFile($field)) {
                $data[$field] = StoreImage::upload($request->file($field), 'branding', $field);
            } else {
                unset($data[$field]);
            }
        }

        $settings->fill($data)->saveOrFail();
        foreach (array_filter(array_diff($previousLogos, [$settings->logo, $settings->footer_logo])) as $oldLogo) {
            if (str_starts_with($oldLogo, 'branding/')) {
                Storage::disk('public')->delete($oldLogo);
            }
        }

        if ($oldCustomFontPath && isset($data['custom_font_path']) && $oldCustomFontPath !== $data['custom_font_path']) {
            Storage::disk('public')->delete($oldCustomFontPath);
        }

        return back()->with('status', 'Store settings updated.');
    }
}
