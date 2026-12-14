<x-filament-panels::page>
    @php
        $origin = trim((string) ($this->data['seller_state'] ?? 'Gujarat')) ?: 'Gujarat';
        $igstRate = max(0, min(28, (float) ($this->data['gst_igst_rate'] ?? 5)));
        $cgstRate = max(0, min(28, (float) ($this->data['gst_cgst_rate'] ?? 2.5)));
        $sgstRate = max(0, min(28, (float) ($this->data['gst_sgst_rate'] ?? 2.5)));
        $fmt = static fn (float $n): string => rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.') ?: '0';
        $gstOn = (bool) ($this->data['gst_enabled'] ?? true);
        $intraGstOn = $gstOn && (bool) ($this->data['gst_intra_enabled'] ?? true);
        $interGstOn = $gstOn && (bool) ($this->data['gst_inter_enabled'] ?? true);
        $isInclusive = ($this->data['gst_price_inclusive'] ?? '1') === '1';
    @endphp

    <form wire:submit="save" style="display: flex; flex-direction: column; gap: 1.5rem;">
        {{ $this->form }}

        {{-- Live GST Rule Preview --}}
        <div class="jt-panel-card" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem;">
            <div style="padding: 0.9rem 1rem; border-radius: 12px; border: 1px solid #E8DFD3; background: #FCF9F5;">
                <div style="font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase; color: #7C6A5B;">
                    Intra-State Supply ({{ $origin }} → {{ $origin }})
                </div>
                <div style="margin-top: 0.35rem; font-size: 0.95rem; font-weight: 700; color: #2B1810;">
                    @if($intraGstOn)
                        CGST {{ $fmt($cgstRate) }}% + SGST {{ $fmt($sgstRate) }}%
                    @else
                        Exempt / Disabled
                    @endif
                </div>
                <div style="margin-top: 0.25rem; font-size: 0.8rem; color: #5C4B3E;">
                    {{ $isInclusive ? 'GST extracted from item price' : 'GST added on top at checkout' }}
                </div>
            </div>

            <div style="padding: 0.9rem 1rem; border-radius: 12px; border: 1px solid #E8DFD3; background: #FCF9F5;">
                <div style="font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase; color: #7C6A5B;">
                    Inter-State Supply ({{ $origin }} → Other States)
                </div>
                <div style="margin-top: 0.35rem; font-size: 0.95rem; font-weight: 700; color: #2B1810;">
                    @if($interGstOn)
                        IGST {{ $fmt($igstRate) }}%
                    @else
                        Exempt / Disabled
                    @endif
                </div>
                <div style="margin-top: 0.25rem; font-size: 0.8rem; color: #5C4B3E;">
                    {{ $isInclusive ? 'GST extracted from item price' : 'GST added on top at checkout' }}
                </div>
            </div>
        </div>

        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.75rem;">
            <a
                href="{{ \App\Filament\Pages\GstReportPage::getUrl() }}"
                class="jt-btn-secondary"
                style="text-decoration: none; display: inline-flex; align-items: center;"
            >
                View GST Orders Report →
            </a>

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="fi-btn fi-color-primary"
                style="padding: 0.65rem 1.5rem;"
            >
                <span wire:loading.remove wire:target="save">Save GST Settings</span>
                <span wire:loading wire:target="save">Saving…</span>
            </button>
        </div>
    </form>
</x-filament-panels::page>
