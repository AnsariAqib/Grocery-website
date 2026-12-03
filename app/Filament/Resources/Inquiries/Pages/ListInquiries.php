<?php

namespace App\Filament\Resources\Inquiries\Pages;

use App\Filament\Resources\Inquiries\InquiryResource;
use App\Models\Inquiry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Livewire\WithPagination;

class ListInquiries extends Page
{
    use WithPagination;

    protected static string $resource = InquiryResource::class;

    protected static ?string $title = 'User Inquiries';

    protected string $view = 'filament.pages.user-inquiries';

    public string $activeTab = 'all';
    public string $searchInput = '';
    public string $searchQuery = '';
    public int $perPage = 10;

    public bool $viewModalOpen = false;
    public ?int $selectedId = null;
    public string $adminNotes = '';

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->resetPage();
    }

    public function applySearch(): void
    {
        $this->searchQuery = trim($this->searchInput);
        $this->resetPage();
    }

    public function clearSearch(): void
    {
        $this->searchInput = '';
        $this->searchQuery = '';
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function toggleStatus(int $id): void
    {
        $inquiry = Inquiry::find($id);
        if (! $inquiry) {
            return;
        }

        $next = $inquiry->status === Inquiry::STATUS_RESOLVED
            ? Inquiry::STATUS_NEW
            : Inquiry::STATUS_RESOLVED;

        $inquiry->update(['status' => $next]);

        Notification::make()
            ->title($next === Inquiry::STATUS_RESOLVED ? 'Inquiry marked as Resolved!' : 'Inquiry reopened!')
            ->success()
            ->send();
    }

    public function openViewModal(int $id): void
    {
        $inquiry = Inquiry::find($id);
        if (! $inquiry) {
            return;
        }

        $this->selectedId = $inquiry->id;
        $this->adminNotes = (string) ($inquiry->admin_notes ?? '');
        $this->viewModalOpen = true;
    }

    public function saveNotes(): void
    {
        $inquiry = Inquiry::find($this->selectedId);
        if (! $inquiry) {
            $this->viewModalOpen = false;

            return;
        }

        $inquiry->update([
            'admin_notes' => trim($this->adminNotes) !== '' ? trim($this->adminNotes) : null,
        ]);

        $this->viewModalOpen = false;

        Notification::make()
            ->title('Inquiry notes saved!')
            ->success()
            ->send();
    }

    public function deleteInquiry(int $id): void
    {
        $inquiry = Inquiry::find($id);
        if (! $inquiry) {
            return;
        }

        $inquiry->delete();

        Notification::make()
            ->title('Inquiry deleted!')
            ->success()
            ->send();
    }

    public function getSelectedInquiryProperty(): ?Inquiry
    {
        return $this->selectedId ? Inquiry::find($this->selectedId) : null;
    }

    public function getCountsProperty(): array
    {
        return [
            'all' => Inquiry::query()->count(),
            'new' => Inquiry::query()->where('status', Inquiry::STATUS_NEW)->count(),
            'resolved' => Inquiry::query()->where('status', Inquiry::STATUS_RESOLVED)->count(),
        ];
    }

    public function getInquiriesProperty()
    {
        $query = Inquiry::query();

        if ($this->activeTab === 'new') {
            $query->where('status', Inquiry::STATUS_NEW);
        } elseif ($this->activeTab === 'resolved') {
            $query->where('status', Inquiry::STATUS_RESOLVED);
        }

        if ($this->searchQuery !== '') {
            $term = '%'.$this->searchQuery.'%';
            $query->where(function (Builder $q) use ($term): void {
                $q->where('name', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('message', 'like', $term);
            });
        }

        return $query->latest('created_at')->paginate($this->perPage);
    }
}
