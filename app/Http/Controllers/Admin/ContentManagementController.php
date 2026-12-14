<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Setting;
use App\Models\Testimonial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ContentManagementController extends Controller
{
    public function banners()
    {
        $banners = Banner::query()->orderBy('sort_order')->orderBy('id')->get();

        return view('admin.content.banners', compact('banners'));
    }

    public function storeBanner(Request $request)
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'image' => ['required', 'image', 'max:5120'],
            'link' => ['nullable', 'url', 'max:2048'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'status' => ['sometimes', 'boolean'],
        ]);
        $data['image'] = $request->file('image')->store('banners', 'public');
        $data['status'] = $request->boolean('status');
        Banner::create($data);

        return back()->with('status', 'Banner created.');
    }

    public function updateBanner(Request $request, Banner $banner)
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'max:5120'],
            'link' => ['nullable', 'url', 'max:2048'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'status' => ['sometimes', 'boolean'],
        ]);
        $data['status'] = $request->boolean('status');

        if ($request->hasFile('image')) {
            Storage::disk('public')->delete($banner->image);
            $data['image'] = $request->file('image')->store('banners', 'public');
        } else {
            unset($data['image']);
        }

        $banner->update($data);

        return back()->with('status', 'Banner updated.');
    }

    public function destroyBanner(Banner $banner)
    {
        Storage::disk('public')->delete($banner->image);
        $banner->delete();

        return back()->with('status', 'Banner removed.');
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

        return view('admin.content.settings', compact('settings'));
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:100'],
            'theme_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'font_family' => ['required', 'string', 'in:'.implode(',', array_keys(config('store.font_families')))],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'logo' => ['nullable', 'image', 'max:5120'],
            'footer_logo' => ['nullable', 'image', 'max:5120'],
        ]);
        $settings = Setting::firstOrCreate([], ['site_name' => 'Gosgmart']);

        foreach (['logo', 'footer_logo'] as $field) {
            if ($request->hasFile($field)) {
                if ($settings->{$field}) {
                    Storage::disk('public')->delete($settings->{$field});
                }
                $data[$field] = $request->file($field)->store('branding', 'public');
            } else {
                unset($data[$field]);
            }
        }

        $settings->update($data);

        return back()->with('status', 'Store settings updated.');
    }
}
