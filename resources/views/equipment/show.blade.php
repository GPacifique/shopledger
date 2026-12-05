<x-app-layout>
    <x-slot name="header"><div class="flex items-center gap-3"><a class="text-emerald-700" href="{{ route('equipment.index') }}">{{ __('Equipment') }}</a><h1 class="text-xl font-semibold text-[color:var(--text)]">{{ $equipment->name }}</h1></div></x-slot>
    @php
        $admin = in_array(auth()->user()->role, ['shop_admin', 'business_owner', 'manager'], true);
        $statuses = ['available', 'in_use', 'broken', 'damaged', 'stolen', 'missing', 'not_in_use', 'under_repair', 'sold', 'disposed'];
        $field = 'mt-1 block w-full rounded-md border border-[color:var(--border)] bg-[color:var(--surface)] px-3 py-2 text-sm text-[color:var(--text)]';
        $box = 'rounded-xl border border-[color:var(--border)] bg-[color:var(--surface)] p-5';
    @endphp
    <main class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        @if(session('success'))<div class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="rounded-lg bg-red-50 p-3 text-sm text-red-800"><ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <section class="{{ $box }}">
            <div class="grid gap-5 md:grid-cols-3">
                @if($equipment->image_path)<img class="h-48 w-full rounded-lg object-cover md:col-span-1" src="{{ route('equipment.attachments', [$equipment, 'image']) }}" alt="{{ $equipment->name }}">@endif
                <div class="grid gap-3 sm:grid-cols-2 md:col-span-2">
                    <p><span class="text-sm text-[color:var(--text-muted)]">{{ __('Category') }}</span><br>{{ $equipment->category }}{{ $equipment->subcategory ? ' / '.$equipment->subcategory : '' }}</p>
                    <p><span class="text-sm text-[color:var(--text-muted)]">{{ __('Asset code / serial') }}</span><br>{{ $equipment->asset_code ?: '—' }} / {{ $equipment->serial_number ?: '—' }}</p>
                    <p><span class="text-sm text-[color:var(--text-muted)]">{{ __('Tracking') }}</span><br>{{ ucfirst($equipment->tracking_type) }} · {{ __('Owned') }} {{ $equipment->quantity_owned }}</p>
                    <p><span class="text-sm text-[color:var(--text-muted)]">{{ __('Unit purchase price') }}</span><br>{{ number_format($equipment->unit_purchase_price, 2) }}</p>
                    <p><span class="text-sm text-[color:var(--text-muted)]">{{ __('Purchase date') }}</span><br>{{ $equipment->purchase_date?->format('Y-m-d') ?: '—' }}</p>
                    <p><span class="text-sm text-[color:var(--text-muted)]">{{ __('Location') }}</span><br>{{ $equipment->location ?: '—' }}</p>
                    <p class="sm:col-span-2"><span class="text-sm text-[color:var(--text-muted)]">{{ __('Description') }}</span><br>{{ $equipment->description ?: '—' }}</p>
                    @if($equipment->invoice_path)<p><a class="text-emerald-700 underline" href="{{ route('equipment.attachments', [$equipment, 'invoice']) }}">{{ __('Download receipt / invoice') }}</a></p>@endif
                </div>
            </div>
        </section>

        <section class="{{ $box }}">
            <h2 class="mb-3 text-lg font-semibold">{{ __('Current quantities by status') }}</h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">@foreach($statuses as $status)<div class="rounded-lg border border-[color:var(--border)] p-3"><p class="text-xs text-[color:var(--text-muted)]">{{ ucfirst(str_replace('_', ' ', $status)) }}</p><p class="text-xl font-semibold">{{ $equipment->{'quantity_'.$status} }}</p></div>@endforeach</div>
        </section>

        @if($admin)
            <section class="{{ $box }}"><h2 class="mb-3 text-lg font-semibold">{{ __('Change equipment status') }}</h2>
                <form method="POST" action="{{ route('equipment.status', $equipment) }}" class="grid gap-3 sm:grid-cols-5">@csrf @method('PATCH')
                    <select name="from_status" required class="{{ $field }}">@foreach($statuses as $status)<option value="{{ $status }}">{{ ucfirst(str_replace('_', ' ', $status)) }} ({{ $equipment->{'quantity_'.$status} }})</option>@endforeach</select>
                    <select name="to_status" required class="{{ $field }}">@foreach($statuses as $status)<option value="{{ $status }}">{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select>
                    <input type="number" name="quantity" min="1" value="1" required class="{{ $field }}" aria-label="{{ __('Quantity') }}">
                    <input name="proceeds" type="number" min="0" step="0.01" class="{{ $field }}" placeholder="{{ __('Sale proceeds (sold)') }}">
                    <button class="rounded-md bg-emerald-700 px-3 py-2 text-sm font-semibold text-white">{{ __('Record status change') }}</button>
                    <textarea name="notes" class="{{ $field }} sm:col-span-5" placeholder="{{ __('Notes') }}"></textarea>
                </form>
            </section>
        @endif

        <section class="{{ $box }}"><h2 class="mb-3 text-lg font-semibold">{{ __('Status history') }}</h2>
            <div class="overflow-x-auto"><table class="w-full min-w-[600px] text-sm"><thead><tr class="border-b border-[color:var(--border)] text-left"><th class="p-2">{{ __('Date') }}</th><th class="p-2">{{ __('Change') }}</th><th class="p-2">{{ __('Quantity') }}</th><th class="p-2">{{ __('By') }}</th><th class="p-2">{{ __('Notes') }}</th></tr></thead><tbody>
                @foreach($equipment->statusHistory as $history)<tr class="border-b border-[color:var(--border)]"><td class="p-2">{{ $history->created_at->format('Y-m-d H:i') }}</td><td class="p-2">{{ ucfirst(str_replace('_', ' ', $history->from_status ?: 'registered')) }} → {{ ucfirst(str_replace('_', ' ', $history->to_status)) }}</td><td class="p-2">{{ $history->quantity }}</td><td class="p-2">{{ $history->changedBy?->name ?: '—' }}</td><td class="p-2">{{ $history->notes }}</td></tr>@endforeach
            </tbody></table></div>
        </section>

        <section class="{{ $box }}"><h2 class="mb-3 text-lg font-semibold">{{ __('Related events and transfers') }}</h2>
            @foreach($events as $item)<p class="border-t border-[color:var(--border)] py-2 text-sm">{{ $item->event?->name }} · {{ __('Issued') }} {{ $item->quantity_issued }} · {{ __('Returned') }} {{ $item->quantity_returned }} · {{ __('Loss / damage') }} {{ $item->quantity_broken + $item->quantity_damaged + $item->quantity_missing + $item->quantity_stolen }}</p>@endforeach
            @foreach($transfers as $transfer)<p class="border-t border-[color:var(--border)] py-2 text-sm">{{ $transfer->from_location }} → {{ $transfer->to_location }} · {{ $transfer->quantity }} · {{ $transfer->status }}</p>@endforeach
        </section>
    </main>
</x-app-layout>
