<?php

namespace Botble\Marketplace\Http\Controllers\Fronts\Trading;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Marketplace\Facades\MarketplaceHelper;
use Botble\Marketplace\Models\Trading\ProposalIn;
use Botble\Marketplace\Models\Trading\ProposalDocument;
use Botble\Marketplace\Tables\Trading\ProposalInTable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProposalInController extends BaseController
{
    protected function getStore()
    {
        return auth('customer')->user()->store;
    }

    public function index(ProposalInTable $table)
    {
        $this->pageTitle('Proposal In Listing');

        return $table->renderTable();
    }

    public function create()
    {
        $this->pageTitle('Create Proposal In');

        $statuses = ProposalIn::statusLabels();
        $financingStatuses = ProposalIn::financingStatusLabels();
        $currencies = ProposalIn::currencyOptions();

        return MarketplaceHelper::view(
            'vendor-dashboard.trading.proposal-in.form',
            compact('statuses', 'financingStatuses', 'currencies')
        );
    }

    public function store(Request $request)
    {
        $validated = $this->validateProposal($request);

        $store = $this->getStore();

        $proposal = new ProposalIn();
        $proposal->fill($validated);
        $proposal->proposal_no = ProposalIn::generateProposalNo();
        $proposal->total_amount = (float) $request->input('isc_cost', 0) + (float) $request->input('our_cost', 0);
        $proposal->store_id = $store->id;
        $proposal->created_by = auth('customer')->id();
        $proposal->save();

        $this->handleDocuments($request, $proposal->id, 'in');

        return $this->httpResponse()
            ->setNextUrl(route('marketplace.vendor.trading.proposal-in.index'))
            ->withCreatedSuccessMessage();
    }

    public function edit($id)
    {
        $this->pageTitle('Edit Proposal In');

        $store = $this->getStore();
        $proposal = ProposalIn::query()
            ->where('store_id', $store->id)
            ->findOrFail($id);

        $documents = $proposal->documents;
        $statuses = ProposalIn::statusLabels();
        $financingStatuses = ProposalIn::financingStatusLabels();
        $currencies = ProposalIn::currencyOptions();

        return MarketplaceHelper::view(
            'vendor-dashboard.trading.proposal-in.form',
            compact('proposal', 'documents', 'statuses', 'financingStatuses', 'currencies')
        );
    }

    public function update(Request $request, $id)
    {
        $store = $this->getStore();
        $proposal = ProposalIn::query()
            ->where('store_id', $store->id)
            ->findOrFail($id);

        $validated = $this->validateProposal($request);

        $proposal->fill($validated);
        $proposal->total_amount = (float) $request->input('isc_cost', 0) + (float) $request->input('our_cost', 0);
        $proposal->save();

        $this->handleDocuments($request, $proposal->id, 'in');

        return $this->httpResponse()
            ->setNextUrl(route('marketplace.vendor.trading.proposal-in.index'))
            ->withUpdatedSuccessMessage();
    }

    public function destroy($id)
    {
        $store = $this->getStore();
        $proposal = ProposalIn::query()
            ->where('store_id', $store->id)
            ->findOrFail($id);

        if ($proposal->status !== ProposalIn::STATUS_DRAFT) {
            return $this->httpResponse()
                ->setError()
                ->setMessage('Only Draft proposals can be deleted.');
        }

        $proposal->documents()->delete();
        $proposal->delete();

        return $this->httpResponse()
            ->withDeletedSuccessMessage();
    }

    public function deleteDocument($id)
    {
        $store = $this->getStore();
        $doc = ProposalDocument::findOrFail($id);

        $proposal = ProposalIn::query()
            ->where('store_id', $store->id)
            ->where('id', $doc->proposal_id)
            ->first();

        abort_unless($proposal, 403);

        Storage::delete($doc->file_path);
        $doc->delete();

        return $this->httpResponse()->withDeletedSuccessMessage();
    }

    protected function validateProposal(Request $request): array
    {
        return $request->validate([
            'proposal_date'            => 'required|date|before_or_equal:today',
            'supplier_name'            => 'required|string|max:255',
            'supplier_email'           => 'nullable|email|max:255',
            'supplier_contact_person'  => 'nullable|string|max:255',
            'supplier_country'         => 'nullable|string|max:100',
            'customer_name'            => 'nullable|string|max:255',
            'customer_email'           => 'nullable|email|max:255',
            'customer_contact_person'  => 'nullable|string|max:255',
            'subject'                  => 'nullable|string|max:255',
            'description'              => 'nullable|string',
            'closing_date'             => 'required|date|after:proposal_date',
            'currency'                 => 'required|string|max:10',
            'isc_cost'                 => 'required|numeric|min:0.01',
            'our_cost'                 => 'required|numeric|min:0',
            'status'                   => 'required|in:draft,pending,approved,rejected,closed,expired',
            'trade_financing_status'   => 'nullable|string',
            'internal_remarks'         => 'nullable|string',
            'approval_remarks'         => 'nullable|string',
            'documents.*'              => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,jpg,png|max:20480',
            'document_descriptions.*'  => 'nullable|string|max:255',
        ]);
    }

    protected function handleDocuments(Request $request, int $proposalId, string $type): void
    {
        if (! $request->hasFile('documents')) {
            return;
        }

        $descriptions = $request->input('document_descriptions', []);

        foreach ($request->file('documents') as $i => $file) {
            if (! $file->isValid()) {
                continue;
            }

            $path = $file->store('trading/documents/' . $type, 'public');

            ProposalDocument::create([
                'proposal_id'  => $proposalId,
                'proposal_type'=> $type,
                'file_path'    => $path,
                'file_name'    => $file->getClientOriginalName(),
                'description'  => $descriptions[$i] ?? null,
                'uploaded_by'  => auth('customer')->id(),
            ]);
        }
    }
}
