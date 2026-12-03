@php
    $screens = [
        'receipt' => ['title' => 'Receive Stock', 'route' => 'inventory.receive.store', 'button' => 'Record receipt', 'confirm' => 'Record this receipt? Stock movements cannot be edited or deleted afterwards.', 'description' => 'Receiving is an explicit action: approving a purchase order never adds stock. No accounting entry is posted.'],
        'issue' => ['title' => 'Issue Stock', 'route' => 'inventory.issue.store', 'button' => 'Issue stock', 'confirm' => 'Issue this stock? Stock movements cannot be edited or deleted afterwards.', 'description' => $allowsNegativeStock ? 'Settings currently allow an issue to take the balance below zero.' : 'An issue larger than the stock on hand at the location is rejected.'],
        'return' => ['title' => 'Record Stock Return', 'route' => 'inventory.return.store', 'button' => 'Record return', 'confirm' => 'Record this return? Stock movements cannot be edited or deleted afterwards.', 'description' => 'Stock coming back from a recipient must be linked to a posted original Issue movement. Unlinked returns are disallowed.'],
        'adjustment' => ['title' => 'Request Stock Adjustment', 'route' => 'inventory.adjust.store', 'button' => 'Submit for approval', 'confirm' => 'Submit this adjustment for approval?', 'description' => 'An adjustment stays pending and does not change stock until a different user approves it.'],
    ];
    $screen = $screens[$kind];
