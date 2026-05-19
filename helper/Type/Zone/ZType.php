<?php

namespace Helper\Type\Zone;

use Helper\Type\Type;

class ZType extends Type {
    public static $id;
    public static $name;

    public const TYPES = [TypeZone::class, TypeCity::class];
}