# ZESCO-Real-Estate-Management-System-ZREMS
ZREMS (ZESCO Real Estate Management System) is a Laravel-based application for managing ZESCO’s properties, leases, billing, inspections, projects, approvals, budgets, and documents. It improves efficiency and accountability through centralised records, automated workflows, notifications, and role-based access control.

## Development standards

[AGENTS.md](AGENTS.md) is the project-wide reference for development standards and is required reading for all AI coding agents working on ZREMS.

## Oracle migrations

Run `php artisan migrate` to apply pending migrations. If an earlier run stopped with `ORA-00955` while creating an ID sequence for tenant onboarding applications or lease expiry notification logs, rerun with the updated migrations. They reuse the existing tables and repair missing ID generators without dropping data.

## Sign-in

Man Number identifies an existing ZREMS user in both modes. Leave `WINDOWS_LOGIN_ENABLED` unset or set it to `false` to use local passwords. Set it to `true` to verify passwords against Active Directory. ZREMS uses the active employee's PHCMS work email to find the corresponding AD account; it does not create local accounts, change roles, or fall back to local passwords.

For AD mode, configure `LDAP_HOST` (comma-separated for multiple hosts), `LDAP_BASE_DN`, `LDAP_USERNAME`, and `LDAP_PASSWORD` with a read-only directory account. Use trusted directory certificates and either LDAPS (`LDAP_PORT=636`, `LDAP_TLS=true`, `LDAP_STARTTLS=false`) or StartTLS (`LDAP_PORT=389`, `LDAP_TLS=false`, `LDAP_STARTTLS=true`). Apply `.env` changes with `php artisan config:clear` or rebuild the configuration cache if your deployment uses one.

Use the DNS name on the directory server's certificate for `LDAP_HOST`. If PHP's LDAP client does not already trust the directory CA, set `LDAP_CA_FILE` to the absolute path of an approved PEM CA bundle readable by the PHP web runtime. Certificate verification remains enabled.
