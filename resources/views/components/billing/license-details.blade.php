@props(['license', 'title'])

<x-card {{ $attributes }}>
    <x-card.header>
        <h5 class="font-semibold">{{ $title }}</h5>
    </x-card.header>

    <dl class="p-4 space-y-3 text-sm">
        <div class="flex items-start justify-between gap-4">
            <dt class="text-slate-600">License ID</dt>
            <dd class="font-mono text-xs text-slate-900 break-all text-right">{{ $license->uuid }}</dd>
        </div>

        <div class="flex items-center justify-between gap-4">
            <dt class="text-slate-600">Status</dt>
            <dd class="font-medium text-slate-900">
                <flux:icon :name="$license->status->icon()" variant="mini" class="icon-inline mr-1" />
                {{ $license->status->label() }}
            </dd>
        </div>

        @if ($license->purchased_at)
            <div class="flex items-center justify-between gap-4">
                <dt class="text-slate-600">Purchased</dt>
                <dd class="font-medium text-slate-900">
                    {{ $license->purchased_at->timezone(auth()->user()->timezone ?? config('app.timezone'))->format('M j, Y g:i A') }}
                </dd>
            </div>
        @endif

        @if ($license->isPaid())
            <div class="flex items-center justify-between gap-4">
                <dt class="text-slate-600">Paid</dt>
                <dd class="font-medium text-slate-900 tabular-nums">{{ $license->formattedTotal() }}</dd>
            </div>

            @if ($license->amount_tax > 0)
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-slate-600">Includes tax</dt>
                    <dd class="text-slate-900 tabular-nums">{{ $license->formattedTax() }}</dd>
                </div>
            @endif

            @if ($license->amount_refunded > 0)
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-slate-600">Refunded</dt>
                    <dd class="font-medium text-slate-900 tabular-nums">{{ $license->formattedRefunded() }}</dd>
                </div>
            @endif
        @else
            <div class="flex items-center justify-between gap-4">
                <dt class="text-slate-600">Source</dt>
                <dd class="font-medium text-slate-900">{{ $license->source->label() }}</dd>
            </div>
        @endif
    </dl>

    @if ($license->isPaid())
        <x-card.footer class="flex flex-wrap justify-end gap-2">
            @if ($license->hosted_invoice_url)
                <a href="{{ $license->hosted_invoice_url }}" target="_blank" rel="noopener" class="text-sm px-3 py-2 rounded-lg bg-white border border-slate-200 hover:border-slate-300">
                    <flux:icon.document-currency-dollar variant="mini" class="icon-inline mr-1" /> Invoice
                </a>
            @endif

            @if ($license->invoice_pdf_url)
                <a data-invoice-pdf href="{{ $license->invoice_pdf_url }}" target="_blank" rel="noopener" class="text-sm px-3 py-2 rounded-lg bg-white border border-slate-200 hover:border-slate-300">
                    <flux:icon.document-text variant="mini" class="icon-inline mr-1" /> PDF
                </a>
            @endif

            @unless ($license->hasReceipt())
                <button wire:click="refreshReceipt" wire:loading.attr="disabled" class="text-sm px-3 py-2 rounded-lg bg-white border border-slate-200 hover:border-slate-300">
                    <flux:icon.arrow-path variant="mini" class="icon-inline mr-1" /> Fetch receipt
                </button>
            @endunless
        </x-card.footer>
    @endif
</x-card>
