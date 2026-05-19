<?php

namespace Helper\Type\Region;

use Helper\Type\Type;

class RType extends Type {
    public static $id;
    public static $name;

    public const TYPES = [TypeRegion::class, TypeCityAdmin::class];
}