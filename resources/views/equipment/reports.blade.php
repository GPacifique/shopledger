<x-app-layout>
    <x-slot name="header"><div class="flex items-center justify-between"><div><a class="text-emerald-700" href="{{ route('equipment.index') }}">{{ __('Equipment') }}</a><h1 class="text-xl font-semibold text-[color:var(--text)]">{{ $title }}</h1></div><div class="flex flex-wrap gap-2"><a href="{{ route('equipment.export.csv', request()->query()) }}" class="rounded-lg border border-[color:var(--border)] px-3 py-2 text-sm">{{ __('CSV') }}</a><a href="{{ route('equipment.export.xlsx', request()->query()) }}" class="rounded-lg border border-[color:var(--border)] px-3 py-2 text-sm">{{ __('Excel') }}</a><a href="{{ route('equipment.export.pdf', request()->query()) }}" class="rounded-lg border border-[color:var(--border)] px-3 py-2 text-sm">{{ __('PDF') }}</a><button onclick="window.print()" class="rounded-lg bg-emerald-700 px-3 py-2 text-sm text-white">{{ __('Print') }}</button></div></div></x-slot>
    @php($field = 'mt-1 block w-full rounded-md border border-[color:var(--border)] bg-[color:var(--surface)] px-3 py-2 text-sm text-[color:var(--text)]')
    <main class="mx-auto max-w-7xl space-y-5 px-4 py-6 sm:px-6 lg:px-8">
        <form method="GET" action="{{ route('equipment.reports') }}" class="grid gap-3 rounded-xl border border-[color:var(--border)] bg-[color:var(--surface)] p-5 sm:grid-cols-2 lg:grid-cols-5 print:hidden">
            <label class="text-sm">{{ __('Report type') }}<select name="type" class="{{ $field }}">
                @foreach(['register' => __('Equipment register'), 'inspections' => __('Daily inspections'), 'movements' => __('Equipment movements'), 'damaged' => __('Damaged equipment'), 'missing_stolen' => __('Missing / stolen'), 'events' => __('Event equipment usage'), 'incidents' => __('Incidents and losses'), 'maintenance' => __('Maintenance'), 'financial' => __('Financial impact'), 'disposals' => __('Sales and disposals')] as $value => $label)
                    <option value="{{ $value }}" @selected(request('type', 'register') === $value)>{{ $label }}</option>
                @endforeach
            </select></label>
            <label class="text-sm">{{ __('From') }}<input type="date" name="start_date" value="{{ request('start_date') }}" class="{{ $field }}"></label>
            <label class="text-sm">{{ __('To') }}<input type="date" name="end_date" value="{{ request('end_date') }}" class="{{ $field }}"></label>
            <label class="text-sm">{{ __('Category') }}<input name="category" value="{{ request('category') }}" class="{{ $field }}"></label>
            <label class="text-sm">{{ __('Location') }}<input name="location" value="{{ request('location') }}" class="{{ $field }}"></label>
            <label class="text-sm">{{ __('Status') }}<select name="status" class="{{ $field }}"><option value="">{{ __('Any status') }}</option>@foreach(['available', 'in_use', 'broken', 'damaged', 'stolen', 'missing', 'not_in_use', 'under_repair', 'sold', 'disposed'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
            <button class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white lg:col-span-5 lg:justify-self-start">{{ __('Apply filters') }}</button>
        </form>

        <div class="overflow-x-auto rounded-xl border border-[color:var(--border)] bg-[color:var(--surface)] p-5 print:border-0 print:p-0">
            <h2 class="mb-4 hidden text-lg font-semibold print:block">{{ $title }}</h2>
            <table class="w-full min-w-[850px] text-left text-sm">
                <thead><tr class="border-b border-[color:var(--border)]">@foreach($headings as $heading)<th class="p-2">{{ $heading }}</th>@endforeach</tr></thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr class="border-b border-[color:var(--border)]">@foreach($row as $cell)<td class="p-2">{{ $cell }}</td>@endforeach</tr>
                    @empty
                        <tr><td class="p-5 text-center text-[color:var(--text-muted)]" colspan="{{ count($headings) }}">{{ __('No report records match those filters.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </main>
</x-app-layout>
