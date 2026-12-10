<?php

namespace App\Livewire\TenantRegister;

use App\Models\TenantRegister;
use Livewire\Attributes\Locked;

trait HasRegisterContext
{
    #[Locked]
    public string $registerType = TenantRegister::EXISTING;

    protected function setRegisterContext(string $registerType): void
    {
        abort_unless(in_array($registerType, [TenantRegister::EXISTING, TenantRegister::EXTERNAL], true), 404);
        $this->registerType = $registerType;
    }

    public function registerTitle(): string
    {
        return $this->registerType === TenantRegister::EXTERNAL ? 'External Tenants Register' : 'ZESCO Tenants Register';
    }

    public function registerRoute(string $action): string
    {
        return ($this->registerType === TenantRegister::EXTERNAL ? 'external-tenant-register.' : 'tenant-register.') . $action;
    }
}