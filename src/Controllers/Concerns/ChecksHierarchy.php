<?php

namespace SuperAdmin\Admin\Controllers\Concerns;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

trait ChecksHierarchy
{
    /**
     * Show what the user hierarchy refuses as an error of a form field.
     *
     * @return mixed
     *
     * @throws ValidationException
     */
    protected function withHierarchyErrors(string $field, callable $callback)
    {
        try {
            return $callback();
        } catch (AuthorizationException $exception) {
            throw ValidationException::withMessages([$field => $exception->getMessage()]);
        }
    }
}
