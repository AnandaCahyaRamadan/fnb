<?php

namespace App\Livewire\Concerns;

trait FlashesErrorToast
{
    public function renderingFlashesErrorToast(): void
    {
        if (filled($this->errorMessage ?? null)) {
            $this->dispatch('toast', icon: 'error', message: (string) $this->errorMessage);
            $this->errorMessage = null;
        }
    }
}
