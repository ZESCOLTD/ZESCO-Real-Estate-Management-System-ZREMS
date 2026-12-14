@inject('ui', 'App\Support\UiTypography')

<aside id="app-sidebar" class="main-sidebar sidebar-light-primary app-sidebar">
    <a href="{{ route('dashboard') }}" class="brand-link" aria-label="{{ config('app.name') }}: {{ __('Dashboard') }}">
        <img src="{{ asset('assets-dashboard/dist/img/logo/zesco_logo.png') }}"
             alt=""
             class="brand-image">
        <span class="brand-text">{{ config('app.name') }}</span>
    </a>

    <div class="sidebar">
        <nav class="mt-2 pb-2" aria-label="{{ __('Main navigation') }}">
            <ul class="nav nav-pills nav-sidebar nav-child-indent flex-column"
                data-widget="treeview"
                data-accordion="false">
                @can('dashboard.view')
                    <li class="nav-item">
                        <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-tachometer-alt"></i><p>Dashboard</p>
                        </a>
                    </li>
                @endcan

                @can('asset_register.view')
                    <li class="nav-header">{{ __('Assets') }}</li>
                    <li class="nav-item">
                        <a href="{{ route('asset-register.index') }}" class="nav-link {{ request()->routeIs('asset-register.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-list-alt"></i><p>{{ $ui->label('Asset register') }}</p>
                        </a>
                    </li>
                @endcan

                @can('tenant_register.view')
                    @php $tenantsOpen = request()->routeIs('tenant-register.*'); @endphp
                    <li class="nav-item {{ $tenantsOpen ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $tenantsOpen ? 'active' : '' }}">
                            <i class="nav-icon fas fa-users"></i>
                            <p>{{ $ui->label('Tenant management') }} <i class="right fas fa-angle-left"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ route('tenant-register.dashboard') }}" class="nav-link {{ request()->routeIs('tenant-register.dashboard') ? 'active' : '' }}">
                                    <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('Tenant dashboard') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('tenant-register.index') }}" class="nav-link {{ request()->routeIs('tenant-register.index') ? 'active' : '' }}">
                                    <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('Tenant register') }}</p>
                                </a>
                            </li>
                            @can('tenant_register.view')
                                <li class="nav-item">
                                    <a href="{{ route('tenant-register.onboarding') }}" class="nav-link {{ request()->routeIs('tenant-register.onboarding*') ? 'active' : '' }}">
                                        <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('Tenant onboarding') }}</p>
                                    </a>
                                </li>
                            @endcan
                            @can('tenant_register.verify')
                                <li class="nav-item">
                                    <a href="{{ route('tenant-register.verification') }}" class="nav-link {{ request()->routeIs('tenant-register.verification') ? 'active' : '' }}">
                                        <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('Tenant verification') }}</p>
                                    </a>
                                </li>
                            @endcan
                            @can('tenant_register.documents.view')
                                <li class="nav-item">
                                    <a href="{{ route('tenant-register.documents') }}" class="nav-link {{ request()->routeIs('tenant-register.documents*') ? 'active' : '' }}">
                                        <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('Tenant documents') }}</p>
                                    </a>
                                </li>
                            @endcan
                            @can('tenant_register.history.view')
                                <li class="nav-item">
                                    <a href="{{ route('tenant-register.history') }}" class="nav-link {{ request()->routeIs('tenant-register.history*') ? 'active' : '' }}">
                                        <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('Tenant history & status') }}</p>
                                    </a>
                                </li>
                            @endcan
                                    </ul>
                    </li>
                @endcan

                @can('real_estate_projects.view')
                    @php $projectsOpen = request()->routeIs('real-estate-projects.*'); @endphp
                    <li class="nav-item {{ $projectsOpen ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $projectsOpen ? 'active' : '' }}">
                            <i class="nav-icon fas fa-building"></i>
                            <p>{{ $ui->label('Real estate projects') }} <i class="right fas fa-angle-left"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ route('real-estate-projects.dashboard') }}" class="nav-link {{ request()->routeIs('real-estate-projects.dashboard') ? 'active' : '' }}">
                                    <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('Project dashboard') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('real-estate-projects.register') }}" class="nav-link {{ request()->routeIs('real-estate-projects.register') ? 'active' : '' }}">
                                    <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('Project register') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('real-estate-projects.proposals') }}" class="nav-link {{ request()->routeIs('real-estate-projects.proposals*') ? 'active' : '' }}">
                                    <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('Project proposals') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('real-estate-projects.approvals') }}" class="nav-link {{ request()->routeIs('real-estate-projects.approvals') ? 'active' : '' }}">
                                    <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('Project approvals') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('real-estate-projects.reports') }}" class="nav-link {{ request()->routeIs('real-estate-projects.reports') ? 'active' : '' }}">
                                    <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('Project reports') }}</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                @endcan

                <li class="nav-item">
                    <a href="{{ route('furniture-requests.create') }}" class="nav-link {{ request()->routeIs('furniture-requests.create') ? 'active' : '' }}"
                       @if (request()->routeIs('furniture-requests.create')) aria-current="page" @endif>
                        <i class="nav-icon fas fa-chair" aria-hidden="true"></i><p>{{ $ui->label('Furniture request') }}</p>
                    </a>
                </li>

                @php $leasesOpen = request()->routeIs('lease_agreements.*'); @endphp
                <li class="nav-item {{ $leasesOpen ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ $leasesOpen ? 'active' : '' }}">
                        <i class="nav-icon fas fa-file-contract"></i>
                        <p>{{ $ui->label('Lease management') }} <i class="right fas fa-angle-left"></i></p>
                    </a>
                    <ul class="nav nav-treeview">
                        @can('lease_tenant_workflow.view')
                            <li class="nav-item">
                                <a href="{{ route('lease_agreements.dashboard') }}" class="nav-link {{ request()->routeIs('lease_agreements.dashboard') ? 'active' : '' }}">
                                    <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('Lease dashboard') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('lease_agreements.index') }}" class="nav-link {{ request()->routeIs('lease_agreements.index') ? 'active' : '' }}">
                                    <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('ZESCO as tenant lease register') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('lease_agreements.landlord_register') }}" class="nav-link {{ request()->routeIs('lease_agreements.landlord_register') ? 'active' : '' }}">
                                    <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('ZESCO as landlord lease register') }}</p>
                                </a>
                            </li>
                            @php $newLeaseOpen = request()->routeIs('lease_agreements.new*'); @endphp
                            <li class="nav-item {{ $newLeaseOpen ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $newLeaseOpen ? 'active' : '' }}">
                                    <i class="far fa-dot-circle nav-icon"></i>                                    <p>{{ $ui->label('New lease') }} <i class="right fas fa-angle-left"></i></p>
                                </a>
                                <ul class="nav nav-treeview">
                                    <li class="nav-item">
                                        <a href="{{ route('lease_agreements.new') }}" class="nav-link {{ request()->routeIs('lease_agreements.new') ? 'active' : '' }}">
                                            <i class="far fa-circle nav-icon"></i><p>{{ $ui->label('ZESCO as tenant') }}</p>
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="{{ route('lease_agreements.new.landlord') }}" class="nav-link {{ request()->routeIs('lease_agreements.new.landlord') ? 'active' : '' }}">
                                            <i class="far fa-circle nav-icon"></i><p>{{ $ui->label('ZESCO as landlord') }}</p>
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('lease_agreements.renewals') }}" class="nav-link {{ request()->routeIs('lease_agreements.renewals') ? 'active' : '' }}">
                                    <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('Lease renewals') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('lease_agreements.terminations') }}" class="nav-link {{ request()->routeIs('lease_agreements.terminations') ? 'active' : '' }}">
                                    <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('Lease terminations') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('lease_agreements.handovers') }}" class="nav-link {{ request()->routeIs('lease_agreements.handovers') ? 'active' : '' }}">
                                    <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('Property handover') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('lease_agreements.documents_history') }}" class="nav-link {{ request()->routeIs('lease_agreements.documents_history') ? 'active' : '' }}">
                                    <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('Lease documents & history') }}</p>
                                </a>
                            </li>
                        @endcan
                    </ul>
                </li>

                @canany(['users.view', 'workflow.view', 'configuration.view'])
                    <li class="nav-header">{{ __('Settings') }}</li>
                @endcanany

                @can('users.view')
                    <li class="nav-item">
                        <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}"
                           @if (request()->routeIs('users.index')) aria-current="page" @endif>
                            <i class="nav-icon fas fa-users-cog"></i><p>{{ $ui->label('User management') }}</p>
                        </a>
                    </li>
                @endcan

                @can('workflow.view')
                    <li class="nav-item">
                        <a href="{{ route('workflow.approvers') }}" class="nav-link {{ request()->routeIs('workflow.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-project-diagram"></i><p>{{ $ui->label('Workflow setup') }}</p>
                        </a>
                    </li>
                @endcan

                @auth
                    @php
                        $notifOpen = request()->routeIs('notifications.*')
                            || request()->routeIs('settings.notifications');
                    @endphp
                    <li class="nav-item {{ $notifOpen ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $notifOpen ? 'active' : '' }}">
                            <i class="nav-icon far fa-bell"></i>
                            <p>{{ $ui->label('Email notifications') }} <i class="right fas fa-angle-left"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ route('notifications.index') }}" class="nav-link {{ request()->routeIs('notifications.index') ? 'active' : '' }}">
                                    <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('My notifications') }}</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('settings.notifications') }}" class="nav-link {{ request()->routeIs('settings.notifications') ? 'active' : '' }}">
                                    <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('My preferences') }}</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                @endauth

                @canany(['configuration.view', 'configuration.manage', 'configuration_workflow_definitions.view', 'configuration_document_types.view'])
                    <li class="nav-item {{ request()->routeIs('configurations.*') ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ request()->routeIs('configurations.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-cogs"></i>
                            <p>Configurations <i class="right fas fa-angle-left"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            @can('configuration_document_types.view')
                                <li class="nav-item">
                                    <a href="{{ route('configurations.document-types.index') }}" class="nav-link {{ request()->routeIs('configurations.document-types.*') ? 'active' : '' }}"
                                       @if (request()->routeIs('configurations.document-types.index')) aria-current="page" @endif>
                                        <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('Document types') }}</p>
                                    </a>
                                </li>
                            @endcan
                            @can('configuration.manage')
                                <li class="nav-item">
                                    <a href="{{ route('configurations.workflow-test.index') }}" class="nav-link {{ request()->routeIs('configurations.workflow-test.*') ? 'active' : '' }}"
                                       @if (request()->routeIs('configurations.workflow-test.*')) aria-current="page" @endif>
                                        <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('Workflow test') }}</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('configurations.workflow-lookup.index') }}" class="nav-link {{ request()->routeIs('configurations.workflow-lookup.*') ? 'active' : '' }}"
                                       @if (request()->routeIs('configurations.workflow-lookup.*')) aria-current="page" @endif>
                                        <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('Workflow lookup') }}</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('configurations.appearance.edit') }}" class="nav-link {{ request()->routeIs('configurations.appearance.*') ? 'active' : '' }}"
                                       @if (request()->routeIs('configurations.appearance.edit')) aria-current="page" @endif>
                                        <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('Appearance') }}</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('configurations.roles.index') }}" class="nav-link {{ request()->routeIs('configurations.roles.*') ? 'active' : '' }}"
                                       @if (request()->routeIs('configurations.roles.index')) aria-current="page" @endif>
                                        <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('Roles and permissions') }}</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('configurations.asset-register') }}" class="nav-link {{ request()->routeIs('configurations.asset-register') ? 'active' : '' }}">
                                        <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('Asset register configuration') }}</p>
                                    </a>
                                </li>

                                <li class="nav-item">
                                    <a href="{{ route('configurations.lease_statuses.index') }}"
                                    class="nav-link {{ request()->routeIs('configurations.lease_statuses.*') ? 'active' : '' }}">
                                        <i class="far fa-dot-circle nav-icon"></i>
                                        <p>{{ $ui->label('Lease statuses') }}</p>
                                    </a>
                                </li>
                            @endcan
                            <li class="nav-item">
                                <a href="{{ route('configurations.workflows.workflow_definitions.index') }}" class="nav-link {{ request()->routeIs('configurations.workflows.workflow_definitions.*') ? 'active' : '' }}">
                                    <i class="far fa-dot-circle nav-icon"></i><p>{{ $ui->label('Workflow definitions') }}</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                @endcan
                @auth
                    <li class="nav-header">{{ __('Help') }}</li>
                    <li class="nav-item">
                        <a href="{{ route('user-guide.index') }}" class="nav-link {{ request()->routeIs('user-guide.index') ? 'active' : '' }}"
                           @if (request()->routeIs('user-guide.index')) aria-current="page" @endif>
                            <i class="nav-icon fas fa-book-open" aria-hidden="true"></i><p>{{ $ui->label('User guide') }}</p>
                        </a>
                    </li>
                @endauth
            </ul>
        </nav>
    </div>
</aside>
