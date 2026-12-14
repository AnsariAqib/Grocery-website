<x-filament-panels::page>
    <form wire:submit="save" style="display: flex; flex-direction: column; gap: 1.5rem;">
        {{ $this->form }}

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
                <span wire:loading.remove wire:target="save">Save Payment Settings</span>
                <span wire:loading wire:target="save">Saving…</span>
            </button>
        </div>
    </form>
</x-filament-panels::page>