@endphp
@extends('layouts.app') @section('title',$screen['title']) @section('eyebrow','Inventory') @section('page-title',$screen['title'])
@section('page-description',$screen['description'])
@section('content')
@include('inventory._errors')
@if($items->isEmpty() || $locations->isEmpty())<div class="alert alert-warning">An active item and an active location in one of your branches are required before stock can be recorded.</div>@endif
<form method="POST" action="{{ route($screen['route']) }}" data-submit-once>@csrf
<input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
<section class="surface-card">
    <div class="card-heading"><div><span class="section-kicker">Quantities only — up to 4 decimals</span><h2>Movement details</h2></div></div>
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="item_id">Item</label><select class="form-select @error('item_id') is-invalid @enderror" id="item_id" name="item_id" required><option value="">Select item</option>@foreach($items as $item)<option value="{{ $item->id }}" @selected(old('item_id',request('item_id'))==$item->id)>{{ $item->item_code }} — {{ $item->name }} ({{ $item->unit_of_measure }})</option>@endforeach</select>@error('item_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-md-6">@include('inventory.movements._location-select', ['field' => 'location_id', 'label' => 'Branch and location'])</div>

        @if($kind==='return')
            <div class="col-md-12">
                <label class="form-label" for="issue_movement_id">Original Issue Movement <span class="text-danger">*</span></label>
                <select class="form-select @error('issue_movement_id') is-invalid @enderror" id="issue_movement_id" name="issue_movement_id" required>
                    <option value="">Select original issue</option>
                    @foreach($eligibleIssues as $issue)
                        <option value="{{ $issue->id }}"
                            data-item-id="{{ $issue->item_id }}"
                            data-location-id="{{ $issue->location_id }}"
                            data-issued-to="{{ $issue->issued_to }}"
                            data-quantity="{{ (string) \App\Services\AccountingDecimal::of($issue->quantity)->abs() }}"
                            data-remaining="{{ $issue->remainingReturnableQuantity() }}"
                            data-unit="{{ $issue->item->unit_of_measure }}"
                            data-ref="{{ $issue->reference }}"
                            data-date="{{ $issue->transaction_date->format('d M Y') }}"
                            @selected(old('issue_movement_id') == $issue->id)>
                            {{ $issue->transaction_date->format('d M Y') }} · Issue #{{ $issue->id }} — {{ $issue->issued_to ?: 'Unspecified recipient' }} (Issued: {{ (string) \App\Services\AccountingDecimal::of($issue->quantity)->abs() }}, Remaining: {{ $issue->remainingReturnableQuantity() }} {{ $issue->item->unit_of_measure }})
                        </option>
                    @endforeach
                </select>
                @error('issue_movement_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text" id="issue_hint">Only posted issues with remaining returnable quantity for the selected item and branch location are eligible.</div>
            </div>

            <div class="col-md-6" id="return_info_card" style="display: none;">
                <div class="p-3 bg-light rounded border">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small">Original Recipient:</span>
                        <strong id="info_recipient">—</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small">Original Issue Date:</span>
                        <span id="info_date">—</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small">Total Issued:</span>
                        <span id="info_issued">—</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted small fw-bold">Remaining Returnable:</span>
                        <span class="badge bg-success" id="info_remaining">—</span>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <label class="form-label" for="recipient_display">Recipient (from Issue)</label>
                <input class="form-control bg-light" id="recipient_display" readonly value="Populated automatically from issue" placeholder="Select an issue above">
            </div>
        @endif

        @if($kind==='adjustment')
            <div class="col-md-4"><label class="form-label" for="direction">Adjustment</label><select class="form-select @error('direction') is-invalid @enderror" id="direction" name="direction" required><option value="">Select</option><option value="increase" @selected(old('direction')==='increase')>Increase stock</option><option value="decrease" @selected(old('direction')==='decrease')>Decrease stock</option></select>@error('direction')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        @endif
        <div class="col-md-4"><label class="form-label" for="quantity">Quantity</label><input class="form-control @error('quantity') is-invalid @enderror" id="quantity" name="quantity" inputmode="decimal" value="{{ old('quantity') }}" required>@error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-md-4"><label class="form-label" for="transaction_date">Date</label><input class="form-control @error('transaction_date') is-invalid @enderror" id="transaction_date" type="date" name="transaction_date" max="{{ today()->toDateString() }}" value="{{ old('transaction_date',today()->toDateString()) }}" required>@error('transaction_date')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        @if($kind==='issue')
            <div class="col-md-4"><label class="form-label" for="issued_to">Issued to</label><input class="form-control @error('issued_to') is-invalid @enderror" id="issued_to" name="issued_to" maxlength="150" value="{{ old('issued_to') }}" placeholder="Person or department" required>@error('issued_to')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        @endif
        <div class="col-md-4"><label class="form-label" for="reference">Reference</label><input class="form-control @error('reference') is-invalid @enderror" id="reference" name="reference" maxlength="100" value="{{ old('reference') }}" placeholder="{{ $kind==='receipt' ? 'Delivery note or GRN number' : 'Requisition or return slip number' }}">@error('reference')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        @if($kind==='receipt')
            <div class="col-md-6"><label class="form-label" for="purchase_order_id">Purchase order (optional)</label><select class="form-select @error('purchase_order_id') is-invalid @enderror" id="purchase_order_id" name="purchase_order_id"><option value="">No purchase order</option>@foreach($purchaseOrders as $order)<option value="{{ $order->id }}" @selected(old('purchase_order_id')==$order->id)>{{ $order->po_number }} — {{ $order->vendor->name }} ({{ $order->branch->name }})</option>@endforeach</select>@error('purchase_order_id')<div class="invalid-feedback">{{ $message }}</div>@enderror<div class="form-text">Approved or issued orders of the same branch only. The link is for traceability.</div></div>
            <div class="col-md-6"><label class="form-label" for="purchase_order_line_id">Purchase order line (optional)</label><select class="form-select @error('purchase_order_line_id') is-invalid @enderror" id="purchase_order_line_id" name="purchase_order_line_id"><option value="">No specific line</option>@foreach($purchaseOrders as $order)<optgroup label="{{ $order->po_number }}">@foreach($order->lines as $line)<option value="{{ $line->id }}" @selected(old('purchase_order_line_id')==$line->id)>{{ $order->po_number }} · line {{ $line->line_number }} — {{ \Illuminate\Support\Str::limit($line->description, 60) }}</option>@endforeach</optgroup>@endforeach</select>@error('purchase_order_line_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        @endif
        <div class="col-12"><label class="form-label" for="notes">{{ $kind==='adjustment' ? 'Reason for adjustment' : 'Notes' }}</label><textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="2" maxlength="2000" @required($kind==='adjustment')>{{ old('notes') }}</textarea>@error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    </div>
    <div class="form-actions"><button class="btn btn-primary" data-confirm="{{ $screen['confirm'] }}">{{ $screen['button'] }}</button><a class="btn btn-outline-primary" href="{{ route('inventory.balances.index') }}">Cancel</a></div>
</section>
</form>

@if($kind==='return')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const itemSelect = document.getElementById('item_id');
    const locationSelect = document.getElementById('location_id');
    const issueSelect = document.getElementById('issue_movement_id');
    const quantityInput = document.getElementById('quantity');
    const recipientDisplay = document.getElementById('recipient_display');
    const infoCard = document.getElementById('return_info_card');
    const infoRecipient = document.getElementById('info_recipient');
    const infoDate = document.getElementById('info_date');
    const infoIssued = document.getElementById('info_issued');
    const infoRemaining = document.getElementById('info_remaining');

    if (!issueSelect) return;

    const allOptions = Array.from(issueSelect.querySelectorAll('option[data-item-id]'));

    function filterIssues() {
        const selectedItemId = itemSelect ? itemSelect.value : '';
        const selectedLocationId = locationSelect ? locationSelect.value : '';
        const currentSelectedIssueId = issueSelect.value;

        let matchingCount = 0;
        let stillValid = false;

        allOptions.forEach(function(opt) {
            const matchItem = !selectedItemId || opt.dataset.itemId === selectedItemId;
            const matchLoc = !selectedLocationId || opt.dataset.locationId === selectedLocationId;

            if (matchItem && matchLoc) {
                opt.hidden = false;
                opt.disabled = false;
                matchingCount++;
                if (opt.value === currentSelectedIssueId) {
                    stillValid = true;
                }
            } else {
                opt.hidden = true;
                opt.disabled = true;
            }
        });

        if (!stillValid && currentSelectedIssueId) {
            issueSelect.value = '';
        }

        updateIssueDetails();
    }

    function updateIssueDetails() {
        const selectedOpt = issueSelect.selectedOptions[0];
        if (selectedOpt && selectedOpt.dataset && selectedOpt.dataset.remaining) {
            const recipient = selectedOpt.dataset.issuedTo || 'Unspecified';
            const remaining = selectedOpt.dataset.remaining;
            const unit = selectedOpt.dataset.unit || '';
            const issued = selectedOpt.dataset.quantity || '';
            const date = selectedOpt.dataset.date || '';

            if (recipientDisplay) recipientDisplay.value = recipient;
            if (infoRecipient) infoRecipient.textContent = recipient;
            if (infoDate) infoDate.textContent = date;
            if (infoIssued) infoIssued.textContent = issued + ' ' + unit;
            if (infoRemaining) infoRemaining.textContent = remaining + ' ' + unit;
            if (infoCard) infoCard.style.display = 'block';

            if (quantityInput) {
                quantityInput.max = remaining;
                quantityInput.placeholder = 'Max returnable: ' + remaining;
            }
        } else {
            if (recipientDisplay) recipientDisplay.value = 'Select an issue above';
            if (infoCard) infoCard.style.display = 'none';
            if (quantityInput) {
                quantityInput.removeAttribute('max');
                quantityInput.placeholder = '';
            }
        }
    }

    if (itemSelect) itemSelect.addEventListener('change', filterIssues);
    if (locationSelect) locationSelect.addEventListener('change', filterIssues);
    issueSelect.addEventListener('change', updateIssueDetails);

    filterIssues();
    updateIssueDetails();
});
</script>
@endif
@endsection
