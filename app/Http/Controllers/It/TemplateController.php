<?php

namespace App\Http\Controllers\It;

use App\Http\Controllers\Controller;
use App\Models\Template;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TemplateController extends Controller
{
    public function index(): View
    {
        $templates = Template::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('it.templates.index', compact('templates'));
    }

    public function create(): View
    {
        $categories = Template::CATEGORIES;
        $aspectRatios = Template::ASPECT_RATIOS;

        return view('it.templates.create', compact('categories', 'aspectRatios'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:templates,slug'],
            'category' => ['required', 'string', 'in:general,event,service_hours,health_tip,urgent'],
            'aspect_ratio' => ['required', 'string', 'in:1:1,4:5,A4,16:9'],
            'width' => ['nullable', 'integer', 'min:200', 'max:4096'],
            'height' => ['nullable', 'integer', 'min:200', 'max:4096'],
            'layout_config' => ['required', 'string'],
            'thumbnail' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $layoutConfig = json_decode($validated['layout_config'], true);
        if (! is_array($layoutConfig)) {
            return back()
                ->withErrors(['layout_config' => 'รูปแบบ JSON ของ layout_config ไม่ถูกต้อง'])
                ->withInput();
        }

        $dimensions = Template::ASPECT_RATIOS[$validated['aspect_ratio']] ?? ['width' => 1080, 'height' => 1080];
        $slug = $validated['slug'] ?: Str::slug($validated['name']) . '-' . Str::lower(Str::random(4));

        $thumbnailPath = null;
        if ($request->hasFile('thumbnail')) {
            $thumbnailPath = $request->file('thumbnail')->store('templates', 'public');
        }

        Template::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'category' => $validated['category'],
            'aspect_ratio' => $validated['aspect_ratio'],
            'width' => $validated['width'] ?? $dimensions['width'],
            'height' => $validated['height'] ?? $dimensions['height'],
            'layout_config' => $layoutConfig,
            'thumbnail_path' => $thumbnailPath,
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return redirect()
            ->route('it.templates.index')
            ->with('success', 'สร้างเทมเพลตเรียบร้อยแล้ว');
    }

    public function edit(Template $template): View
    {
        $categories = Template::CATEGORIES;
        $aspectRatios = Template::ASPECT_RATIOS;

        return view('it.templates.edit', compact('template', 'categories', 'aspectRatios'));
    }

    public function update(Request $request, Template $template): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:templates,slug,' . $template->id],
            'category' => ['required', 'string', 'in:general,event,service_hours,health_tip,urgent'],
            'aspect_ratio' => ['required', 'string', 'in:1:1,4:5,A4,16:9'],
            'width' => ['nullable', 'integer', 'min:200', 'max:4096'],
            'height' => ['nullable', 'integer', 'min:200', 'max:4096'],
            'layout_config' => ['required', 'string'],
            'thumbnail' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $layoutConfig = json_decode($validated['layout_config'], true);
        if (! is_array($layoutConfig)) {
            return back()
                ->withErrors(['layout_config' => 'รูปแบบ JSON ของ layout_config ไม่ถูกต้อง'])
                ->withInput();
        }

        $dimensions = Template::ASPECT_RATIOS[$validated['aspect_ratio']] ?? ['width' => 1080, 'height' => 1080];
        $thumbnailPath = $template->thumbnail_path;

        if ($request->hasFile('thumbnail')) {
            if ($thumbnailPath && Storage::disk('public')->exists($thumbnailPath)) {
                Storage::disk('public')->delete($thumbnailPath);
            }
            $thumbnailPath = $request->file('thumbnail')->store('templates', 'public');
        }

        $template->update([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'category' => $validated['category'],
            'aspect_ratio' => $validated['aspect_ratio'],
            'width' => $validated['width'] ?? $dimensions['width'],
            'height' => $validated['height'] ?? $dimensions['height'],
            'layout_config' => $layoutConfig,
            'thumbnail_path' => $thumbnailPath,
            'is_active' => $request->boolean('is_active'),
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return redirect()
            ->route('it.templates.index')
            ->with('success', 'อัปเดตเทมเพลตเรียบร้อยแล้ว');
    }

    public function destroy(Template $template): RedirectResponse
    {
        if ($template->thumbnail_path && Storage::disk('public')->exists($template->thumbnail_path)) {
            Storage::disk('public')->delete($template->thumbnail_path);
        }

        $template->delete();

        return redirect()
            ->route('it.templates.index')
            ->with('success', 'ลบเทมเพลตเรียบร้อยแล้ว');
    }
}
