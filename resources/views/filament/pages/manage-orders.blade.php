<x-filament-panels::page>
    @php
        $counts = $this->counts;
        $orders = $this->orders;
        $tabs = [
            ['key' => 'all', 'label' => 'All Orders', 'count' => $counts['all'], 'icon' => 'M3 7l9-4 9 4-9 4-9-4zm0 5l9 4 9-4m-18 5l9 4 9-4', 'badgeBg' => '#EDE4D8', 'badgeColor' => '#4A372B', 'iconColor' => '#D97706'],
            ['key' => 'pending', 'label' => 'Pending', 'count' => $counts['pending'], 'icon' => 'M6 2h12v4l-4 4 4 4v4H6v-4l4-4-4-4V2z', 'badgeBg' => '#FEF3C7', 'badgeColor' => '#B45309', 'iconColor' => '#D97706'],
            ['key' => 'confirmed', 'label' => 'Confirmed', 'count' => $counts['confirmed'], 'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z', 'badgeBg' => '#DBEAFE', 'badgeColor' => '#1D4ED8', 'iconColor' => '#2563EB'],
            ['key' => 'in_progress', 'label' => 'Packed / Shipped', 'count' => $counts['in_progress'], 'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4', 'badgeBg' => '#EDE9FE', 'badgeColor' => '#6D28D9', 'iconColor' => '#7C3AED'],
            ['key' => 'delivered', 'label' => 'Delivered', 'count' => $counts['delivered'], 'icon' => 'M5 13l4 4L19 7', 'badgeBg' => '#DCFCE7', 'badgeColor' => '#15803D', 'iconColor' => '#16A34A'],
            ['key' => 'archived', 'label' => 'Cancelled / Deleted', 'count' => $counts['archived'], 'icon' => 'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z', 'badgeBg' => '#FEE2E2', 'badgeColor' => '#B91C1C', 'iconColor' => '#DC2626'],
        ];
    @endphp

    <div style="display: flex; flex-direction: column; gap: 1.1rem;">
        {{-- Subtitle --}}
        <p style="margin: -0.75rem 0 0.25rem; font-size: 0.9rem; color: #7C6A5B;">
            Track, confirm and manage all customer orders in one place.
        </p>

        {{-- Status Filter Pill Tabs --}}
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.65rem;">
            @foreach($tabs as $tab)
                @php $isActive = $activeTab === $tab['key']; @endphp
                <button
                    type="button"
                    wire:click="setTab('{{ $tab['key'] }}')"
                    style="display: inline-flex; align-items: center; gap: 0.55rem; padding: 0.55rem 0.95rem; border-radius: 12px; font-size: 0.85rem; font-weight: 700; cursor: pointer; transition: all 0.16s ease; border: 1px solid {{ $isActive ? '#2B1810' : '#E8DFD3' }}; background: {{ $isActive ? '#2B1810' : '#FFFFFF' }}; color: {{ $isActive ? '#FFFFFF' : '#2B1810' }}; box-shadow: {{ $isActive ? '0 6px 14px rgba(43,24,16,0.18)' : '0 1px 3px rgba(43,24,16,0.04)' }};"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="{{ $isActive ? '#F5A60A' : $tab['iconColor'] }}" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $tab['icon'] }}" />
                    </svg>
                    <span>{{ $tab['label'] }}</span>
                    <span style="min-width: 22px; height: 22px; padding: 0 6px; border-radius: 7px; font-size: 0.75rem; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; background: {{ $isActive ? 'rgba(255,255,255,0.18)' : $tab['badgeBg'] }}; color: {{ $isActive ? '#FFFFFF' : $tab['badgeColor'] }};">
                        {{ $tab['count'] }}
                    </span>
                </button>
            @endforeach
        </div>

        {{-- Search Bar + Search Button + Date Range + Export --}}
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
                        placeholder="Search by Order ID, Customer, Phone or Item..."
                        style="width: 100%; height: 40px; padding: 0 0.9rem 0 2.45rem; border: 1px solid #E5DDD2; border-radius: 10px; font-size: 0.86rem; color: #2B1810; background: #FCF9F5; outline: none;"
                    >
                </div>

                <button
                    type="submit"
                    style="height: 40px; padding: 0 1.15rem; border-radius: 10px; border: none; background: #2B1810; color: #FFFFFF; font-size: 0.84rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.45rem; cursor: pointer;"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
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

            <div style="display: flex; align-items: center; gap: 0.6rem;">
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
                    wire:click="exportCsv"
                    style="height: 40px; padding: 0 0.95rem; border-radius: 10px; border: 1px solid #E5DDD2; background: #FFFFFF; color: #2B1810; font-size: 0.83rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.4rem; cursor: pointer;"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V3" />
                    </svg>
                    Export
                </button>
            </div>
        </form>

        {{-- Orders Table --}}
        <div style="display: flex; flex-direction: column; width: 100%; background: #FFFFFF; border: 1px solid #E8DFD3; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 14px rgba(43,24,16,0.05);">
            <div style="width: 100%; overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; text-align: left;">
                    <thead>
                        <tr style="background: #F4EDE3; border-bottom: 1px solid #E8DFD3;">
                            <th style="padding: 0.85rem 0.9rem; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; color: #6E5A49; text-transform: uppercase; white-space: nowrap;">Order ID</th>
                            <th style="padding: 0.85rem 0.9rem; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; color: #6E5A49; text-transform: uppercase; white-space: nowrap;">Customer</th>
                            <th style="padding: 0.85rem 0.9rem; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; color: #6E5A49; text-transform: uppercase; white-space: nowrap;">User ID / Email</th>
                            <th style="padding: 0.85rem 0.9rem; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; color: #6E5A49; text-transform: uppercase; white-space: nowrap;">Landmark</th>
                            <th style="padding: 0.85rem 0.9rem; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; color: #6E5A49; text-transform: uppercase; white-space: nowrap;">State</th>
                            <th style="padding: 0.85rem 0.9rem; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; color: #6E5A49; text-transform: uppercase; white-space: nowrap;">Items</th>
                            <th style="padding: 0.85rem 0.9rem; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; color: #6E5A49; text-transform: uppercase; white-space: nowrap;">Total</th>
                            <th style="padding: 0.85rem 0.9rem; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; color: #6E5A49; text-transform: uppercase; white-space: nowrap;">Payment</th>
                            <th style="padding: 0.85rem 0.9rem; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; color: #6E5A49; text-transform: uppercase; white-space: nowrap;">Status</th>
                            <th style="padding: 0.85rem 0.9rem; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; color: #6E5A49; text-transform: uppercase; white-space: nowrap;">Reason / Message</th>
                            <th style="padding: 0.85rem 0.9rem; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; color: #6E5A49; text-transform: uppercase; white-space: nowrap;">Placed</th>
                            <th style="padding: 0.85rem 0.9rem; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; color: #6E5A49; text-transform: uppercase; text-align: right; white-space: nowrap;">Actions</th>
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
                                    \App\Models\Order::STATUS_DELIVERED => ['bg' => '#DCFCE7', 'border' => '#BBF7D0', 'color' => '#15803D', 'label' => 'Delivered'],
                                    \App\Models\Order::STATUS_CANCELLED => ['bg' => '#FEE2E2', 'border' => '#FECACA', 'color' => '#B91C1C', 'label' => 'Cancelled'],
                                    default => ['bg' => '#F3F4F6', 'border' => '#E5E7EB', 'color' => '#4B5563', 'label' => ucfirst((string) $order->status)],
                                };
                            @endphp
                            <tr style="border-top: 1px solid #EFE7DC; {{ $order->trashed() ? 'background: #FFFBFB;' : '' }}">
                                <td style="padding: 0.9rem 1rem; white-space: nowrap;">
                                    <a
                                        href="{{ \App\Filament\Resources\Orders\OrderResource::getUrl('edit', ['record' => $order->id]) }}"
                                        style="font-weight: 800; color: #2B1810; text-decoration: none; font-size: 0.9rem;"
                                    >
                                        {{ $order->order_number }}
                                    </a>
                                    @if($order->trashed())
                                        <div style="font-size: 0.68rem; font-weight: 700; color: #DC2626; margin-top: 2px;">Archived</div>
                                    @endif
                                </td>
                                <td style="padding: 0.9rem 1rem;">
                                    <div style="font-weight: 700; color: #2B1810; font-size: 0.88rem;">{{ $order->customer_name }}</div>
                                    <div style="font-size: 0.78rem; color: #7C6A5B;">{{ $order->phone }} · {{ $order->city }}</div>
                                </td>
                                <td style="padding: 0.9rem 1rem; white-space: nowrap;">
                                    @if($order->user)
                                        <div style="font-weight: 700; color: #2B1810; font-size: 0.82rem;">#USR-{{ $order->user->id }}</div>
                                        <div style="font-size: 0.76rem; color: #7C6A5B;">{{ $order->user->email }}</div>
                                    @else
                                        <span style="font-size: 0.78rem; color: #9C8A7A;">—</span>
                                    @endif
                                </td>
                                <td style="padding: 0.9rem 1rem; max-width: 180px; font-size: 0.82rem; color: #4A372B;">
                                    {{ $order->landmark ?: '—' }}
                                </td>
                                <td style="padding: 0.9rem 1rem; white-space: nowrap; font-size: 0.82rem; color: #4A372B;">
                                    {{ $order->state ?: '—' }}
                                </td>
                                <td style="padding: 0.9rem 1rem; white-space: nowrap;">
                                    <span style="display: inline-flex; padding: 0.25rem 0.65rem; border-radius: 8px; background: #FAF5EE; border: 1px solid #E8DFD3; font-size: 0.78rem; font-weight: 700; color: #4A372B;">
                                        {{ $itemCount }} {{ Str::plural('item', $itemCount) }}
                                    </span>
                                </td>
                                <td style="padding: 0.9rem 1rem; font-weight: 800; color: #2B1810; font-size: 0.95rem; white-space: nowrap;">
                                    ₹{{ number_format((int) $order->total_amount) }}
                                </td>
                                <td style="padding: 0.9rem 1rem; white-space: nowrap;">
                                    <span style="display: inline-flex; padding: 0.22rem 0.6rem; border-radius: 7px; border: 1px solid #E5DDD2; background: #FFFFFF; font-size: 0.75rem; font-weight: 700; color: #4A372B;">
                                        {{ strtoupper((string) $order->payment_method) }}
                                    </span>
                                </td>
                                <td style="padding: 0.9rem 1rem; white-space: nowrap;">
                                    <span style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.28rem 0.7rem; border-radius: 9px; border: 1px solid {{ $statusMeta['border'] }}; background: {{ $statusMeta['bg'] }}; color: {{ $statusMeta['color'] }}; font-size: 0.76rem; font-weight: 700;">
                                        {{ $statusMeta['label'] }}
                                    </span>
                                </td>
                                <td style="padding: 0.9rem 1rem; max-width: 220px; font-size: 0.8rem; color: #6E5A49;">
                                    {{ $order->status_reason ?: '—' }}
                                </td>
                                <td style="padding: 0.9rem 1rem; font-size: 0.8rem; color: #7C6A5B; white-space: nowrap;">
                                    {{ $order->created_at?->diffForHumans() }}
                                </td>
                                <td style="padding: 0.9rem 1rem; text-align: right; white-space: nowrap;">
                                    <div style="display: inline-flex; align-items: center; gap: 0.45rem;">
                                        @if(! $order->trashed() && $order->status === \App\Models\Order::STATUS_PENDING)
                                            <button
                                                type="button"
                                                wire:click="confirmOrder({{ $order->id }})"
                                                style="padding: 0.38rem 0.75rem; border-radius: 9px; border: 1px solid #BBF7D0; background: #F0FDF4; color: #15803D; font-size: 0.78rem; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 0.3rem;"
                                            >
                                                ✓ Confirm
                                            </button>
                                        @endif

                                        @if(! $order->trashed())
                                            <button
                                                type="button"
                                                wire:click="openStatusModal({{ $order->id }})"
                                                style="padding: 0.38rem 0.75rem; border-radius: 9px; border: 1px solid #BFDBFE; background: #EFF6FF; color: #1D4ED8; font-size: 0.78rem; font-weight: 700; cursor: pointer;"
                                            >
                                                ↻ Status
                                            </button>

                                            <button
                                                type="button"
                                                wire:click="openDeleteModal({{ $order->id }})"
                                                title="Cancel & Delete with Reason"
                                                style="width: 32px; height: 32px; border-radius: 9px; border: 1px solid #FECACA; background: #FEF2F2; color: #DC2626; cursor: pointer; display: inline-flex; align-items: center; justify-content: center;"
                                            >
                                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        @else
                                            <button
                                                type="button"
                                                wire:click="restoreOrder({{ $order->id }})"
                                                style="padding: 0.38rem 0.75rem; border-radius: 9px; border: 1px solid #E5DDD2; background: #FAF5EE; color: #2B1810; font-size: 0.78rem; font-weight: 700; cursor: pointer;"
                                            >
                                                Restore
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" style="padding: 2.5rem 1rem; text-align: center; color: #7C6A5B; font-size: 0.9rem;">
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

    {{-- Status Update Modal --}}
    @if($statusModalOpen)
        <div style="position: fixed; inset: 0; z-index: 50; background: rgba(43,24,16,0.55); display: flex; align-items: center; justify-content: center; padding: 1rem;">
            <div style="width: 100%; max-width: 480px; background: #FFFFFF; border-radius: 16px; border: 1px solid #E8DFD3; padding: 1.5rem; box-shadow: 0 24px 48px rgba(43,24,16,0.24);">
                <h3 style="font-family: 'Playfair Display', Georgia, serif; font-size: 1.25rem; font-weight: 700; color: #2B1810; margin: 0 0 1rem;">
                    Update Order Status
                </h3>

                <form wire:submit="saveStatus" style="display: flex; flex-direction: column; gap: 0.9rem;">
                    <div>
                        <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #4A372B; margin-bottom: 0.3rem;">Order Status</label>
                        <select wire:model="modalStatus" style="width: 100%; height: 42px; border: 1px solid #E0D5C5; border-radius: 10px; padding: 0 0.75rem; background: #FFFFFF;">
                            @foreach(\App\Models\Order::STATUSES as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #4A372B; margin-bottom: 0.3rem;">Reason / Message (Optional)</label>
                        <textarea wire:model="modalReason" rows="2" placeholder="Optional note or reason for the customer..." style="width: 100%; border: 1px solid #E0D5C5; border-radius: 10px; padding: 0.6rem 0.75rem;"></textarea>
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #4A372B; margin-bottom: 0.3rem;">Internal Notes (Optional)</label>
                        <textarea wire:model="modalNotes" rows="2" style="width: 100%; border: 1px solid #E0D5C5; border-radius: 10px; padding: 0.6rem 0.75rem;"></textarea>
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 0.6rem; margin-top: 0.4rem;">
                        <button type="button" wire:click="$set('statusModalOpen', false)" style="padding: 0.5rem 1rem; border-radius: 10px; border: 1px solid #E0D5C5; background: #FFFFFF; color: #2B1810; font-weight: 600; cursor: pointer;">
                            Cancel
                        </button>
                        <button type="submit" style="padding: 0.5rem 1.25rem; border-radius: 10px; border: none; background: #2B1810; color: #FFFFFF; font-weight: 700; cursor: pointer;">
                            Save Status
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
                    Cancel &amp; Delete Order
                </h3>
                <p style="font-size: 0.82rem; color: #7C6A5B; margin: 0 0 1rem;">
                    Enter the reason why this order was not confirmed. It will stay searchable by Order ID in the database.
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
</x-filament-panels::page>

