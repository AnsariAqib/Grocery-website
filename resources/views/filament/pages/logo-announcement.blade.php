<x-filament-panels::page>
    <form wire:submit="save" style="display: flex; flex-direction: column; gap: 1.5rem;">
        {{ $this->form }}

        <div style="display: flex; justify-content: flex-end;">
            <button type="submit" class="fi-btn fi-color-primary" style="padding: 0.625rem 1.5rem;">
                Save Changes
            </button>
        </div>
    </form>
</x-filament-panels::page>

