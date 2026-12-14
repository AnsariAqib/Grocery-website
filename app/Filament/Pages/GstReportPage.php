<?php

namespace App\Filament\Pages;

use App\Models\Order;
use App\Services\InvoiceService;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dedicated GST tax ledger & breakdown page under "GST & Tax -> GST Orders Report".
 */
class GstReportPage extends Page
{
    use WithPagination;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static string|\UnitEnum|null $navigationGroup = 'GST & Tax';

    protected static ?string $navigationLabel = 'GST Orders Report';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'GST Tax Report & Invoice Breakdown';

    protected static ?string $slug = 'gst-report';

    protected string $view = 'filament.pages.gst-report';

    public string $gstFilter = 'all';

    public string $search = '';

    public int $perPage = 15;

    public static function canAccess(): bool
    {
        return (bool) auth('admin')->user()?->is_admin;
    }

    public function updatedGstFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    protected function baseQuery(): Builder
    {
        return Order::query()
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->orderByDesc('id');
    }

    public function getTotalsProperty(): array
    {
        $row = Order::query()
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->selectRaw('
                COUNT(*) as orders_count,
                COALESCE(SUM(taxable_amount), 0) as taxable_sum,
                COALESCE(SUM(cgst_amount), 0) as cgst_sum,
                COALESCE(SUM(sgst_amount), 0) as sgst_sum,
                COALESCE(SUM(igst_amount), 0) as igst_sum,
                COALESCE(SUM(gst_total), 0) as gst_sum
            ')
            ->first();

        return [
            'orders' => (int) ($row?->orders_count ?? 0),
            'taxable' => (float) ($row?->taxable_sum ?? 0),
            'cgst' => (float) ($row?->cgst_sum ?? 0),
            'sgst' => (float) ($row?->sgst_sum ?? 0),
            'igst' => (float) ($row?->igst_sum ?? 0),
            'gst' => (float) ($row?->gst_sum ?? 0),
        ];
    }

    public function getOrdersProperty(): LengthAwarePaginator
    {
        $query = $this->baseQuery();

        if (in_array($this->gstFilter, ['intra', 'inter', 'none'], true)) {
            $query->where('gst_type', $this->gstFilter);
        }

        $q = trim($this->search);
        if ($q !== '') {
            $query->where(function (Builder $sub) use ($q): void {
                $like = '%'.$q.'%';
                $sub->where('order_number', 'like', $like)
                    ->orWhere('customer_name', 'like', $like)
                    ->orWhere('state', 'like', $like)
                    ->orWhere('city', 'like', $like);
            });
        }

        return $query->paginate($this->perPage);
    }

    public function downloadInvoice(int $orderId): Response
    {
        $order = Order::withTrashed()->findOrFail($orderId);

        return app(InvoiceService::class)->download($order);
    }
}
