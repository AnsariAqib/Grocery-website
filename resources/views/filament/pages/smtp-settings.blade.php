<x-filament-panels::page>
    <form wire:submit="save" style="display: flex; flex-direction: column; gap: 1.5rem;">
        {{ $this->form }}

        <div style="display: flex; justify-content: flex-end;">
            <button type="submit" class="fi-btn fi-color-primary" style="padding: 0.65rem 1.5rem;">
                Save SMTP Configuration
            </button>
        </div>
    </form>

    <div class="jt-panel-card" style="margin-top: 1.5rem;">
        <h3 style="margin: 0 0 0.25rem; font-size: 0.98rem; font-weight: 700; color: #2B1810;">
            Test Email Delivery
        </h3>
        <p style="margin: 0 0 1rem; font-size: 0.85rem; color: #7C6A5B;">
            Send a test email using the settings above to verify your SMTP connection.
        </p>

        <form wire:submit="sendTestEmail" style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem;">
            <input
                type="email"
                wire:model="testEmail"
                required
                placeholder="recipient@example.com"
                class="jt-input-warm"
                style="flex: 1; min-width: 240px;"
            >
            <button
                type="submit"
                wire:loading.attr="disabled"
                class="jt-btn-secondary"
            >
                <span wire:loading.remove wire:target="sendTestEmail">Send Test Email</span>
                <span wire:loading wire:target="sendTestEmail">Sending…</span>
            </button>
        </form>
    </div>
</x-filament-panels::page>
