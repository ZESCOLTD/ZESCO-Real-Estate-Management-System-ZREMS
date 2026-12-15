# ZESCO-Real-Estate-Management-System-ZREMS
ZREMS (ZESCO Real Estate Management System) is a Laravel-based application for managing ZESCO’s properties, leases, billing, inspections, projects, approvals, budgets, and documents. It improves efficiency and accountability through centralised records, automated workflows, notifications, and role-based access control.

## Development standards

[AGENTS.md](AGENTS.md) is the project-wide reference for development standards and is required reading for all AI coding agents working on ZREMS.

## User guide

After signing in, open **Help > User guide** in the sidebar. Search the articles or launch a walkthrough to spotlight controls on live pages. The surrounding page is lightly dimmed and blurred so the page layout stays recognizable, and an arrow points from the instructions to the current control. Topics follow the permissions available to your account; walkthroughs do not save or submit changes. Maintain guide content and walkthrough targets in [`config/user-guide.php`](config/user-guide.php) when related screens or access rules change.

## Interface capitalization

Sentence case is the default. Users with `configuration.manage` can switch to title case, lowercase, or uppercase under **Configurations > Appearance**. The setting applies to dashboard labels and readable record text, including names, job titles, and descriptions. It changes presentation only: emails, identifiers, editable values, and exports retain their original values. Guest authentication screens do not depend on this setting.

## Furniture requests

The draft form has no requester sign-off fields. Requester sign-off belongs in the approval section once submission is implemented.

Requesting user unit details are prefilled from the signed-in user's profile where available. The request date is read-only and shows today's date in the application's timezone. Building, room, and delivery address are entered manually.

Each quotation has its own attachment list. Choose a searchable **Document type** and a file on each row, and use **Add attachment** at the far right of the last row to add more files. Types can repeat; at least one attachment per quotation must be a **Supplier quotation**. The options come from active entries in `document_types`, so apply the `preload_document_types` migration before using attachments on a new installation.

The **Supplier’s quoted total (ZMW)** appears below the items subtotal and is calculated from the same line amounts. No separate tax or fee is added.

Open **Furniture request** in the sidebar to complete Part I. Enter the budget code and select **Look up budget** to find records in `BUDGETSYSTEM1.VW_BUDGET_CODES_COMBINED`. Among records for the current or previous calendar year in the application's timezone, the lookup prefers the code as entered and also tries adding `FF-` if the prefix was omitted. If the view has no budget year for a row, the lookup uses the four-digit year after the last hyphen in the code. A single match fills the budget fields automatically. If there are multiple matches, select one row from the results table to fill the fields immediately. The estimated request value uses the selected row's `TOTAL`; missing values stay blank. In **Furniture requirements and quotations**, use **Add quotation** for each supplier quote and **Add row** at the left of the subtotal row for each item in that quote. Each quotation calculates its own subtotal and requires its own supplier quote file. For unlisted items, choose **Other (specify in details)** and name the item in **Detailed specifications**. This is a form preview: entries are not saved, files are not uploaded, and Part II is a read-only reference for Real Estate processing.

## Workflow lookup

Open **Configurations > Workflow lookup** with configuration management access. Enter a Man Number to see the employee's configured PHRIS roles and active position holders. Results update in place without reloading the page. The lookup reads `ipa_phris_view`, `hierarchies`, and `roles_phcms` on the application's default Oracle connection; it does not modify PHRIS or assign approvers.

In **Configurations > Workflow definitions**, select **New workflow** or **Open workflow** to manage workflow details, approval steps, and per-step PHRIS roles in the same dialog. When a step's approver type is **Access role**, search and select a role from ZREMS **Roles & permissions**. PHRIS mappings are separate and follow the existing step order. In **Workflow definition roles**, save the mappings, enter an applicant's Man Number, and select **Preview role holders** to see active PHRIS holders for each mapped step. Blank mappings use the current approver setting. The PHRIS dropdown caches role IDs and names for 24 hours; previews and **Workflow lookup** query live employee and role-holder data. The preview does not assign an approver or change live routing. Apply the `create_workflow_definition_roles_table` migration to enable the role panel.

