<?php

namespace Database\Seeders\User;

use App\Helpers\AmharicFaker;
use App\Models\User;
use App\Models\User\UserDetail;
use Constants\UserManagementConstant;
use Exception;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Translation\Front\Amharic;
use Translation\Front\English;

class UserSeeder extends Seeder {

    /**
     * Run the database seeds.
     */
    public function run(): void {
        $english = English::getKey();
        $amharic = Amharic::getKey();
        $alwaysSeed = [
            [
                'first_name' => $this->nameByGender(MALE, $english, $amharic),
                'middle_name' => $this->nameByGender(MALE, $english, $amharic),
                'last_name' => $this->nameByGender(MALE, $english, $amharic),
                'email' => 'admin',
                'gender' => MALE,
                'manual' => true,
                'phone' => '09' . mt_rand(11111111, 99999999),
            ],
        ];

        $others = env('SEED_ALL', false) ? [
            [
                'first_name' => $this->nameByGender(MALE, $english, $amharic),
                'middle_name' => $this->nameByGender(MALE, $english, $amharic),
                'last_name' => $this->nameByGender(MALE, $english, $amharic),
                'email' => 'admin',
                'gender' => MALE,
                'manual' => true,
                'phone' => '09' . mt_rand(11111111, 99999999),
            ],
        ] : [];

        $users = [...$alwaysSeed, ...$others];
        $numberOfUsers = env('SEED_ALL', false) ? 15 : 0;

        for ($i = 0; $i < $numberOfUsers; $i++) {
            $gender = fake()->randomElement([MALE, FEMALE]);
            $firstName = $this->nameByGender($gender, $english, $amharic);

            $users[] = [
                'first_name' => $firstName,
                'middle_name' => $this->nameByGender(MALE, $english, $amharic),
                'last_name' => $this->nameByGender(MALE, $english, $amharic),
                'email' => Str::snake($firstName[$english]),
                'gender' => $gender,
                'phone' => '09' . mt_rand(11111111, 99999999),
            ];
        }

        try {
            DB::connection(UserManagementConstant::USER_MANAGEMENT_DATABASE_CONNECTION)->beginTransaction();

            foreach ($users as $user) {
                $this->createUserFrom($user);
            }

            DB::connection(UserManagementConstant::USER_MANAGEMENT_DATABASE_CONNECTION)->commit();
        } catch (Exception $e) {
            DB::connection(UserManagementConstant::USER_MANAGEMENT_DATABASE_CONNECTION)->rollBack();

            echo "Failed to seed users: " . $e->getMessage() . "\n";
        }
    }

    public function createUserFrom($info, $createdBy = null) {
        $email = AmharicFaker::email($info['email'], isset($info['manual']));
        $userDetailInsertFields = [
            'first_name' => $info['first_name'],
            'middle_name' => $info['middle_name'],
            'last_name' => $info['last_name'],

            'photo' => '',
            'email' => $email,
            'phone' => $info['phone'],
            'gender' => $info['gender'],
            'birth_date' => $info['birth_date'] ?? now()->subYear(mt_rand(18, 43)),
            'national_id' => AmharicFaker::nationalId(),
        ];

        $userDetail = UserDetail::updateOrCreate(
            ['email' => $email],
            $userDetailInsertFields
        );

        $langs = [
            English::getKey(),
            Amharic::getKey(),
        ];

        $fullName = [];
        foreach ($langs as $lang) {
            $fullName[$lang] = $info['first_name'][$lang];
            $fullName[$lang] .= ' ' . $info['middle_name'][$lang];
            $fullName[$lang] .= ' ' . $info['last_name'][$lang];
            $fullName[$lang] = trim($fullName[$lang]);
        }

        $userInsertFields = [
            'photo' => '',
            'email' => $email,
            'full_name' => $fullName,
            'phone' => $info['phone'],
            'state' => USER_STATE_ACTIVE,

            'user_id' => $createdBy,
            'user_detail_id' => $userDetail->id,
        ];

        $user = User::updateOrCreate(
            ['email' => $email],
            $userInsertFields
        );

        $user->password = Hash::make(DEFAULT_USER_PASSWORD);
        $user->save();

        return $user;
    }

    /**
     * Generate appropriate names based on gender using AmharicData methods
     *
     * @param int $gender
     * @param string $english
     * @param string $amharic
     * @return array
     */
    public function nameByGender(int $gender, string $english, string $amharic): array {
        if ($gender === MALE) {
            $name = AmharicFaker::maleName();
            return [
                $english => toEnglish($name),
                $amharic => $name,
            ];
        } else {
            $name = AmharicFaker::femaleName();
            return [
                $english => toEnglish($name),
                $amharic => $name,
            ];
        }
    }
}