<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        /*
        |--------------------------------------------------------------------------
        | Modules
        |--------------------------------------------------------------------------
        */

        $modules = [

            // Core
            'dashboard',
            'department_operations',

            'spms_lookup',

            // Conversion / Convergence
            'conversion',
            'convergence',

            // Management
            'asset_management',

            // Assets
            'land_properties',
            'lease_agreements',
            'lease_tenant_workflow',
            'asset_register',
            'real_estate_projects',

            // Approvals
            'asset_management_approvals',

            // Services
            'services',

            // Reports
            'reports',

            // Settings
            'users',
            'workflow',

            // Configurations
            'configuration',
            'configuration_sheq_document_ribbons',
            'configuration_payment_modes',
            'configuration_payment_types',
            'configuration_document_types',
            'configuration_units',
            'configuration_ownership_status',
            'configuration_provinces',
            'configuration_services',
            'configuration_team_roles',
            'configuration_workflow_definitions',
        ];

        /*
        |--------------------------------------------------------------------------
        | Standard Actions
        |--------------------------------------------------------------------------
        */

        $actions = [
            'view',
            'create',
            'update',
            'delete',
            'export',
            'submit',
            'approve',
            'manage',
        ];

        /*
        |--------------------------------------------------------------------------
        | Generate Standard Permissions
        |--------------------------------------------------------------------------
        */

        foreach ($modules as $module) {

            foreach ($actions as $action) {

                Permission::firstOrCreate([
                    'name' => "{$module}.{$action}",
                    'guard_name' => 'web',
                ]);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Roles
        |--------------------------------------------------------------------------
        */

        $roles = [

            'Super Administrator',

            'Administrator',

            'GIS Officer',

            'Asset Officer',

            'Approving Officer',

            'Senior Real Estate Officer',
            'Principal Real Estate Officer',
            'Manager Real Estate',
            'Senior Manager Real Estate',
            'Head Real Estate',
            'Director Real Estate',

            'Services Officer',

            'Workflow Administrator',

            'Configuration Administrator',

        ];

        foreach ($roles as $role) {

            Role::firstOrCreate([
                'name' => $role,
                'guard_name' => 'web',
            ]);
        }

        foreach ([
            'Senior Real Estate Officer',
            'Principal Real Estate Officer',
            'Manager Real Estate',
            'Senior Manager Real Estate',
            'Head Real Estate',
            'Director Real Estate',
        ] as $roleName) {
            Role::findByName($roleName)->syncPermissions([
                'dashboard.view',
                'real_estate_projects.view',
                'real_estate_projects.approve',
                'lease_agreements.view',
                'lease_tenant_workflow.view',
                'lease_tenant_workflow.manage',
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | Super Administrator
        |--------------------------------------------------------------------------
        */

        Role::findByName('Super Administrator')
            ->syncPermissions(Permission::all());


        /*
        |--------------------------------------------------------------------------
        | Administrator
        |--------------------------------------------------------------------------
        */

        Role::findByName('Administrator')
            ->syncPermissions([

                'dashboard.view',
                'department_operations.view',

                'spms_lookup.view',

                /*
                |--------------------------------------------------------------------------
                | Assets
                |--------------------------------------------------------------------------
                */

                'asset_management.view',

                'land_properties.view',

                'real_estate_projects.view',
                'real_estate_projects.create',
                'real_estate_projects.update',
                'real_estate_projects.submit',
                'real_estate_projects.approve',
                'real_estate_projects.export',
                'lease_agreements.view',
                'lease_agreements.manage',
                'lease_tenant_workflow.view',
                'lease_tenant_workflow.manage',

                'asset_register.view',
                'asset_register.create',
                'asset_register.update',
                'asset_register.export',

                /*
                |--------------------------------------------------------------------------
                | Services
                |--------------------------------------------------------------------------
                */

                'services.view',

                /*
                |--------------------------------------------------------------------------
                | Users / Workflow
                |--------------------------------------------------------------------------
                */

                'users.view',
                'users.create',
                'users.update',

                'workflow.view',
                'workflow.manage',

                /*
                |--------------------------------------------------------------------------
                | Configuration
                |--------------------------------------------------------------------------
                */

                'configuration.view',
                'configuration.manage',
            ]);


        /*
        |--------------------------------------------------------------------------
        | GIS Officer
        |--------------------------------------------------------------------------
        */

        Role::findByName('GIS Officer')
            ->syncPermissions([
                'dashboard.view',
                'land_properties.view',
                'asset_register.view',
            ]);


        /*
        |--------------------------------------------------------------------------
        | Asset Officer
        |--------------------------------------------------------------------------
        */

        Role::findByName('Asset Officer')
            ->syncPermissions([

                'dashboard.view',

                'asset_management.view',
                'asset_management.create',
                'asset_management.update',

                'land_properties.view',
                'land_properties.create',
                'land_properties.update',

                'real_estate_projects.view',
                'real_estate_projects.create',
                'real_estate_projects.update',
                'real_estate_projects.submit',
                'real_estate_projects.export',

                'asset_register.view',
                'asset_register.create',
                'asset_register.update',
                'asset_register.delete',
                'asset_register.export',

                'asset_management_approvals.view',
            ]);


        /*
        |--------------------------------------------------------------------------
        | Approving Officer
        |--------------------------------------------------------------------------
        */

        Role::findByName('Approving Officer')
            ->syncPermissions([

                'dashboard.view',

                'asset_management.view',

                'asset_management_approvals.view',
                'asset_management_approvals.approve',

                'reports.view',
            ]);


        /*
        |--------------------------------------------------------------------------
        | Services Officer
        |--------------------------------------------------------------------------
        */

        Role::findByName('Services Officer')
            ->syncPermissions([

                'dashboard.view',

                'services.view',
                'services.create',
                'services.update',

                'spms_lookup.view',
            ]);


        /*
        |--------------------------------------------------------------------------
        | Workflow Administrator
        |--------------------------------------------------------------------------
        */

        Role::findByName('Workflow Administrator')
            ->syncPermissions([

                'dashboard.view',

                'workflow.view',
                'workflow.create',
                'workflow.update',
                'workflow.delete',
                'workflow.manage',

                'configuration_workflow_definitions.view',
                'configuration_workflow_definitions.create',
                'configuration_workflow_definitions.update',
                'configuration_workflow_definitions.delete',
                'configuration_workflow_definitions.manage',
            ]);


        /*
        |--------------------------------------------------------------------------
        | Configuration Administrator
        |--------------------------------------------------------------------------
        */

        Role::findByName('Configuration Administrator')
            ->syncPermissions([

                'dashboard.view',

                'configuration.view',
                'configuration.manage',

                'configuration_sheq_document_ribbons.view',
                'configuration_sheq_document_ribbons.create',
                'configuration_sheq_document_ribbons.update',
                'configuration_sheq_document_ribbons.delete',

                'configuration_payment_modes.view',
                'configuration_payment_modes.create',
                'configuration_payment_modes.update',
                'configuration_payment_modes.delete',

                'configuration_payment_types.view',
                'configuration_payment_types.create',
                'configuration_payment_types.update',
                'configuration_payment_types.delete',

                'configuration_document_types.view',
                'configuration_document_types.create',
                'configuration_document_types.update',
                'configuration_document_types.delete',

                'configuration_units.view',
                'configuration_units.create',
                'configuration_units.update',
                'configuration_units.delete',

                'configuration_ownership_status.view',
                'configuration_ownership_status.create',
                'configuration_ownership_status.update',
                'configuration_ownership_status.delete',

                'configuration_provinces.view',
                'configuration_provinces.create',
                'configuration_provinces.update',
                'configuration_provinces.delete',

                'configuration_services.view',
                'configuration_services.create',
                'configuration_services.update',
                'configuration_services.delete',

                'configuration_team_roles.view',
                'configuration_team_roles.create',
                'configuration_team_roles.update',
                'configuration_team_roles.delete',

                'configuration_workflow_definitions.view',
                'configuration_workflow_definitions.create',
                'configuration_workflow_definitions.update',
                'configuration_workflow_definitions.delete',
            ]);
    }
}
