<?php

return [
    [
        'name' => 'COOPS',
        'flag' => 'coops.index',
        'parent_flag' => 'marketplace.index',
    ],
    [
        'name' => 'Create',
        'flag' => 'coops.create',
        'parent_flag' => 'coops.index',
    ],
    [
        'name' => 'Edit',
        'flag' => 'coops.edit',
        'parent_flag' => 'coops.index',
    ],
    [
        'name' => 'Delete',
        'flag' => 'coops.destroy',
        'parent_flag' => 'coops.index',
    ],
    [
        'name' => 'Review',
        'flag' => 'coops.review',
        'parent_flag' => 'coops.index',
    ],
];
