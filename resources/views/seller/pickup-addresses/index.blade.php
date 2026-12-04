<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Pickup addresses · Giftmi</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body class="min-h-screen bg-[#FAF8F1] text-[#183E35]"><main class="mx-auto max-w-5xl px-5 py-10">
    <a class="text-sm underline" href="{{ route('seller.dashboard') }}">← Seller dashboard</a>
    <p class="mt-6 text-xs font-bold uppercase tracking-[.18em] text-[#8A7448]">Seller delivery settings</p><h1 class="mt-2 font-serif text-4xl">Pickup addresses</h1><p class="mt-2 text-sm text-[#73776F]">Manage dispatch locations and validate them with Shipbubble before offering courier delivery.</p>
    @if(session('status'))<p class="mt-5 rounded-xl bg-[#EDF3EA] p-4">{{ session('status') }}</p>@endif
    @if($errors->any())<p class="mt-5 rounded-xl bg-[#FFF0EC] p-4 text-[#A33C32]">{{ $errors->first() }}</p>@endif
    <section class="mt-8 grid gap-4">
        @foreach($addresses as $address)
            <article class="rounded-2xl border border-[#E7E0D2] bg-white p-5">
                <div class="flex flex-wrap justify-between gap-3"><h2 class="font-semibold">{{ $address->label }} @if($address->is_default)<span class="text-xs text-[#8A7448]">· Default</span>@endif</h2><span class="text-xs">{{ $address->provider_validated_at ? 'Validated' : 'Not validated' }}</span></div>
                <p class="mt-2 text-sm text-[#73776F]">{{ $address->business_name }} · {{ $address->city }}, {{ $address->state }}</p>
                <details class="mt-3"><summary class="cursor-pointer text-sm font-semibold">Edit pickup details</summary>
                    <form method="post" action="{{ route('seller.pickup-addresses.update',$address) }}" class="mt-3 grid gap-3 sm:grid-cols-2">@csrf @method('PUT')
                        @foreach(['label'=>'Location name','contact_name'=>'Pickup contact','business_name'=>'Business name','phone'=>'Phone','email'=>'Email','street_address'=>'Street address','city'=>'City','postal_code'=>'Postcode','landmark'=>'Nearby landmark','pickup_instructions'=>'Pickup instructions'] as $name=>$label)
                            <label class="text-xs">{{ $label }}<input name="{{ $name }}" value="{{ $address->$name }}" {{ in_array($name,['postal_code','landmark','pickup_instructions'])?'':'required' }} class="mt-1 w-full rounded-lg border p-2"></label>
                        @endforeach
                        <label class="text-xs">State<select name="state" required class="mt-1 w-full rounded-lg border p-2">@foreach(config('marketplace.states') as $state)<option @selected($address->state===$state)>{{ $state }}</option>@endforeach</select></label>
                        <label class="text-xs">Country<input name="country" value="{{ $address->country }}" required class="mt-1 w-full rounded-lg border p-2"></label>
                        <label class="text-xs">Operating hours (e.g. Mon–Fri, 9am–5pm)<input name="operating_hours" value="{{ $address->operating_hours['notes'] ?? '' }}" class="mt-1 w-full rounded-lg border p-2"></label>
                        <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="is_default" value="1" @checked($address->is_default)> Default pickup location</label>
                        <button class="w-fit rounded-full border px-4 py-2 text-xs">Save changes</button>
                    </form>
                </details>
                <div class="mt-4 flex flex-wrap gap-2"><form method="post" action="{{ route('seller.pickup-addresses.validate', $address) }}">@csrf<button class="rounded-full border px-4 py-2 text-sm">Validate with Shipbubble</button></form>@unless($address->is_default)<form method="post" action="{{ route('seller.pickup-addresses.default', $address) }}">@csrf<button class="rounded-full border px-4 py-2 text-sm">Make default</button></form>@endunless</div>
            </article>
        @endforeach
    </section>
    <form method="post" action="{{ route('seller.pickup-addresses.store') }}" class="mt-8 grid gap-4 rounded-2xl border border-[#E7E0D2] bg-white p-5 sm:grid-cols-2">@csrf<h2 class="font-serif text-2xl sm:col-span-2">Add a pickup location</h2>
        @foreach(['label'=>'Location name','contact_name'=>'Pickup contact','business_name'=>'Business name','phone'=>'Phone','email'=>'Email','street_address'=>'Street address','city'=>'City','postal_code'=>'Postcode (optional)','landmark'=>'Nearby landmark (optional)','pickup_instructions'=>'Pickup instructions (optional)','operating_hours'=>'Operating hours (optional)'] as $name=>$label)<label class="text-sm">{{ $label }}<input name="{{ $name }}" {{ str_contains($label,'optional')?'':'required' }} class="mt-1 w-full rounded-xl border p-3"></label>@endforeach
        <label class="text-sm">State<select name="state" required class="mt-1 w-full rounded-xl border p-3"><option value="">Select state</option>@foreach(config('marketplace.states') as $state)<option>{{ $state }}</option>@endforeach</select></label><label class="text-sm">Country<input name="country" value="Nigeria" required class="mt-1 w-full rounded-xl border p-3"></label>
        <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" name="is_default" value="1"> Make this the default pickup location</label><button class="w-fit rounded-full bg-[#183E35] px-5 py-3 text-white sm:col-span-2">Save address</button>
    </form>
</main></body></html>
