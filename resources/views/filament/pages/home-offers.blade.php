<x-filament-panels::page>
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: 1rem; padding: 0.9rem 1.15rem; background: #FFFFFF; border: 1px solid #E8DFD3; border-radius: 12px;">
        <div style="display: flex; align-items: center; gap: 0.85rem;">
            <button
                type="button"
                wire:click="toggleSection"
                style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.45rem 0.9rem; border-radius: 9999px; font-size: 0.8rem; font-weight: 700; border: 1px solid {{ $sectionEnabled ? '#BBF7D0' : '#FECACA' }}; background: {{ $sectionEnabled ? '#F0FDF4' : '#FEF2F2' }}; color: {{ $sectionEnabled ? '#15803D' : '#DC2626' }}; cursor: pointer;"
            >
                <span style="width: 8px; height: 8px; border-radius: 9999px; background: {{ $sectionEnabled ? '#16A34A' : '#DC2626' }};"></span>
                {{ $sectionEnabled ? 'Section ON' : 'Section OFF' }}
            </button>
            <div style="font-size: 0.82rem; color: #7C6A5B;">
                @php
                    $activeCount = collect($cards)->where('enabled', true)->count();
                @endphp
                <strong>{{ $activeCount }}</strong> active {{ Str::plural('card', $activeCount) }}:
                @if($activeCount === 1)
                    Full width (100%)
                @elseif($activeCount === 2)
                    Half-half (50% / 50%)
                @elseif($activeCount === 3)
                    3-column grid
                @elseif($activeCount > 3)
                    Right-to-left auto-scroll
                @else
                    Hidden
                @endif
                · Colors auto-cycle (Green → Cream → Blue)
            </div>
        </div>

        <button type="button" wire:click="openAdd" class="fi-btn fi-color-primary" style="padding: 0.6rem 1.25rem;">
            + Add Offer Card
        </button>
    </div>

    <div class="fi-ta-ctn">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr>
                    <th class="fi-ta-header-cell" style="padding: 0.75rem 1rem;">Order</th>
                    <th class="fi-ta-header-cell" style="padding: 0.75rem 1rem;">1:1 Image</th>
                    <th class="fi-ta-header-cell" style="padding: 0.75rem 1rem;">Offer Details</th>
                    <th class="fi-ta-header-cell" style="padding: 0.75rem 1rem;">Auto Theme</th>
                    <th class="fi-ta-header-cell" style="padding: 0.75rem 1rem;">Status</th>
                    <th class="fi-ta-header-cell" style="padding: 0.75rem 1rem; text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @php $activePos = 0; @endphp
                @forelse($cards as $idx => $card)
                    @php
                        $isOn = (bool) ($card['enabled'] ?? true);
                        $palette = $isOn ? \App\Filament\Pages\HomeOffersPage::paletteForIndex($activePos) : null;
                        if ($isOn) {
                            $activePos++;
                        }
                    @endphp
                    <tr class="fi-ta-row" style="border-top: 1px solid #E8DFD3; {{ $isOn ? '' : 'opacity: 0.6;' }}">
                        <td class="fi-ta-cell" style="padding: 0.75rem 1rem; white-space: nowrap;">
                            <div style="display: inline-flex; align-items: center; gap: 0.25rem;">
                                <button
                                    type="button"
                                    wire:click="moveUp('{{ $card['id'] }}')"
                                    @disabled($idx === 0)
                                    title="Move Up"
                                    style="width: 28px; height: 28px; border-radius: 6px; border: 1px solid #E8DFD3; background: #FAF5EE; color: #2B1810; cursor: {{ $idx === 0 ? 'not-allowed' : 'pointer' }}; opacity: {{ $idx === 0 ? '0.4' : '1' }};"
                                >
                                    ↑
                                </button>
                                <button
                                    type="button"
                                    wire:click="moveDown('{{ $card['id'] }}')"
                                    @disabled($idx === count($cards) - 1)
                                    title="Move Down"
                                    style="width: 28px; height: 28px; border-radius: 6px; border: 1px solid #E8DFD3; background: #FAF5EE; color: #2B1810; cursor: {{ $idx === count($cards) - 1 ? 'not-allowed' : 'pointer' }}; opacity: {{ $idx === count($cards) - 1 ? '0.4' : '1' }};"
                                >
                                    ↓
                                </button>
                            </div>
                        </td>
                        <td class="fi-ta-cell" style="padding: 0.75rem 1rem;">
                            <div style="width: 56px; height: 56px; border-radius: 10px; overflow: hidden; border: 1px solid #E8DFD3; background: #FAF5EE;">
                                <img src="{{ $card['image'] }}" alt="{{ $card['title'] }}" style="width: 100%; height: 100%; object-fit: cover; display: block;">
                            </div>
                        </td>
                        <td class="fi-ta-cell" style="padding: 0.75rem 1rem;">
                            @if(!empty($card['badge']))
                                <div style="font-size: 0.72rem; font-weight: 700; color: #7C6A5B; text-transform: uppercase; letter-spacing: 0.04em;">
                                    {{ $card['badge'] }}
                                </div>
                            @endif
                            <div style="font-weight: 700; color: #2B1810; font-size: 0.95rem;">
                                {{ $card['title'] }}
                            </div>
                            @if(!empty($card['subtitle']))
                                <div style="font-size: 0.8rem; color: #5C4B3E;">
                                    {{ $card['subtitle'] }}
                                </div>
                            @endif
                            <div style="font-size: 0.74rem; color: #8C7A6B; margin-top: 2px;">
                                Button: <strong>{{ $card['buttonText'] ?? 'Shop Now' }}</strong> · {{ $card['href'] ?? '/products' }}
                            </div>
                        </td>
                        <td class="fi-ta-cell" style="padding: 0.75rem 1rem;">
                            @if($palette)
                                <span style="display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.25rem 0.65rem; border-radius: 9999px; border: 1px solid #E8DFD3; background: {{ $palette['bg'] }}; font-size: 0.75rem; font-weight: 700; color: #2B1810;">
                                    {{ $palette['label'] }}
                                </span>
                            @else
                                <span style="font-size: 0.75rem; color: #9CA3AF;">Inactive</span>
                            @endif
                        </td>
                        <td class="fi-ta-cell" style="padding: 0.75rem 1rem;">
                            <button
                                type="button"
                                wire:click="toggleCard('{{ $card['id'] }}')"
                                style="padding: 0.3rem 0.75rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 700; border: 1px solid {{ $isOn ? '#BBF7D0' : '#E5E7EB' }}; background: {{ $isOn ? '#F0FDF4' : '#F3F4F6' }}; color: {{ $isOn ? '#15803D' : '#6B7280' }}; cursor: pointer;"
                            >
                                {{ $isOn ? 'ON' : 'OFF' }}
                            </button>
                        </td>
                        <td class="fi-ta-cell" style="padding: 0.75rem 1rem; text-align: right; white-space: nowrap;">
                            <button type="button" wire:click="openEdit('{{ $card['id'] }}')" class="fi-btn" style="padding: 0.4rem 0.85rem; border: 1px solid #E8DFD3; background: #FAF5EE; color: #2B1810; margin-right: 0.4rem;">
                                Edit
                            </button>
                            <button type="button" wire:click="removeCard('{{ $card['id'] }}')" wire:confirm="Remove {{ $card['title'] }}?" class="fi-btn" style="padding: 0.4rem 0.85rem; border: 1px solid #FECACA; background: #FEF2F2; color: #DC2626;">
                                Remove
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="padding: 2rem; text-align: center; color: #7C6A5B;">
                            No offer cards yet. Click <strong>+ Add Offer Card</strong> above.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($modalOpen)
        <div style="position: fixed; inset: 0; z-index: 50; background: rgba(43,24,16,0.55); display: flex; align-items: center; justify-content: center; padding: 1rem;">
            <div style="width: 100%; max-width: 480px; max-height: 92vh; overflow-y: auto; background: #FFFFFF; border-radius: 14px; padding: 1.5rem; border: 1px solid #E8DFD3; box-shadow: 0 24px 48px rgba(43,24,16,0.24);">
                <h3 style="font-family: 'Playfair Display', Georgia, serif; font-size: 1.25rem; font-weight: 700; color: #2B1810; margin: 0 0 1rem;">
                    {{ $editingId ? 'Edit Offer Card' : 'Add Offer Card' }}
                </h3>

                <form wire:submit="saveCard" style="display: flex; flex-direction: column; gap: 0.85rem;">
                    <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; font-weight: 700; color: #2B1810; cursor: pointer;">
                        <input type="checkbox" wire:model="cardEnabled" style="width: 16px; height: 16px;">
                        Show this card on Home Page
                    </label>

                    <div>
                        <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #4A372B; margin-bottom: 0.3rem;">Badge Text</label>
                        <input type="text" wire:model="badge" placeholder="e.g. Seasonal Fresh" style="width: 100%; height: 40px; border: 1px solid #E0D5C5; border-radius: 8px; padding: 0 0.75rem;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #4A372B; margin-bottom: 0.3rem;">Main Title *</label>
                        <input type="text" wire:model="titleInput" required placeholder="e.g. Up to 30% OFF" style="width: 100%; height: 40px; border: 1px solid #E0D5C5; border-radius: 8px; padding: 0 0.75rem;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #4A372B; margin-bottom: 0.3rem;">Subtitle</label>
                        <input type="text" wire:model="subtitle" placeholder="e.g. on Fresh Fruits" style="width: 100%; height: 40px; border: 1px solid #E0D5C5; border-radius: 8px; padding: 0 0.75rem;">
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                        <div>
                            <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #4A372B; margin-bottom: 0.3rem;">Button Text</label>
                            <input type="text" wire:model="buttonText" placeholder="Shop Now" style="width: 100%; height: 40px; border: 1px solid #E0D5C5; border-radius: 8px; padding: 0 0.75rem;">
                        </div>

                        <div>
                            <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #4A372B; margin-bottom: 0.3rem;">Target Link</label>
                            <input type="text" wire:model="href" placeholder="/products" style="width: 100%; height: 40px; border: 1px solid #E0D5C5; border-radius: 8px; padding: 0 0.75rem;">
                        </div>
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #4A372B; margin-bottom: 0.3rem;">Upload 1:1 Square Image</label>
                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                            @if($photo)
                                <img src="{{ $photo->temporaryUrl() }}" alt="Preview" style="width: 60px; height: 60px; border-radius: 10px; object-fit: cover; border: 1px solid #E8DFD3; flex-shrink: 0;">
                            @elseif($imageUrl)
                                <img src="{{ $imageUrl }}" alt="Current" style="width: 60px; height: 60px; border-radius: 10px; object-fit: cover; border: 1px solid #E8DFD3; flex-shrink: 0;">
                            @endif
                            <input type="file" wire:model="photo" accept="image/*">
                        </div>
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 0.6rem; margin-top: 0.5rem;">
                        <button type="button" wire:click="$set('modalOpen', false)" class="fi-btn" style="padding: 0.5rem 1rem; border: 1px solid #E0D5C5; background: #FFFFFF; color: #2B1810;">
                            Cancel
                        </button>
                        <button type="submit" class="fi-btn fi-color-primary" style="padding: 0.5rem 1.25rem;">
                            {{ $editingId ? 'Update Offer' : 'Add Offer' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</x-filament-panels::page>
