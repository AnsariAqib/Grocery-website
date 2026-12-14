<x-filament-panels::page>
    @php
        $orders = $this->orders;
        $counts = $this->counts;
        $isSuperAdmin = (bool) auth('admin')->user()?->isSuperAdmin();
        $paymentsUrl = \App\Filament\Resources\Payments\PaymentResource::getUrl('index');
        $tabs = [
            ['key' => 'all', 'label' => 'All Orders', 'count' => $counts['all'], 'icon' => 'M3 7l9-4 9 4-9 4-9-4zm0 5l9 4 9-4m-18 5l9 4 9-4', 'badgeBg' => '#EDE4D8', 'badgeColor' => '#4A372B', 'iconColor' => '#D97706'],
            ['key' => 'confirmed', 'label' => 'Confirmed', 'count' => $counts['confirmed'], 'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z', 'badgeBg' => '#DBEAFE', 'badgeColor' => '#1D4ED8', 'iconColor' => '#2563EB'],
            ['key' => 'shipment_failed', 'label' => 'Shipment Failed', 'count' => $counts['shipment_failed'], 'icon' => 'M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z', 'badgeBg' => '#FEE2E2', 'badgeColor' => '#B91C1C', 'iconColor' => '#DC2626'],
            ['key' => 'in_progress', 'label' => 'Packed / Out for Delivery', 'count' => $counts['in_progress'], 'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4', 'badgeBg' => '#EDE9FE', 'badgeColor' => '#6D28D9', 'iconColor' => '#7C3AED'],
            ['key' => 'delivery_failed', 'label' => 'Delivery Failed', 'count' => $counts['delivery_failed'], 'icon' => 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z', 'badgeBg' => '#FFEDD5', 'badgeColor' => '#C2410C', 'iconColor' => '#EA580C'],
            ['key' => 'delivered', 'label' => 'Delivered', 'count' => $counts['delivered'], 'icon' => 'M5 13l4 4L19 7', 'badgeBg' => '#DCFCE7', 'badgeColor' => '#15803D', 'iconColor' => '#16A34A'],
            ['key' => 'rto', 'label' => 'RTO', 'count' => $counts['rto'], 'icon' => 'M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6', 'badgeBg' => '#FCE7F3', 'badgeColor' => '#9D174D', 'iconColor' => '#DB2777'],
            ['key' => 'pending', 'label' => 'Unpaid / Pending', 'count' => $counts['pending'], 'icon' => 'M6 2h12v4l-4 4 4 4v4H6v-4l4-4-4-4V2z', 'badgeBg' => '#FEF3C7', 'badgeColor' => '#B45309', 'iconColor' => '#D97706'],
            ['key' => 'archived', 'label' => 'Cancelled / Deleted', 'count' => $counts['archived'], 'icon' => 'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z', 'badgeBg' => '#FEE2E2', 'badgeColor' => '#B91C1C', 'iconColor' => '#DC2626'],
        ];
    @endphp

    <div style="display: flex; flex-direction: column; gap: 1.1rem;">
        <p style="margin: -0.75rem 0 0.25rem; font-size: 0.9rem; color: #7C6A5B;">
            Automated Delhivery shipment &amp; live delivery status tracking.
        </p>

        {{-- Status Filter Pill Tabs --}}
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.55rem;">
            @foreach($tabs as $tab)
                @php $isActive = $activeTab === $tab['key']; @endphp
                <button
                    type="button"
                    wire:click="setTab('{{ $tab['key'] }}')"
                    style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.5rem 0.85rem; border-radius: 12px; font-size: 0.82rem; font-weight: 700; cursor: pointer; transition: all 0.16s ease; border: 1px solid {{ $isActive ? '#2B1810' : '#E8DFD3' }}; background: {{ $isActive ? '#2B1810' : '#FFFFFF' }}; color: {{ $isActive ? '#FFFFFF' : '#2B1810' }}; box-shadow: {{ $isActive ? '0 6px 14px rgba(43,24,16,0.18)' : '0 1px 3px rgba(43,24,16,0.04)' }};"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="{{ $isActive ? '#F5A60A' : $tab['iconColor'] }}" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $tab['icon'] }}" />
                    </svg>
                    <span>{{ $tab['label'] }}</span>
                    <span style="min-width: 22px; height: 22px; padding: 0 6px; border-radius: 7px; font-size: 0.74rem; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; background: {{ $isActive ? 'rgba(255,255,255,0.18)' : $tab['badgeBg'] }}; color: {{ $isActive ? '#FFFFFF' : $tab['badgeColor'] }};">
                        {{ $tab['count'] }}
                    </span>
                </button>
            @endforeach
        </div>

        {{-- Search Bar + Sync All Visible + Date Range + Export --}}
        <form
            wire:submit="applySearch"
            style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; background: #FFFFFF; border: 1px solid #E8DFD3; border-radius: 14px; padding: 0.7rem 0.85rem; box-shadow: 0 2px 8px rgba(43,24,16,0.04);"
        >
            <div style="display: flex; flex: 1 1 340px; align-items: center; gap: 0.6rem;">
                <div style="position: relative; flex: 1;">
                    <span style="position: absolute; left: 0.85rem; top: 50%; transform: translateY(-50%); color: #8C7A6B; pointer-events: none;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </span>
                    <input
                        type="text"
                        wire:model="searchInput"
                        placeholder="Search by Order ID, AWB, Customer, Phone or Item..."
                        style="width: 100%; height: 40px; padding: 0 0.9rem 0 2.45rem; border: 1px solid #E5DDD2; border-radius: 10px; font-size: 0.86rem; color: #2B1810; background: #FCF9F5; outline: none;"
                    >
                </div>

                <button
                    type="submit"
                    style="height: 40px; padding: 0 1.15rem; border-radius: 10px; border: none; background: #2B1810; color: #FFFFFF; font-size: 0.84rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.45rem; cursor: pointer;"
                >
                    Search
                </button>

                @if($searchQuery !== '')
                    <button
                        type="button"
                        wire:click="clearSearch"
                        style="height: 40px; padding: 0 0.85rem; border-radius: 10px; border: 1px solid #E5DDD2; background: #FFFFFF; color: #7C6A5B; font-size: 0.8rem; font-weight: 600; cursor: pointer;"
                    >
                        Clear
                    </button>
                @endif
            </div>

            <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
                <select
                    wire:model.live="dateRange"
                    style="height: 40px; padding: 0 0.85rem; border: 1px solid #E5DDD2; border-radius: 10px; font-size: 0.83rem; font-weight: 600; color: #4A372B; background: #FFFFFF; cursor: pointer;"
                >
                    <option value="all">All Dates</option>
                    <option value="today">Today</option>
                    <option value="7d">Last 7 Days</option>
                    <option value="30d">Last 30 Days</option>
                </select>

                <button
                    type="button"
                    wire:click="syncVisibleOrders"
                    wire:loading.attr="disabled"
                    style="height: 40px; padding: 0 0.95rem; border-radius: 10px; border: 1px solid #BFDBFE; background: #EFF6FF; color: #1D4ED8; font-size: 0.83rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.4rem; cursor: pointer;"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    Sync All Visible
                </button>

                <button
                    type="button"
                    wire:click="openPickupModal"
                    style="height: 40px; padding: 0 0.95rem; border-radius: 10px; border: 1px solid #FDE68A; background: #FFFBEB; color: #92400E; font-size: 0.83rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.4rem; cursor: pointer;"
                >
                    Schedule Pickup
                </button>

                <button
                    type="button"
                    wire:click="exportCsv"
                    style="height: 40px; padding: 0 0.95rem; border-radius: 10px; border: 1px solid #E5DDD2; background: #FFFFFF; color: #2B1810; font-size: 0.83rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.4rem; cursor: pointer;"
                >
                    Export
                </button>
            </div>
        </form>

        {{-- Orders Table --}}
        <div style="display: flex; flex-direction: column; width: 100%; background: #FFFFFF; border: 1px solid #E8DFD3; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 14px rgba(43,24,16,0.05);">
            <div class="jt-admin-table-wrap">
                <table class="jt-admin-table">
                    <thead>
                        <tr>
                            <th style="width: 14%;">Order</th>
                            <th style="width: 24%;">Customer</th>
                            <th style="width: 19%;">Total &amp; Payment</th>
                            <th>Status &amp; Tracking</th>
                            <th style="width: 1%; white-space: nowrap; text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $order)
                            @php
                                $itemCount = is_array($order->items) ? count($order->items) : 0;
                                $statusMeta = match($order->status) {
                                    \App\Models\Order::STATUS_PENDING => ['bg' => '#FEF3C7', 'border' => '#FDE68A', 'color' => '#B45309', 'label' => 'Pending'],
                                    \App\Models\Order::STATUS_CONFIRMED => ['bg' => '#DBEAFE', 'border' => '#BFDBFE', 'color' => '#1D4ED8', 'label' => 'Confirmed'],
                                    \App\Models\Order::STATUS_PACKED => ['bg' => '#EDE9FE', 'border' => '#DDD6FE', 'color' => '#6D28D9', 'label' => 'Packed'],
                                    \App\Models\Order::STATUS_SHIPPED => ['bg' => '#E0E7FF', 'border' => '#C7D2FE', 'color' => '#4338CA', 'label' => 'Out for Delivery'],
                                    \App\Models\Order::STATUS_DELIVERY_FAILED => ['bg' => '#FFEDD5', 'border' => '#FED7AA', 'color' => '#C2410C', 'label' => 'Delivery Failed'],
                                    \App\Models\Order::STATUS_DELIVERED => ['bg' => '#DCFCE7', 'border' => '#BBF7D0', 'color' => '#15803D', 'label' => 'Delivered'],
                                    \App\Models\Order::STATUS_RTO => ['bg' => '#FCE7F3', 'border' => '#FBCFE8', 'color' => '#9D174D', 'label' => 'RTO'],
                                    \App\Models\Order::STATUS_CANCELLED => ['bg' => '#FEE2E2', 'border' => '#FECACA', 'color' => '#B91C1C', 'label' => 'Cancelled'],
                                    default => ['bg' => '#F3F4F6', 'border' => '#E5E7EB', 'color' => '#4B5563', 'label' => ucfirst((string) $order->status)],
                                };
                                $payStatus = (string) ($order->payment_status ?: 'unpaid');
                                $payMeta = match($payStatus) {
                                    \App\Models\Order::PAYMENT_STATUS_PAID => ['bg' => '#DCFCE7', 'color' => '#15803D', 'label' => 'Paid'],
                                    \App\Models\Order::PAYMENT_STATUS_REFUNDED => ['bg' => '#DBEAFE', 'color' => '#1D4ED8', 'label' => 'Refunded'],
                                    \App\Models\Order::PAYMENT_STATUS_FAILED, \App\Models\Order::PAYMENT_STATUS_EXPIRED => ['bg' => '#FEE2E2', 'color' => '#B91C1C', 'label' => ucfirst($payStatus)],
                                    default => ['bg' => '#F3F4F6', 'color' => '#4B5563', 'label' => 'Unpaid'],
                                };
                            @endphp
                            <tr style="{{ $order->trashed() ? 'background: #FFFBFB;' : '' }}">
                                <td data-label="Order">
                                    <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                        <a
                                            href="{{ \App\Filament\Resources\Orders\OrderResource::getUrl('edit', ['record' => $order->id]) }}"
                                            style="font-weight: 800; color: #2B1810; text-decoration: none; font-size: 0.88rem;"
                                        >
                                            {{ $order->order_number }}
                                        </a>
                                        @if(filled($order->shipment_error))
                                            <span
                                                title="{{ $order->shipment_error }}"
                                                style="display: inline-flex; align-items: center; justify-content: center; width: 18px; height: 18px; border-radius: 999px; background: #FEF2F2; border: 1px solid #FECACA; color: #DC2626; font-size: 0.7rem; font-weight: 900; cursor: help;"
                                            >
                                                !
                                            </span>
                                        @endif
                                    </div>
                                    <div style="font-size: 0.74rem; color: #7C6A5B; margin-top: 3px;">
                                        {{ $order->created_at?->diffForHumans() }}
                                    </div>
                                    @if($order->trashed())
                                        <div style="font-size: 0.68rem; font-weight: 700; color: #DC2626; margin-top: 2px;">Archived</div>
                                    @endif
                                </td>

                                <td data-label="Customer">
                                    <div style="font-weight: 700; color: #2B1810; font-size: 0.86rem;">{{ $order->customer_name }}</div>
                                    <div style="font-size: 0.75rem; color: #7C6A5B;">{{ $order->phone }} · {{ $order->city }} ({{ $order->pincode }})</div>
                                    @if($order->user)
                                        <div style="font-size: 0.71rem; color: #8C7A6B;">#USR-{{ $order->user->id }} · {{ $order->user->email }}</div>
                                    @endif
                                </td>

                                <td data-label="Total & Payment">
                                    <div style="font-weight: 800; color: #2B1810; font-size: 0.9rem;">
                                        ₹{{ number_format((int) $order->total_amount) }}
                                        <span style="font-weight: 500; font-size: 0.74rem; color: #7C6A5B;">· {{ $itemCount }} {{ Str::plural('item', $itemCount) }}</span>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 0.3rem; flex-wrap: wrap; margin-top: 4px;">
                                        <span style="display: inline-flex; padding: 0.14rem 0.45rem; border-radius: 6px; border: 1px solid #E5DDD2; background: #FFFFFF; font-size: 0.69rem; font-weight: 700; color: #4A372B;">
                                            {{ strtoupper((string) $order->payment_method) }}
                                        </span>
                                        <span style="display: inline-flex; padding: 0.14rem 0.5rem; border-radius: 6px; background: {{ $payMeta['bg'] }}; color: {{ $payMeta['color'] }}; font-size: 0.69rem; font-weight: 700;">
                                            {{ $payMeta['label'] }}
                                        </span>
                                    </div>
                                    @if($order->needsRefundReview())
                                        <div style="margin-top: 4px;">
                                            <a
                                                href="{{ $paymentsUrl }}"
                                                style="display: inline-flex; align-items: center; gap: 4px; padding: 0.14rem 0.45rem; border-radius: 6px; background: #FFF7ED; border: 1px solid #FDBA74; color: #C2410C; font-size: 0.68rem; font-weight: 800; text-decoration: none;"
                                            >
                                                Refund Pending ↗
                                            </a>
                                        </div>
                                    @endif
                                </td>

                                <td data-label="Status & Tracking">
                                    <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                                        <span style="display: inline-flex; align-items: center; padding: 0.22rem 0.6rem; border-radius: 8px; border: 1px solid {{ $statusMeta['border'] }}; background: {{ $statusMeta['bg'] }}; color: {{ $statusMeta['color'] }}; font-size: 0.73rem; font-weight: 700;">
                                            {{ $statusMeta['label'] }}
                                        </span>
                                        @if(filled($order->awb_number))
                                            <a
                                                href="https://www.delhivery.com/track-v2/package/{{ $order->awb_number }}"
                                                target="_blank"
                                                rel="noopener"
                                                style="font-family: monospace; font-size: 0.76rem; font-weight: 700; color: #1D4ED8; text-decoration: underline;"
                                            >
                                                {{ $order->awb_number }} ↗
                                            </a>
                                        @else
                                            <span style="font-size: 0.72rem; color: #9C8A7A;">No AWB</span>
                                        @endif
                                    </div>
                                    @if(filled($order->status_reason))
                                        <div title="{{ $order->status_reason }}" style="font-size: 0.72rem; color: #7C6A5B; margin-top: 3px;">
                                            {{ Str::limit($order->status_reason, 50) }}
                                        </div>
                                    @endif
                                    @if(filled($order->delhivery_status) || filled($order->delhivery_location))
                                        <div style="font-size: 0.72rem; color: #4A372B; margin-top: 2px;">
                                            {{ $order->delhivery_status ?: '' }}@if(filled($order->delhivery_location)) · {{ $order->delhivery_location }}@endif
                                            @if($order->last_tracked_at)
                                                <span style="color:#8C7A6B;">({{ $order->last_tracked_at->diffForHumans() }})</span>
                                            @endif
                                        </div>
                                    @endif
                                    @if(filled($order->shipment_error))
                                        <div title="{{ $order->shipment_error }}" style="font-size: 0.71rem; color: #DC2626; margin-top: 2px;">
                                            Error: {{ Str::limit($order->shipment_error, 55) }}
                                        </div>
                                    @endif
                                </td>

                                <td data-label="Actions" class="jt-actions-cell" style="text-align: right;">
                                    <div class="jt-actions-row">
                                        @if(! $order->trashed() && $order->status === \App\Models\Order::STATUS_CONFIRMED && blank($order->awb_number))
                                            <button
                                                type="button"
                                                wire:click="retryShipment({{ $order->id }})"
                                                wire:loading.attr="disabled"
                                                style="padding: 0.32rem 0.55rem; border-radius: 7px; border: 1px solid #FDBA74; background: #FFF7ED; color: #C2410C; font-size: 0.72rem; font-weight: 700; cursor: pointer;"
                                            >
                                                Retry
                                            </button>
                                        @endif

                                        @if(! $order->trashed() && filled($order->awb_number) && in_array($order->status, [\App\Models\Order::STATUS_PACKED, \App\Models\Order::STATUS_SHIPPED, \App\Models\Order::STATUS_DELIVERY_FAILED], true))
                                            <button
                                                type="button"
                                                wire:click="syncOrderNow({{ $order->id }})"
                                                wire:loading.attr="disabled"
                                                style="padding: 0.32rem 0.55rem; border-radius: 7px; border: 1px solid #DDD6FE; background: #F5F3FF; color: #6D28D9; font-size: 0.72rem; font-weight: 700; cursor: pointer;"
                                            >
                                                Sync
                                            </button>
                                        @endif

                                        <button
                                            type="button"
                                            wire:click="downloadInvoice({{ $order->id }})"
                                            style="padding: 0.32rem 0.55rem; border-radius: 7px; border: 1px solid #E5DDD2; background: #FAF5EE; color: #2B1810; font-size: 0.72rem; font-weight: 700; cursor: pointer;"
                                        >
                                            Invoice
                                        </button>

                                        @if(filled($order->awb_number))
                                            <button
                                                type="button"
                                                wire:click="downloadLabel({{ $order->id }})"
                                                style="padding: 0.32rem 0.55rem; border-radius: 7px; border: 1px solid #E5DDD2; background: #FFFFFF; color: #2B1810; font-size: 0.72rem; font-weight: 700; cursor: pointer;"
                                            >
                                                Label
                                            </button>

                                            <a
                                                href="https://www.delhivery.com/track-v2/package/{{ $order->awb_number }}"
                                                target="_blank"
                                                rel="noopener"
                                                style="padding: 0.32rem 0.55rem; border-radius: 7px; border: 1px solid #BFDBFE; background: #EFF6FF; color: #1D4ED8; font-size: 0.72rem; font-weight: 700; text-decoration: none;"
                                            >
                                                Track
                                            </a>
                                        @endif

                                        @if($isSuperAdmin)
                                            <button
                                                type="button"
                                                wire:click="openOverrideModal({{ $order->id }})"
                                                style="padding: 0.32rem 0.55rem; border-radius: 7px; border: 1px solid #FCA5A5; background: #FEF2F2; color: #B91C1C; font-size: 0.72rem; font-weight: 700; cursor: pointer;"
                                            >
                                                Override
                                            </button>
                                        @endif

                                        @if(! $order->trashed() && $order->canTransitionTo(\App\Models\Order::STATUS_CANCELLED))
                                            <button
                                                type="button"
                                                wire:click="openDeleteModal({{ $order->id }})"
                                                title="Cancel & Archive with Reason"
                                                style="width: 28px; height: 28px; border-radius: 7px; border: 1px solid #FECACA; background: #FEF2F2; color: #DC2626; cursor: pointer; display: inline-flex; align-items: center; justify-content: center;"
                                            >
                                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        @elseif($order->trashed())
                                            <button
                                                type="button"
                                                wire:click="restoreOrder({{ $order->id }})"
                                                style="padding: 0.32rem 0.55rem; border-radius: 7px; border: 1px solid #E5DDD2; background: #FAF5EE; color: #2B1810; font-size: 0.72rem; font-weight: 700; cursor: pointer;"
                                            >
                                                Restore
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" style="padding: 2.5rem 1rem; text-align: center; color: #7C6A5B; font-size: 0.9rem;">
                                    No orders found for this filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Footer Pagination --}}
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.85rem 1rem; border-top: 1px solid #EFE7DC; background: #FCF9F5;">
                <div style="font-size: 0.8rem; color: #7C6A5B;">
                    Showing {{ $orders->firstItem() ?? 0 }} to {{ $orders->lastItem() ?? 0 }} of {{ $orders->total() }} {{ Str::plural('result', $orders->total()) }}
                </div>

                <div style="display: flex; align-items: center; gap: 0.85rem;">
                    <div style="display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.8rem; color: #7C6A5B;">
                        <span>Rows per page:</span>
                        <select
                            wire:model.live="perPage"
                            style="height: 32px; padding: 0 0.5rem; border: 1px solid #E5DDD2; border-radius: 8px; background: #FFFFFF; color: #2B1810; font-weight: 700;"
                        >
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>
                    </div>

                    @if($orders->hasPages())
                        <div style="display: inline-flex; align-items: center; gap: 0.3rem;">
                            <button
                                type="button"
                                wire:click="previousPage"
                                @disabled($orders->onFirstPage())
                                style="width: 32px; height: 32px; border-radius: 8px; border: 1px solid #E5DDD2; background: #FFFFFF; color: #2B1810; cursor: pointer;"
                            >
                                ‹
                            </button>
                            <span style="min-width: 32px; height: 32px; padding: 0 0.5rem; border-radius: 8px; background: #2B1810; color: #FFFFFF; font-size: 0.8rem; font-weight: 700; display: inline-flex; align-items: center; justify-content: center;">
                                {{ $orders->currentPage() }}
                            </span>
                            <button
                                type="button"
                                wire:click="nextPage"
                                @disabled(! $orders->hasMorePages())
                                style="width: 32px; height: 32px; border-radius: 8px; border: 1px solid #E5DDD2; background: #FFFFFF; color: #2B1810; cursor: pointer;"
                            >
                                ›
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Super Admin Override Modal --}}
    @if($overrideModalOpen && $isSuperAdmin)
        <div style="position: fixed; inset: 0; z-index: 50; background: rgba(43,24,16,0.55); display: flex; align-items: center; justify-content: center; padding: 1rem;">
            <div style="width: 100%; max-width: 500px; background: #FFFFFF; border-radius: 16px; border: 1px solid #E8DFD3; padding: 1.5rem; box-shadow: 0 24px 48px rgba(43,24,16,0.24);">
                <h3 style="font-family: 'Playfair Display', Georgia, serif; font-size: 1.25rem; font-weight: 700; color: #991B1B; margin: 0 0 0.35rem;">
                    Super Admin Status Override
                </h3>
                <p style="font-size: 0.8rem; color: #7C6A5B; margin: 0 0 1rem;">
                    Use only for exceptional manual interventions. Every override is permanently logged with your Admin ID and reason.
                </p>

                @if(in_array($overrideFromStatus, [\App\Models\Order::STATUS_CANCELLED, \App\Models\Order::STATUS_RTO], true) || $overrideHasAwb)
                    <div style="padding: 0.7rem 0.85rem; border-radius: 10px; background: #FFF7ED; border: 1px solid #FDBA74; color: #9A3412; font-size: 0.78rem; margin-bottom: 0.9rem; line-height: 1.45;">
                        <strong>Reopen Warning:</strong> Reopening a Cancelled/RTO order back to <strong>Pending / Confirmed</strong> resets its previous AWB, shipment error, and tracking fields so you can create a fresh shipment via <strong>Retry Shipment</strong>.
                    </div>
                @endif

                <form wire:submit="saveOverride" style="display: flex; flex-direction: column; gap: 0.9rem;">
                    <div>
                        <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #4A372B; margin-bottom: 0.3rem;">New Order Status *</label>
                        <select wire:model="overrideStatus" style="width: 100%; height: 42px; border: 1px solid #E0D5C5; border-radius: 10px; padding: 0 0.75rem; background: #FFFFFF;">
                            @foreach(\App\Models\Order::STATUSES as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('overrideStatus')
                            <div style="font-size: 0.75rem; color: #DC2626; margin-top: 0.25rem;">{{ $message }}</div>
                        @enderror
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #4A372B; margin-bottom: 0.3rem;">Mandatory Override Reason (min 5 chars) *</label>
                        <textarea wire:model="overrideReason" rows="3" required minlength="5" placeholder="Explain why this manual override is needed..." style="width: 100%; border: 1px solid #E0D5C5; border-radius: 10px; padding: 0.6rem 0.75rem;"></textarea>
                        @error('overrideReason')
                            <div style="font-size: 0.75rem; color: #DC2626; margin-top: 0.25rem;">{{ $message }}</div>
                        @enderror
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 0.6rem; margin-top: 0.4rem;">
                        <button type="button" wire:click="$set('overrideModalOpen', false)" style="padding: 0.5rem 1rem; border-radius: 10px; border: 1px solid #E0D5C5; background: #FFFFFF; color: #2B1810; font-weight: 600; cursor: pointer;">
                            Cancel
                        </button>
                        <button type="submit" style="padding: 0.5rem 1.25rem; border-radius: 10px; border: none; background: #B91C1C; color: #FFFFFF; font-weight: 700; cursor: pointer;">
                            Apply Override
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Cancel & Delete with Reason Modal --}}
    @if($deleteModalOpen)
        <div style="position: fixed; inset: 0; z-index: 50; background: rgba(43,24,16,0.55); display: flex; align-items: center; justify-content: center; padding: 1rem;">
            <div style="width: 100%; max-width: 480px; background: #FFFFFF; border-radius: 16px; border: 1px solid #E8DFD3; padding: 1.5rem; box-shadow: 0 24px 48px rgba(43,24,16,0.24);">
                <h3 style="font-family: 'Playfair Display', Georgia, serif; font-size: 1.25rem; font-weight: 700; color: #B91C1C; margin: 0 0 0.35rem;">
                    Cancel &amp; Archive Order
                </h3>
                <p style="font-size: 0.82rem; color: #7C6A5B; margin: 0 0 1rem;">
                    Enter the reason why this order was cancelled. If an AWB exists, Delhivery cancellation will be requested automatically.
                </p>

                <form wire:submit="confirmDelete" style="display: flex; flex-direction: column; gap: 0.9rem;">
                    <div>
                        <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #4A372B; margin-bottom: 0.3rem;">Reason / Message *</label>
                        <textarea wire:model="deleteReason" rows="3" required placeholder="e.g. Stock unavailable / Delivery area not serviceable" style="width: 100%; border: 1px solid #E0D5C5; border-radius: 10px; padding: 0.6rem 0.75rem;"></textarea>
                        @error('deleteReason')
                            <div style="font-size: 0.75rem; color: #DC2626; margin-top: 0.25rem;">{{ $message }}</div>
                        @enderror
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 0.6rem; margin-top: 0.4rem;">
                        <button type="button" wire:click="$set('deleteModalOpen', false)" style="padding: 0.5rem 1rem; border-radius: 10px; border: 1px solid #E0D5C5; background: #FFFFFF; color: #2B1810; font-weight: 600; cursor: pointer;">
                            Keep Order
                        </button>
                        <button type="submit" style="padding: 0.5rem 1.25rem; border-radius: 10px; border: none; background: #DC2626; color: #FFFFFF; font-weight: 700; cursor: pointer;">
                            Cancel &amp; Archive
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
    {{-- Schedule Delhivery Pickup Modal --}}
    @if($pickupModalOpen)
        <div wire:keydown.escape.window="$set('pickupModalOpen', false)" style="position: fixed; inset: 0; z-index: 50; background: rgba(43,24,16,0.55); display: flex; align-items: center; justify-content: center; padding: 1rem;">
            <div style="width: 100%; max-width: 440px; background: #FFFFFF; border-radius: 16px; border: 1px solid #E8DFD3; padding: 1.5rem; box-shadow: 0 24px 48px rgba(43,24,16,0.24);">
                <h3 style="font-family: 'Playfair Display', Georgia, serif; font-size: 1.25rem; font-weight: 700; color: #2B1810; margin: 0 0 0.35rem;">
                    Schedule Courier Pickup
                </h3>
                <p style="font-size: 0.82rem; color: #7C6A5B; margin: 0 0 1rem;">
                    Request Delhivery to pick up packed shipments from your configured warehouse.
                </p>

                <form wire:submit="submitPickup" style="display: flex; flex-direction: column; gap: 0.9rem;">
                    <div>
                        <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #4A372B; margin-bottom: 0.3rem;">Pickup Date *</label>
                        <input type="date" wire:model="pickupDate" required style="width: 100%; height: 42px; border: 1px solid #E0D5C5; border-radius: 10px; padding: 0 0.75rem;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #4A372B; margin-bottom: 0.3rem;">Pickup Time *</label>
                        <input type="text" wire:model="pickupTime" required placeholder="14:00:00" style="width: 100%; height: 42px; border: 1px solid #E0D5C5; border-radius: 10px; padding: 0 0.75rem;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #4A372B; margin-bottom: 0.3rem;">Expected Package Count *</label>
                        <input type="number" wire:model="pickupCount" min="1" max="500" required style="width: 100%; height: 42px; border: 1px solid #E0D5C5; border-radius: 10px; padding: 0 0.75rem;">
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 0.6rem; margin-top: 0.4rem;">
                        <button type="button" wire:click="$set('pickupModalOpen', false)" style="padding: 0.5rem 1rem; border-radius: 10px; border: 1px solid #E0D5C5; background: #FFFFFF; color: #2B1810; font-weight: 600; cursor: pointer;">
                            Cancel
                        </button>
                        <button type="submit" style="padding: 0.5rem 1.25rem; border-radius: 10px; border: none; background: #2B1810; color: #FFFFFF; font-weight: 700; cursor: pointer;">
                            Request Pickup
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</x-filament-panels::page>
