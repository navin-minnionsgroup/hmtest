@extends('layouts.app', ['title' => 'Property setup wizard'])
@section('content')
<form method="POST" action="{{ route('wizard.store') }}" x-data="{ step: 1, types: [{name:'',code:'',base_rate:''}], rooms: [{room_number:'',room_type_code:'',floor:''}], taxes: [{name:'GST',rate_percent:'',effective_from:'{{ now()->toDateString() }}'}], users: [] }">
    @csrf
    <div class="card mx-auto max-w-5xl p-6">
        <h2 class="text-xl font-bold">Hotel setup wizard</h2>
        <p class="mt-1 text-sm text-gray-500">Step <span x-text="step"></span> of 7 — details are saved together in one transaction.</p>
        <div class="mt-4 flex flex-wrap gap-1.5 text-xs">
            @foreach (['1 Hotel details','2 Room categories','3 Physical rooms','4 Rate plans','5 Taxes','6 Users','7 Channel manager'] as $i => $label)
                <button type="button" @click="step = {{ $i + 1 }}" class="rounded-full px-3 py-1.5 font-semibold" :class="step === {{ $i + 1 }} ? 'bg-teal-700 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'">{{ $label }}</button>
            @endforeach
        </div>

        <section x-show="step === 1" class="mt-6">
            @include('properties._form')
        </section>

        <section x-show="step === 2" x-cloak class="mt-6">
            <template x-for="(t, i) in types" :key="i">
                <div class="mb-3 grid gap-3 rounded-xl border border-gray-200 p-3 sm:grid-cols-4">
                    <div><label>Name *</label><input :name="`room_types[${i}][name]`" x-model="t.name" placeholder="Deluxe Room"></div>
                    <div><label>Code *</label><input :name="`room_types[${i}][code]`" x-model="t.code" placeholder="DLX"></div>
                    <div><label>Base rate (₹)</label><input type="number" step="0.01" :name="`room_types[${i}][base_rate]`" x-model="t.base_rate"></div>
                    <div><label>Max occupancy</label><input type="number" :name="`room_types[${i}][max_occupancy]`" value="2"></div>
                    <div><label>Adult capacity</label><input type="number" :name="`room_types[${i}][adult_capacity]`" value="2"></div>
                    <div><label>Child capacity</label><input type="number" :name="`room_types[${i}][child_capacity]`" value="0"></div>
                    <div><label>Bed configuration</label><input :name="`room_types[${i}][bed_configuration]`" placeholder="1 King Bed"></div>
                    <div><label>Extra adult (₹)</label><input type="number" step="0.01" :name="`room_types[${i}][extra_adult_charge]`" value="0"></div>
                </div>
            </template>
            <button type="button" class="btn btn-secondary btn-sm" @click="types.push({name:'',code:'',base_rate:''})">+ Add room category</button>
            <p class="mt-2 text-xs text-gray-400">A default “Standard Rate” plan is created for each category from its base rate (step 4 shows this).</p>
        </section>

        <section x-show="step === 3" x-cloak class="mt-6">
            <template x-for="(r, i) in rooms" :key="i">
                <div class="mb-3 grid gap-3 rounded-xl border border-gray-200 p-3 sm:grid-cols-4">
                    <div><label>Room number *</label><input :name="`rooms[${i}][room_number]`" x-model="r.room_number" placeholder="101"></div>
                    <div><label>Room type code *</label><input :name="`rooms[${i}][room_type_code]`" x-model="r.room_type_code" placeholder="DLX"></div>
                    <div><label>Floor</label><input :name="`rooms[${i}][floor]`" x-model="r.floor"></div>
                    <div><label>Building / wing</label><input :name="`rooms[${i}][building]`"></div>
                </div>
            </template>
            <button type="button" class="btn btn-secondary btn-sm" @click="rooms.push({room_number:'',room_type_code:'',floor:''})">+ Add room</button>
        </section>

        <section x-show="step === 4" x-cloak class="mt-6">
            <p class="text-sm text-gray-600">Each room category gets a <strong>Standard Rate</strong> plan (room-only meal plan, refundable) priced from its base rate in step 2. Nightly prices by date range, seasonal adjustments and booking restrictions (stop-sell, min/max stay, closed arrival/departure) are managed after setup in <strong>Rates Calendar</strong>.</p>
        </section>

        <section x-show="step === 5" x-cloak class="mt-6">
            <template x-for="(t, i) in taxes" :key="i">
                <div class="mb-3 grid gap-3 rounded-xl border border-gray-200 p-3 sm:grid-cols-5">
                    <div><label>Name</label><input :name="`taxes[${i}][name]`" x-model="t.name" placeholder="GST"></div>
                    <div><label>Rate %</label><input type="number" step="0.001" :name="`taxes[${i}][rate_percent]`" x-model="t.rate_percent"></div>
                    <div><label>SAC</label><input :name="`taxes[${i}][sac_code]`" placeholder="996311"></div>
                    <div><label>Effective from</label><input type="date" :name="`taxes[${i}][effective_from]`" x-model="t.effective_from"></div>
                    <div><label>Amount from (₹)</label><input type="number" step="0.01" :name="`taxes[${i}][amount_from]`" placeholder="Slab start"></div>
                </div>
            </template>
            <button type="button" class="btn btn-secondary btn-sm" @click="taxes.push({name:'',rate_percent:'',effective_from:'{{ now()->toDateString() }}'})">+ Add tax rule</button>
            <p class="mt-2 text-xs text-gray-400">Taxes are effective-dated and configurable — nothing is hardcoded. Validate slabs with your CA before go-live.</p>
        </section>

        <section x-show="step === 6" x-cloak class="mt-6">
            <template x-for="(u, i) in users" :key="i">
                <div class="mb-3 grid gap-3 rounded-xl border border-gray-200 p-3 sm:grid-cols-4">
                    <div><label>Name</label><input :name="`users[${i}][name]`" x-model="u.name"></div>
                    <div><label>Email</label><input type="email" :name="`users[${i}][email]`" x-model="u.email"></div>
                    <div><label>Password</label><input type="password" :name="`users[${i}][password]`" placeholder="Min 8 chars"></div>
                    <div><label>Role</label><select :name="`users[${i}][role_slug]`">
                        @foreach ($roles as $role)<option value="{{ $role->slug }}">{{ $role->name }}</option>@endforeach
                    </select></div>
                </div>
            </template>
            <button type="button" class="btn btn-secondary btn-sm" @click="users.push({name:'',email:'',password:''})">+ Add user</button>
        </section>

        <section x-show="step === 7" x-cloak class="mt-6">
            <div class="rounded-xl border border-gray-200 p-4">
                <label class="flex items-center gap-2 text-sm normal-case tracking-normal text-gray-800"><input type="checkbox" name="settings[aiosell_settings][enabled]" value="1" class="w-auto" checked> Enable AiOSELL channel manager for this property</label>
                <div class="mt-3 max-w-md"><label>AiOSELL property ID (from onboarding)</label><input name="settings[aiosell_settings][property_id]" placeholder="Leave blank until AiOSELL onboarding is complete"></div>
                <p class="mt-3 text-sm text-gray-500">The live AiOSELL adapter is delivered in Phase 5 using the official API documentation — endpoints and credentials are never invented. This step only stores the mapping intent (encrypted credentials are configured in Phase 5).</p>
            </div>
        </section>

        <div class="mt-8 flex items-center justify-between border-t border-gray-100 pt-4">
            <button type="button" class="btn btn-secondary" @click="step = Math.max(1, step - 1)" x-show="step > 1">← Back</button>
            <span x-show="step === 1"></span>
            <button type="button" class="btn btn-secondary" @click="step = Math.min(7, step + 1)" x-show="step < 7">Next →</button>
            <button class="btn btn-primary" x-show="step === 7">Complete setup</button>
        </div>
    </div>
</form>
@endsection
