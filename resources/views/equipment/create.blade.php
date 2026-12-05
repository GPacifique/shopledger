<x-app-layout>
    <x-slot name="header"><div class="flex items-center gap-3"><a class="text-emerald-700" href="{{ route('equipment.index') }}">{{ __('Equipment') }}</a><h1 class="text-xl font-semibold text-[color:var(--text)]">{{ __('Register equipment') }}</h1></div></x-slot>
    @php($field = 'mt-1 block w-full rounded-md border border-[color:var(--border)] bg-[color:var(--surface)] px-3 py-2 text-sm text-[color:var(--text)]')
    <main class="mx-auto max-w-4xl px-4 py-6 sm:px-6 lg:px-8">
        @if($errors->any())<div class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-800"><ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ route('equipment.store') }}" enctype="multipart/form-data" class="grid gap-5 rounded-xl border border-[color:var(--border)] bg-[color:var(--surface)] p-5 sm:grid-cols-2 sm:p-7">@csrf
            <label class="text-sm font-medium sm:col-span-2">{{ __('Equipment name') }}<input required name="name" value="{{ old('name') }}" class="{{ $field }}"></label>
            <label class="text-sm font-medium">{{ __('Category') }}<input required name="category" value="{{ old('category') }}" placeholder="{{ __('Furniture, kitchen, electronics…') }}" class="{{ $field }}"></label>
            <label class="text-sm font-medium">{{ __('Subcategory') }}<input name="subcategory" value="{{ old('subcategory') }}" class="{{ $field }}"></label>
            <label class="text-sm font-medium">{{ __('Tracking') }}<select name="tracking_type" class="{{ $field }}"><option value="bulk">{{ __('Bulk quantities') }}</option><option value="individual" @selected(old('tracking_type') === 'individual')>{{ __('Individual asset') }}</option></select></label>
            <label class="text-sm font-medium">{{ __('Quantity') }}<input required type="number" min="1" name="quantity_owned" value="{{ old('quantity_owned', 1) }}" class="{{ $field }}"><span class="text-xs text-[color:var(--text-muted)]">{{ __('For individual tracking, register one unit per asset.') }}</span></label>
            <label class="text-sm font-medium">{{ __('Unit purchase price') }}<input required type="number" min="0" step="0.01" name="unit_purchase_price" value="{{ old('unit_purchase_price', 0) }}" class="{{ $field }}"></label>
            <label class="text-sm font-medium">{{ __('Purchase date') }}<input type="date" name="purchase_date" value="{{ old('purchase_date') }}" class="{{ $field }}"></label>
            <label class="text-sm font-medium">{{ __('Supplier') }}<select name="supplier_id" class="{{ $field }}"><option value="">{{ __('Select supplier') }}</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>@endforeach</select></label>
            <label class="text-sm font-medium">{{ __('Department / location') }}<input name="location" value="{{ old('location') }}" class="{{ $field }}"></label>
            <label class="text-sm font-medium">{{ __('Serial number') }}<input name="serial_number" value="{{ old('serial_number') }}" class="{{ $field }}"></label>
            <label class="text-sm font-medium">{{ __('Asset code') }}<input name="asset_code" value="{{ old('asset_code') }}" class="{{ $field }}"></label>
            <label class="text-sm font-medium">{{ __('Current condition') }}<input name="condition" value="{{ old('condition') }}" placeholder="{{ __('New, good, fair…') }}" class="{{ $field }}"></label>
            <label class="text-sm font-medium">{{ __('Equipment photo') }}<input type="file" accept="image/*" name="image" class="{{ $field }}"></label>
            <label class="text-sm font-medium">{{ __('Receipt / invoice') }}<input type="file" accept=".pdf,.jpg,.jpeg,.png" name="invoice" class="{{ $field }}"></label>
            <label class="text-sm font-medium sm:col-span-2">{{ __('Description') }}<textarea name="description" rows="3" class="{{ $field }}">{{ old('description') }}</textarea></label>
            <div class="flex justify-end gap-3 sm:col-span-2"><a href="{{ route('equipment.index') }}" class="rounded-md border border-[color:var(--border)] px-4 py-2 text-sm">{{ __('Cancel') }}</a><button class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">{{ __('Register asset') }}</button></div>
        </form>
    </main>
</x-app-layout>
