<?php

namespace App\Modules\Properties\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Properties\Http\Requests\PropertyRequest;
use App\Modules\Properties\Models\HotelProperty;
use App\Modules\Properties\Services\PropertyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PropertyController extends Controller
{
    public function __construct(private PropertyService $service) {}

    public function index(Request $request): View
    {
        $query = auth()->user()->accessibleProperties();
        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%")->orWhere('city', 'like', "%{$s}%"));
        }
        $properties = $query->latest()->paginate(15)->withQueryString();

        return view('properties.index', compact('properties'));
    }

    public function create(): View
    {
        $this->authorize('create', HotelProperty::class);

        return view('properties.create');
    }

    public function store(PropertyRequest $request): RedirectResponse
    {
        $property = $this->service->createForTenant(auth()->user()->tenant_id, $request->validated());
        session(['current_property_id' => $property->id]);

        return redirect()->route('properties.index')->with('status', 'Property created.');
    }

    public function edit(HotelProperty $property): View
    {
        $this->authorize('update', $property);
        $property->load('settings');

        return view('properties.edit', compact('property'));
    }

    public function update(PropertyRequest $request, HotelProperty $property): RedirectResponse
    {
        $this->authorize('update', $property);
        $this->service->update($property, $request->validated());

        return redirect()->route('properties.index')->with('status', 'Property updated.');
    }

    public function destroy(HotelProperty $property): RedirectResponse
    {
        $this->authorize('delete', $property);
        $property->delete();

        return redirect()->route('properties.index')->with('status', 'Property deleted.');
    }

    public function switch(Request $request, HotelProperty $property): RedirectResponse
    {
        abort_unless(auth()->user()->hasAccessToProperty($property->id), 403);
        session(['current_property_id' => $property->id]);

        return back()->with('status', "Now viewing {$property->name}.");
    }
}
