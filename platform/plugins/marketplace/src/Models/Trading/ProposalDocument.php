<?php

namespace Botble\Marketplace\Models\Trading;

use Botble\Base\Models\BaseModel;

class ProposalDocument extends BaseModel
{
    protected $table = 'it_proposal_documents';

    protected $fillable = [
        'proposal_id',
        'proposal_type',
        'file_path',
        'file_name',
        'description',
        'uploaded_by',
    ];
}
