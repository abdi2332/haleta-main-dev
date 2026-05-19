<?php

namespace Translation\Message;

use Common\Lang\Lang;
use Helper\Type\Gender\Gender;
use Helper\Type\Location\Location;
use Helper\Type\Region\RType;
use Helper\Type\Scope\Scope;
use Helper\Type\State\State;
use Helper\Type\Woreda\WType;
use Helper\Type\Zone\ZType;

class English extends Lang {

    protected static $key = 'en';
    protected static $name = 'english';
    protected static $icon = 'us.png';

    /**
     * The language translations
     *
     * @return array<string, string>
     */
    public static function translations(): array {
        return [
            'not_found' => 'Resource not found',
            'unauthorized' => 'You are not authorized to access this page.',

            'unable_to_create_user' => 'Unable to create user',
            'user_successfully_created' => '{{name}}\'s account has been created successfully.',

            'user' => [
                'phone.required' => 'Please enter phone number',
                'phone.unique' => 'Phone number has already been taken',

                'national_id.required' => 'National ID is required',
                'national_id.digits' => 'National ID must be exactly ' . NATIONAL_ID_LENGTH . ' digits',
                'national_id.unique' => 'National ID has already been taken',
                'national_id.string' => 'Invalid national id',
                'birth_date.required' => 'Please select enter Birth date',
                'birth_date.date' => 'Invalid birth date',
                'birth_date.before' => 'Birth date is in the future',
                'birth_date.date_format' => 'Invalid birth date format',

                'photo.required' => 'Please select a photo',
                'photo.image' => 'Please select a valid image file',
                'email.required' => 'Please enter Email Address',
                'email.email' => 'Please enter a valid email',
                'email.unique' => 'Email address has already been taken',

                'first_name' => 'Please enter First Name',
                'first_name.min' => 'First Name can not be less than ' . MIN_NAME_LENGTH . ' characters',
                'first_name.max' => 'First Name can not be more than than ' . MAX_NAME_LENGTH . ' characters',
                'middle_name' => 'Please enter Middle Name',
                'middle_name.min' => 'Middle Name can not be less than ' . MIN_NAME_LENGTH . ' characters',
                'middle_name.max' => 'Middle Name can not be more than than ' . MAX_NAME_LENGTH . ' characters',
                'last_name' => 'Please enter Last Name',
                'last_name.min' => 'Last Name can not be less than ' . MIN_NAME_LENGTH . ' characters',
                'last_name.max' => 'Last Name can not be more than than ' . MAX_NAME_LENGTH . ' characters',

                'gender' => 'please select Gender',
                'gender.in' => 'Please select a valid gender. gender names should be ' . implode(', ', Gender::typeNames()),
            ],
        ];
    }
}
