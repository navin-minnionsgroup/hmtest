<?php

namespace App\Modules\Properties\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Properties\Http\Requests\WizardRequest;
use App\Modules\Properties\Services\WizardService;
use App\Modules\Roles\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class WizardController extends Controller
{
    public function create(): View
    {
        abort_unless(auth()->user()->hasPermission('settings.manage'), 403);
        $roles = Role::orderBy('name')->get();

        return view('properties.wizard', compact('roles'));
    }

    public function store(WizardRequest $request, WizardService $wizard): RedirectResponse
    {
        $data = $request->validated();
        $propertyFields = ['code', 'name', 'legal_name', 'address_line1', 'address_line2', 'city', 'state', 'pin_code', 'country', 'phone', 'email', 'website', 'gstin', 'pan', 'currency', 'timezone', 'check_in_time', 'check_out_time', 'invoice_prefix', 'registration_details', 'status'];
        $payload = [
            'property' => collect($data)->only($propertyFields)->all(),
            'settings' => $data['settings'] ?? [],
            'room_types' => $data['room_types'] ?? [],
            'rooms' => $data['rooms'] ?? [],
            'taxes' => $data['taxes'] ?? [],
            'users' => $data['users'] ?? [],
        ];
        if (isset($payload['settings']['aiosell_settings']['enabled'])) {
            $payload['settings']['aiosell_settings']['enabled'] = (bool) $payload['settings']['aiosell_settings']['enabled'];
        }
        $property = $wizard->complete(auth()->user()->tenant_id, $payload);
        session(['current_property_id' => $property->id]);

        return redirect()->route('dashboard')->with('status', "Property {$property->name} is set up and ready.");
    }
}
