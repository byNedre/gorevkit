<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Platform;
use App\Models\TaskType;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Platformlar ve görev türleri: yeni tür eklemek kod gerektirmez. */
class CatalogController extends Controller
{
    public function index()
    {
        $platforms = Platform::with('taskTypes')->orderBy('sort')->get();

        return view('admin.catalog', compact('platforms'));
    }

    public function savePlatform(Request $request, ?Platform $platform = null)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:64'],
            'icon' => ['required', 'string', 'max:64'],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'sort' => ['nullable', 'integer'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['sort'] = $data['sort'] ?? 0;
        if ($platform && $platform->exists) {
            $platform->update($data);
        } else {
            $platform = Platform::create($data + ['slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(4))]);
        }
        AuditLog::record('platform.save', $platform);

        return back()->with('success', __('Kaydedildi.'));
    }

    public function saveType(Request $request, ?TaskType $type = null)
    {
        $data = $request->validate([
            'platform_id' => ['required', 'exists:platforms,id'],
            'name_tr' => ['required', 'string', 'max:128'],
            'name_en' => ['required', 'string', 'max:128'],
            'min_price' => ['required', 'numeric', 'min:0.01'],
            'text_label_tr' => ['nullable', 'string', 'max:128'],
            'text_label_en' => ['nullable', 'string', 'max:128'],
        ]);
        foreach (['requires_image', 'requires_text', 'is_active'] as $b) {
            $data[$b] = $request->boolean($b);
        }
        if ($type && $type->exists) {
            $type->update($data);
        } else {
            $type = TaskType::create($data);
        }
        AuditLog::record('task_type.save', $type);

        return back()->with('success', __('Kaydedildi.'));
    }
}
