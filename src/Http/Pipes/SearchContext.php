<?php

namespace NeoApi\Http\Pipes;

use Illuminate\Database\Eloquent\Builder;

class SearchContext
{
    public function __construct(
        public Builder $query,
        public array $payload,
        public string $resource,
        public array $table_columns = [],
        public array $select_fields = [],
        public array $allowed_includes = ['*'],
        public array $allowed_sorts = ['*'],
        public array $allowed_filters = ['*'],
        public array $allowed_scopes = [],
        public array $errors = [],
    ) {}

    public function addError(string $type, string $message): void
    {
        $this->errors[$type][] = $message;
    }

    public function hasErrors(): bool
    {
        return ! empty($this->errors);
    }
}
