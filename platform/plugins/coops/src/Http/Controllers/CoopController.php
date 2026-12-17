<?php

namespace Botble\Coops\Http\Controllers;

use Botble\Base\Events\CreatedContentEvent;
use Botble\Base\Events\DeletedContentEvent;
use Botble\Base\Events\UpdatedContentEvent;
use Botble\Base\Http\Actions\DeleteResourceAction;
use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Base\Supports\Breadcrumb;
use Botble\Coops\Enums\CoopStatusEnum;
use Botble\Coops\Forms\CoopForm;
use Botble\Coops\Http\Requests\CoopRejectRequest;
use Botble\Coops\Http\Requests\CoopRequest;
use Botble\Coops\Jobs\SendCoopEmailJob;
use Botble\Coops\Models\Coop;
use Botble\Coops\Models\CoopMember;
use Botble\Coops\Tables\CoopTable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CoopController extends BaseController
{
    public function index(CoopTable $table)
    {
        $this->pageTitle(trans('plugins/coops::coops.menu_name'));

        $table->setAjaxUrl(route('coops.table'));

        return $table->renderTable();
    }

    public function create()
    {
        $this->pageTitle(trans('plugins/coops::coops.create'));

        return $this->getForm()::create()
            ->setUrl(route('coops.store'))
            ->renderForm();
    }

    public function store(CoopRequest $request)
    {
        $form = $this->getForm()::create()->setRequest($request)->onlyValidatedData();
        $form->saving(fn (CoopForm $form) => $form->save());

        $this->syncStores($form->getModel(), $request->input('stores', []));

        event(new CreatedContentEvent('COOPS', $request, $form->getModel()));

        return $this->httpResponse()->withCreatedSuccessMessage()->setPreviousRoute('coops.index')->setNextRoute('coops.edit', $form->getModel());
    }

    public function edit(Coop $coop)
    {
        $this->pageTitle(trans('plugins/coops::coops.edit', ['name' => $coop->name]));

        return $this->getForm()::createFromModel($coop)
            ->setUrl(route('coops.update', $coop))
            ->setMethod('PUT')
            ->renderForm();
    }

    public function update(CoopRequest $request, Coop $coop)
    {
        $oldStatus = $this->getStatusValue($coop);
        $oldReason = $coop->rejection_reason;

        $form = $this->getForm()::createFromModel($coop)->setRequest($request)->onlyValidatedData();
        $form->saving(fn (CoopForm $form) => $form->save());

        $this->syncStores($form->getModel(), $request->input('stores', []));

        $coop = $form->getModel()->refresh();

        if ($oldStatus !== $this->getStatusValue($coop) || $oldReason !== $coop->rejection_reason) {
            $this->dispatchStatusEmail($coop, $oldStatus);
        }

        event(new UpdatedContentEvent('COOPS', $request, $coop));

        return $this->httpResponse()->withUpdatedSuccessMessage()->setPreviousRoute('coops.index')->setNextRoute('coops.edit', $coop);
    }

    public function destroy(Coop $coop)
    {
        event(new DeletedContentEvent('COOPS', app('request'), $coop));

        return DeleteResourceAction::make($coop);
    }

    public function review(Coop $coop)
    {
        $coop->load(['stores', 'members']);

        $this->pageTitle(trans('plugins/coops::coops.review.title', ['name' => $coop->name]));

        return view('plugins/coops::coops.review', compact('coop'));
    }

    public function approve(Coop $coop, Request $request): BaseHttpResponse
    {
        $previousStatus = $this->getStatusValue($coop);

        $coop->status = CoopStatusEnum::ACTIVE;
        $coop->approved_at = now();
        $coop->approved_by = Auth::id();
        $coop->rejection_reason = null;
        $coop->save();

        $this->dispatchStatusEmail($coop, $previousStatus);

        event(new UpdatedContentEvent('COOPS', $request, $coop));

        return $this->httpResponse()->withUpdatedSuccessMessage()->setPreviousUrl(route('coops.review', $coop));
    }

    public function reject(Coop $coop, CoopRejectRequest $request): BaseHttpResponse
    {
        $previousStatus = $this->getStatusValue($coop);

        $coop->status = CoopStatusEnum::INACTIVE;
        $coop->rejection_reason = $request->input('rejection_reason');
        $coop->save();

        $this->dispatchStatusEmail($coop, $previousStatus);

        event(new UpdatedContentEvent('COOPS', $request, $coop));

        return $this->httpResponse()->withUpdatedSuccessMessage()->setPreviousUrl(route('coops.review', $coop));
    }

    public function sendTestMail(): BaseHttpResponse
    {
        SendCoopEmailJob::dispatch(
            'test-mail',
            'kiranrs101@gmail.com',
            [
                'sent_at' => now()->toDateTimeString(),
            ]
        );

        return $this->httpResponse()->setMessage('Test mail has been queued for delivery.');
    }

    protected function dispatchStatusEmail(Coop $coop, string $previousStatus): void
    {
        $currentStatus = $this->getStatusValue($coop);

        $variables = [
            'organization_name' => $coop->name,
            'registration_id' => $coop->govt_registration_id,
            'organization_type' => $coop->organization_type_label,
            'submitted_on' => $coop->created_at->format('Y-m-d H:i:s'),
            'coop_id' => $coop->coop_id,
            'rejection_reason' => $coop->rejection_reason,
        ];

        if ($currentStatus === CoopStatusEnum::ACTIVE && $previousStatus !== CoopStatusEnum::ACTIVE) {
            SendCoopEmailJob::dispatch('registration-approved', $coop->email, $variables);

            return;
        }

        if ($currentStatus === CoopStatusEnum::INACTIVE && $coop->rejection_reason) {
            SendCoopEmailJob::dispatch('registration-rejected', $coop->email, $variables);
        }
    }

    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()->add(trans('plugins/coops::coops.menu_name'), route('coops.index'));
    }

    protected function getForm(): string
    {
        return CoopForm::class;
    }

    protected function getTable(): string
    {
        return CoopTable::class;
    }

    protected function getStatusValue(Coop $coop): string
    {
        $status = $coop->status;

        if ($status instanceof CoopStatusEnum) {
            return $status->getValue();
        }

        return (string) $status;
    }

    public function viewStores(Coop $coop)
    {
        $coop->load('stores');
        $this->pageTitle('Associated Stores for '.$coop->name);

        return view('plugins/coops::coops.stores', compact('coop'));
    }

    public function viewMembers(Coop $coop)
    {
        $coop->load('members');
        $this->pageTitle('Associated Members for '.$coop->name);

        return view('plugins/coops::coops.members', compact('coop'));
    }

    public function deleteMember(Coop $coop, CoopMember $member)
    {
        if ($member->coop_id !== $coop->id) {
            abort(403);
        }

        $member->delete();

        return $this->httpResponse()
            ->setMessage('Member deleted successfully.')
            ->setNextUrl(route('coops.members', $coop));
    }

    protected function syncStores(Coop $coop, array $storeIds): void
    {
        $coop->stores()->sync(collect($storeIds)->filter()->unique()->values()->all());
    }
}
