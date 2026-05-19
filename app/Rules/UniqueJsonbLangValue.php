<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

class UniqueJsonbLangValue implements Rule {
    protected $model;
    protected $column;
    protected $lang;
    protected $message;
    protected $ignoreId;
    protected $strict;

    public function __construct($model, $column, $lang, $message, $ignoreId = null, $strict = false) {
        $this->model = $model;
        $this->column = $column;
        $this->lang = $lang;
        $this->ignoreId = $ignoreId;
        $this->message = $message;
        $this->strict = $strict;
    }

    public function passes($attribute, $value) {
        if ($this->strict) {
            return $this->model::checkJsonbValueUniqueStrict($this->column, $value, $this->ignoreId);
        }

        return $this->model::checkJsonbLangValueUnique($this->column, $this->lang, $value, $this->ignoreId);
    }

    public function message() {
        return $this->message;
    }
}