## Workflow test

The **Approval workflow** preview below the furniture request form uses the active `furniture_request` workflow and the signed-in applicant's Man Number. If multiple active definitions exist, configure one default. The preview lists all candidates, counts eligible alternatives when more than one candidate is found, and flags unresolved steps. It does not submit the request, assign approvers, or notify anyone.

Under **Configurations > Workflow test**, select a definition and enter an applicant's Man Number to simulate its active steps in order. A saved PHRIS role takes precedence in the simulation; otherwise it checks ZREMS role membership or applicant-specific user assignments. Other approver types are shown as unsupported. Runs add a reference and per-step outcomes to `storage/logs/workflow-tests-YYYY-MM-DD.log`, with up to 14 daily files retained, without storing names or Man Numbers in the log. No workflow instances, actions, or notifications are created.

## Oracle migrations

Run `php artisan db:seed --class=RealEstateOfficerSeeder` to create or resync the **Real Estate Officer** role from **Senior Real Estate Officer** without re-seeding other roles. This copies permissions only, not user assignments. The standard database seeder runs it after the workflow permission seeders.

Run `php artisan migrate` to apply pending migrations. If an earlier run stopped with `ORA-00955` while creating an ID sequence for tenant onboarding applications or lease expiry notification logs, rerun with the updated migrations. They reuse the existing tables and repair missing ID generators without dropping data.

The `preload_document_types` migration adds starter entries to the existing `document_types` table for furniture requests, procurement, property, leases, and general attachments. It leaves existing types unchanged, including archived types, and keeps the starter entries on rollback because documents may reference them.

Users with `configuration_document_types.view` can browse and search the active catalog under **Configurations > Document types**.

Apply the `create_app_settings_table` migration before serving the dashboard code that uses the appearance setting.

## Sign-in

The login page uses its own ZESCO-branded layout and a local illustration of buildings and office furniture. Groups of windows light up in an overlapping loop that can be paused using **Pause window lights**. The illustration stays static when the browser requests reduced motion. Guest login labels use sentence case without querying the database-backed Appearance setting. Password reset and two-factor screens still use the shared auth layout.

Public registration is disabled. After seeding application permissions, run `php artisan db:seed --class=SuperAdministratorSeeder` to bootstrap **Harold King Chomba (77124)** with the **Super Administrator** role and all current web permissions. In Active Directory mode, use the existing Windows password. In local mode, a new account requires a strong `ZREMS_BOOTSTRAP_ADMIN_PASSWORD` set through deployment secrets or the local `.env`; remove it after seeding. Refresh Laravel's configuration cache after changing that setting if configuration is cached. The seeder preserves an existing account's password and other role memberships. Add subsequent users through **User Management**.

Man Number identifies an existing ZREMS user in both modes. Leave `WINDOWS_LOGIN_ENABLED` unset or set it to `false` to use local passwords. Set it to `true` to verify passwords against Active Directory. ZREMS uses the active employee's PHCMS work email to find the corresponding AD account; it does not create local accounts, change roles, or fall back to local passwords.

For AD mode, configure `LDAP_HOST` (comma-separated for multiple hosts), `LDAP_BASE_DN`, `LDAP_USERNAME`, and `LDAP_PASSWORD` with a read-only directory account. Use trusted directory certificates and either LDAPS (`LDAP_PORT=636`, `LDAP_TLS=true`, `LDAP_STARTTLS=false`) or StartTLS (`LDAP_PORT=389`, `LDAP_TLS=false`, `LDAP_STARTTLS=true`). Apply `.env` changes with `php artisan config:clear` or rebuild the configuration cache if your deployment uses one.

Use the DNS name on the directory server's certificate for `LDAP_HOST`. If PHP's LDAP client does not already trust the directory CA, set `LDAP_CA_FILE` to the absolute path of an approved PEM CA bundle readable by the PHP web runtime. Certificate verification remains enabled.
