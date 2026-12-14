<x-filament-panels::page>
    <form wire:submit="save" style="display: flex; flex-direction: column; gap: 1.5rem;">
        {{ $this->form }}

        {{-- Webhook URL Copy Card --}}
        <div class="jt-panel-card" style="display: flex; flex-direction: column; gap: 0.65rem;">
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;">
                <div>
                    <div style="font-size: 0.92rem; font-weight: 700; color: #2B1810;">Delhivery Webhook URL</div>
                    <div style="font-size: 0.8rem; color: #7C6A5B;">
                        Paste this URL in Delhivery One webhook settings. Save settings after regenerating the token.
                    </div>
                </div>

                <button
                    type="button"
                    x-data="{}"
                    @click="if (window.confirm('Regenerating the webhook token will immediately invalidate the previous webhook URL. Continue?')) { $wire.regenerateWebhookToken(); }"
                    style="padding: 0.45rem 0.9rem; border: 1px solid #FCA5A5; background: #FEF2F2; color: #B91C1C; border-radius: 10px; font-size: 0.8rem; font-weight: 700; cursor: pointer;"
                >
                    Regenerate Webhook Token
                </button>
            </div>

            <div
                x-data="{
                    copied: false,
                    copyUrl() {
                        const input = this.$refs.webhookInput;
                        if (!input || !input.value) return;
                        navigator.clipboard.writeText(input.value).then(() => {
                            this.copied = true;
                            setTimeout(() => this.copied = false, 2000);
                        });
                    }
                }"
                style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.6rem;"
            >
                <input
                    x-ref="webhookInput"
                    type="text"
                    readonly
                    value="{{ $this->webhookPreviewUrl }}"
                    class="jt-input-warm"
                    style="flex: 1 1 320px; font-family: monospace; font-size: 0.82rem;"
                >

                <button
                    type="button"
                    @click="copyUrl()"
                    style="height: 40px; padding: 0 1rem; border: none; border-radius: 10px; background: #2B1810; color: #FFFFFF; font-size: 0.82rem; font-weight: 700; cursor: pointer;"
                >
                    <span x-show="!copied">Copy Webhook URL</span>
                    <span x-show="copied" style="display: none;">Copied!</span>
                </button>
            </div>
        </div>

        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.75rem;">
            <button
                type="button"
                wire:click="testConnection"
                wire:loading.attr="disabled"
                class="jt-btn-secondary"
            >
                <span wire:loading.remove wire:target="testConnection">Test Connection</span>
                <span wire:loading wire:target="testConnection">Testing…</span>
            </button>

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="fi-btn fi-color-primary"
                style="padding: 0.65rem 1.5rem;"
            >
                <span wire:loading.remove wire:target="save">Save Delhivery Settings</span>
                <span wire:loading wire:target="save">Saving…</span>
            </button>
        </div>
    </form>
</x-filament-panels::page>
