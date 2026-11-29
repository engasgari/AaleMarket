<?php

namespace App\Support\Livewire;

use Illuminate\Validation\ValidationException;
use Throwable;

trait DispatchesToasts
{
    protected function toastSuccess(string $message): void
    {
        $this->dispatch('toast', message: $message, type: 'success');
    }

    protected function toastError(string $message): void
    {
        $this->dispatch('toast', message: $message, type: 'error');
    }

    protected function toastValidation(ValidationException $e): void
    {
        $message = collect($e->errors())->flatten()->filter()->first();

        if (is_string($message) && $message !== '') {
            $this->toastError($message);
        }
    }

    protected function toastThrowable(Throwable $e, string $fallback = 'خطایی رخ داد.'): void
    {
        $message = trim((string) $e->getMessage());
        $this->toastError($message !== '' ? $message : $fallback);
    }
}
