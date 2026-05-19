<?php

namespace App\Models\User;

use Helper\Field\Field;

trait UserFieldsTrait {

    public function indexFields(): array {
        return [
            Field::id(),
            Field::phone(),
            Field::email(),
            Field::state(),
            Field::displayName('full_name__localized'),
            Field::makeFile('photo')->disk(DEFAULT_STORAGE),
            Field::make('is_logged_in', fn ($data) => $data->isLoggedIn()),

            /** ToDo: after user role binding and user permission override */

            // Field::roles(fn ($data) => $data?->userRoleBindings?->pluck('role_id')->toArray()),
            // Field::hasPermissionOverride(fn ($data) => $data->userPermissionOverride ? true : false),

            Field::createdAt(fn ($data) => $data->created_at->format(DATE_FORMAT)),
        ];
    }

    public function authUserFields(): array {
        return [
            Field::id(),
            Field::email(),
            Field::makeFile('photo')->disk(DEFAULT_STORAGE),
            Field::firstName('userDetail.first_name__localized'),
            Field::middleName('userDetail.middle_name__localized'),
            Field::lastName('userDetail.last_name__localized'),
        ];
    }

    public function idAndNameFields(): array {
        return [
            Field::id(),
            Field::make('email'),
            Field::make('full_name', 'full_name'),
            Field::make('first_name', 'userDetail.first_name_localized'),
            Field::make('middle_name', 'userDetail.middle_name_localized'),
            Field::make('last_name', 'userDetail.last_name_localized'),
        ];
    }

    public static function userDropDown(): array {
        return [
            Field::id(),
            Field::email(),
            Field::make('name', 'full_name'),
            Field::make('display_name', 'full_name'),
        ];
    }
}
