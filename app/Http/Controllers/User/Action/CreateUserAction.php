<?php

namespace App\Http\Controllers\User\Action;

use App\Http\Requests\User\CreateUserRequest;
use App\Models\User;
use App\Models\User\UserDetail;
use Constants\UserManagementConstant;
use Exception;
use Helper\Response\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Translation\Message;

trait CreateUserAction {

    /**
     * Create a new user
     *
     * @param \App\Http\Requests\User\CreateUserRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function createNewUser(CreateUserRequest $request): JsonResponse {
        $validated = $request->validated();
        $language = getCurrentLanguage($request);

        $photo = $request->file('photo');
        $photoPath = $photo->store(USER_PHOTO_LOCATION, DEFAULT_STORAGE);

        $fullName = $validated['first_name'];
        $fullName .= ' ' . $validated['middle_name'];
        $fullName .= ' ' . $validated['last_name'];
        $fullName = trim($fullName);

        $userDetail = null;
        $nationalId = $validated['national_id'] ?? null;

        try {
            DB::connection(UserManagementConstant::USER_MANAGEMENT_DATABASE_CONNECTION)->beginTransaction();

            if ($nationalId) {
                /** ToDo: query needs to be updated */
                $userDetail = UserDetail::query()
                    ->where('national_id', $nationalId)
                    ->first();
            }

            if (!$userDetail) {
                $userDetailInsertFields = [
                    'first_name' => [$language => $validated['first_name']],
                    'middle_name' => [$language => $validated['middle_name']],
                    'last_name' => [$language => $validated['last_name']],

                    'photo' => $photoPath,
                    'national_id' => $nationalId,
                    'phone' => $validated['phone'],
                    'email' => $validated['email'],
                    'gender' => $validated['gender'],
                    'birth_date' => $validated['birth_date'],
                ];

                $userDetail = UserDetail::create($userDetailInsertFields);
            }

            $userInsertFields = [
                'photo' => $photoPath,
                'phone' => $validated['phone'],
                'email' => $validated['email'],
                'state' => USER_STATE_INACTIVE,
                'full_name' => [$language => $fullName],

                'user_id' => Auth::id(),
                'user_detail_id' => $userDetail->id,
            ];

            $password = Str::password(12);
            $user = User::create($userInsertFields);
            $user->password = Hash::make($password);
            $user->save();
            /** ToDo: Send Password through Email and SMS */

            DB::connection(UserManagementConstant::USER_MANAGEMENT_DATABASE_CONNECTION)->commit();
        } catch (Exception $e) {
            DB::connection(UserManagementConstant::USER_MANAGEMENT_DATABASE_CONNECTION)->rollBack();

            if (isset($photoPath) && $photoPath) {
                Storage::disk(DEFAULT_STORAGE)->delete($photoPath);
            }

            return Response::_422(Message::get('unable_to_create_user'));
        }

        $bindings = ['name' => $fullName];
        return Response::_201([
            'data' => $user,
            'message' => Message::get('user_successfully_created', $bindings),
        ]);
    }
}
