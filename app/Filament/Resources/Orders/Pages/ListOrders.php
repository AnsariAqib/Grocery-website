<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\ShippingSetting;
use App\Services\DelhiveryService;
use App\Services\InvoiceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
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

    // Super Admin override modal
    public bool $overrideModalOpen = false;
    public ?int $selectedOrderId = null;
    public string $overrideFromStatus = '';
    public bool $overrideHasAwb = false;
    public string $overrideStatus = Order::STATUS_CONFIRMED;
    public string $overrideReason = '';

    // Cancel & Delete modal
    public bool $deleteModalOpen = false;
    public string $deleteReason = '';

    // Schedule Delhivery Pickup modal
    public bool $pickupModalOpen = false;
    public string $pickupDate = '';
    public string $pickupTime = '14:00:00';
    public int $pickupCount = 1;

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

    public function retryShipment(int $id, DelhiveryService $delhivery): void
    {
        $order = Order::withTrashed()->find($id);
        if (! $order || $order->trashed()) {
            return;
        }

        if ($order->status !== Order::STATUS_CONFIRMED || filled($order->awb_number)) {
            Notification::make()
                ->title("Order {$order->order_number} is not eligible for Retry Shipment.")
                ->info()
                ->send();

            return;
        }

        $ok = $delhivery->createShipment($order);
        $order->refresh();

        if ($ok) {
            Notification::make()
                ->title("Shipment created for {$order->order_number}")
                ->body("AWB: {$order->awb_number} (Status: Packed)")
                ->success()
                ->send();

            return;
        }

        Notification::make()
            ->title("Shipment retry failed for {$order->order_number}")
            ->body($order->shipment_error ?: 'Unable to create shipment right now.')
            ->warning()
            ->send();
    }

    public function downloadLabel(int $id, DelhiveryService $delhivery): ?StreamedResponse
    {
        $order = Order::withTrashed()->find($id);
        if (! $order || blank($order->awb_number)) {
            Notification::make()
                ->title('Label unavailable')
                ->body('An AWB number is required before downloading a shipping label.')
                ->warning()
                ->send();

            return null;
        }

        $label = $delhivery->getLabel($order) ?? [];
        $setting = ShippingSetting::query()
            ->where('provider', ShippingSetting::PROVIDER_DELHIVERY)
            ->first();

        $pdf = Pdf::loadView('pdf.delhivery-label', [
            'order' => $order,
            'label' => $label,
            'setting' => $setting,
        ]);

        return response()->streamDownload(
            fn () => print ($pdf->output()),
            "label-{$order->order_number}.pdf"
        );
    }

    public function downloadInvoice(int $id, InvoiceService $invoices): ?StreamedResponse
    {
        $order = Order::withTrashed()->find($id);
        if (! $order) {
            return null;
        }

        return $invoices->downloadStream($order);
    }

    public function openPickupModal(): void
    {
        $packedCount = Order::query()
            ->where('status', Order::STATUS_PACKED)
            ->whereNotNull('awb_number')
            ->count();

        $this->pickupDate = now()->addDay()->format('Y-m-d');
        $this->pickupTime = '14:00:00';
        $this->pickupCount = max(1, $packedCount);
        $this->pickupModalOpen = true;
    }

    public function submitPickup(DelhiveryService $delhivery): void
    {
        $this->validate([
            'pickupDate' => ['required', 'date', 'after_or_equal:today'],
            'pickupTime' => ['required', 'string', 'max:20'],
            'pickupCount' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        $res = $delhivery->requestPickup($this->pickupDate, $this->pickupTime, $this->pickupCount);
        $this->pickupModalOpen = false;

        if ($res['ok']) {
            Notification::make()
                ->title('Pickup Requested')
                ->body($res['message'])
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Pickup Request Failed')
                ->body($res['message'])
                ->warning()
                ->send();
        }
    }

    public function openOverrideModal(int $id): void
    {
        $admin = auth('admin')->user();
        if (! $admin || ! $admin->isSuperAdmin()) {
            abort(403, 'Only Super Admins can override order status.');
        }

        $order = Order::withTrashed()->find($id);
        if (! $order) {
            return;
        }

        $this->selectedOrderId = $id;
        $this->overrideFromStatus = (string) $order->status;
        $this->overrideHasAwb = filled($order->awb_number);
        $this->overrideStatus = (string) $order->status;
        $this->overrideReason = '';
        $this->resetValidation();
        $this->overrideModalOpen = true;
    }

    public function saveOverride(): void
    {
        $admin = auth('admin')->user();
        if (! $admin || ! $admin->isSuperAdmin()) {
            abort(403, 'Only Super Admins can override order status.');
        }

        $this->validate([
            'overrideStatus' => ['required', 'string', Rule::in(array_keys(Order::STATUSES))],
            'overrideReason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'overrideReason.required' => 'Please enter a mandatory reason for overriding this order.',
            'overrideReason.min' => 'Override reason must be at least 5 characters.',
        ]);

        $order = Order::withTrashed()->find($this->selectedOrderId);
        if (! $order) {
            $this->overrideModalOpen = false;

            return;
        }

        $changed = $order->forceTransitionTo(
            $this->overrideStatus,
            $admin->id,
            trim($this->overrideReason)
        );

        $this->overrideModalOpen = false;
        $this->overrideReason = '';

        if ($changed) {
            Notification::make()
                ->title("Super Admin override applied on {$order->order_number}")
                ->body("Status is now {$order->fresh()->status_label}.")
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title("No change for {$order->order_number}")
                ->body('Selected status is the same as current status.')
                ->info()
                ->send();
        }
    }

    public function openDeleteModal(int $id): void
    {
        $order = Order::withTrashed()->find($id);
        if (! $order) {
            return;
        }

        $this->selectedOrderId = $id;
        $this->deleteReason = (string) ($order->status_reason ?? '');
        $this->resetValidation();
        $this->deleteModalOpen = true;
    }

    public function confirmDelete(DelhiveryService $delhivery): void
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

        if (! $order->canTransitionTo(Order::STATUS_CANCELLED)) {
            Notification::make()
                ->title("Order {$order->order_number} cannot be cancelled")
                ->body("Current status ({$order->status_label}) cannot transition to Cancelled.")
                ->danger()
                ->send();

            $this->deleteModalOpen = false;

            return;
        }

        if (filled($order->awb_number)) {
            $cancel = $delhivery->cancelShipment($order);
            if (! ($cancel['ok'] ?? false)) {
                Notification::make()
                    ->title('Delhivery cancellation failed')
                    ->body($cancel['message'] ?: 'Shipment could not be cancelled on Delhivery.')
                    ->danger()
                    ->send();

                return;
            }
        }

        $order->transitionTo(
            Order::STATUS_CANCELLED,
            OrderStatusLog::SOURCE_ADMIN,
            trim($this->deleteReason),
            array_filter([
                'admin_user_id' => auth('admin')->id(),
                'awb' => $order->awb_number,
            ]),
            [],
            auth('admin')->id()
        );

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

        Notification::make()
            ->title("Order {$order->order_number} restored from archive.")
            ->body("Status remains {$order->status_label}.")
            ->success()
            ->send();
    }

    public function exportCsv(): StreamedResponse
    {
        $orders = $this->filteredQuery()->get();

        return response()->streamDownload(function () use ($orders): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Order ID', 'AWB', 'User ID', 'User Email', 'Customer', 'Phone', 'Landmark', 'City', 'State', 'Items', 'Total', 'Payment', 'Payment Status', 'Status', 'Delhivery Status', 'Refund Pending', 'Reason', 'Placed At']);

            foreach ($orders as $order) {
                $itemCount = is_array($order->items) ? count($order->items) : 0;
                fputcsv($out, [
                    $order->order_number,
                    $order->awb_number ?? '',
                    $order->user_id ? '#USR-'.$order->user_id : 'Guest',
                    $order->notificationEmail() ?? '—',
                    $order->customer_name,
                    $order->phone,
                    $order->landmark,
                    $order->city,
                    $order->state,
                    $itemCount,
                    $order->total_amount,
                    strtoupper((string) $order->payment_method),
                    strtoupper((string) ($order->payment_status ?: 'unpaid')),
                    $order->status_label,
                    $order->delhivery_status ?? '',
                    $order->needsRefundReview() ? 'YES' : 'NO',
                    $order->status_reason ?? '',
                    $order->created_at?->toDateTimeString() ?? '',
                ]);
            }

            fclose($out);
        }, 'orders-'.now()->format('Y-m-d').'.csv');
    }

    public function syncOrderNow(int $id, DelhiveryService $delhivery): void
    {
        $order = Order::withTrashed()->find($id);
        if (! $order || $order->trashed()) {
            return;
        }

        $result = $delhivery->syncOrderResult($order, true);

        if (! $result['ok']) {
            Notification::make()
                ->title("Sync unavailable for {$order->order_number}")
                ->body($result['message'])
                ->warning()
                ->send();

            return;
        }

        if ($result['updated']) {
            Notification::make()
                ->title("Order {$order->order_number} synced!")
                ->body($result['message'])
                ->success()
                ->send();

            return;
        }

        Notification::make()
            ->title("Order {$order->order_number}")
            ->body($result['message'])
            ->info()
            ->send();
    }

    public function syncVisibleOrders(DelhiveryService $delhivery): void
    {
        $visible = $this->filteredQuery()
            ->paginate($this->perPage)
            ->getCollection()
            ->filter(fn (Order $order) => $this->isOrderSyncable($order))
            ->take(20);

        if ($visible->isEmpty()) {
            Notification::make()
                ->title('No active shipments to sync')
                ->body('No visible Packed, Out for Delivery, or Delivery Failed orders with an AWB were found on this page.')
                ->info()
                ->send();

            return;
        }

        $checked = 0;
        $updated = 0;
        $failed = 0;

        foreach ($visible as $order) {
            $checked++;
            try {
                $result = $delhivery->syncOrderResult($order, true);
                if (! $result['ok']) {
                    $failed++;
                } elseif ($result['updated']) {
                    $updated++;
                }
            } catch (\Throwable) {
                $failed++;
            }
        }

        if ($failed > 0) {
            Notification::make()
                ->title('Tracking sync completed with warnings')
                ->body("Checked {$checked} shipments: {$updated} updated, {$failed} unavailable right now.")
                ->warning()
                ->send();

            return;
        }

        Notification::make()
            ->title('Visible orders synced')
            ->body("Checked {$checked} shipments: {$updated} updated.")
            ->success()
            ->send();
    }

    public function getCountsProperty(): array
    {
        return [
            'all' => Order::query()->count(),
            'pending' => Order::query()->where('status', Order::STATUS_PENDING)->count(),
            'confirmed' => Order::query()->where('status', Order::STATUS_CONFIRMED)->count(),
            'shipment_failed' => Order::query()
                ->where('status', Order::STATUS_CONFIRMED)
                ->whereNull('awb_number')
                ->whereNotNull('shipment_error')
                ->count(),
            'in_progress' => Order::query()->whereIn('status', [Order::STATUS_PACKED, Order::STATUS_SHIPPED])->count(),
            'delivery_failed' => Order::query()->where('status', Order::STATUS_DELIVERY_FAILED)->count(),
            'delivered' => Order::query()->where('status', Order::STATUS_DELIVERED)->count(),
            'rto' => Order::query()->where('status', Order::STATUS_RTO)->count(),
            'archived' => Order::withTrashed()->where(fn (Builder $q) => $q->where('status', Order::STATUS_CANCELLED)->orWhereNotNull('deleted_at'))->count(),
        ];
    }

    public function getOrdersProperty()
    {
        $paginator = $this->filteredQuery()->paginate($this->perPage);
        $eligible = $paginator->getCollection()
            ->filter(fn (Order $order) => $this->isOrderSyncable($order))
            ->take(20);

        if ($eligible->isNotEmpty()) {
            app(DelhiveryService::class)->lazySyncCollection($eligible);

            $refreshed = Order::withTrashed()
                ->with('user')
                ->whereIn('id', $eligible->pluck('id')->all())
                ->get()
                ->keyBy('id');

            $paginator->setCollection(
                $paginator->getCollection()->map(fn (Order $order) => $refreshed->get($order->id) ?? $order)
            );
        }

        return $paginator;
    }

    private function isOrderSyncable(Order $order): bool
    {
        return ! $order->trashed()
            && filled($order->awb_number)
            && in_array($order->status, [
                Order::STATUS_PACKED,
                Order::STATUS_SHIPPED,
                Order::STATUS_DELIVERY_FAILED,
            ], true);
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
        } elseif ($this->activeTab === 'shipment_failed') {
            $query->where('status', Order::STATUS_CONFIRMED)
                ->whereNull('awb_number')
                ->whereNotNull('shipment_error');
        } elseif ($this->activeTab === 'in_progress') {
            $query->whereIn('status', [Order::STATUS_PACKED, Order::STATUS_SHIPPED]);
        } elseif ($this->activeTab === 'delivery_failed') {
            $query->where('status', Order::STATUS_DELIVERY_FAILED);
        } elseif ($this->activeTab === 'delivered') {
            $query->where('status', Order::STATUS_DELIVERED);
        } elseif ($this->activeTab === 'rto') {
            $query->where('status', Order::STATUS_RTO);
        }

        if ($this->searchQuery !== '') {
            $term = '%'.$this->searchQuery.'%';
            // Also include trashed orders when searching by Order ID or AWB so admin can always find cancelled/deleted orders.
            if ($this->activeTab === 'all') {
                $query = Order::withTrashed();
            }
            $query->where(function (Builder $q) use ($term): void {
                $q->where('order_number', 'like', $term)
                    ->orWhere('awb_number', 'like', $term)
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
