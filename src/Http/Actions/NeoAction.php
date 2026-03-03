<?php

namespace NeoApi\Http\Actions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class NeoAction
{
    public function rules(): array
    {
        return [];
    }

    public function messages(): array
    {
        return [];
    }

    abstract public function handle(Request $request): JsonResponse;

    protected function ok(array $data = []): JsonResponse
    {
        return response()->json(array_merge(['response' => 'ok'], $data));
    }

    protected function error(string $message, int $status = 400): JsonResponse
    {
        return response()->json(['response' => 'error', 'message' => $message], $status);
    }
}
