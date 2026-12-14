<x-filament-panels::page>
    @php
        $totals = $this->totals;
        $orders = $this->orders;
    @endphp

    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        {{-- Summary Cards --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 0.9rem;">
            <div class="jt-panel-card" style="padding: 1rem 1.15rem;">
                <div style="font-size: 0.7rem; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase; color: #7C6A5B;">Taxable Value</div>
                <div style="margin-top: 0.25rem; font-size: 1.35rem; font-weight: 800; color: #2B1810;">₹{{ number_format($totals['taxable'], 2) }}</div>
                <div style="font-size: 0.74rem; color: #8C7A6B; margin-top: 2px;">{{ $totals['orders'] }} active orders</div>
            </div>
            <div class="jt-panel-card" style="padding: 1rem 1.15rem;">
                <div style="font-size: 0.7rem; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase; color: #7C6A5B;">CGST Collected</div>
                <div style="margin-top: 0.25rem; font-size: 1.35rem; font-weight: 800; color: #1D4ED8;">₹{{ number_format($totals['cgst'], 2) }}</div>
                <div style="font-size: 0.74rem; color: #8C7A6B; margin-top: 2px;">Intra-State Central GST</div>
            </div>
            <div class="jt-panel-card" style="padding: 1rem 1.15rem;">
                <div style="font-size: 0.7rem; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase; color: #7C6A5B;">SGST Collected</div>
                <div style="margin-top: 0.25rem; font-size: 1.35rem; font-weight: 800; color: #1D4ED8;">₹{{ number_format($totals['sgst'], 2) }}</div>
                <div style="font-size: 0.74rem; color: #8C7A6B; margin-top: 2px;">Intra-State State GST</div>
            </div>
            <div class="jt-panel-card" style="padding: 1rem 1.15rem;">
                <div style="font-size: 0.7rem; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase; color: #7C6A5B;">IGST Collected</div>
                <div style="margin-top: 0.25rem; font-size: 1.35rem; font-weight: 800; color: #6D28D9;">₹{{ number_format($totals['igst'], 2) }}</div>
                <div style="font-size: 0.74rem; color: #8C7A6B; margin-top: 2px;">Inter-State Integrated GST</div>
            </div>
            <div class="jt-panel-card" style="padding: 1rem 1.15rem; background: #FFFBF4;">
                <div style="font-size: 0.7rem; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase; color: #9A3412;">Total GST</div>
                <div style="margin-top: 0.25rem; font-size: 1.35rem; font-weight: 800; color: #15803D;">₹{{ number_format($totals['gst'], 2) }}</div>
                <div style="font-size: 0.74rem; color: #7C6A5B; margin-top: 2px;">Combined CGST+SGST+IGST</div>
            </div>
        </div>

        {{-- Filters --}}
        <div class="jt-panel-card" style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem;">
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search Order #, Customer, City or State..."
                class="jt-input-warm"
                style="flex: 1 1 240px; min-width: 0;"
            >

            <select wire:model.live="gstFilter" class="jt-input-warm" style="flex: 0 1 220px;">
                <option value="all">All Supply Types</option>
                <option value="intra">Intra-State (CGST + SGST)</option>
                <option value="inter">Inter-State (IGST)</option>
                <option value="none">No GST / Exempt</option>
            </select>

            <a
                href="{{ \App\Filament\Pages\GstSettingsPage::getUrl() }}"
                class="jt-btn-secondary"
                style="text-decoration: none; white-space: nowrap;"
            >
                GST Settings →
            </a>
        </div>

        {{-- Orders GST Table --}}
        <div style="background: #FFFFFF; border: 1px solid #E8DFD3; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 14px rgba(43,24,16,0.05);">
            <div class="jt-admin-table-wrap">
                <table class="jt-admin-table">
                    <thead>
                        <tr>
                            <th style="width: 15%;">Order</th>
                            <th style="width: 24%;">Customer &amp; State</th>
                            <th style="width: 17%;">Supply Type</th>
                            <th style="width: 15%;">Taxable</th>
                            <th>GST Breakdown</th>
                            <th style="width: 1%; white-space: nowrap; text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $order)
                            <tr>
                                <td data-label="Order">
                                    <a
                                        href="{{ \App\Filament\Resources\Orders\OrderResource::getUrl('edit', ['record' => $order->id]) }}"
                                        style="font-weight: 800; color: #2B1810; text-decoration: none; font-size: 0.88rem;"
                                    >
                                        {{ $order->order_number }}
                                    </a>
                                    <div style="font-size: 0.73rem; color: #7C6A5B; margin-top: 2px;">
                                        {{ $order->created_at?->format('d M Y') }}
                                    </div>
                                </td>

                                <td data-label="Customer & State">
                                    <div style="font-weight: 700; color: #2B1810; font-size: 0.86rem;">{{ $order->customer_name }}</div>
                                    <div style="font-size: 0.75rem; color: #7C6A5B;">
                                        {{ $order->city }}@if($order->state), <strong>{{ $order->state }}</strong>@endif
                                    </div>
                                    @if($order->seller_state)
                                        <div style="font-size: 0.7rem; color: #8C7A6B;">From: {{ $order->seller_state }}</div>
                                    @endif
                                </td>

                                <td data-label="Supply Type">
                                    @if($order->gst_type === 'intra')
                                        <span style="display: inline-flex; padding: 0.2rem 0.55rem; border-radius: 7px; background: #EFF6FF; border: 1px solid #BFDBFE; color: #1D4ED8; font-size: 0.72rem; font-weight: 700;">
                                            Intra-State
                                        </span>
                                        <div style="font-size: 0.7rem; color: #6B7280; margin-top: 2px;">CGST + SGST ({{ rtrim(rtrim(number_format((float) $order->gst_rate, 2), '0'), '.') }}%)</div>
                                    @elseif($order->gst_type === 'inter')
                                        <span style="display: inline-flex; padding: 0.2rem 0.55rem; border-radius: 7px; background: #F5F3FF; border: 1px solid #DDD6FE; color: #6D28D9; font-size: 0.72rem; font-weight: 700;">
                                            Inter-State
                                        </span>
                                        <div style="font-size: 0.7rem; color: #6B7280; margin-top: 2px;">IGST ({{ rtrim(rtrim(number_format((float) $order->gst_rate, 2), '0'), '.') }}%)</div>
                                    @else
                                        <span style="display: inline-flex; padding: 0.2rem 0.55rem; border-radius: 7px; background: #F3F4F6; border: 1px solid #E5E7EB; color: #4B5563; font-size: 0.72rem; font-weight: 700;">
                                            No GST
                                        </span>
                                    @endif
                                </td>

                                <td data-label="Taxable">
                                    <div style="font-weight: 700; color: #2B1810;">₹{{ number_format((float) $order->taxable_amount, 2) }}</div>
                                    <div style="font-size: 0.72rem; color: #7C6A5B;">Bill: ₹{{ number_format((int) $order->total_amount) }}</div>
                                </td>

                                <td data-label="GST Breakdown">
                                    <div style="font-weight: 800; color: #15803D; font-size: 0.88rem;">₹{{ number_format((float) $order->gst_total, 2) }}</div>
                                    @if($order->gst_type === 'intra' && (float) $order->gst_total > 0)
                                        <div style="font-size: 0.73rem; color: #4A372B;">
                                            CGST ₹{{ number_format((float) $order->cgst_amount, 2) }} · SGST ₹{{ number_format((float) $order->sgst_amount, 2) }}
                                        </div>
                                    @elseif($order->gst_type === 'inter' && (float) $order->gst_total > 0)
                                        <div style="font-size: 0.73rem; color: #4A372B;">
                                            IGST ₹{{ number_format((float) $order->igst_amount, 2) }}
                                        </div>
                                    @else
                                        <div style="font-size: 0.72rem; color: #9C8A7A;">—</div>
                                    @endif
                                </td>

                                <td data-label="Actions" class="jt-actions-cell">
                                    <div class="jt-actions-row">
                                        <button
                                            type="button"
                                            wire:click="downloadInvoice({{ $order->id }})"
                                            style="padding: 0.34rem 0.65rem; border-radius: 7px; border: 1px solid #E5DDD2; background: #FAF5EE; color: #2B1810; font-size: 0.74rem; font-weight: 700; cursor: pointer;"
                                        >
                                            Invoice
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="padding: 2.25rem 1rem; text-align: center; color: #7C6A5B;">
                                    No orders matched this GST filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.85rem 1rem; border-top: 1px solid #EFE7DC; background: #FCF9F5;">
                <div style="font-size: 0.8rem; color: #7C6A5B;">
                    Showing {{ $orders->firstItem() ?? 0 }} to {{ $orders->lastItem() ?? 0 }} of {{ $orders->total() }} {{ \Illuminate\Support\Str::plural('result', $orders->total()) }}
                </div>
                <div>
                    {{ $orders->links() }}
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
