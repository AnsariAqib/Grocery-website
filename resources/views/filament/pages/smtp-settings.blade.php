<x-filament-panels::page>
    <form wire:submit="save" style="display: flex; flex-direction: column; gap: 1.5rem;">
        {{ $this->form }}

        <div style="display: flex; justify-content: flex-end;">
            <button type="submit" class="fi-btn fi-color-primary" style="padding: 0.65rem 1.5rem;">
                Save SMTP Configuration
            </button>
        </div>
    </form>

    <div style="margin-top: 1.5rem; background: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 12px; padding: 1.25rem 1.5rem;">
        <h3 style="margin: 0 0 0.25rem; font-size: 0.95rem; font-weight: 700; color: #111827;">
            Test Email Delivery
        </h3>
        <p style="margin: 0 0 1rem; font-size: 0.85rem; color: #6B7280;">
            Send a test email using the settings above to verify your SMTP connection.
        </p>

        <form wire:submit="sendTestEmail" style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem;">
            <input
                type="email"
                wire:model="testEmail"
                required
                placeholder="recipient@example.com"
                style="flex: 1; min-width: 240px; padding: 0.55rem 0.85rem; border: 1px solid #D1D5DB; border-radius: 8px; font-size: 0.875rem;"
            >
            <button
                type="submit"
                wire:loading.attr="disabled"
                class="fi-btn fi-color-gray"
                style="padding: 0.58rem 1.25rem; border: 1px solid #D1D5DB; background: #F9FAFB; color: #111827; border-radius: 8px; font-weight: 600; cursor: pointer;"
            >
                <span wire:loading.remove wire:target="sendTestEmail">Send Test Email</span>
                <span wire:loading wire:target="sendTestEmail">Sending…</span>
            </button>
        </form>
    </div>
</x-filament-panels::page>

