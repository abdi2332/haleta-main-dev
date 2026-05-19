<?php

namespace Helper\Model;

use Constants\UserManagementConstant;
use Helper\Traits\JsonbTrait;
use Helper\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BaseModel extends Model {
    use ModelTrait, JsonbTrait, HasFactory;

    public function __construct(...$args) {
        parent::__construct(...$args);
        $this->setConnection(UserManagementConstant::USER_MANAGEMENT_DATABASE_CONNECTION);
    }
}
