<?php

use App\Constants\FrontendPaths;

return [
        'routes' => [
                FrontendPaths::HOME => [],
                FrontendPaths::MANAGE_REGIONS => [PERMISSION_SEE_REGION, PERMISSION_CREATE_REGION, PERMISSION_UPDATE_REGION, PERMISSION_DELETE_REGION, PERMISSION_CHANGE_REGION_STATE],
        ],

        'auth_redirect' => FrontendPaths::DASHBOARD,
        'unauth_redirect' => FrontendPaths::HOME,
];
