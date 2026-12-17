<?php

namespace Botble\Coops\Tables;

use Botble\Base\Facades\BaseHelper;
use Botble\Coops\Models\Coop;
use Botble\Table\Abstracts\TableAbstract;
use Botble\Table\Actions\Action;
use Botble\Table\Actions\DeleteAction;
use Botble\Table\Actions\EditAction;
use Botble\Table\Actions\ViewAction;
use Botble\Table\BulkActions\DeleteBulkAction;
use Botble\Table\Columns\Column;
use Botble\Table\Columns\CreatedAtColumn;
use Botble\Table\Columns\IdColumn;
use Botble\Table\Columns\StatusColumn;
use Botble\Table\HeaderActions\CreateHeaderAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\JsonResponse;

class CoopTable extends TableAbstract
{
    public function setup(): void
    {
        $this
            ->model(Coop::class)
            ->addHeaderAction(CreateHeaderAction::make()->route('coops.create'))
            ->addActions([
                ViewAction::make()->route('coops.review'),
                EditAction::make()->route('coops.edit'),
                DeleteAction::make()->route('coops.destroy'),
                Action::make('view_stores')
                    ->label('View Store')
                    ->route('coops.stores')
                    ->color('info')
                    ->icon('ti ti-building-store'),
                Action::make('view_members')
                    ->label('View Members')
                    ->route('coops.members')
                    ->color('success')
                    ->icon('ti ti-users'),
            ])
            ->addBulkAction(DeleteBulkAction::make())
            ->addFilters([
                'status' => [
                    'title' => trans('plugins/coops::coops.fields.status'),
                    'type' => 'select',
                    'choices' => [
                        'pending' => trans('plugins/coops::coops.statuses.pending'),
                        'active' => trans('plugins/coops::coops.statuses.active'),
                        'inactive' => trans('plugins/coops::coops.statuses.inactive'),
                    ],
                    'validate' => 'required|in:pending,active,inactive',
                ],
            ]);
    }

    public function ajax(): JsonResponse
    {
        $data = $this->table
            ->eloquent($this->query())
            ->editColumn('name', fn (Coop $item) => BaseHelper::clean($item->name))
            ->editColumn('email', fn (Coop $item) => BaseHelper::clean($item->email))
            ->editColumn('telephone_number', fn (Coop $item) => BaseHelper::clean($item->telephone_number));

        return $this->toJson($data);
    }

    public function query(): Relation|Builder|QueryBuilder
    {
        $query = $this->getModel()->query()->select([
            'id',
            'coop_id',
            'name',
            'email',
            'telephone_number',
            'status',
            'created_at',
        ]);

        return $this->applyScopes($query);
    }

    public function columns(): array
    {
        return [
            IdColumn::make()->title(trans('plugins/coops::coops.fields.id')),
            Column::make('coop_id')->title(trans('plugins/coops::coops.fields.coop_id'))->alignStart(),
            Column::make('name')->title(trans('plugins/coops::coops.fields.name'))->alignStart(),
            Column::make('email')->title(trans('plugins/coops::coops.fields.email'))->alignStart(),
            Column::make('telephone_number')->title(trans('plugins/coops::coops.fields.telephone_number'))->alignStart(),
            StatusColumn::make()->alignStart()->searchable(false),
            CreatedAtColumn::make(),
        ];
    }

    public function getBulkChanges(): array
    {
        return [
            'status' => [
                'title' => trans('plugins/coops::coops.fields.status'),
                'type' => 'select',
                'choices' => [
                    'pending' => trans('plugins/coops::coops.statuses.pending'),
                    'active' => trans('plugins/coops::coops.statuses.active'),
                    'inactive' => trans('plugins/coops::coops.statuses.inactive'),
                ],
                'validate' => 'required|in:pending,active,inactive',
            ],
            'created_at' => [
                'title' => trans('core/base::tables.created_at'),
                'type' => 'datePicker',
            ],
        ];
    }
}
