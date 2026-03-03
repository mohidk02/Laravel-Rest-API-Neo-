<?php

namespace NeoApi\Http\Validators;

interface NeoValidator
{
    public function storeRules(): array;

    public function storeMessages(): array;

    public function updateRules(): array;

    public function updateMessages(): array;
}
