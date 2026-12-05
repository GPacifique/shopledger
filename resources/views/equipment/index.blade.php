<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-[color:var(--text)]">{{ __('Equipment & Assets') }}</h1>
                <p class="mt-1 text-sm text-[color:var(--text-muted)]">{{ __('Track assets, inspections, event issues, incidents and maintenance.') }}</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('equipment.reports') }}" class="rounded-lg border border-[color:var(--border)] px-4 py-2 text-sm font-medium">{{ __('Reports') }}</a>
                @if(in_array(auth()->user()->role, ['shop_admin', 'business_owner', 'manager'], true))
                    <a href="{{ route('equipment.create') }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">{{ __('Register equipment') }}</a>
                @endif
            </div>
        </div>
    </x-slot>

    @php
        $admin = in_array(auth()->user()->role, ['shop_admin', 'business_owner', 'manager'], true);
        $statuses = ['available', 'in_use', 'broken', 'damaged', 'stolen', 'missing', 'not_in_use', 'under_repair', 'sold', 'disposed'];
        $statusLabels = ['available' => __('Available'), 'in_use' => __('In Use'), 'broken' => __('Broken'), 'damaged' => __('Damaged'), 'stolen' => __('Stolen'), 'missing' => __('Missing'), 'not_in_use' => __('Not in Use'), 'under_repair' => __('Under Repair'), 'sold' => __('Sold'), 'disposed' => __('Disposed')];
        $box = 'rounded-xl border border-[color:var(--border)] bg-[color:var(--surface)] p-5 shadow-sm';
        $field = 'mt-1 block w-full rounded-md border border-[color:var(--border)] bg-[color:var(--surface)] px-3 py-2 text-sm text-[color:var(--text)]';
        $btn = 'rounded-md bg-emerald-700 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-800';
    @endphp

    <main class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        @if(session('success'))<div class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="rounded-lg bg-red-50 p-3 text-sm text-red-800"><ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

        <section class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
            @foreach([
                [__('Asset records'), $summary['assets']],
                [__('Units registered'), $summary['owned']],
                [__('Available'), $summary['available']],
                [__('In use / on loan'), $summary['in_use']],
                [__('Broken / damaged'), $summary['broken'] + $summary['damaged']],
                [__('Missing / stolen'), $summary['missing'] + $summary['stolen']],
                [__('Under repair'), $summary['under_repair']],
                [__('Purchase value'), number_format($summary['purchase_value'], 2)],
                [__('Recorded loss value'), number_format($summary['loss_value'], 2)],
            ] as [$label, $value])
                <div class="{{ $box }}"><p class="text-sm text-[color:var(--text-muted)]">{{ $label }}</p><p class="mt-2 text-2xl font-semibold text-[color:var(--text)]">{{ $value }}</p></div>
            @endforeach
        </section>

        <section class="{{ $box }}">
            <form method="GET" action="{{ route('equipment.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <label class="text-sm">{{ __('Category') }}<input class="{{ $field }}" name="category" value="{{ request('category') }}"></label>
                <label class="text-sm">{{ __('Location / department') }}<input class="{{ $field }}" name="location" value="{{ request('location') }}"></label>
                <label class="text-sm">{{ __('Status') }}<select class="{{ $field }}" name="status"><option value="">{{ __('All statuses') }}</option>@foreach($statuses as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ $statusLabels[$status] }}</option>@endforeach</select></label>
                <label class="text-sm">{{ __('Purchased from') }}<input class="{{ $field }}" type="date" name="start_date" value="{{ request('start_date') }}"></label>
                <label class="text-sm">{{ __('Purchased to') }}<input class="{{ $field }}" type="date" name="end_date" value="{{ request('end_date') }}"></label>
                <div class="flex gap-2 sm:col-span-2 lg:col-span-5"><button class="{{ $btn }}">{{ __('Filter') }}</button><a class="rounded-md border border-[color:var(--border)] px-3 py-2 text-sm" href="{{ route('equipment.index') }}">{{ __('Clear') }}</a></div>
            </form>
        </section>

        <section class="{{ $box }}">
            <div class="mb-4 flex items-center justify-between"><h2 class="text-lg font-semibold">{{ __('Equipment register') }}</h2><a class="text-sm font-medium text-emerald-700" href="{{ route('equipment.export.csv', request()->query()) }}">{{ __('Download CSV') }}</a></div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left text-sm">
                    <thead class="border-b border-[color:var(--border)] text-[color:var(--text-muted)]"><tr><th class="p-2">{{ __('Equipment') }}</th><th class="p-2">{{ __('Category') }}</th><th class="p-2">{{ __('Code / serial') }}</th><th class="p-2">{{ __('Owned') }}</th><th class="p-2">{{ __('Available') }}</th><th class="p-2">{{ __('Location') }}</th><th class="p-2"></th></tr></thead>
                    <tbody class="divide-y divide-[color:var(--border)]">
                        @forelse($assets as $asset)
                            <tr><td class="p-2 font-medium">{{ $asset->name }}</td><td class="p-2">{{ $asset->category }}{{ $asset->subcategory ? ' / '.$asset->subcategory : '' }}</td><td class="p-2">{{ $asset->asset_code ?: $asset->serial_number ?: '—' }}</td><td class="p-2">{{ $asset->quantity_owned }}</td><td class="p-2">{{ $asset->quantity_available }}</td><td class="p-2">{{ $asset->location ?: '—' }}</td><td class="p-2"><a class="font-medium text-emerald-700" href="{{ route('equipment.show', $asset) }}">{{ __('View') }}</a></td></tr>
                        @empty
                            <tr><td colspan="7" class="p-6 text-center text-[color:var(--text-muted)]">{{ __('No equipment is registered yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $assets->links() }}</div>
        </section>

        @if($admin)
            <section class="grid gap-6 lg:grid-cols-2">
                <details class="{{ $box }}"><summary class="cursor-pointer font-semibold">{{ __('Create event') }}</summary>
                    <form method="POST" enctype="multipart/form-data" action="{{ route('equipment.events.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2">@csrf
                        <label class="text-sm">{{ __('Event name') }}<input required name="name" class="{{ $field }}"></label>
                        <label class="text-sm">{{ __('Type') }}<input required name="event_type" placeholder="Wedding, catering…" class="{{ $field }}"></label>
                        <label class="text-sm">{{ __('Venue') }}<input name="venue" class="{{ $field }}"></label>
                        <label class="text-sm">{{ __('Starts') }}<input required type="datetime-local" name="starts_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="{{ $field }}"></label>
                        <label class="text-sm">{{ __('Ends') }}<input type="datetime-local" name="ends_at" class="{{ $field }}"></label>
                        <label class="text-sm">{{ __('Supporting evidence') }}<input type="file" name="evidence" accept=".jpg,.jpeg,.png,.pdf" class="{{ $field }}"></label>
                        <label class="text-sm sm:col-span-2">{{ __('Notes') }}<textarea name="notes" class="{{ $field }}"></textarea></label>
                        <button class="{{ $btn }} sm:col-span-2">{{ __('Create event') }}</button>
                    </form>
                </details>

                <details class="{{ $box }}"><summary class="cursor-pointer font-semibold">{{ __('Start maintenance / repair') }}</summary>
                    <form method="POST" action="{{ route('equipment.maintenance.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2">@csrf
                        <label class="text-sm sm:col-span-2">{{ __('Equipment') }}<select required name="equipment_asset_id" class="{{ $field }}">@foreach($assetOptions as $asset)<option value="{{ $asset->id }}">{{ $asset->name }} (broken {{ $asset->quantity_broken }}, damaged {{ $asset->quantity_damaged }})</option>@endforeach</select></label>
                        <label class="text-sm">{{ __('Repair from status') }}<select name="source_status" class="{{ $field }}"><option value="broken">{{ __('Broken') }}</option><option value="damaged">{{ __('Damaged') }}</option></select></label>
                        <label class="text-sm">{{ __('Quantity') }}<input required type="number" min="1" name="quantity" value="1" class="{{ $field }}"></label>
                        <label class="text-sm">{{ __('Repair provider') }}<input name="repair_provider" class="{{ $field }}"></label>
                        <label class="text-sm">{{ __('Started at') }}<input required type="datetime-local" name="started_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="{{ $field }}"></label>
                        <label class="text-sm">{{ __('Cost') }}<input required type="number" min="0" step="0.01" name="cost" value="0" class="{{ $field }}"></label>
                        <label class="text-sm">{{ __('Cost payment status') }}<select name="cost_status" class="{{ $field }}"><option value="unpaid">{{ __('Unpaid') }}</option><option value="paid">{{ __('Paid') }}</option></select></label>
                        <label class="text-sm sm:col-span-2">{{ __('Issue description') }}<textarea required name="description" class="{{ $field }}"></textarea></label>
                        <button class="{{ $btn }} sm:col-span-2">{{ __('Record repair') }}</button>
                    </form>
                </details>
            </section>
        @endif

        <section class="{{ $box }}">
            <h2 class="mb-4 text-lg font-semibold">{{ __('Daily inspection') }}</h2>
            @if($assetOptions->isEmpty())
                <p class="text-sm text-[color:var(--text-muted)]">{{ __('Register equipment before submitting an inspection.') }}</p>
            @else
                <form method="POST" enctype="multipart/form-data" action="{{ route('equipment.inspections.store') }}" class="space-y-4">@csrf
                    <div class="grid gap-3 sm:grid-cols-3">
                        <label class="text-sm">{{ __('Inspection') }}<select name="inspection_type" class="{{ $field }}"><option value="opening">{{ __('Opening') }}</option><option value="closing">{{ __('Closing') }}</option></select></label>
                        <label class="text-sm">{{ __('Inspected at') }}<input type="datetime-local" required name="inspected_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="{{ $field }}"></label>
                        <label class="text-sm">{{ __('Evidence photo') }}<input type="file" accept="image/*" name="photo" class="{{ $field }}"></label>
                    </div>
                    <div class="overflow-x-auto"><table class="w-full min-w-[900px] text-left text-sm">
                        <thead class="border-b border-[color:var(--border)]"><tr><th class="p-2">{{ __('Equipment') }}</th><th class="p-2">{{ __('Expected') }}</th><th class="p-2">{{ __('Available') }}</th><th class="p-2">{{ __('Broken') }}</th><th class="p-2">{{ __('Damaged') }}</th><th class="p-2">{{ __('Missing') }}</th><th class="p-2">{{ __('Stolen') }}</th><th class="p-2">{{ __('Condition / notes') }}</th></tr></thead>
                        <tbody>@foreach($assetOptions as $index => $asset)
                            <tr class="border-b border-[color:var(--border)]">
                                <td class="p-2">{{ $asset->name }}<input type="hidden" name="items[{{ $index }}][equipment_asset_id]" value="{{ $asset->id }}"></td>
                                <td class="p-2">{{ $asset->quantity_available }}</td>
                                <td class="p-2"><input class="{{ $field }} w-20" type="number" min="0" name="items[{{ $index }}][actual_available]" value="{{ $asset->quantity_available }}" required></td>
                                @foreach(['broken_quantity' => 'quantity_broken', 'damaged_quantity' => 'quantity_damaged', 'missing_quantity' => 'quantity_missing', 'stolen_quantity' => 'quantity_stolen'] as $input => $column)
                                    <td class="p-2"><input class="{{ $field }} w-20" type="number" min="0" name="items[{{ $index }}][{{ $input }}]" value="0"></td>
                                @endforeach
                                <td class="p-2"><input class="{{ $field }} min-w-40" name="items[{{ $index }}][condition]" placeholder="{{ __('Condition') }}"><input class="{{ $field }} min-w-40" name="items[{{ $index }}][notes]" placeholder="{{ __('Notes') }}"></td>
                            </tr>
                        @endforeach</tbody>
                    </table></div>
                    <label class="block text-sm">{{ __('Inspection notes') }}<textarea name="notes" class="{{ $field }}"></textarea></label>
                    <button class="{{ $btn }}">{{ __('Submit inspection') }}</button>
                </form>
            @endif
        </section>

        @if($admin)
            <section class="{{ $box }}">
                <h2 class="mb-4 text-lg font-semibold">{{ __('Events and equipment issue / return') }}</h2>
                <div class="space-y-4">
                    @forelse($events as $event)
                        <article class="rounded-lg border border-[color:var(--border)] p-4">
                            <div class="flex flex-wrap justify-between gap-2"><div><h3 class="font-semibold">{{ $event->name }} <span class="text-xs font-normal text-[color:var(--text-muted)]">({{ $event->status }})</span></h3><p class="text-sm text-[color:var(--text-muted)]">{{ $event->event_type }} · {{ $event->venue }} · {{ $event->starts_at->format('Y-m-d H:i') }} @if($event->evidence_path)· <a class="text-emerald-700 underline" href="{{ route('equipment.events.evidence', $event) }}">{{ __('Evidence') }}</a>@endif</p></div></div>
                            <form method="POST" action="{{ route('equipment.events.issue', $event) }}" class="mt-3 grid gap-2 sm:grid-cols-4">@csrf
                                <select required name="equipment_asset_id" class="{{ $field }} sm:col-span-2">@foreach($assetOptions as $asset)<option value="{{ $asset->id }}">{{ $asset->name }} (available {{ $asset->quantity_available }})</option>@endforeach</select>
                                <input required type="number" min="1" name="quantity" value="1" class="{{ $field }}">
                                <button class="{{ $btn }}">{{ __('Issue equipment') }}</button>
                            </form>
                            @foreach($event->items as $item)
                                @php($openQty = $item->quantity_issued - $item->quantity_returned - $item->quantity_broken - $item->quantity_damaged - $item->quantity_missing - $item->quantity_stolen)
                                <div class="mt-3 border-t border-[color:var(--border)] pt-3">
                                    <p class="text-sm font-medium">{{ $item->equipment?->name }} — {{ __('Outstanding') }}: {{ $openQty }} @if($item->evidence_path)· <a class="text-emerald-700 underline" href="{{ route('equipment.events.items.evidence', [$event, $item]) }}">{{ __('Evidence') }}</a>@endif</p>
                                    @if($openQty > 0)
                                        <form method="POST" enctype="multipart/form-data" action="{{ route('equipment.events.return', [$event, $item]) }}" class="mt-2 grid gap-2 sm:grid-cols-5">@csrf
                                            @foreach(['quantity_returned' => __('Good'), 'quantity_broken' => __('Broken'), 'quantity_damaged' => __('Damaged'), 'quantity_missing' => __('Missing'), 'quantity_stolen' => __('Stolen')] as $name => $label)
                                                <label class="text-xs">{{ $label }}<input type="number" min="0" name="{{ $name }}" value="0" class="{{ $field }}"></label>
                                            @endforeach
                                            <input name="notes" placeholder="{{ __('Notes') }}" class="{{ $field }} sm:col-span-3"><input type="file" name="evidence" accept=".jpg,.jpeg,.png,.pdf" class="{{ $field }}">
                                            <button class="{{ $btn }}">{{ __('Record return') }}</button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </article>
                    @empty
                        <p class="text-sm text-[color:var(--text-muted)]">{{ __('No planned or active events.') }}</p>
                    @endforelse
                </div>
            </section>

            <section class="grid gap-6 lg:grid-cols-2">
                <div class="{{ $box }}">
                    <h2 class="mb-4 text-lg font-semibold">{{ __('Equipment incident') }}</h2>
                    <form method="POST" enctype="multipart/form-data" action="{{ route('equipment.incidents.store') }}" class="grid gap-3 sm:grid-cols-2">@csrf
                        <label class="text-sm sm:col-span-2">{{ __('Equipment') }}<select name="equipment_asset_id" required class="{{ $field }}">@foreach($assetOptions as $asset)<option value="{{ $asset->id }}">{{ $asset->name }}</option>@endforeach</select></label>
                        <label class="text-sm">{{ __('Category') }}<select name="category" class="{{ $field }}"><option value="breakage">Breakage</option><option value="damage">Damage</option><option value="loss">Loss</option><option value="theft">Theft</option><option value="shortage">Shortage</option></select></label>
                        <label class="text-sm">{{ __('Affected status') }}<select name="resulting_status" class="{{ $field }}"><option value="broken">Broken</option><option value="damaged">Damaged</option><option value="missing">Missing</option><option value="stolen">Stolen</option></select></label>
                        <label class="text-sm">{{ __('Currently in') }}<select name="source_status" class="{{ $field }}"><option value="available">Available</option><option value="in_use">In use / event</option></select></label>
                        <label class="text-sm">{{ __('Quantity') }}<input required type="number" min="1" name="quantity" value="1" class="{{ $field }}"></label>
                        <label class="text-sm">{{ __('Occurred at') }}<input required type="datetime-local" name="occurred_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="{{ $field }}"></label>
                        <label class="text-sm">{{ __('Estimated loss') }}<input required type="number" min="0" step="0.01" name="estimated_loss" value="0" class="{{ $field }}"></label>
                        <label class="text-sm">{{ __('Department') }}<input name="department" class="{{ $field }}"></label>
                        <label class="text-sm">{{ __('Evidence') }}<input type="file" name="evidence" class="{{ $field }}"></label>
                        <label class="text-sm sm:col-span-2">{{ __('Description') }}<textarea required name="description" class="{{ $field }}"></textarea></label>
                        <button class="{{ $btn }} sm:col-span-2">{{ __('Report incident') }}</button>
                    </form>
                </div>

                <div class="{{ $box }}">
                    <h2 class="mb-4 text-lg font-semibold">{{ __('Transfer equipment') }}</h2>
                    <form method="POST" action="{{ route('equipment.transfers.store') }}" class="grid gap-3 sm:grid-cols-2">@csrf
                        <label class="text-sm sm:col-span-2">{{ __('Equipment') }}<select name="equipment_asset_id" class="{{ $field }}">@foreach($assetOptions as $asset)<option value="{{ $asset->id }}">{{ $asset->name }} (available {{ $asset->quantity_available }})</option>@endforeach</select></label>
                        <label class="text-sm">{{ __('From') }}<input required name="from_location" class="{{ $field }}"></label>
                        <label class="text-sm">{{ __('To') }}<input required name="to_location" class="{{ $field }}"></label>
                        <label class="text-sm">{{ __('Quantity') }}<input required type="number" min="1" name="quantity" value="1" class="{{ $field }}"></label>
                        <label class="text-sm">{{ __('Sent at') }}<input required type="datetime-local" name="sent_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="{{ $field }}"></label>
                        <button class="{{ $btn }} sm:col-span-2">{{ __('Send transfer') }}</button>
                    </form>
                </div>
            </section>

            <section class="grid gap-6 lg:grid-cols-2">
                <div class="{{ $box }}"><h2 class="mb-3 text-lg font-semibold">{{ __('Pending incident approvals') }}</h2>
                    @forelse($pendingIncidents as $incident)
                        <div class="border-t border-[color:var(--border)] py-3"><p class="font-medium">{{ $incident->reference }} — {{ $incident->equipment?->name }} ({{ $incident->quantity }} {{ $incident->resulting_status }})</p><p class="text-sm text-[color:var(--text-muted)]">{{ $incident->description }} · {{ number_format($incident->estimated_loss, 2) }} @if($incident->evidence_path)· <a class="text-emerald-700 underline" href="{{ route('equipment.incidents.evidence', $incident) }}">{{ __('Evidence') }}</a>@endif</p>
                            <div class="mt-2 flex gap-2">@foreach(['approved' => __('Approve'), 'rejected' => __('Reject')] as $decision => $label)<form method="POST" action="{{ route('equipment.incidents.review', $incident) }}">@csrf @method('PATCH')<input type="hidden" name="decision" value="{{ $decision }}"><button class="{{ $btn }}">{{ $label }}</button></form>@endforeach</div>
                        </div>
                    @empty<p class="text-sm text-[color:var(--text-muted)]">{{ __('No incidents await approval.') }}</p>@endforelse
                </div>
                <div class="{{ $box }}"><h2 class="mb-3 text-lg font-semibold">{{ __('In-transit transfers') }}</h2>
                    @forelse($transfers as $transfer)
                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-[color:var(--border)] py-3"><p class="text-sm">{{ $transfer->equipment?->name }} × {{ $transfer->quantity }} · {{ $transfer->from_location }} → {{ $transfer->to_location }}</p><form method="POST" action="{{ route('equipment.transfers.receive', $transfer) }}">@csrf @method('PATCH')<button class="{{ $btn }}">{{ __('Confirm receipt') }}</button></form></div>
                    @empty<p class="text-sm text-[color:var(--text-muted)]">{{ __('No equipment is in transit.') }}</p>@endforelse
                </div>
            </section>

            <section class="{{ $box }}"><h2 class="mb-3 text-lg font-semibold">{{ __('Open maintenance') }}</h2>
                @forelse($maintenance as $record)
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[color:var(--border)] py-3"><p class="text-sm">{{ $record->equipment?->name }} × {{ $record->quantity }} · {{ $record->repair_provider ?: __('No provider') }} · {{ number_format($record->cost, 2) }}</p>
                        <form method="POST" action="{{ route('equipment.maintenance.complete', $record) }}" class="flex flex-wrap gap-2">@csrf @method('PATCH')<select name="result_status" class="{{ $field }} w-auto"><option value="available">{{ __('Available') }}</option><option value="broken">{{ __('Still broken') }}</option><option value="damaged">{{ __('Still damaged') }}</option><option value="not_in_use">{{ __('Not in use') }}</option></select><input name="resolution" required placeholder="{{ __('Repair resolution') }}" class="{{ $field }} w-auto"><button class="{{ $btn }}">{{ __('Complete') }}</button></form>
                    </div>
                @empty<p class="text-sm text-[color:var(--text-muted)]">{{ __('No open repairs.') }}</p>@endforelse
            </section>
        @endif

        @if(!$admin)
            <section class="{{ $box }}">
                <h2 class="mb-4 text-lg font-semibold">{{ __('Report an equipment incident') }}</h2>
                <form method="POST" enctype="multipart/form-data" action="{{ route('equipment.incidents.store') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">@csrf
                    <label class="text-sm sm:col-span-2">{{ __('Equipment') }}<select name="equipment_asset_id" required class="{{ $field }}">@foreach($assetOptions as $asset)<option value="{{ $asset->id }}">{{ $asset->name }}</option>@endforeach</select></label>
                    <label class="text-sm">{{ __('Category') }}<select name="category" class="{{ $field }}"><option value="breakage">Breakage</option><option value="damage">Damage</option><option value="loss">Loss</option><option value="theft">Theft</option><option value="shortage">Shortage</option></select></label>
                    <label class="text-sm">{{ __('Affected status') }}<select name="resulting_status" class="{{ $field }}"><option value="broken">Broken</option><option value="damaged">Damaged</option><option value="missing">Missing</option><option value="stolen">Stolen</option></select></label>
                    <label class="text-sm">{{ __('Currently in') }}<select name="source_status" class="{{ $field }}"><option value="available">Available</option><option value="in_use">In use / event</option></select></label>
                    <label class="text-sm">{{ __('Quantity') }}<input required type="number" min="1" name="quantity" value="1" class="{{ $field }}"></label>
                    <label class="text-sm">{{ __('Occurred at') }}<input required type="datetime-local" name="occurred_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="{{ $field }}"></label>
                    <label class="text-sm">{{ __('Estimated loss') }}<input required type="number" min="0" step="0.01" name="estimated_loss" value="0" class="{{ $field }}"></label>
                    <label class="text-sm">{{ __('Department') }}<input name="department" class="{{ $field }}"></label>
                    <label class="text-sm">{{ __('Evidence') }}<input type="file" name="evidence" accept=".jpg,.jpeg,.png,.pdf" class="{{ $field }}"></label>
                    <label class="text-sm sm:col-span-2 lg:col-span-4">{{ __('Description') }}<textarea required name="description" class="{{ $field }}"></textarea></label>
                    <button class="{{ $btn }} sm:col-span-2 lg:col-span-4">{{ __('Report incident') }}</button>
                </form>
            </section>
        @endif

        <section class="grid gap-6 lg:grid-cols-2">
            <div class="{{ $box }}"><h2 class="mb-3 text-lg font-semibold">{{ __('Recent incidents') }}</h2>
                @forelse($recentIncidents as $incident)<p class="border-t border-[color:var(--border)] py-2 text-sm"><a class="font-medium text-emerald-700" href="{{ route('equipment.show', $incident->equipment) }}">{{ $incident->reference }}</a> · {{ $incident->category }} · {{ $incident->quantity }} · {{ $incident->approval_status }}</p>@empty<p class="text-sm text-[color:var(--text-muted)]">{{ __('No incidents recorded.') }}</p>@endforelse
            </div>
            <div class="{{ $box }}"><h2 class="mb-3 text-lg font-semibold">{{ __('Recent status history') }}</h2>
                @forelse($recentMovements as $movement)<p class="border-t border-[color:var(--border)] py-2 text-sm">{{ $movement->equipment?->name }} · {{ $movement->quantity }}: {{ $statusLabels[$movement->from_status] ?? __('New') }} → {{ $statusLabels[$movement->to_status] ?? $movement->to_status }} <span class="text-[color:var(--text-muted)]">{{ $movement->created_at->format('Y-m-d H:i') }}</span></p>@empty<p class="text-sm text-[color:var(--text-muted)]">{{ __('No status changes recorded.') }}</p>@endforelse
            </div>
        </section>

        <section class="{{ $box }}"><h2 class="mb-3 text-lg font-semibold">{{ __('Recent inspections') }}</h2>
            @forelse($inspections as $inspection)
                <div class="flex flex-wrap justify-between gap-2 border-t border-[color:var(--border)] py-2 text-sm"><span>{{ ucfirst($inspection->inspection_type) }} · {{ $inspection->inspected_at->format('Y-m-d H:i') }}</span><span>{{ __('Discrepancies') }}: {{ $inspection->items->sum(fn ($row) => abs($row->discrepancy)) }}</span></div>
            @empty<p class="text-sm text-[color:var(--text-muted)]">{{ __('No daily inspections submitted.') }}</p>@endforelse
        </section>
    </main>
</x-app-layout>
