<?php

namespace App\Services\Auth;

use App\Models\IpaPhrisView;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use LdapRecord\Connection;
use LdapRecord\LdapRecordException;
use SensitiveParameter;

class WindowsAuthenticationService
{
    public function verifyPassword(User $user, #[SensitiveParameter] string $password): bool
    {
        if ($user->is_banned || $user->trashed() || blank($user->man_no) || $password === '') {
            return false;
        }

        $settings = config('windows-login.ldap');

        if ($settings['hosts'] === [] || blank($settings['base_dn']) || blank($settings['username'])
            || blank($settings['password']) || $settings['use_tls'] === $settings['use_starttls']) {
            Log::warning('Windows login requires a configured LDAP endpoint, a bind account and exactly one TLS mode.');

            return false;
        }

        $options = [LDAP_OPT_X_TLS_REQUIRE_CERT => LDAP_OPT_X_TLS_DEMAND];
        $caFile = config('windows-login.ca_file');
        if (filled($caFile)) {
            if (! is_file($caFile) || ! is_readable($caFile)) {
                Log::warning('Windows login cannot read the configured LDAP CA file.');

                return false;
            }

            $options[LDAP_OPT_X_TLS_CACERTFILE] = $caFile;
        }

        try {
            $employees = IpaPhrisView::query()->where('con_per_no', $user->man_no)
                ->limit(2)->get(['staff_email', 'con_st_code']);
            $employee = $employees->count() === 1 ? $employees->first() : null;
            if (! $employee || trim((string) $employee->con_st_code) !== 'ACT') {
                return false;
            }

            $email = strtolower(trim((string) $employee->staff_email));
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)
                || IpaPhrisView::query()->whereRaw('LOWER(TRIM(staff_email)) = ?', [$email])
                    ->limit(2)->get(['con_per_no'])->count() !== 1) {
                return false;
            }
        } catch (QueryException $exception) {
            Log::warning('Windows login could not query PHCMS.', ['exception_class' => $exception::class]);

            return false;
        }

        $connection = null;
        try {
            $connection = new Connection($settings + ['options' => $options]);

            $matches = $connection->query()
                ->whereEquals('objectCategory', 'person')
                ->whereEquals('objectClass', 'user')
                ->whereEquals('mail', $email)
                ->limit(2)
                ->get(['mail', 'userAccountControl']);
            if (count($matches) !== 1) {
                return false;
            }

            $entry = $matches[0];
            $dn = $entry['dn'] ?? '';
            $control = $entry['useraccountcontrol'][0] ?? null;

            return $dn !== ''
                && strtolower(trim($entry['mail'][0] ?? '')) === $email
                && ctype_digit((string) $control)
                && ((int) $control & 2) === 0
                && $connection->auth()->attempt($dn, $password, stayBound: true);
        } catch (LdapRecordException $exception) {
            Log::warning('Windows login could not reach or verify credentials with Active Directory.', ['exception_class' => $exception::class]);

            return false;
        } finally {
            $connection?->disconnect();
        }
    }
}
