<?php

namespace Helper\Type\Woreda;

use Helper\Type\Type;

class WType extends Type {
    public static $id;
    public static $name;

    public const TYPES = [TypeWoreda::class, TypeSubcity::class];
}