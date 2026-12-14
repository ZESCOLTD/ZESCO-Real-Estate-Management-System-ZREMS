<?php

return [
    'getting-started' => [
        'title' => 'Getting started',
        'icon' => 'fa-compass',
        'articles' => [
            [
                'title' => 'Find your way around ZREMS',
                'route' => 'dashboard',
                'summary' => 'Use the dashboard and sidebar to open the areas available to you.',
                'steps' => [
                    'Sign in with your Man Number and open the Dashboard.',
                    'Use the sidebar to choose a module. Expand a menu to see its registers, workflow pages, and reports.',
                    'If a menu or action is unavailable, ask your administrator to check your access.',
                ],
            ],
            [
                'title' => 'Manage notifications',
                'route' => 'settings.notifications',
                'summary' => 'Choose how you receive updates and find your recent messages.',
                'steps' => [
                    'Open Email Notifications > My Notifications to review updates.',
                    'Choose My Preferences to manage in-app notifications, email, and the categories available to you.',
                    'Select Save Preferences to apply your changes.',
                ],
            ],
        ],
        'walkthrough' => [
            'title' => 'Find your tools and notification settings',
            'summary' => 'Locate the sidebar and find the controls for notification delivery.',
            'steps' => [
                ['route' => 'dashboard', 'target' => '[data-widget="pushmenu"]', 'title' => 'Use the sidebar', 'body' => 'Use this menu button to show or hide the sidebar. Your assigned access determines which modules appear there.'],
                ['route' => 'settings.notifications', 'target' => 'label[for="notify_in_app"]', 'title' => 'Find notification settings', 'body' => 'Use the delivery controls to choose in-app or email notifications. The walkthrough does not change these settings.'],
            ],
        ],
    ],
    'assets' => [
        'title' => 'Asset register',
        'icon' => 'fa-list-alt',
        'ability' => 'asset_register.view',
        'articles' => [
            [
                'title' => 'Search for an asset',
                'route' => 'asset-register.index',
                'summary' => 'Find a property or asset using an asset number, description, or location.',
                'steps' => [
                    'Open Asset Register from the sidebar.',
                    'Enter an asset number or description. Use the business unit, location, or status filters to narrow the results.',
                    'Open the matching record from the register to review its details.',
                ],
            ],
            [
                'title' => 'Import assets from Excel',
                'ability' => 'asset_register.create',
                'route' => 'asset-register.import',
                'summary' => 'Load asset rows from an approved workbook and review any import errors.',
                'steps' => [
                    'Select Excel Import in the Asset Register.',
                    'Follow the import screen instructions to upload the workbook and review the result.',
                    'Correct any rejected rows identified by the import before trying them again.',
                ],
            ],
        ],
        'walkthrough' => [
            'title' => 'Locate an asset',
            'summary' => 'Find the search control in the live asset register.',
            'steps' => [
                ['route' => 'asset-register.index', 'target' => '#asset-search', 'title' => 'Search the asset register', 'body' => 'Search by asset number or description. Use the adjacent filters when a search returns too many results.'],
            ],
        ],
    ],
    'tenants' => [
        'title' => 'Tenant management',
        'icon' => 'fa-users',
        'ability' => 'tenant_register.view',
        'articles' => [
            [
                'title' => 'Find a tenant in the register',
                'route' => 'tenant-register.index',
                'summary' => 'Find an existing tenant by name, Man Number, employer, or address.',
                'steps' => [
                    'Open Tenant Management > Tenant Register.',
                    'Search for the tenant and use station, category, or employer to narrow the results.',
                    'Open the matching record to review the details available to your role.',
                ],
            ],
            [
                'title' => 'Onboard a new tenant',
                'route' => 'tenant-register.onboarding.create',
                'ability' => 'tenant_register.create',
                'summary' => 'Enter tenant details, attach supporting documents, and submit for verification.',
                'steps' => [
                    'Open Tenant Onboarding and select Onboard New Tenant.',
                    'Complete the tenant, contact, and housing information, and add supporting documents.',
                    'Choose Save Draft to continue later or Submit for Verification when the application is ready.',
                ],
            ],
            [
                'title' => 'Review applications awaiting verification',
                'route' => 'tenant-register.verification',
                'ability' => 'tenant_register.verify',
                'summary' => 'Review a submitted application and its supporting documents before recording a decision.',
                'steps' => [
                    'Open Tenant Management > Tenant Verification.',
                    'Find the application and check its details and supporting documents.',
                    'Record your decision using the actions available for that application.',
                ],
            ],
        ],
        'walkthrough' => [
            'title' => 'Find a tenant record',
            'summary' => 'See where to search the Tenant Register and filter by station.',
            'steps' => [
                ['route' => 'tenant-register.index', 'target' => '#tenant-search', 'title' => 'Search for a tenant', 'body' => 'The search accepts a tenant name, Man Number, employer, or address.'],
                ['route' => 'tenant-register.index', 'target' => '#tenant-station', 'title' => 'Narrow results by station', 'body' => 'Use the station filter to narrow the list without changing any tenant records.'],
            ],
        ],
    ],
    'leases' => [
        'title' => 'Lease management',
        'icon' => 'fa-file-contract',
        'articles' => [
            [
                'title' => 'Find the right lease register',
                'route' => 'lease_agreements.index',
                'ability' => 'lease_agreements.view',
                'summary' => 'Distinguish leases where ZESCO is the tenant from leases where it is the landlord.',
                'steps' => [
                    'Open Lease Management and choose the register that matches ZESCO’s role in the agreement.',
                    'Use the register search and filters to find the lease.',
                    'Check the reference, parties, and status before taking any action.',
                ],
            ],
            [
                'title' => 'Start or follow a lease workflow',
                'route' => 'lease_agreements.dashboard',
                'ability' => 'lease_tenant_workflow.view',
                'summary' => 'Find new lease workflows, renewals, terminations, handovers, and documents.',
                'steps' => [
                    'Open the Lease Dashboard to review current activity.',
                    'For a new lease, choose New Lease and select ZESCO as Tenant or ZESCO as Landlord.',
                    'For an existing agreement, choose the relevant lifecycle page. Open the record to check its current stage and any available actions.',
                    'Use Lease Documents & History to find supporting files and activity.',
                ],
            ],
        ],
        'walkthrough' => [
            'title' => 'Find a lease agreement',
            'summary' => 'Locate the search and status controls in the tenant lease register.',
            'ability' => 'lease_agreements.view',
            'steps' => [
                ['route' => 'lease_agreements.index', 'target' => '#lease-search', 'title' => 'Search the tenant lease register', 'body' => 'Use this search field to find an agreement where ZESCO is the tenant.'],
                ['route' => 'lease_agreements.index', 'target' => '#lease-status', 'title' => 'Filter by lease status', 'body' => 'Use the status filter to narrow the agreements shown in the register.'],
            ],
        ],
    ],
    'projects' => [
        'title' => 'Real estate projects',
        'icon' => 'fa-building',
        'ability' => 'real_estate_projects.view',
        'articles' => [
            [
                'title' => 'Track projects and proposals',
                'route' => 'real-estate-projects.register',
                'summary' => 'Find project records and monitor progress from the appropriate register.',
                'steps' => [
                    'Open Project Register to find project records or Project Proposals to find proposals.',
                    'Search by reference, title, property, location, or officer.',
                    'Open a matching record to see its current status and available actions.',
                ],
            ],
            [
                'title' => 'Prepare a new project proposal',
                'route' => 'real-estate-projects.proposals.create',
                'ability' => 'real_estate_projects.create',
                'summary' => 'Document the proposal and save it until it is ready to submit.',
                'steps' => [
                    'From Project Proposals, select Create New Proposal.',
                    'Complete the proposal details, justification, expected benefits, and preliminary resource and risk information.',
                    'Save Draft to continue later. Once complete, use the submission action when it becomes available.',
                ],
            ],
            [
                'title' => 'Review a proposal assigned to you',
                'route' => 'real-estate-projects.approvals',
                'ability' => 'real_estate_projects.approve',
                'summary' => 'Find assigned proposals and review them at the current workflow stage.',
                'steps' => [
                    'Open Project Approvals and find the proposal assigned to you.',
                    'Review the proposal before choosing an available decision.',
                    'Enter a comment when returning or rejecting a proposal.',
                ],
            ],
        ],
        'walkthrough' => [
            'title' => 'Navigate the project registers',
            'summary' => 'Find the search controls for project records and proposals.',
            'steps' => [
                ['route' => 'real-estate-projects.register', 'target' => '#project-search', 'title' => 'Find a project record', 'body' => 'Search by reference, title, property, location, or officer.'],
                ['route' => 'real-estate-projects.proposals', 'target' => '#project-search', 'title' => 'Find a proposal', 'body' => 'Use Project Proposals to track drafts and submissions separately from project records.'],
            ],
        ],
    ],
    'users' => [
        'title' => 'User management',
        'icon' => 'fa-users-cog',
        'ability' => 'users.view',
        'articles' => [
            [
                'title' => 'Find and manage user accounts',
                'route' => 'users.index',
                'summary' => 'Search the Users Register and check whether an account is active or banned.',
                'steps' => [
                    'Open User Management from the sidebar.',
                    'Search by name, email, or Man Number, and use the status filter if needed.',
                    'Choose Actions > View to review the account summary, Overview, Work Info, and Activity. To make changes, select Edit user, update the relevant fields, and select Save changes.',
                    'If you manage user access, use Access roles on another user’s profile to assign a role. Existing roles are kept.',
                    'Use New User or Sync PHRIS Users only when you intend to perform those operations.',
                ],
            ],
        ],
        'walkthrough' => [
            'title' => 'Find a user account',
            'summary' => 'Locate user search and account status filters.',
            'steps' => [
                ['route' => 'users.index', 'target' => '#users-search', 'title' => 'Search user accounts', 'body' => 'Search by name, email, or Man Number. Use the adjacent status filter to narrow your results.'],
            ],
        ],
    ],
    'document-types' => [
        'title' => 'Document types',
        'icon' => 'fa-file-alt',
        'ability' => 'configuration_document_types.view',
        'articles' => [
            [
                'title' => 'Find an attachment document type',
                'route' => 'configurations.document-types.index',
                'summary' => 'Browse the active document types used for attachments.',
                'steps' => [
                    'Open Configurations > Document types.',
                    'Search by name or description, then select Search. Select Clear search to see all active types.',
                ],
            ],
        ],
    ],
    'administration' => [
        'title' => 'Roles and permissions',
        'icon' => 'fa-user-shield',
        'ability' => 'configuration.manage',
        'articles' => [
            [
                'title' => 'Inspect role members and permissions',
                'route' => 'configurations.roles.index',
                'summary' => 'See which permissions a role grants and who is assigned to it.',
                'steps' => [
                    'Open Configurations > Roles and Permissions.',
                    'Select a role on the left. Checked permissions on the right are granted to that role.',
                    'Select the count in parentheses to see the users assigned to the role.',
                    'Choose Edit role to change grants. Review the assigned users before saving changes that affect their access.',
                ],
            ],
        ],
        'walkthrough' => [
            'title' => 'Explore role permissions',
            'summary' => 'Locate the role list, member counts, and permission preview.',
            'steps' => [
                ['route' => 'configurations.roles.index', 'target' => '#roles-register-title', 'title' => 'Find a role', 'body' => 'Search or choose a role in this pane. The number in parentheses opens the assigned-user list without changing the selected role.'],
                ['route' => 'configurations.roles.index', 'target' => '#role-permissions-title', 'title' => 'Read granted permissions', 'body' => 'Checked boxes are grants for the selected role. Previewing permissions does not change them.'],
            ],
        ],
    ],
];
