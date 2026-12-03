<x-filament-panels::page>
    @php
        $counts = $this->counts;
        $inquiries = $this->inquiries;
        $tabs = [
            ['key' => 'all', 'label' => 'All Inquiries', 'count' => $counts['all'], 'badgeBg' => '#EDE4D8', 'badgeColor' => '#4A372B'],
            ['key' => 'new', 'label' => 'New', 'count' => $counts['new'], 'badgeBg' => '#FEF3C7', 'badgeColor' => '#B45309'],
            ['key' => 'resolved', 'label' => 'Resolved', 'count' => $counts['resolved'], 'badgeBg' => '#DCFCE7', 'badgeColor' => '#15803D'],
        ];
    @endphp

    <div style="display: flex; flex-direction: column; gap: 1.1rem;">
        <p style="margin: -0.75rem 0 0.25rem; font-size: 0.9rem; color: #7C6A5B;">
            Messages submitted by customers from the Contact Us page.
        </p>

        {{-- Status Filter Pills --}}
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.65rem;">
            @foreach($tabs as $tab)
                @php $isActive = $activeTab === $tab['key']; @endphp
                <button
                    type="button"
                    wire:click="setTab('{{ $tab['key'] }}')"
                    style="display: inline-flex; align-items: center; gap: 0.55rem; padding: 0.55rem 0.95rem; border-radius: 12px; font-size: 0.85rem; font-weight: 700; cursor: pointer; transition: all 0.16s ease; border: 1px solid {{ $isActive ? '#2B1810' : '#E8DFD3' }}; background: {{ $isActive ? '#2B1810' : '#FFFFFF' }}; color: {{ $isActive ? '#FFFFFF' : '#2B1810' }};"
                >
                    <span>{{ $tab['label'] }}</span>
                    <span style="min-width: 22px; height: 22px; padding: 0 6px; border-radius: 7px; font-size: 0.75rem; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; background: {{ $isActive ? 'rgba(255,255,255,0.18)' : $tab['badgeBg'] }}; color: {{ $isActive ? '#FFFFFF' : $tab['badgeColor'] }};">
                        {{ $tab['count'] }}
                    </span>
                </button>
            @endforeach
        </div>

        {{-- Search Bar + Search Button --}}
        <form
            wire:submit="applySearch"
            style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.65rem; background: #FFFFFF; border: 1px solid #E8DFD3; border-radius: 14px; padding: 0.7rem 0.85rem; box-shadow: 0 2px 8px rgba(43,24,16,0.04);"
        >
            <div style="position: relative; flex: 1 1 280px;">
                <span style="position: absolute; left: 0.85rem; top: 50%; transform: translateY(-50%); color: #8C7A6B; pointer-events: none;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </span>
                <input
                    type="text"
                    wire:model="searchInput"
                    placeholder="Search by Name, Phone, Email or Message..."
                    style="width: 100%; height: 40px; padding: 0 0.9rem 0 2.45rem; border: 1px solid #E5DDD2; border-radius: 10px; font-size: 0.86rem; color: #2B1810; background: #FCF9F5; outline: none;"
                >
            </div>

            <button
                type="submit"
                style="height: 40px; padding: 0 1.2rem; border-radius: 10px; border: none; background: #2B1810; color: #FFFFFF; font-size: 0.84rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.45rem; cursor: pointer;"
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
        </form>

        {{-- Inquiries Table --}}
        <div style="display: flex; flex-direction: column; width: 100%; background: #FFFFFF; border: 1px solid #E8DFD3; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 14px rgba(43,24,16,0.05);">
            <div style="width: 100%; overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; text-align: left;">
                    <thead>
                        <tr style="background: #F4EDE3; border-bottom: 1px solid #E8DFD3;">
                            <th style="padding: 0.85rem 1rem; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; color: #6E5A49; text-transform: uppercase; white-space: nowrap;">Customer</th>
                            <th style="padding: 0.85rem 1rem; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; color: #6E5A49; text-transform: uppercase; white-space: nowrap;">Phone</th>
                            <th style="padding: 0.85rem 1rem; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; color: #6E5A49; text-transform: uppercase; white-space: nowrap;">Inquiry Type</th>
                            <th style="padding: 0.85rem 1rem; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; color: #6E5A49; text-transform: uppercase; white-space: nowrap;">Message</th>
                            <th style="padding: 0.85rem 1rem; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; color: #6E5A49; text-transform: uppercase; white-space: nowrap;">Status</th>
                            <th style="padding: 0.85rem 1rem; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; color: #6E5A49; text-transform: uppercase; white-space: nowrap;">Received</th>
                            <th style="padding: 0.85rem 1rem; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; color: #6E5A49; text-transform: uppercase; text-align: right; white-space: nowrap;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($inquiries as $inq)
                            @php
                                $typeLabel = \App\Models\Inquiry::TYPES[$inq->inquiry_type] ?? ucfirst((string) ($inq->inquiry_type ?: 'General'));
                                $isResolved = $inq->status === \App\Models\Inquiry::STATUS_RESOLVED;
                            @endphp
                            <tr style="border-top: 1px solid #EFE7DC;">
                                <td style="padding: 0.9rem 1rem;">
                                    <div style="font-weight: 700; color: #2B1810; font-size: 0.9rem;">{{ $inq->name }}</div>
                                    <div style="font-size: 0.78rem; color: #7C6A5B;">{{ $inq->email ?: 'No email provided' }}</div>
                                </td>
                                <td style="padding: 0.9rem 1rem; white-space: nowrap;">
                                    <a href="tel:{{ $inq->phone }}" style="font-weight: 700; color: #2B1810; text-decoration: none; font-size: 0.86rem;">
                                        {{ $inq->phone }}
                                    </a>
                                </td>
                                <td style="padding: 0.9rem 1rem; white-space: nowrap;">
                                    <span style="display: inline-flex; padding: 0.25rem 0.65rem; border-radius: 8px; background: #FAF5EE; border: 1px solid #E8DFD3; font-size: 0.76rem; font-weight: 700; color: #4A372B;">
                                        {{ $typeLabel }}
                                    </span>
                                </td>
                                <td style="padding: 0.9rem 1rem; max-width: 280px; font-size: 0.83rem; color: #4A372B;">
                                    {{ Str::limit($inq->message ?: '—', 80) }}
                                </td>
                                <td style="padding: 0.9rem 1rem; white-space: nowrap;">
                                    <span style="display: inline-flex; padding: 0.26rem 0.7rem; border-radius: 9px; font-size: 0.75rem; font-weight: 700; border: 1px solid {{ $isResolved ? '#BBF7D0' : '#FDE68A' }}; background: {{ $isResolved ? '#DCFCE7' : '#FEF3C7' }}; color: {{ $isResolved ? '#15803D' : '#B45309' }};">
                                        {{ $isResolved ? 'Resolved' : 'New' }}
                                    </span>
                                </td>
                                <td style="padding: 0.9rem 1rem; font-size: 0.8rem; color: #7C6A5B; white-space: nowrap;">
                                    {{ $inq->created_at?->diffForHumans() }}
                                </td>
                                <td style="padding: 0.9rem 1rem; text-align: right; white-space: nowrap;">
                                    <div style="display: inline-flex; align-items: center; gap: 0.4rem;">
                                        <button
                                            type="button"
                                            wire:click="toggleStatus({{ $inq->id }})"
                                            style="padding: 0.36rem 0.7rem; border-radius: 8px; border: 1px solid {{ $isResolved ? '#E5DDD2' : '#BBF7D0' }}; background: {{ $isResolved ? '#FAF5EE' : '#F0FDF4' }}; color: {{ $isResolved ? '#2B1810' : '#15803D' }}; font-size: 0.76rem; font-weight: 700; cursor: pointer;"
                                        >
                                            {{ $isResolved ? 'Reopen' : '✓ Resolve' }}
                                        </button>

                                        <a
                                            href="{{ $inq->whatsappUrl() }}"
                                            target="_blank"
                                            rel="noopener"
                                            style="padding: 0.36rem 0.7rem; border-radius: 8px; border: 1px solid #BBF7D0; background: #ECFDF5; color: #047857; font-size: 0.76rem; font-weight: 700; text-decoration: none;"
                                        >
                                            WhatsApp
                                        </a>

                                        <button
                                            type="button"
                                            wire:click="openViewModal({{ $inq->id }})"
                                            style="padding: 0.36rem 0.7rem; border-radius: 8px; border: 1px solid #E5DDD2; background: #FFFFFF; color: #2B1810; font-size: 0.76rem; font-weight: 700; cursor: pointer;"
                                        >
                                            View
                                        </button>

                                        <button
                                            type="button"
                                            wire:click="deleteInquiry({{ $inq->id }})"
                                            wire:confirm="Delete inquiry from {{ $inq->name }}?"
                                            title="Delete"
                                            style="width: 30px; height: 30px; border-radius: 8px; border: 1px solid #FECACA; background: #FEF2F2; color: #DC2626; cursor: pointer; display: inline-flex; align-items: center; justify-content: center;"
                                        >
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="padding: 2.5rem 1rem; text-align: center; color: #7C6A5B; font-size: 0.9rem;">
                                    No customer inquiries yet. Messages from Contact Us will appear here.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Footer Pagination --}}
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.85rem 1rem; border-top: 1px solid #EFE7DC; background: #FCF9F5;">
                <div style="font-size: 0.8rem; color: #7C6A5B;">
                    Showing {{ $inquiries->firstItem() ?? 0 }} to {{ $inquiries->lastItem() ?? 0 }} of {{ $inquiries->total() }} {{ Str::plural('result', $inquiries->total()) }}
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

                    @if($inquiries->hasPages())
                        <div style="display: inline-flex; align-items: center; gap: 0.3rem;">
                            <button type="button" wire:click="previousPage" @disabled($inquiries->onFirstPage()) style="width: 32px; height: 32px; border-radius: 8px; border: 1px solid #E5DDD2; background: #FFFFFF; color: #2B1810; cursor: pointer;">‹</button>
                            <span style="min-width: 32px; height: 32px; padding: 0 0.5rem; border-radius: 8px; background: #2B1810; color: #FFFFFF; font-size: 0.8rem; font-weight: 700; display: inline-flex; align-items: center; justify-content: center;">{{ $inquiries->currentPage() }}</span>
                            <button type="button" wire:click="nextPage" @disabled(! $inquiries->hasMorePages()) style="width: 32px; height: 32px; border-radius: 8px; border: 1px solid #E5DDD2; background: #FFFFFF; color: #2B1810; cursor: pointer;">›</button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- View & Notes Modal --}}
    @if($viewModalOpen && $this->selectedInquiry)
        @php $item = $this->selectedInquiry; @endphp
        <div style="position: fixed; inset: 0; z-index: 50; background: rgba(43,24,16,0.55); display: flex; align-items: center; justify-content: center; padding: 1rem;">
            <div style="width: 100%; max-width: 540px; background: #FFFFFF; border-radius: 16px; border: 1px solid #E8DFD3; padding: 1.5rem; box-shadow: 0 24px 48px rgba(43,24,16,0.24);">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;">
                    <h3 style="font-family: 'Playfair Display', Georgia, serif; font-size: 1.3rem; font-weight: 700; color: #2B1810; margin: 0;">
                        Inquiry from {{ $item->name }}
                    </h3>
                    <button type="button" wire:click="$set('viewModalOpen', false)" style="width: 32px; height: 32px; border-radius: 9999px; border: 1px solid #E5DDD2; background: #FFFFFF; cursor: pointer;">&times;</button>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; background: #FAF5EE; border: 1px solid #EFE7DC; border-radius: 12px; padding: 0.9rem; margin-bottom: 1rem; font-size: 0.84rem;">
                    <div><span style="color: #7C6A5B;">Phone:</span> <strong>{{ $item->phone }}</strong></div>
                    <div><span style="color: #7C6A5B;">Email:</span> <strong>{{ $item->email ?: '—' }}</strong></div>
                    <div><span style="color: #7C6A5B;">Type:</span> <strong>{{ \App\Models\Inquiry::TYPES[$item->inquiry_type] ?? ucfirst((string) $item->inquiry_type) }}</strong></div>
                    <div><span style="color: #7C6A5B;">Received:</span> <strong>{{ $item->created_at?->format('d M Y, h:i A') }}</strong></div>
                </div>

                <div style="margin-bottom: 1rem;">
                    <div style="font-size: 0.78rem; font-weight: 700; color: #4A372B; margin-bottom: 0.3rem;">Customer Message</div>
                    <div style="background: #FCF9F5; border: 1px solid #E8DFD3; border-radius: 10px; padding: 0.75rem; font-size: 0.86rem; color: #2B1810; white-space: pre-wrap;">{{ $item->message ?: '—' }}</div>
                </div>

                <form wire:submit="saveNotes" style="display: flex; flex-direction: column; gap: 0.85rem;">
                    <div>
                        <label style="display: block; font-size: 0.78rem; font-weight: 700; color: #4A372B; margin-bottom: 0.3rem;">Staff Notes (Optional)</label>
                        <textarea wire:model="adminNotes" rows="2" placeholder="Add follow-up notes..." style="width: 100%; border: 1px solid #E0D5C5; border-radius: 10px; padding: 0.6rem 0.75rem;"></textarea>
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 0.6rem;">
                        <button type="button" wire:click="$set('viewModalOpen', false)" style="padding: 0.5rem 1rem; border-radius: 10px; border: 1px solid #E0D5C5; background: #FFFFFF; color: #2B1810; font-weight: 600; cursor: pointer;">Close</button>
                        <button type="submit" style="padding: 0.5rem 1.25rem; border-radius: 10px; border: none; background: #2B1810; color: #FFFFFF; font-weight: 700; cursor: pointer;">Save Notes</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</x-filament-panels::page>

