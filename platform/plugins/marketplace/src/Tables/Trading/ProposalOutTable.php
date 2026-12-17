<?php

namespace Botble\Marketplace\Tables\Trading;

use Botble\Marketplace\Models\Trading\ProposalOut;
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

class ProposalOutTable extends TableAbstract
{
    use ForVendor;

    public function setup(): void
    {
        $this
            ->model(ProposalOut::class)
            ->addActions([
                EditAction::make()->route('marketplace.vendor.trading.proposal-out.edit'),
                DeleteAction::make()->route('marketplace.vendor.trading.proposal-out.destroy'),
            ]);
    }

    public function ajax(): JsonResponse
    {
        $data = $this->table
            ->eloquent($this->query())
            ->editColumn('status', function (ProposalOut $item) {
                $badge = match ($item->status) {
                    'approved' => 'success',
                    'rejected' => 'danger',
                    'pending'  => 'warning',
                    'closed'   => 'secondary',
                    default    => 'info',
                };

                return sprintf('<span class="badge bg-%s">%s</span>', $badge, ucfirst($item->status));
            })
            ->editColumn('isc_cost', fn (ProposalOut $item) => $item->currency . ' ' . number_format($item->isc_cost, 2))
            ->editColumn('our_cost', fn (ProposalOut $item) => $item->currency . ' ' . number_format($item->our_cost, 2))
            ->editColumn('total_amount', fn (ProposalOut $item) => $item->currency . ' ' . number_format($item->total_amount, 2))
            ->editColumn('proposal_date', fn (ProposalOut $item) => $item->proposal_date?->format('d-M-Y'))
            ->editColumn('closing_date', fn (ProposalOut $item) => $item->closing_date?->format('d-M-Y'));

        return $this->toJson($data);
    }

    public function query(): Relation|Builder|QueryBuilder
    {
        $query = $this
            ->getModel()
            ->query()
            ->select([
                'id', 'proposal_no', 'proposal_date', 'supplier_name',
                'customer_name', 'currency', 'isc_cost', 'our_cost',
                'total_amount', 'closing_date', 'status', 'created_at',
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
                ->title('Supplier')
                ->alignStart(),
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
                ->title('Total Amount'),
            DateColumn::make('closing_date')
                ->title('Closing Date'),
            FormattedColumn::make('status')
                ->title('Status'),
            CreatedAtColumn::make(),
        ];
    }

    public function buttons(): array
    {
        return $this->addCreateButton(route('marketplace.vendor.trading.proposal-out.create'));
    }

    public function bulkActions(): array
    {
        return [
            DeleteBulkAction::make()->beforeDispatch(function (ProposalOut $model, array $ids): void {
                foreach ($ids as $id) {
                    $proposal = ProposalOut::query()->findOrFail($id);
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
