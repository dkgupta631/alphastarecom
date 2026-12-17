<?php

namespace Botble\Marketplace\Tables\Trading;

use Botble\Marketplace\Models\Trading\ProposalIn;
use Botble\Marketplace\Tables\Traits\ForVendor;
use Botble\Table\Abstracts\TableAbstract;
use Botble\Table\Actions\DeleteAction;
use Botble\Table\Actions\EditAction;
use Botble\Table\BulkActions\DeleteBulkAction;
use Botble\Table\Columns\Column;
use Botble\Table\Columns\CreatedAtColumn;
use Botble\Table\Columns\DateColumn;
use Botble\Table\Columns\FormattedColumn;
use Botble\Table\Columns\IdColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\JsonResponse;

class ProposalInTable extends TableAbstract
{
    use ForVendor;

    public function setup(): void
    {
        $this
            ->model(ProposalIn::class)
            ->addActions([
                EditAction::make()->route('marketplace.vendor.trading.proposal-in.edit'),
                DeleteAction::make()->route('marketplace.vendor.trading.proposal-in.destroy'),
            ]);
    }

    public function ajax(): JsonResponse
    {
        $data = $this->table
            ->eloquent($this->query())
            ->editColumn('status', function (ProposalIn $item) {
                $badge = match ($item->status) {
                    'approved' => 'success',
                    'rejected' => 'danger',
                    'pending'  => 'warning',
                    'closed', 'expired' => 'secondary',
                    default => 'info',
                };

                return sprintf('<span class="badge bg-%s">%s</span>', $badge, ucfirst($item->status));
            })
            ->editColumn('trade_financing_status', function (ProposalIn $item) {
                $labels = ProposalIn::financingStatusLabels();
                $badge = match ($item->trade_financing_status) {
                    'approved', 'disbursed', 'completed' => 'success',
                    'rejected' => 'danger',
                    'submitted', 'under_review' => 'warning',
                    'docs_required' => 'info',
                    default => 'secondary',
                };

                return sprintf(
                    '<span class="badge bg-%s">%s</span>',
                    $badge,
                    $labels[$item->trade_financing_status] ?? $item->trade_financing_status
                );
            })
            ->editColumn('isc_cost', fn (ProposalIn $item) => $item->currency . ' ' . number_format($item->isc_cost, 2))
            ->editColumn('our_cost', fn (ProposalIn $item) => $item->currency . ' ' . number_format($item->our_cost, 2))
            ->editColumn('total_amount', fn (ProposalIn $item) => $item->currency . ' ' . number_format($item->total_amount, 2))
            ->editColumn('proposal_date', fn (ProposalIn $item) => $item->proposal_date?->format('d-M-Y'))
            ->editColumn('closing_date', fn (ProposalIn $item) => $item->closing_date?->format('d-M-Y'));

        return $this->toJson($data);
    }

    public function query(): Relation|Builder|QueryBuilder
    {
        $query = $this
            ->getModel()
            ->query()
            ->select([
                'id', 'proposal_no', 'proposal_date', 'supplier_name', 'supplier_country',
                'customer_name', 'currency', 'isc_cost', 'our_cost', 'total_amount',
                'closing_date', 'status', 'trade_financing_status', 'application_number',
                'created_at',
            ])
            ->where('store_id', auth('customer')->user()->store?->id);

        return $this->applyScopes($query);
    }

    public function columns(): array
    {
        return [
            IdColumn::make(),
            Column::make('proposal_no')
                ->title('Proposal No')
                ->alignStart(),
            DateColumn::make('proposal_date')
                ->title('Proposal Date'),
            Column::make('supplier_name')
                ->title('Int. Supplier')
                ->alignStart(),
            Column::make('supplier_country')
                ->title('Supplier Country'),
            Column::make('customer_name')
                ->title('Customer')
                ->alignStart(),
            Column::make('currency')
                ->title('Currency')
                ->width(80),
            FormattedColumn::make('isc_cost')
                ->title('ISC Cost'),
            FormattedColumn::make('our_cost')
                ->title('Our Cost'),
            FormattedColumn::make('total_amount')
                ->title('Total Value'),
            DateColumn::make('closing_date')
                ->title('Expiry Date'),
            FormattedColumn::make('status')
                ->title('Status'),
            FormattedColumn::make('trade_financing_status')
                ->title('Financing Status'),
            Column::make('application_number')
                ->title('App. No')
                ->width(100),
            CreatedAtColumn::make(),
        ];
    }

    public function buttons(): array
    {
        return $this->addCreateButton(route('marketplace.vendor.trading.proposal-in.create'));
    }

    public function bulkActions(): array
    {
        return [
            DeleteBulkAction::make()->beforeDispatch(function (ProposalIn $model, array $ids): void {
                foreach ($ids as $id) {
                    $proposal = ProposalIn::query()->findOrFail($id);
                    abort_if($proposal->store_id !== auth('customer')->user()->store?->id, 403);
                    abort_if($proposal->status !== 'draft', 403, 'Only draft proposals can be deleted.');
                }
            }),
        ];
    }

    public function getDefaultButtons(): array
    {
        return array_unique(array_merge(['export'], parent::getDefaultButtons()));
    }
}
