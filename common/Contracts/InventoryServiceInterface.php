<?php

namespace Common\Contracts;

interface InventoryServiceInterface {
    public function getInventorySample(string $module): string;
}
