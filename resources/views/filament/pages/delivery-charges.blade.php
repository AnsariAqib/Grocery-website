<x-filament-panels::page>
    @php
        $origin = $this->sellerState ?: 'Gujarat';
        $delOn = (bool) ($this->data['delivery_charges_enabled'] ?? true);
        $intraFee = max(0, (int) ($this->data['intra_shipping_fee'] ?? 20));
        $intraFree = max(0, (int) ($this->data['intra_free_shipping_threshold'] ?? 499));
        $interFee = max(0, (int) ($this->data['inter_shipping_fee'] ?? 20));
        $interFree = max(0, (int) ($this->data['inter_free_shipping_threshold'] ?? 499));
    @endphp

    <form wire:submit="save" style="display: flex; flex-direction: column; gap: 1.5rem;">
        {{ $this->form }}

        <div class="jt-panel-card" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem;">
            <div style="padding: 0.9rem 1rem; border-radius: 12px; border: 1px solid #E8DFD3; background: #FCF9F5;">
                <div style="font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase; color: #7C6A5B;">
                    Intra-State ({{ $origin }} → {{ $origin }})
                </div>
                <div style="margin-top: 0.35rem; font-size: 0.95rem; font-weight: 700; color: #2B1810;">
                    @if(! $delOn || $intraFee === 0)
                        FREE across {{ $origin }}
                    @elseif($intraFree > 0)
                        ₹{{ $intraFee }} (Free on ₹{{ $intraFree }}+)
                    @else
                        ₹{{ $intraFee }} (Always charged)
                    @endif
                </div>
            </div>

            <div style="padding: 0.9rem 1rem; border-radius: 12px; border: 1px solid #E8DFD3; background: #FCF9F5;">
                <div style="font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase; color: #7C6A5B;">
                    Inter-State ({{ $origin }} → Other States)
                </div>
                <div style="margin-top: 0.35rem; font-size: 0.95rem; font-weight: 700; color: #2B1810;">
                    @if(! $delOn || $interFee === 0)
                        FREE across other states
                    @elseif($interFree > 0)
                        ₹{{ $interFee }} (Free on ₹{{ $interFree }}+)
                    @else
                        ₹{{ $interFee }} (Always charged)
                    @endif
                </div>
            </div>
        </div>

        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.75rem;">
            <a
                href="{{ \App\Filament\Pages\GstSettingsPage::getUrl() }}"
                class="jt-btn-secondary"
                style="text-decoration: none; display: inline-flex; align-items: center;"
            >
                Configure Origin State &amp; GST →
            </a>

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="fi-btn fi-color-primary"
                style="padding: 0.65rem 1.5rem;"
            >
                <span wire:loading.remove wire:target="save">Save Delivery Charges</span>
                <span wire:loading wire:target="save">Saving…</span>
            </button>
        </div>
    </form>
</x-filament-panels::page>
