<x-filament-panels::page>
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: 1rem;">
        <p style="margin: 0; font-size: 0.88rem; color: #7C6A5B;">
            Manage all store categories in one place. Categories marked <strong>Show on Home</strong> appear on the Home Page strip, and all active categories appear in <strong>Add / Edit Product</strong>.
        </p>
        <button type="button" wire:click="openAdd" class="fi-btn fi-color-primary" style="padding: 0.6rem 1.25rem;">
            + Add Category
        </button>
    </div>

    <div style="background: #FFFFFF; border: 1px solid #E8DFD3; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 14px rgba(43,24,16,0.05);">
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; text-align: left;">
                <thead>
                    <tr style="background: #F4EDE3; border-bottom: 1px solid #E8DFD3;">
                        <th style="padding: 0.8rem 1rem; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; color: #6E5A49; text-transform: uppercase;">Order</th>
                        <th style="padding: 0.8rem 1rem; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; color: #6E5A49; text-transform: uppercase;">Image</th>
                        <th style="padding: 0.8rem 1rem; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; color: #6E5A49; text-transform: uppercase;">Category &amp; Subcategories</th>
                        <th style="padding: 0.8rem 1rem; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; color: #6E5A49; text-transform: uppercase;">Show on Home</th>
                        <th style="padding: 0.8rem 1rem; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; color: #6E5A49; text-transform: uppercase;">Status</th>
                        <th style="padding: 0.8rem 1rem; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.06em; color: #6E5A49; text-transform: uppercase; text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $idx => $cat)
                        <tr style="border-top: 1px solid #EFE7DC; {{ $cat['is_active'] ? '' : 'opacity: 0.6;' }}">
                            <td style="padding: 0.75rem 1rem; white-space: nowrap;">
                                <div style="display: inline-flex; align-items: center; gap: 0.25rem;">
                                    <button
                                        type="button"
                                        wire:click="moveUp({{ $cat['id'] }})"
                                        @disabled($idx === 0)
                                        style="width: 28px; height: 28px; border-radius: 6px; border: 1px solid #E8DFD3; background: #FAF5EE; color: #2B1810; cursor: {{ $idx === 0 ? 'not-allowed' : 'pointer' }}; opacity: {{ $idx === 0 ? '0.4' : '1' }};"
                                    >
                                        ↑
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="moveDown({{ $cat['id'] }})"
                                        @disabled($idx === count($items) - 1)
                                        style="width: 28px; height: 28px; border-radius: 6px; border: 1px solid #E8DFD3; background: #FAF5EE; color: #2B1810; cursor: {{ $idx === count($items) - 1 ? 'not-allowed' : 'pointer' }}; opacity: {{ $idx === count($items) - 1 ? '0.4' : '1' }};"
                                    >
                                        ↓
                                    </button>
                                </div>
                            </td>
                            <td style="padding: 0.75rem 1rem;">
                                <img src="{{ $cat['image'] }}" alt="{{ $cat['name'] }}" style="width: 48px; height: 48px; border-radius: 50%; object-fit: cover; border: 1.5px solid #E8DFD3; display: block;">
                            </td>
                            <td style="padding: 0.75rem 1rem;">
                                <div style="font-weight: 700; color: #2B1810; font-size: 0.95rem;">
                                    {{ $cat['name'] }}
                                </div>
                                <div style="font-size: 0.78rem; color: #7C6A5B; margin-top: 2px;">
                                    Subcategories: {{ !empty($cat['subcategories']) ? implode(', ', $cat['subcategories']) : 'General' }}
                                </div>
                            </td>
                            <td style="padding: 0.75rem 1rem;">
                                <button
                                    type="button"
                                    wire:click="toggleFeatured({{ $cat['id'] }})"
                                    style="padding: 0.3rem 0.75rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 700; border: 1px solid {{ $cat['is_featured'] ? '#FDE68A' : '#E5E7EB' }}; background: {{ $cat['is_featured'] ? '#FFFBEB' : '#F3F4F6' }}; color: {{ $cat['is_featured'] ? '#B45309' : '#6B7280' }}; cursor: pointer;"
                                >
                                    {{ $cat['is_featured'] ? 'Home ON' : 'Home OFF' }}
                                </button>
                            </td>
                            <td style="padding: 0.75rem 1rem;">
                                <button
                                    type="button"
                                    wire:click="toggleActive({{ $cat['id'] }})"
                                    style="padding: 0.3rem 0.75rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 700; border: 1px solid {{ $cat['is_active'] ? '#BBF7D0' : '#E5E7EB' }}; background: {{ $cat['is_active'] ? '#F0FDF4' : '#F3F4F6' }}; color: {{ $cat['is_active'] ? '#15803D' : '#6B7280' }}; cursor: pointer;"
                                >
                                    {{ $cat['is_active'] ? 'Live' : 'Hidden' }}
                                </button>
                            </td>
                            <td style="padding: 0.75rem 1rem; text-align: right; white-space: nowrap;">
                                <button type="button" wire:click="openEdit({{ $cat['id'] }})" class="fi-btn" style="padding: 0.4rem 0.85rem; border: 1px solid #E8DFD3; background: #FAF5EE; color: #2B1810; margin-right: 0.4rem;">
                                    Edit
                                </button>
                                <button type="button" wire:click="removeItem({{ $cat['id'] }})" wire:confirm="Remove {{ $cat['name'] }}?" class="fi-btn" style="padding: 0.4rem 0.85rem; border: 1px solid #FECACA; background: #FEF2F2; color: #DC2626;">
                                    Remove
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="padding: 2rem; text-align: center; color: #7C6A5B;">
                                No categories yet. Click <strong>+ Add Category</strong> above.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($modalOpen)
        <div
            style="position: fixed; inset: 0; z-index: 50; background: rgba(43,24,16,0.58); backdrop-filter: blur(3px); display: flex; align-items: center; justify-content: center; padding: 1.25rem;"
            wire:keydown.escape.window="$set('modalOpen', false)"
        >
            <div style="width: 100%; max-width: 660px; max-height: 92vh; overflow-y: auto; background: #FFFFFF; border-radius: 18px; border: 1px solid #E8DFD3; box-shadow: 0 28px 60px rgba(43,24,16,0.28);">
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 1.25rem 1.75rem; border-bottom: 1px solid #EFE7DC; background: #FAF5EE; border-radius: 18px 18px 0 0;">
                    <div>
                        <h3 style="font-family: 'Playfair Display', Georgia, serif; font-size: 1.35rem; font-weight: 700; color: #2B1810; margin: 0;">
                            {{ $editingId ? 'Edit Category' : 'Add New Category' }}
                        </h3>
                        <p style="font-size: 0.8rem; color: #7C6A5B; margin: 0.2rem 0 0;">
                            This category will sync across Home Page, Catalogue, and Add Product.
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="$set('modalOpen', false)"
                        aria-label="Close"
                        style="width: 34px; height: 34px; border-radius: 9999px; border: 1px solid #E2D6C7; background: #FFFFFF; color: #4A372B; font-size: 1.15rem; line-height: 1; display: flex; align-items: center; justify-content: center; cursor: pointer;"
                    >
                        &times;
                    </button>
                </div>

                <form wire:submit="saveItem" style="padding: 1.5rem 1.75rem; display: flex; flex-direction: column; gap: 1.25rem;">
                    <div
                        x-data="{ isDragging: false }"
                        style="display: grid; grid-template-columns: 160px 1fr; gap: 1.25rem; align-items: stretch;"
                    >
                        <div style="background: #FAF5EE; border: 1px solid #E8DFD3; border-radius: 14px; padding: 1rem; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.55rem; text-align: center;">
                            <div style="width: 108px; height: 108px; border-radius: 9999px; overflow: hidden; border: 3px solid #FFFFFF; box-shadow: 0 6px 16px rgba(43,24,16,0.12); background: #FFFFFF; position: relative; display: flex; align-items: center; justify-content: center;">
                                @if($photo)
                                    <img src="{{ $photo->temporaryUrl() }}" alt="New Preview" style="width: 100%; height: 100%; object-fit: cover; display: block;">
                                @elseif($imageUrl)
                                    <img src="{{ $imageUrl }}" alt="Current Image" style="width: 100%; height: 100%; object-fit: cover; display: block;">
                                @endif
                                <div
                                    wire:loading
                                    wire:target="photo"
                                    style="position: absolute; inset: 0; background: rgba(250,245,238,0.88); display: flex; align-items: center; justify-content: center; font-size: 0.72rem; font-weight: 700; color: #2B1810;"
                                >
                                    Loading...
                                </div>
                            </div>
                            <span style="font-size: 0.72rem; font-weight: 700; color: #7C6A5B; text-transform: uppercase; letter-spacing: 0.05em;">
                                {{ $photo ? 'New Preview' : 'Current Image' }}
                            </span>
                        </div>

                        <label
                            for="home-cat-photo-input"
                            @dragover.prevent="isDragging = true"
                            @dragleave.prevent="isDragging = false"
                            @drop.prevent="
                                isDragging = false;
                                if ($event.dataTransfer.files && $event.dataTransfer.files.length) {
                                    $refs.fileInput.files = $event.dataTransfer.files;
                                    $refs.fileInput.dispatchEvent(new Event('change', { bubbles: true }));
                                }
                            "
                            :style="isDragging
                                ? 'border: 2px dashed #F5A60A; background: #FFFBEB;'
                                : 'border: 2px dashed #D8C9B8; background: #FCF9F5;'"
                            style="border-radius: 14px; padding: 1.25rem; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; cursor: pointer; transition: all 0.18s ease; min-height: 156px;"
                        >
                            <div style="width: 44px; height: 44px; border-radius: 9999px; background: #FFF3D6; color: #D97706; display: flex; align-items: center; justify-content: center; margin-bottom: 0.6rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 12v6m0 0l-2.5-2.5M12 18l2.5-2.5" />
                                </svg>
                            </div>
                            <div style="font-size: 0.88rem; font-weight: 700; color: #2B1810;">
                                Drag &amp; drop image here, or <span style="color: #D97706; text-decoration: underline;">browse</span>
                            </div>
                            <div style="font-size: 0.75rem; color: #7C6A5B; margin-top: 0.25rem;">
                                Square 1:1 PNG, JPG or WEBP (max 5MB)
                            </div>
                            @if($photo)
                                <div style="margin-top: 0.5rem; font-size: 0.75rem; font-weight: 700; color: #15803D; background: #F0FDF4; border: 1px solid #BBF7D0; padding: 0.2rem 0.65rem; border-radius: 9999px;">
                                    Selected: {{ $photo->getClientOriginalName() }}
                                </div>
                            @endif
                            <input
                                id="home-cat-photo-input"
                                x-ref="fileInput"
                                type="file"
                                wire:model="photo"
                                accept="image/*"
                                style="display: none;"
                            >
                        </label>
                    </div>
                    @error('photo')
                        <div style="font-size: 0.78rem; color: #DC2626; font-weight: 600; margin-top: -0.75rem;">{{ $message }}</div>
                    @enderror

                    <div>
                        <label style="display: block; font-size: 0.82rem; font-weight: 700; color: #4A372B; margin-bottom: 0.35rem;">
                            Category Name *
                        </label>
                        <input
                            type="text"
                            wire:model.live.debounce.250ms="name"
                            required
                            placeholder="e.g. Merination Masale"
                            style="width: 100%; height: 42px; border: 1px solid #E0D5C5; border-radius: 10px; padding: 0 0.85rem; font-size: 0.9rem; color: #2B1810; background: #FFFFFF;"
                        >
                        @error('name')
                            <div style="font-size: 0.75rem; color: #DC2626; margin-top: 0.25rem;">{{ $message }}</div>
                        @enderror

                        @if(count($this->categorySuggestions))
                            <div style="margin-top: 0.5rem; background: #FAF5EE; border: 1px solid #E8DFD3; border-radius: 10px; padding: 0.5rem;">
                                <div style="font-size: 0.72rem; font-weight: 700; color: #7C6A5B; margin-bottom: 0.35rem; text-transform: uppercase; letter-spacing: 0.04em;">
                                    Existing Category Found (Click to add subcategories to it):
                                </div>
                                <div style="display: flex; flex-direction: column; gap: 0.35rem;">
                                    @foreach($this->categorySuggestions as $sug)
                                        <button
                                            type="button"
                                            wire:click="selectExistingCategory({{ $sug['id'] }})"
                                            style="display: flex; align-items: center; justify-content: space-between; gap: 0.6rem; width: 100%; text-align: left; padding: 0.45rem 0.65rem; border-radius: 8px; border: 1px solid #E2D6C7; background: #FFFFFF; cursor: pointer;"
                                        >
                                            <span style="display: inline-flex; align-items: center; gap: 0.5rem;">
                                                <img src="{{ $sug['image'] }}" alt="{{ $sug['name'] }}" style="width: 26px; height: 26px; border-radius: 50%; object-fit: cover;">
                                                <strong style="font-size: 0.84rem; color: #2B1810;">{{ $sug['name'] }}</strong>
                                            </span>
                                            <span style="font-size: 0.74rem; color: #7C6A5B;">
                                                {{ count($sug['subcategories']) }} {{ Str::plural('subcategory', count($sug['subcategories'])) }}
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.82rem; font-weight: 700; color: #4A372B; margin-bottom: 0.35rem;">
                            Subcategories
                        </label>
                        @if(count($subcategoryList))
                            <div style="display: flex; flex-wrap: wrap; gap: 0.45rem; margin-bottom: 0.55rem;">
                                @foreach($subcategoryList as $sIdx => $subName)
                                    <span style="display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.3rem 0.7rem; border-radius: 9999px; background: #FAF5EE; border: 1px solid #E0D5C5; font-size: 0.8rem; font-weight: 700; color: #2B1810;">
                                        <span>{{ $subName }}</span>
                                        <button
                                            type="button"
                                            wire:click="removeSubcategoryChip({{ $sIdx }})"
                                            style="border: none; background: transparent; color: #DC2626; font-weight: 800; cursor: pointer; padding: 0; line-height: 1;"
                                            title="Remove"
                                        >
                                            &times;
                                        </button>
                                    </span>
                                @endforeach
                            </div>
                        @endif

                        <div style="display: flex; gap: 0.5rem;">
                            <input
                                type="text"
                                wire:model="newSubcategory"
                                wire:keydown.enter.prevent="addSubcategoryChip"
                                placeholder="e.g. Chicken, Mutton (press + Add)"
                                style="flex: 1; height: 42px; border: 1px solid #E0D5C5; border-radius: 10px; padding: 0 0.85rem; font-size: 0.9rem; color: #2B1810; background: #FFFFFF;"
                            >
                            <button
                                type="button"
                                wire:click="addSubcategoryChip"
                                style="height: 42px; padding: 0 1rem; border-radius: 10px; border: 1px solid #E0D5C5; background: #FAF5EE; color: #2B1810; font-size: 0.83rem; font-weight: 700; cursor: pointer; white-space: nowrap;"
                            >
                                + Add
                            </button>
                        </div>
                        <div style="font-size: 0.75rem; color: #7C6A5B; margin-top: 0.25rem;">
                            Type an existing category name above to automatically add new subcategories to it!
                        </div>
                    </div>

                    <div style="display: flex; flex-wrap: wrap; gap: 1.5rem;">
                        <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; font-weight: 700; color: #2B1810; cursor: pointer;">
                            <input type="checkbox" wire:model="isFeatured" style="width: 16px; height: 16px;">
                            Show on Home Page Strip
                        </label>
                        <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; font-weight: 700; color: #2B1810; cursor: pointer;">
                            <input type="checkbox" wire:model="isActive" style="width: 16px; height: 16px;">
                            Active (Live on site)
                        </label>
                    </div>

                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 0.75rem; padding-top: 0.75rem; border-top: 1px solid #EFE7DC;">
                        <button
                            type="button"
                            wire:click="$set('modalOpen', false)"
                            class="fi-btn"
                            style="padding: 0.55rem 1.2rem; border: 1px solid #E0D5C5; background: #FFFFFF; color: #2B1810; border-radius: 10px;"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="photo,saveItem"
                            class="fi-btn fi-color-primary"
                            style="padding: 0.55rem 1.45rem; border-radius: 10px;"
                        >
                            <span wire:loading.remove wire:target="saveItem">
                                {{ $editingId ? 'Update Category' : 'Add Category' }}
                            </span>
                            <span wire:loading wire:target="saveItem">Saving...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</x-filament-panels::page>
