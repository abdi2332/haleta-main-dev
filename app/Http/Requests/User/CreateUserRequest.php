<?php

namespace App\Http\Requests\User;

use App\Models\User;
use Helper\Permission\PermissionAction;
use Helper\Rule\CustomRuleFormRequest;
use Helper\Type\Gender\Gender;
use Illuminate\Foundation\Http\FormRequest;
use Translation\Message;

class CreateUserRequest extends FormRequest {
    use PermissionAction, CustomRuleFormRequest;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool {
        return $this->userCanCreateUser();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array {
        return [
            'photo' => ['required', 'image'],
            'gender' => ['required', Gender::ruleIn()],
            'national_id' => ['string', ...nationalIdValidation()],
            'email' => ['required', 'email', User::unique('email')],
            'phone' => ['required', User::unique('phone'), ...phoneNumberValidation()],
            'last_name' => ['required', 'min:' . MIN_NAME_LENGTH, 'max:' . MAX_NAME_LENGTH,],
            'first_name' => ['required', 'min:' . MIN_NAME_LENGTH, 'max:' . MAX_NAME_LENGTH,],
            'middle_name' => ['required', 'min:' . MIN_NAME_LENGTH, 'max:' . MAX_NAME_LENGTH,],
            'birth_date' => ['required', 'date', 'before:today', DATE_FORMAT_VALIDATION_KEY],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array {
        return Message::get('user');
    }
}
