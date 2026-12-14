<x-filament-panels::page>
    {{-- Status Cards --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">

        {{-- Compression Status --}}
        <div class="jt-panel-card">
            <div style="font-size: 0.6875rem; font-weight: 700; letter-spacing: 0.07em; text-transform: uppercase; color: #7C6A5B; margin-bottom: 0.5rem;">
                Status
            </div>
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                @if($compressionEnabled)
                    <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: #16A34A;"></span>
                    <span style="font-size: 1.125rem; font-weight: 700; color: #2B1810;">Enabled</span>
                @else
                    <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: #DC2626;"></span>
                    <span style="font-size: 1.125rem; font-weight: 700; color: #2B1810;">Disabled</span>
                @endif
            </div>
            <p style="font-size: 0.75rem; color: #7C6A5B; margin-top: 0.375rem;">
                Toggle in Site Settings (Images)
            </p>
        </div>

        {{-- Quality Level --}}
        <div class="jt-panel-card">
            <div style="font-size: 0.6875rem; font-weight: 700; letter-spacing: 0.07em; text-transform: uppercase; color: #7C6A5B; margin-bottom: 0.5rem;">
                Quality Level
            </div>
            <div style="font-size: 1.875rem; font-weight: 800; color: #2B1810; line-height: 1.1;">
                {{ $quality }}%
            </div>
            <p style="font-size: 0.75rem; color: #7C6A5B; margin-top: 0.375rem;">
                Higher = better quality, larger files
            </p>
        </div>

        {{-- Compression Info --}}
        <div class="jt-panel-card">
            <div style="font-size: 0.6875rem; font-weight: 700; letter-spacing: 0.07em; text-transform: uppercase; color: #7C6A5B; margin-bottom: 0.5rem;">
                Recommended
            </div>
            <div style="font-size: 1.125rem; font-weight: 700; color: #2B1810;">
                75 – 85%
            </div>
            <p style="font-size: 0.75rem; color: #7C6A5B; margin-top: 0.375rem;">
                Best balance of quality and file size
            </p>
        </div>
    </div>

    {{-- Results Section (only shown after running) --}}
    @if($hasRun)
        <div style="background: linear-gradient(135deg, #FFF7ED 0%, #FFFFFF 100%); border: 1px solid #F5A60A; border-radius: 14px; padding: 1.5rem; margin-bottom: 1.5rem;">
            <h3 style="font-size: 1rem; font-weight: 700; color: #2B1810; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                <x-heroicon-o-check-circle style="width: 1.25rem; height: 1.25rem; color: #16A34A;" />
                Compression Results
            </h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 1rem;">
                <div>
                    <div style="font-size: 0.6875rem; font-weight: 700; letter-spacing: 0.07em; text-transform: uppercase; color: #7C6A5B;">Images Compressed</div>
                    <div style="font-size: 1.5rem; font-weight: 800; color: #16A34A;">{{ $compressed }}</div>
                </div>
                <div>
                    <div style="font-size: 0.6875rem; font-weight: 700; letter-spacing: 0.07em; text-transform: uppercase; color: #7C6A5B;">Space Saved</div>
                    <div style="font-size: 1.5rem; font-weight: 800; color: #D97706;">{{ $this->formatBytes($bytesSaved) }}</div>
                </div>
                <div>
                    <div style="font-size: 0.6875rem; font-weight: 700; letter-spacing: 0.07em; text-transform: uppercase; color: #7C6A5B;">Already Optimised</div>
                    <div style="font-size: 1.5rem; font-weight: 800; color: #7C6A5B;">{{ $skipped }}</div>
                </div>
            </div>
        </div>
    @endif

    {{-- How It Works --}}
    <div class="jt-panel-card">
        <h3 style="font-size: 1rem; font-weight: 700; color: #2B1810; margin-bottom: 0.75rem;">How It Works</h3>
        <div style="font-size: 0.85rem; color: #4A372B; line-height: 1.75;">
            <p style="margin-bottom: 0.5rem;">
                <strong>Auto-Compress on Upload:</strong> Every image uploaded through the admin panel is automatically compressed at the configured quality level before saving.
            </p>
            <p style="margin-bottom: 0.5rem;">
                <strong>Bulk Compress:</strong> Click the "Compress All Images" button above to scan and compress all existing uploaded images across every section (Hero Slides, Products, Categories, Logos, Promotions, Stores, Certificates).
            </p>
            <p style="margin-bottom: 0.5rem;">
                <strong>Safe:</strong> Images smaller than 10 KB are skipped. If compression would make a file larger, the original is kept. PDF files are never touched.
            </p>
            <p>
                <strong>Settings:</strong> Change the quality level or disable compression entirely from <strong>Site Settings</strong> in the sidebar.
            </p>
        </div>
    </div>
</x-filament-panels::page>
