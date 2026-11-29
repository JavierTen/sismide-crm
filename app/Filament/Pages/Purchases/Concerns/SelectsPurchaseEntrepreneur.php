<?php

namespace App\Filament\Pages\Purchases\Concerns;

use App\Filament\Purchases\PurchaseForms;
use App\Models\Entrepreneur;
use App\Support\Purchases\PurchaseEntrepreneurs;
use Livewire\Attributes\Url;

/**
 * Emprendimiento escogido en la Matriz y en el Control General. Va en la URL
 * (?emprendedor=) para pasar de una pantalla a otra sin perderlo.
 */
trait SelectsPurchaseEntrepreneur
{
    #[Url(as: 'emprendedor')]
    public ?int $entrepreneurId = null;

    /** @var array<int, string>|null */
    private ?array $entrepreneurOptions = null;

    public function mountSelectsPurchaseEntrepreneur(): void
    {
        if (! array_key_exists((int) $this->entrepreneurId, $this->entrepreneurOptions())) {
            $this->entrepreneurId = $this->selectsFirstEntrepreneurByDefault() ? array_key_first($this->entrepreneurOptions()) : null;
        }
    }

    /** Sin emprendimiento en la URL, ¿se abre el primero? La Matriz abre el listado. */
    protected function selectsFirstEntrepreneurByDefault(): bool
    {
        return true;
    }

    public function updatedEntrepreneurId(): void
    {
        $this->resetTable();
    }

    /** @return array<int, string> */
    public function entrepreneurOptions(): array
    {
        return $this->entrepreneurOptions ??= PurchaseEntrepreneurs::options();
    }

    public function selectedEntrepreneur(): ?Entrepreneur
    {
        return $this->entrepreneurId ? PurchaseEntrepreneurs::query()->find($this->entrepreneurId) : null;
    }

    public function entrepreneurSummary(): ?array
    {
        return PurchaseForms::summaryFor($this->selectedEntrepreneur());
    }
}
