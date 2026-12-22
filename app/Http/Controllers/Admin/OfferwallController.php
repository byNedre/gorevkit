<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\OfferwallConversion;
use App\Models\OfferwallNetwork;
use App\Offerwalls\OfferwallManager;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OfferwallController extends Controller
{
    public function index(OfferwallManager $manager)
    {
        $networks = OfferwallNetwork::orderBy('sort')->get();
        $conversions = OfferwallConversion::with(['network', 'user'])->latest('id')->limit(30)->get();

        return view('admin.offerwalls', compact('networks', 'conversions', 'manager'));
    }

    public function save(Request $request, ?OfferwallNetwork $network = null)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:64'],
            'driver' => ['required', 'in:'.implode(',', array_keys(OfferwallManager::DRIVERS))],
            'category' => ['required', 'in:surveys,offers'],
            'app_id' => ['nullable', 'string', 'max:190'],
            'api_key' => ['nullable', 'string', 'max:190'],
            'secret_key' => ['nullable', 'string', 'max:190'],
            'iframe_url' => ['nullable', 'string', 'max:500'],
            'allowed_ips' => ['nullable', 'string', 'max:2000'],
            'user_share' => ['required', 'numeric', 'min:0', 'max:100'],
            'usd_rate' => ['required', 'numeric', 'min:0.0001'],
            'sort' => ['nullable', 'integer'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['sort'] = $data['sort'] ?? 0;
        // Boş bırakılan gizli alanlar mevcut değeri korur.
        foreach (['api_key', 'secret_key'] as $k) {
            if ($network && $network->exists && blank($data[$k])) {
                unset($data[$k]);
            }
        }
        if ($network && $network->exists) {
            $network->update($data);
        } else {
            $network = OfferwallNetwork::create($data + ['slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(4))]);
        }
        AuditLog::record('offerwall.save', $network, ['name' => $network->name, 'active' => $network->is_active]);

        return back()->with('success', __('Kaydedildi.'));
    }
}
