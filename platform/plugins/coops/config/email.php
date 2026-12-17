<?php

return [
    'name' => 'plugins/coops::coops.email.title',
    'description' => 'plugins/coops::coops.email.description',
    'templates' => [
        'registration-submitted' => [
            'title' => 'plugins/coops::coops.email.registration_submitted_title',
            'description' => 'plugins/coops::coops.email.registration_submitted_description',
            'subject' => 'plugins/coops::coops.email.registration_submitted_subject',
            'can_off' => true,
            'enabled' => true,
            'variables' => [
                'organization_name' => 'plugins/coops::coops.email.organization_name',
                'registration_id' => 'plugins/coops::coops.email.registration_id',
                'organization_type' => 'plugins/coops::coops.email.organization_type',
                'submitted_on' => 'plugins/coops::coops.email.submitted_on',
            ],
        ],
        'registration-approved' => [
            'title' => 'plugins/coops::coops.email.registration_approved_title',
            'description' => 'plugins/coops::coops.email.registration_approved_description',
            'subject' => 'plugins/coops::coops.email.registration_approved_subject',
            'can_off' => true,
            'enabled' => true,
            'variables' => [
                'organization_name' => 'plugins/coops::coops.email.organization_name',
                'coop_id' => 'plugins/coops::coops.email.coop_id',
            ],
        ],
        'registration-rejected' => [
            'title' => 'plugins/coops::coops.email.registration_rejected_title',
            'description' => 'plugins/coops::coops.email.registration_rejected_description',
            'subject' => 'plugins/coops::coops.email.registration_rejected_subject',
            'can_off' => true,
            'enabled' => true,
            'variables' => [
                'organization_name' => 'plugins/coops::coops.email.organization_name',
                'rejection_reason' => 'plugins/coops::coops.email.rejection_reason',
            ],
        ],
        'test-mail' => [
            'title' => 'plugins/coops::coops.email.test_mail_title',
            'description' => 'plugins/coops::coops.email.test_mail_description',
            'subject' => 'plugins/coops::coops.email.test_mail_subject',
            'can_off' => true,
            'enabled' => true,
            'variables' => [
                'sent_at' => 'plugins/coops::coops.email.sent_at',
            ],
        ],
    ],
];
