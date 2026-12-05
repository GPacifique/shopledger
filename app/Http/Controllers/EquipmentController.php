<?php

namespace App\Http\Controllers;

use App\Exports\EquipmentReportExport;
use App\Models\EquipmentAsset;
use App\Models\EquipmentEvent;
use App\Models\EquipmentEventItem;
use App\Models\EquipmentFinancialTransaction;
use App\Models\EquipmentIncident;
use App\Models\EquipmentInspection;
use App\Models\EquipmentInspectionItem;
use App\Models\EquipmentMaintenanceRecord;
use App\Models\EquipmentStatusHistory;
use App\Models\EquipmentTransfer;
use App\Models\Expense;
use App\Models\Supplier;
use App\Services\EquipmentInventoryService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class EquipmentController extends Controller
{
    public function __construct(private readonly EquipmentInventoryService $inventory) {}

    public function index(Request $request)
    {
        $shopId = $this->shopId();
        $assets = $this->assetQuery($request)
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();
        $assetOptions = EquipmentAsset::orderBy('name')->get();

        $summary = [
            'assets' => EquipmentAsset::count(),
            'owned' => (int) EquipmentAsset::sum('quantity_owned'),
            'available' => (int) EquipmentAsset::sum('quantity_available'),
            'in_use' => (int) EquipmentAsset::sum('quantity_in_use'),
            'damaged' => (int) EquipmentAsset::sum('quantity_damaged'),
            'broken' => (int) EquipmentAsset::sum('quantity_broken'),
            'missing' => (int) EquipmentAsset::sum('quantity_missing'),
            'stolen' => (int) EquipmentAsset::sum('quantity_stolen'),
            'under_repair' => (int) EquipmentAsset::sum('quantity_under_repair'),
            'purchase_value' => (float) EquipmentFinancialTransaction::where('transaction_type', 'purchase')->sum('amount'),
            'loss_value' => (float) EquipmentFinancialTransaction::where('transaction_type', 'loss')->sum('amount'),
        ];

        $recentIncidents = EquipmentIncident::with(['equipment', 'event'])
            ->latest('occurred_at')->limit(6)->get();
        $recentMovements = EquipmentStatusHistory::with('equipment')
            ->latest()->limit(8)->get();
        $inspections = EquipmentInspection::with('items')
            ->latest('inspected_at')->limit(5)->get();
        $events = EquipmentEvent::with(['items.equipment'])
            ->whereIn('status', ['planned', 'active'])->latest('starts_at')->limit(10)->get();
        $pendingIncidents = EquipmentIncident::with('equipment')
            ->where('approval_status', 'pending')->latest('occurred_at')->limit(10)->get();
        $transfers = EquipmentTransfer::with('equipment')
            ->where('status', 'in_transit')->latest('sent_at')->limit(10)->get();
        $maintenance = EquipmentMaintenanceRecord::with('equipment')
            ->where('status', 'in_progress')->latest('started_at')->limit(10)->get();

        return view('equipment.index', compact('assets', 'assetOptions', 'summary', 'recentIncidents', 'recentMovements', 'inspections', 'events', 'pendingIncidents', 'transfers', 'maintenance'));
    }

    public function create()
    {
        $this->assertManager();
        $suppliers = Supplier::query()->orderBy('name')->get();

        return view('equipment.create', compact('suppliers'));
    }

    public function store(Request $request)
    {
        $this->assertManager();
        $shopId = $this->shopId();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'category' => ['required', 'string', 'max:120'],
            'subcategory' => ['nullable', 'string', 'max:120'],
            'tracking_type' => ['required', Rule::in(['individual', 'bulk'])],
            'asset_code' => ['nullable', 'string', 'max:120', Rule::unique('equipment_assets')->where('shop_id', $shopId)],
            'serial_number' => ['nullable', 'string', 'max:120', Rule::unique('equipment_assets')->where('shop_id', $shopId)],
            'quantity_owned' => ['required', 'integer', 'min:1'],
            'unit_purchase_price' => ['required', 'numeric', 'min:0'],
            'purchase_date' => ['nullable', 'date'],
            'supplier_id' => ['nullable', Rule::exists('suppliers', 'id')->where('shop_id', $shopId)],
            'location' => ['nullable', 'string', 'max:255'],
            'condition' => ['nullable', 'string', 'max:120'],
            'image' => ['nullable', 'image', 'max:5120'],
            'invoice' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);
        if ($validated['tracking_type'] === 'individual' && (int) $validated['quantity_owned'] !== 1) {
            throw ValidationException::withMessages(['quantity_owned' => 'Individually tracked equipment must be registered one asset at a time.']);
        }

        $validated['image_path'] = $request->file('image')?->store("equipment/{$shopId}/images", 'public');
        $validated['invoice_path'] = $request->file('invoice')?->store("equipment/{$shopId}/invoices", 'public');
        unset($validated['image'], $validated['invoice']);

        $equipment = $this->inventory->register($validated, $request->user());

        return redirect()->route('equipment.show', $equipment)->with('success', 'Equipment registered.');
    }

    public function show(EquipmentAsset $equipment)
    {
        $equipment->load([
            'statusHistory.changedBy',
            'incidents.reporter',
            'maintenanceRecords.creator',
        ]);
        $events = EquipmentEventItem::with('event')
            ->where('equipment_asset_id', $equipment->id)
            ->latest()->limit(10)->get();
        $transfers = EquipmentTransfer::where('equipment_asset_id', $equipment->id)->latest()->limit(10)->get();

        return view('equipment.show', compact('equipment', 'events', 'transfers'));
    }

    public function downloadAttachment(EquipmentAsset $equipment, string $kind)
    {
        abort_unless(in_array($kind, ['image', 'invoice'], true), 404);
        $path = $kind === 'image' ? $equipment->image_path : $equipment->invoice_path;
        abort_unless($path && Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path);
    }

    public function downloadIncidentEvidence(EquipmentIncident $incident)
    {
        abort_unless($incident->evidence_path && Storage::disk('public')->exists($incident->evidence_path), 404);

        return Storage::disk('public')->download($incident->evidence_path);
    }

    public function downloadEventEvidence(EquipmentEvent $event)
    {
        abort_unless($event->evidence_path && Storage::disk('public')->exists($event->evidence_path), 404);

        return Storage::disk('public')->download($event->evidence_path);
    }

    public function downloadEventItemEvidence(EquipmentEvent $event, EquipmentEventItem $item)
    {
        abort_unless((int) $item->equipment_event_id === (int) $event->id, 404);
        abort_unless($item->evidence_path && Storage::disk('public')->exists($item->evidence_path), 404);

        return Storage::disk('public')->download($item->evidence_path);
    }

    public function changeStatus(Request $request, EquipmentAsset $equipment)
    {
        $this->assertManager();
        $validated = $request->validate([
            'from_status' => ['required', Rule::in(EquipmentInventoryService::STATUSES)],
            'to_status' => ['required', Rule::in(EquipmentInventoryService::STATUSES)],
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'proceeds' => ['nullable', 'numeric', 'min:0'],
        ]);
        if ($validated['to_status'] === 'sold' && (float) ($validated['proceeds'] ?? 0) <= 0) {
            throw ValidationException::withMessages(['proceeds' => 'Enter the sale proceeds to record an equipment sale.']);
        }
        if ($validated['to_status'] !== 'sold' && (float) ($validated['proceeds'] ?? 0) > 0) {
            throw ValidationException::withMessages(['proceeds' => 'Sale proceeds can only be recorded when equipment is sold.']);
        }

        $this->inventory->transition(
            $equipment,
            $validated['from_status'],
            $validated['to_status'],
            $validated['quantity'],
            $request->user(),
            null,
            null,
            $validated['notes'] ?? null,
            isset($validated['proceeds']) ? (float) $validated['proceeds'] : null,
        );

        return back()->with('success', 'Equipment status updated and history recorded.');
    }

    public function storeInspection(Request $request)
    {
        $shopId = $this->shopId();
        $validated = $request->validate([
            'inspection_type' => ['required', Rule::in(['opening', 'closing'])],
            'inspected_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'max:5120'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.equipment_asset_id' => ['required', Rule::exists('equipment_assets', 'id')->where('shop_id', $shopId)],
            'items.*.actual_available' => ['required', 'integer', 'min:0'],
            'items.*.broken_quantity' => ['nullable', 'integer', 'min:0'],
            'items.*.damaged_quantity' => ['nullable', 'integer', 'min:0'],
            'items.*.missing_quantity' => ['nullable', 'integer', 'min:0'],
            'items.*.stolen_quantity' => ['nullable', 'integer', 'min:0'],
            'items.*.condition' => ['nullable', 'string', 'max:120'],
            'items.*.notes' => ['nullable', 'string', 'max:1000'],
            'items.*.photo' => ['nullable', 'image', 'max:5120'],
        ]);

        DB::transaction(function () use ($validated, $request, $shopId) {
            $inspection = EquipmentInspection::create([
                'shop_id' => $shopId,
                'inspection_type' => $validated['inspection_type'],
                'inspected_at' => $validated['inspected_at'],
                'submitted_by' => $request->user()->id,
                'notes' => $validated['notes'] ?? null,
                'photo_path' => $request->file('photo')?->store("equipment/{$shopId}/inspections", 'public'),
            ]);

            $seenAssetIds = [];
            foreach ($validated['items'] as $index => $item) {
                $asset = EquipmentAsset::query()->lockForUpdate()->findOrFail($item['equipment_asset_id']);
                if (isset($seenAssetIds[$asset->id])) {
                    throw ValidationException::withMessages([
                        "items.{$index}.equipment_asset_id" => 'Each piece of equipment can appear only once in an inspection.',
                    ]);
                }
                $seenAssetIds[$asset->id] = true;

                $actual = (int) $item['actual_available'];
                if ($actual > $asset->quantity_owned) {
                    throw ValidationException::withMessages([
                        "items.{$index}.actual_available" => 'The inspected quantity cannot exceed the number of registered units.',
                    ]);
                }
                $broken = (int) ($item['broken_quantity'] ?? 0);
                $damaged = (int) ($item['damaged_quantity'] ?? 0);
                $missing = (int) ($item['missing_quantity'] ?? 0);
                $stolen = (int) ($item['stolen_quantity'] ?? 0);
                $fixedQuantity = (int) $asset->quantity_in_use
                    + (int) $asset->quantity_not_in_use
                    + (int) $asset->quantity_under_repair
                    + (int) $asset->quantity_sold
                    + (int) $asset->quantity_disposed;
                if ($actual + $broken + $damaged + $missing + $stolen + $fixedQuantity > (int) $asset->quantity_owned) {
                    throw ValidationException::withMessages([
                        "items.{$index}" => 'Available and reported status quantities cannot exceed the registered quantity.',
                    ]);
                }
                EquipmentInspectionItem::create([
                    'shop_id' => $shopId,
                    'equipment_inspection_id' => $inspection->id,
                    'equipment_asset_id' => $asset->id,
                    'expected_available' => $asset->quantity_available,
                    'actual_available' => $actual,
                    'broken_quantity' => $broken,
                    'damaged_quantity' => $damaged,
                    'missing_quantity' => $missing,
                    'stolen_quantity' => $stolen,
                    'condition' => $item['condition'] ?? null,
                    'notes' => $item['notes'] ?? null,
                    'photo_path' => $request->file("items.{$index}.photo")?->store("equipment/{$shopId}/inspections", 'public'),
                    'discrepancy' => $actual - (int) $asset->quantity_available,
                ]);
                $this->inventory->reconcileInspection(
                    $asset,
                    $actual,
                    $broken,
                    $damaged,
                    $missing,
                    $stolen,
                    $request->user(),
                    'Daily ' . $validated['inspection_type'] . ' equipment inspection',
                );
            }
            $this->inventory->audit($shopId, $request->user()->id, 'inspection_submitted', 'equipment_inspection', $inspection->id);
        });

        return back()->with('success', 'Inspection submitted. Discrepancies are recorded without changing the asset register.');
    }

    public function storeEvent(Request $request)
    {
        $this->assertManager();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'event_type' => ['required', 'string', 'max:120'],
            'venue' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
        ]);
        unset($validated['evidence']);
        $shopId = $this->shopId();
        $event = DB::transaction(function () use ($validated, $request, $shopId) {
            $event = EquipmentEvent::create($validated + [
                'shop_id' => $shopId,
                'created_by' => $request->user()->id,
                'evidence_path' => $request->file('evidence')?->store("equipment/{$shopId}/events", 'public'),
            ]);
            $this->inventory->audit($shopId, $request->user()->id, 'event_created', 'equipment_event', $event->id);

            return $event;
        });

        return redirect()->route('equipment.index')->with('success', 'Event created. Issue equipment from the event panel.');
    }

    public function issueEventEquipment(Request $request, EquipmentEvent $event)
    {
        $this->assertManager();
        $shopId = $this->shopId();
        $validated = $request->validate([
            'equipment_asset_id' => ['required', Rule::exists('equipment_assets', 'id')->where('shop_id', $shopId)],
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $event, $validated, $shopId) {
            $asset = EquipmentAsset::query()->lockForUpdate()->findOrFail($validated['equipment_asset_id']);
            $item = EquipmentEventItem::firstOrCreate(
                ['equipment_event_id' => $event->id, 'equipment_asset_id' => $asset->id],
                ['shop_id' => $shopId],
            );
            $this->inventory->transition($asset, 'available', 'in_use', $validated['quantity'], $request->user(), 'equipment_event', $event->id, $validated['notes'] ?? null);
            $item->increment('quantity_issued', $validated['quantity']);
            $event->update(['status' => 'active']);
            $this->inventory->audit($shopId, $request->user()->id, 'event_equipment_issued', 'equipment_event_item', $item->id, null, ['quantity' => $validated['quantity']]);
        });

        return back()->with('success', 'Equipment issued to event.');
    }

    public function returnEventEquipment(Request $request, EquipmentEvent $event, EquipmentEventItem $item)
    {
        $this->assertManager();
        abort_unless((int) $item->equipment_event_id === (int) $event->id, 404);
        $validated = $request->validate([
            'quantity_returned' => ['nullable', 'integer', 'min:0'],
            'quantity_broken' => ['nullable', 'integer', 'min:0'],
            'quantity_damaged' => ['nullable', 'integer', 'min:0'],
            'quantity_missing' => ['nullable', 'integer', 'min:0'],
            'quantity_stolen' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
        ]);

        DB::transaction(function () use ($request, $event, $item, $validated) {
            $lockedItem = EquipmentEventItem::query()->lockForUpdate()->findOrFail($item->id);
            $changes = collect(['quantity_returned', 'quantity_broken', 'quantity_damaged', 'quantity_missing', 'quantity_stolen'])
                ->mapWithKeys(fn ($key) => [$key => (int) ($validated[$key] ?? 0)]);
            $total = $changes->sum();
            $outstanding = $lockedItem->quantity_issued - $lockedItem->quantity_returned
                - $lockedItem->quantity_broken - $lockedItem->quantity_damaged
                - $lockedItem->quantity_missing - $lockedItem->quantity_stolen;
            if ($total < 1 || $total > $outstanding) {
                throw ValidationException::withMessages(['quantity_returned' => "Return or reconcile at least one item and no more than {$outstanding} outstanding item(s)."]);
            }

            $asset = EquipmentAsset::query()->lockForUpdate()->findOrFail($lockedItem->equipment_asset_id);
            foreach ([
                'quantity_returned' => 'available',
                'quantity_broken' => 'broken',
                'quantity_damaged' => 'damaged',
                'quantity_missing' => 'missing',
                'quantity_stolen' => 'stolen',
            ] as $field => $destination) {
                if ($changes[$field] > 0) {
                    $this->inventory->transition($asset, 'in_use', $destination, $changes[$field], $request->user(), 'equipment_event', $event->id, $validated['notes'] ?? null);
                    $lockedItem->increment($field, $changes[$field]);
                }
            }
            $lockedItem->update([
                'notes' => $validated['notes'] ?? $lockedItem->notes,
                'evidence_path' => $request->file('evidence')?->store("equipment/{$asset->shop_id}/events", 'public') ?? $lockedItem->evidence_path,
            ]);

            $lossQuantity = $changes['quantity_broken'] + $changes['quantity_damaged'] + $changes['quantity_missing'] + $changes['quantity_stolen'];
            if ($lossQuantity > 0) {
                EquipmentFinancialTransaction::create([
                    'shop_id' => $asset->shop_id,
                    'equipment_asset_id' => $asset->id,
                    'transaction_type' => 'loss',
                    'amount' => $lossQuantity * (float) $asset->unit_purchase_price,
                    'transaction_date' => now()->toDateString(),
                    'reference_type' => 'equipment_event',
                    'reference_id' => $event->id,
                    'description' => "Event reconciliation: {$event->name}",
                    'recorded_by' => $request->user()->id,
                ]);
            }
            $this->inventory->audit($asset->shop_id, $request->user()->id, 'event_equipment_returned', 'equipment_event_item', $lockedItem->id, null, $changes->all());
            $event->update(['status' => $this->eventOutstanding($event) === 0 ? 'completed' : 'active']);
        });

        return back()->with('success', 'Event equipment reconciliation recorded.');
    }

    public function storeIncident(Request $request)
    {
        $shopId = $this->shopId();
        $validated = $request->validate([
            'equipment_asset_id' => ['required', Rule::exists('equipment_assets', 'id')->where('shop_id', $shopId)],
            'equipment_event_id' => ['nullable', Rule::exists('equipment_events', 'id')->where('shop_id', $shopId)],
            'occurred_at' => ['required', 'date'],
            'category' => ['required', Rule::in(['breakage', 'theft', 'loss', 'damage', 'shortage'])],
            'source_status' => ['required', Rule::in(['available', 'in_use'])],
            'resulting_status' => ['required', Rule::in(['broken', 'damaged', 'missing', 'stolen'])],
            'quantity' => ['required', 'integer', 'min:1'],
            'description' => ['required', 'string', 'max:5000'],
            'department' => ['nullable', 'string', 'max:255'],
            'estimated_loss' => ['required', 'numeric', 'min:0'],
            'evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
        ]);
        $expectedStatus = match ($validated['category']) {
            'breakage' => 'broken',
            'theft' => 'stolen',
            'loss', 'shortage' => 'missing',
            'damage' => 'damaged',
        };
        if ($validated['resulting_status'] !== $expectedStatus) {
            throw ValidationException::withMessages(['resulting_status' => 'The resulting status must match the incident category.']);
        }
        $equipmentEventId = $validated['equipment_event_id'] ?? null;
        if ($equipmentEventId && $validated['source_status'] !== 'in_use') {
            throw ValidationException::withMessages(['source_status' => 'Equipment linked to an event must be reported from the in-use status.']);
        }
        $asset = EquipmentAsset::query()->lockForUpdate()->findOrFail($validated['equipment_asset_id']);
        $sourceColumn = 'quantity_' . $validated['source_status'];
        if ((int) $validated['quantity'] > (int) $asset->{$sourceColumn}) {
            throw ValidationException::withMessages([
                'quantity' => "Only {$asset->{$sourceColumn}} unit(s) are currently {$validated['source_status']}.",
            ]);
        }
        $reference = 'INC-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6));
        $evidencePath = $request->file('evidence')?->store("equipment/{$shopId}/incidents", 'public');
        unset($validated['evidence']);
        $incident = DB::transaction(function () use ($validated, $request, $shopId, $reference, $evidencePath) {
            $incident = EquipmentIncident::create($validated + [
                'shop_id' => $shopId,
                'reported_by' => $request->user()->id,
                'reference' => $reference,
                'evidence_path' => $evidencePath,
            ]);
            $this->inventory->audit($shopId, $request->user()->id, 'incident_reported', 'equipment_incident', $incident->id);

            return $incident;
        });

        return back()->with('success', "Incident {$reference} reported for approval.");
    }

    public function approveIncident(Request $request, EquipmentIncident $incident)
    {
        $this->assertManager();
        $validated = $request->validate(['decision' => ['required', Rule::in(['approved', 'rejected'])], 'notes' => ['nullable', 'string', 'max:1000']]);

        DB::transaction(function () use ($request, $incident, $validated) {
            $locked = EquipmentIncident::query()->lockForUpdate()->findOrFail($incident->id);
            if ($locked->approval_status !== 'pending') {
                throw ValidationException::withMessages(['decision' => 'This incident has already been reviewed.']);
            }
            if ($validated['decision'] === 'approved') {
                $asset = EquipmentAsset::query()->lockForUpdate()->findOrFail($locked->equipment_asset_id);
                $this->inventory->transition($asset, $locked->source_status, $locked->resulting_status, $locked->quantity, $request->user(), 'equipment_incident', $locked->id, $validated['notes'] ?? null);
                if ($locked->estimated_loss > 0) {
                    EquipmentFinancialTransaction::create([
                        'shop_id' => $locked->shop_id,
                        'equipment_asset_id' => $asset->id,
                        'transaction_type' => 'loss',
                        'amount' => $locked->estimated_loss,
                        'transaction_date' => $locked->occurred_at->toDateString(),
                        'reference_type' => 'equipment_incident',
                        'reference_id' => $locked->id,
                        'description' => $locked->description,
                        'recorded_by' => $request->user()->id,
                    ]);
                }
            }
            $locked->update([
                'approval_status' => $validated['decision'],
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);
            $this->inventory->audit($locked->shop_id, $request->user()->id, "incident_{$validated['decision']}", 'equipment_incident', $locked->id, ['approval_status' => 'pending'], ['approval_status' => $validated['decision']]);
        });

        return back()->with('success', 'Incident review completed.');
    }

    public function storeTransfer(Request $request)
    {
        $this->assertManager();
        $shopId = $this->shopId();
        $validated = $request->validate([
            'equipment_asset_id' => ['required', Rule::exists('equipment_assets', 'id')->where('shop_id', $shopId)],
            'from_location' => ['required', 'string', 'max:255'],
            'to_location' => ['required', 'string', 'max:255', 'different:from_location'],
            'quantity' => ['required', 'integer', 'min:1'],
            'sent_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $validated, $shopId) {
            $asset = EquipmentAsset::query()->lockForUpdate()->findOrFail($validated['equipment_asset_id']);
            if ($asset->location && $asset->location !== $validated['from_location']) {
                throw ValidationException::withMessages(['from_location' => 'The sending location must match the equipment register.']);
            }
            $transfer = EquipmentTransfer::create($validated + [
                'shop_id' => $shopId,
                'sent_by' => $request->user()->id,
                'status' => 'in_transit',
            ]);
            $this->inventory->transition($asset, 'available', 'in_use', $transfer->quantity, $request->user(), 'equipment_transfer', $transfer->id, $transfer->notes);
            $this->inventory->audit($shopId, $request->user()->id, 'transfer_sent', 'equipment_transfer', $transfer->id);
        });

        return back()->with('success', 'Transfer recorded; the quantity is marked in transit, not lost.');
    }

    public function receiveTransfer(Request $request, EquipmentTransfer $transfer)
    {
        $this->assertManager();
        DB::transaction(function () use ($request, $transfer) {
            $locked = EquipmentTransfer::query()->lockForUpdate()->findOrFail($transfer->id);
            if ($locked->status !== 'in_transit') {
                throw ValidationException::withMessages(['transfer' => 'Only in-transit equipment can be received.']);
            }
            $asset = EquipmentAsset::query()->lockForUpdate()->findOrFail($locked->equipment_asset_id);
            $this->inventory->transition($asset, 'in_use', 'available', $locked->quantity, $request->user(), 'equipment_transfer', $locked->id, 'Transfer received.');
            $asset->update(['location' => $locked->to_location]);
            $locked->update(['status' => 'received', 'received_by' => $request->user()->id, 'received_at' => now()]);
            $this->inventory->audit($locked->shop_id, $request->user()->id, 'transfer_received', 'equipment_transfer', $locked->id);
        });

        return back()->with('success', 'Equipment receipt confirmed.');
    }

    public function storeMaintenance(Request $request)
    {
        $this->assertManager();
        $shopId = $this->shopId();
        $validated = $request->validate([
            'equipment_asset_id' => ['required', Rule::exists('equipment_assets', 'id')->where('shop_id', $shopId)],
            'source_status' => ['required', Rule::in(['broken', 'damaged'])],
            'quantity' => ['required', 'integer', 'min:1'],
            'repair_provider' => ['nullable', 'string', 'max:255'],
            'cost' => ['required', 'numeric', 'min:0'],
            'cost_status' => ['required', Rule::in(['paid', 'unpaid'])],
            'started_at' => ['required', 'date'],
            'description' => ['required', 'string', 'max:3000'],
        ]);

        DB::transaction(function () use ($request, $validated, $shopId) {
            $asset = EquipmentAsset::query()->lockForUpdate()->findOrFail($validated['equipment_asset_id']);
            $expense = null;
            if ((float) $validated['cost'] > 0) {
                $expense = Expense::create([
                    'shop_id' => $shopId,
                    'amount' => $validated['cost'],
                    'expense_date' => substr($validated['started_at'], 0, 10),
                    'reference' => 'equipment-maintenance-' . Str::lower(Str::random(10)),
                    'description' => "Equipment maintenance: {$asset->name}. {$validated['description']}",
                    'status' => $validated['cost_status'] === 'paid' ? 'Paid' : 'unpaid',
                    'created_by' => $request->user()->id,
                ]);
            }
            $record = EquipmentMaintenanceRecord::create([
                'shop_id' => $shopId,
                'equipment_asset_id' => $validated['equipment_asset_id'],
                'created_by' => $request->user()->id,
                'expense_id' => $expense?->id,
                'repair_provider' => $validated['repair_provider'] ?? null,
                'quantity' => $validated['quantity'],
                'cost' => $validated['cost'],
                'cost_status' => $validated['cost_status'],
                'started_at' => $validated['started_at'],
                'description' => $validated['description'],
                'status' => 'in_progress',
            ]);
            $this->inventory->transition($asset, $validated['source_status'], 'under_repair', $record->quantity, $request->user(), 'equipment_maintenance', $record->id, $record->description);
            if ((float) $record->cost > 0) {
                EquipmentFinancialTransaction::create([
                    'shop_id' => $shopId,
                    'equipment_asset_id' => $asset->id,
                    'transaction_type' => 'maintenance_expense',
                    'amount' => $record->cost,
                    'transaction_date' => substr($record->started_at->toDateString(), 0, 10),
                    'reference_type' => 'equipment_maintenance',
                    'reference_id' => $record->id,
                    'description' => $record->description,
                    'recorded_by' => $request->user()->id,
                ]);
            }
            $this->inventory->audit($shopId, $request->user()->id, 'maintenance_started', 'equipment_maintenance', $record->id);
        });

        return back()->with('success', 'Repair registered. Maintenance costs are linked to operating expenses.');
    }

    public function completeMaintenance(Request $request, EquipmentMaintenanceRecord $record)
    {
        $this->assertManager();
        $validated = $request->validate([
            'result_status' => ['required', Rule::in(['available', 'broken', 'damaged', 'not_in_use'])],
            'resolution' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $record, $validated) {
            $locked = EquipmentMaintenanceRecord::query()->lockForUpdate()->findOrFail($record->id);
            if ($locked->status !== 'in_progress') {
                throw ValidationException::withMessages(['record' => 'This maintenance record is already complete.']);
            }
            $asset = EquipmentAsset::query()->lockForUpdate()->findOrFail($locked->equipment_asset_id);
            $this->inventory->transition($asset, 'under_repair', $validated['result_status'], $locked->quantity, $request->user(), 'equipment_maintenance', $locked->id, $validated['resolution']);
            $locked->update(['status' => 'completed', 'completed_at' => now(), 'resolution' => $validated['resolution']]);
            $this->inventory->audit($locked->shop_id, $request->user()->id, 'maintenance_completed', 'equipment_maintenance', $locked->id);
        });

        return back()->with('success', 'Maintenance completed and equipment status updated.');
    }

    public function reports(Request $request)
    {
        [$title, $headings, $rows] = $this->reportData($request);

        return view('equipment.reports', compact('title', 'headings', 'rows'));
    }

    public function exportCsv(Request $request)
    {
        [$title, $headings, $rows] = $this->reportData($request);
        $file = Str::slug($title) . '-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($headings, $rows) {
            $output = fopen('php://output', 'w');
            fputcsv($output, $headings);
            foreach ($rows as $row) {
                fputcsv($output, $row);
            }
            fclose($output);
        }, $file, ['Content-Type' => 'text/csv']);
    }

    public function exportExcel(Request $request)
    {
        [$title, $headings, $rows] = $this->reportData($request);

        return Excel::download(new EquipmentReportExport($headings, $rows), Str::slug($title) . '.xlsx');
    }

    public function exportPdf(Request $request)
    {
        [$title, $headings, $rows] = $this->reportData($request);
        $pdf = Pdf::loadView('equipment.pdf', compact('title', 'headings', 'rows'))
            ->setPaper('a4', 'landscape');

        return $pdf->download(Str::slug($title) . '.pdf');
    }

    private function assetQuery(Request $request): Builder
    {
        return EquipmentAsset::query()
            ->when($request->filled('category'), fn (Builder $query) => $query->where('category', $request->string('category')->toString()))
            ->when($request->filled('location'), fn (Builder $query) => $query->where('location', 'like', '%' . $request->string('location')->toString() . '%'))
            ->when($request->filled('status') && in_array($request->string('status')->toString(), EquipmentInventoryService::STATUSES, true),
                fn (Builder $query) => $query->where('quantity_' . $request->string('status')->toString(), '>', 0))
            ->when($request->filled('start_date'), fn (Builder $query) => $query->whereDate('purchase_date', '>=', $request->date('start_date')))
            ->when($request->filled('end_date'), fn (Builder $query) => $query->whereDate('purchase_date', '<=', $request->date('end_date')));
    }

    private function eventOutstanding(EquipmentEvent $event): int
    {
        return EquipmentEventItem::where('equipment_event_id', $event->id)
            ->selectRaw('COALESCE(SUM(quantity_issued - quantity_returned - quantity_broken - quantity_damaged - quantity_missing - quantity_stolen), 0) AS outstanding')
            ->value('outstanding');
    }

    private function reportData(Request $request): array
    {
        $request->validate([
            'type' => ['nullable', Rule::in(['register', 'inspections', 'movements', 'damaged', 'missing_stolen', 'events', 'incidents', 'maintenance', 'financial', 'disposals'])],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'category' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(EquipmentInventoryService::STATUSES)],
        ]);
        $type = $request->input('type', 'register');
        $assets = fn () => $this->assetQuery($request)->orderBy('name')->get();
        $assetFilter = fn () => EquipmentAsset::query()
            ->select('id')
            ->when($request->filled('category'), fn (Builder $query) => $query->where('category', $request->input('category')))
            ->when($request->filled('location'), fn (Builder $query) => $query->where('location', 'like', '%' . $request->input('location') . '%'))
            ->when($request->filled('status'), fn (Builder $query) => $query->where('quantity_' . $request->input('status'), '>', 0));
        $filterByAsset = fn (Builder $query, string $column = 'equipment_asset_id') => $query->whereIn($column, $assetFilter());
        $period = function (Builder $query, string $column) use ($request): Builder {
            return $query
                ->when($request->filled('start_date'), fn (Builder $builder) => $builder->whereDate($column, '>=', $request->input('start_date')))
                ->when($request->filled('end_date'), fn (Builder $builder) => $builder->whereDate($column, '<=', $request->input('end_date')));
        };

        return match ($type) {
            'inspections' => [
                __('Daily equipment inspections'),
                [__('Inspected at'), __('Type'), __('Equipment'), __('Expected available'), __('Actual available'), __('Discrepancy'), __('Broken'), __('Damaged'), __('Missing'), __('Stolen'), __('Condition'), __('Notes')],
                $filterByAsset(EquipmentInspectionItem::query()->with(['inspection', 'equipment'])->whereHas('inspection', fn (Builder $query) => $period($query, 'inspected_at')))
                    ->get()->map(fn ($row) => [$row->inspection?->inspected_at?->format('Y-m-d H:i'), $row->inspection?->inspection_type, $row->equipment?->name, $row->expected_available, $row->actual_available, $row->discrepancy, $row->broken_quantity, $row->damaged_quantity, $row->missing_quantity, $row->stolen_quantity, $row->condition, $row->notes])->all(),
            ],
            'movements' => [
                __('Equipment movement history'),
                [__('Date'), __('Equipment'), __('From status'), __('To status'), __('Quantity'), __('Reference'), __('Notes')],
                $filterByAsset($period(EquipmentStatusHistory::query()->with('equipment'), 'created_at'))->latest()->get()
                    ->map(fn ($row) => [$row->created_at?->format('Y-m-d H:i'), $row->equipment?->name, $row->from_status, $row->to_status, $row->quantity, $row->reference_type . ($row->reference_id ? ':' . $row->reference_id : ''), $row->notes])->all(),
            ],
            'damaged' => [
                __('Damaged equipment'),
                [__('Equipment'), __('Category'), __('Code'), __('Broken'), __('Damaged'), __('Unit purchase price'), __('Location')],
                $assets()->filter(fn ($row) => $row->quantity_broken + $row->quantity_damaged > 0)
                    ->map(fn ($row) => [$row->name, $row->category, $row->asset_code, $row->quantity_broken, $row->quantity_damaged, $row->unit_purchase_price, $row->location])->values()->all(),
            ],
            'missing_stolen' => [
                __('Missing and stolen equipment'),
                [__('Equipment'), __('Category'), __('Code'), __('Missing'), __('Stolen'), __('Estimated value'), __('Location')],
                $assets()->filter(fn ($row) => $row->quantity_missing + $row->quantity_stolen > 0)
                    ->map(fn ($row) => [$row->name, $row->category, $row->asset_code, $row->quantity_missing, $row->quantity_stolen, ($row->quantity_missing + $row->quantity_stolen) * (float) $row->unit_purchase_price, $row->location])->values()->all(),
            ],
            'events' => [
                __('Event equipment usage'),
                [__('Event'), __('Type'), __('Venue'), __('Starts at'), __('Equipment'), __('Issued'), __('Returned'), __('Broken'), __('Damaged'), __('Missing'), __('Stolen')],
                $filterByAsset(EquipmentEventItem::query()->with(['event', 'equipment'])->whereHas('event', fn (Builder $query) => $period($query, 'starts_at')))
                    ->get()->map(fn ($row) => [$row->event?->name, $row->event?->event_type, $row->event?->venue, $row->event?->starts_at?->format('Y-m-d H:i'), $row->equipment?->name, $row->quantity_issued, $row->quantity_returned, $row->quantity_broken, $row->quantity_damaged, $row->quantity_missing, $row->quantity_stolen])->all(),
            ],
            'incidents' => [
                __('Equipment incidents and losses'),
                [__('Reference'), __('Date'), __('Equipment'), __('Category'), __('Quantity'), __('Reported by'), __('Event'), __('Approval'), __('Estimated loss'), __('Description')],
                $filterByAsset($period(EquipmentIncident::query()->with(['equipment', 'event', 'reporter']), 'occurred_at'))->latest('occurred_at')->get()
                    ->map(fn ($row) => [$row->reference, $row->occurred_at?->format('Y-m-d H:i'), $row->equipment?->name, $row->category, $row->quantity, $row->reporter?->name, $row->event?->name, $row->approval_status, $row->estimated_loss, $row->description])->all(),
            ],
            'maintenance' => [
                __('Equipment maintenance and repairs'),
                [__('Equipment'), __('Provider'), __('Quantity'), __('Cost'), __('Payment status'), __('Started'), __('Completed'), __('Status'), __('Description'), __('Resolution')],
                $filterByAsset($period(EquipmentMaintenanceRecord::query()->with('equipment'), 'started_at'))->latest('started_at')->get()
                    ->map(fn ($row) => [$row->equipment?->name, $row->repair_provider, $row->quantity, $row->cost, $row->cost_status, $row->started_at?->format('Y-m-d H:i'), $row->completed_at?->format('Y-m-d H:i'), $row->status, $row->description, $row->resolution])->all(),
            ],
            'financial' => [
                __('Equipment financial impact'),
                [__('Date'), __('Equipment'), __('Transaction type'), __('Amount'), __('Reference'), __('Description')],
                $filterByAsset($period(EquipmentFinancialTransaction::query()->with('equipment'), 'transaction_date'))->latest('transaction_date')->get()
                    ->map(fn ($row) => [$row->transaction_date?->toDateString(), $row->equipment?->name, $row->transaction_type, $row->amount, $row->reference_type . ($row->reference_id ? ':' . $row->reference_id : ''), $row->description])->all(),
            ],
            'disposals' => [
                __('Equipment sales and disposals'),
                [__('Equipment'), __('Category'), __('Sold quantity'), __('Disposed quantity'), __('Unit purchase price'), __('Proceeds')],
                $assets()->load('financialTransactions')->filter(fn ($row) => $row->quantity_sold + $row->quantity_disposed > 0)
                    ->map(fn ($row) => [$row->name, $row->category, $row->quantity_sold, $row->quantity_disposed, $row->unit_purchase_price, $row->financialTransactions->where('transaction_type', 'disposal_proceeds')->sum('amount')])->values()->all(),
            ],
            default => [
                __('Equipment register'),
                [__('Equipment'), __('Category'), __('Subcategory'), __('Asset code'), __('Serial number'), __('Owned'), __('Available'), __('In use'), __('Broken'), __('Damaged'), __('Missing'), __('Stolen'), __('Under repair'), __('Unit purchase price'), __('Purchase date'), __('Location')],
                $assets()->map(fn ($row) => [$row->name, $row->category, $row->subcategory, $row->asset_code, $row->serial_number, $row->quantity_owned, $row->quantity_available, $row->quantity_in_use, $row->quantity_broken, $row->quantity_damaged, $row->quantity_missing, $row->quantity_stolen, $row->quantity_under_repair, $row->unit_purchase_price, $row->purchase_date?->toDateString(), $row->location])->all(),
            ],
        };
    }

    private function shopId(): int
    {
        $shopId = auth()->user()?->shop_id;
        abort_unless($shopId, 403, 'Select an active business to manage equipment.');

        return (int) $shopId;
    }

    private function assertManager(): void
    {
        $role = strtolower(trim((string) auth()->user()?->role));
        abort_unless(in_array($role, ['shop_admin', 'business_owner', 'manager'], true), 403, 'Manager approval is required for this action.');
    }
}
