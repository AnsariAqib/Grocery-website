<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListOrders extends Page
{
    use WithPagination;

    protected static string $resource = OrderResource::class;

    protected static ?string $title = 'Manage Orders';

    protected string $view = 'filament.pages.manage-orders';

    public string $activeTab = 'all';
    public string $searchInput = '';
    public string $searchQuery = '';
    public string $dateRange = 'all';
    public int $perPage = 10;

    // Status update modal
    public bool $statusModalOpen = false;
    public ?int $selectedOrderId = null;
    public string $modalStatus = Order::STATUS_CONFIRMED;
    public string $modalReason = '';
    public string $modalNotes = '';

    // Cancel & Delete modal
    public bool $deleteModalOpen = false;
    public string $deleteReason = '';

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

    public function updatedDateRange(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function confirmOrder(int $id): void
    {
        $order = Order::withTrashed()->find($id);
        if (! $order || $order->trashed()) {
            return;
        }

        $order->update([
            'status' => Order::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);

        Notification::make()
            ->title("Order {$order->order_number} confirmed!")
            ->success()
            ->send();
    }

    public function openStatusModal(int $id): void
    {
        $order = Order::withTrashed()->find($id);
        if (! $order) {
            return;
        }

        $this->selectedOrderId = $id;
        $this->modalStatus = $order->status;
        $this->modalReason = (string) ($order->status_reason ?? '');
        $this->modalNotes = (string) ($order->admin_notes ?? '');
        $this->statusModalOpen = true;
    }

    public function saveStatus(): void
    {
        $order = Order::withTrashed()->find($this->selectedOrderId);
        if (! $order) {
            $this->statusModalOpen = false;

            return;
        }

        $updates = [
            'status' => $this->modalStatus,
            'status_reason' => trim($this->modalReason) !== '' ? trim($this->modalReason) : null,
            'admin_notes' => trim($this->modalNotes) !== '' ? trim($this->modalNotes) : null,
        ];

        if ($this->modalStatus === Order::STATUS_CONFIRMED && ! $order->confirmed_at) {
            $updates['confirmed_at'] = now();
        }
        if ($this->modalStatus === Order::STATUS_CANCELLED && ! $order->cancelled_at) {
            $updates['cancelled_at'] = now();
        }

        $order->update($updates);
        $this->statusModalOpen = false;

        Notification::make()
            ->title("Order {$order->order_number} updated!")
            ->success()
            ->send();
    }

    public function openDeleteModal(int $id): void
    {
        $order = Order::withTrashed()->find($id);
        if (! $order) {
            return;
        }

        $this->selectedOrderId = $id;
        $this->deleteReason = (string) ($order->status_reason ?? '');
        $this->deleteModalOpen = true;
    }

    public function confirmDelete(): void
    {
        $this->validate([
            'deleteReason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'deleteReason.required' => 'Please enter a reason so you can look up this Order ID later.',
        ]);

        $order = Order::withTrashed()->find($this->selectedOrderId);
        if (! $order) {
            $this->deleteModalOpen = false;

            return;
        }

        $order->update([
            'status' => Order::STATUS_CANCELLED,
            'status_reason' => trim($this->deleteReason),
            'cancelled_at' => now(),
        ]);

        if (! $order->trashed()) {
            $order->delete();
        }

        $this->deleteModalOpen = false;
        $this->deleteReason = '';

        Notification::make()
            ->title("Order {$order->order_number} cancelled & archived with reason.")
            ->warning()
            ->send();
    }

    public function restoreOrder(int $id): void
    {
        $order = Order::withTrashed()->find($id);
        if (! $order) {
            return;
        }

        if ($order->trashed()) {
            $order->restore();
        }

        $order->update([
            'status' => Order::STATUS_PENDING,
        ]);

        Notification::make()
            ->title("Order {$order->order_number} restored to Pending!")
            ->success()
            ->send();
    }

    public function exportCsv(): StreamedResponse
    {
        $orders = $this->filteredQuery()->get();

        return response()->streamDownload(function () use ($orders): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Order ID', 'User ID', 'User Email', 'Customer', 'Phone', 'Landmark', 'City', 'State', 'Items', 'Total', 'Payment', 'Status', 'Reason', 'Placed At']);

            foreach ($orders as $order) {
                $itemCount = is_array($order->items) ? count($order->items) : 0;
                fputcsv($out, [
                    $order->order_number,
                    $order->user_id ? '#USR-'.$order->user_id : '—',
                    $order->user?->email ?? '—',
                    $order->customer_name,
                    $order->phone,
                    $order->landmark,
                    $order->city,
                    $order->state,
                    $itemCount,
                    $order->total_amount,
                    strtoupper((string) $order->payment_method),
                    $order->status_label,
                    $order->status_reason ?? '',
                    $order->created_at?->toDateTimeString() ?? '',
                ]);
            }

            fclose($out);
        }, 'orders-'.now()->format('Y-m-d').'.csv');
    }

    public function getCountsProperty(): array
    {
        return [
            'all' => Order::query()->count(),
            'pending' => Order::query()->where('status', Order::STATUS_PENDING)->count(),
            'confirmed' => Order::query()->where('status', Order::STATUS_CONFIRMED)->count(),
            'in_progress' => Order::query()->whereIn('status', [Order::STATUS_PACKED, Order::STATUS_SHIPPED])->count(),
            'delivered' => Order::query()->where('status', Order::STATUS_DELIVERED)->count(),
            'archived' => Order::withTrashed()->where(fn (Builder $q) => $q->where('status', Order::STATUS_CANCELLED)->orWhereNotNull('deleted_at'))->count(),
        ];
    }

    public function getOrdersProperty()
    {
        return $this->filteredQuery()->paginate($this->perPage);
    }

    private function filteredQuery(): Builder
    {
        $query = $this->activeTab === 'archived'
            ? Order::withTrashed()->where(fn (Builder $q) => $q->where('status', Order::STATUS_CANCELLED)->orWhereNotNull('deleted_at'))
            : Order::query();

        if ($this->activeTab === 'pending') {
            $query->where('status', Order::STATUS_PENDING);
        } elseif ($this->activeTab === 'confirmed') {
            $query->where('status', Order::STATUS_CONFIRMED);
        } elseif ($this->activeTab === 'in_progress') {
            $query->whereIn('status', [Order::STATUS_PACKED, Order::STATUS_SHIPPED]);
        } elseif ($this->activeTab === 'delivered') {
            $query->where('status', Order::STATUS_DELIVERED);
        }

        if ($this->searchQuery !== '') {
            $term = '%'.$this->searchQuery.'%';
            // Also include trashed orders when searching by Order ID so admin can always find cancelled/deleted orders.
            if ($this->activeTab === 'all') {
                $query = Order::withTrashed();
            }
            $query->where(function (Builder $q) use ($term): void {
                $q->where('order_number', 'like', $term)
                    ->orWhere('customer_name', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('items', 'like', $term)
                    ->orWhereHas('user', fn (Builder $uq) => $uq->where('email', 'like', $term));
            });
        }

        if ($this->dateRange === 'today') {
            $query->whereDate('created_at', today());
        } elseif ($this->dateRange === '7d') {
            $query->where('created_at', '>=', now()->subDays(7));
        } elseif ($this->dateRange === '30d') {
            $query->where('created_at', '>=', now()->subDays(30));
        }

        return $query->with('user')->latest('created_at');
    }
}
