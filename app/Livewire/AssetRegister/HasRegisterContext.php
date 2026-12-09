<?php

namespace App\Livewire\AssetRegister;

use App\Models\AssetRegister;
use Livewire\Attributes\Locked;

trait HasRegisterContext
{
    #[Locked]
    public string $registerType = AssetRegister::EMPLOYEE;

    protected function setRegisterContext(string $registerType): void
    {
        abort_unless(in_array($registerType, [AssetRegister::EMPLOYEE, AssetRegister::EXTERNAL_TENANT], true), 404);
        $this->registerType = $registerType;
    }

    public function registerLabel(): string
    {
        return $this->registerType === AssetRegister::EXTERNAL_TENANT ? 'External Tenants' : 'ZESCO Employees';
    }

    public function registerTitle(): string
    {
        return $this->registerType === AssetRegister::EXTERNAL_TENANT ? 'External Tenants Register' : 'ZESCO Employees Asset Register';
    }

    public function registerRoute(string $action): string
    {
        return ($this->registerType === AssetRegister::EXTERNAL_TENANT ? 'external-tenant-asset-register.' : 'asset-register.') . $action;
    }
}