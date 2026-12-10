<?php

namespace App\Actions;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Throwable;

class LegacyUsersSqlImporter
{
    /** @var list<string> */
    private const LEGACY_USER_COLUMNS = [
        'id',
        'name',
        'email',
        'email_verified_at',
        'password',
        'company_name',
        'db_code',
        'id_karyawan',
        'id_unik_karyawan',
        'role',
        'language',
        'outsource',
        'created_at',
        'updated_at',
    ];

    public function import(string $path, ?int $preferredAdminId = null): array
    {
        $rows = $this->parse($path);

        return DB::transaction(function () use ($rows, $preferredAdminId): array {
            DB::table('personal_access_tokens')->delete();
            DB::table('password_reset_tokens')->delete();
            DB::table('sessions')->delete();

            if (Schema::hasTable('passkeys')) {
                DB::table('passkeys')->delete();
            }

            User::withTrashed()->forceDelete();

            foreach (array_chunk($rows, 250) as $chunk) {
                User::query()->insert($chunk);
            }

            $admin = app(EnsureBootstrapAdminUser::class)->ensure($preferredAdminId);

            return [
                'imported' => count($rows),
                'admin_id' => $admin->id,
                'admin_email' => $admin->email,
                'admin_db_code' => $admin->db_code,
            ];
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function parse(string $path): array
    {
        $sql = File::get($path);
        $rows = [];
        $seenEmails = [];
        $processedRows = 0;
        $declaredColumns = [];

        foreach ($this->statements($sql) as $statement) {
            $statement = trim($statement);

            if (preg_match(
                '/^CREATE\s+TABLE(?:\s+IF\s+NOT\s+EXISTS)?\s+`?(?:[A-Za-z0-9_]+`?\.)?`?users`?\s*\(/i',
                $statement,
            )) {
                $declaredColumns = $this->userColumnsFromCreate($statement);

                continue;
            }

            if (! preg_match('/^INSERT(?:\s+IGNORE)?\s+INTO\s+/i', $statement)) {
                continue;
            }

            if (! preg_match(
                '/^INSERT(?:\s+IGNORE)?\s+INTO\s+`?(?:[A-Za-z0-9_]+`?\.)?`?users`?\s*/i',
                $statement,
            )) {
                continue;
            }

            if (preg_match(
                '/^INSERT(?:\s+IGNORE)?\s+INTO\s+`?(?:[A-Za-z0-9_]+`?\.)?`?users`?\s*\(([^)]+)\)\s+VALUES\s+(.+)$/is',
                $statement,
                $matches,
            )) {
                $columns = $this->parseColumns($matches[1]);
                $values = $matches[2];
            } elseif (preg_match(
                '/^INSERT(?:\s+IGNORE)?\s+INTO\s+`?(?:[A-Za-z0-9_]+`?\.)?`?users`?\s+VALUES\s+(.+)$/is',
                $statement,
                $matches,
            )) {
                $columns = $declaredColumns !== []
                    ? $declaredColumns
                    : self::LEGACY_USER_COLUMNS;
                $values = $matches[1];
            } else {
                throw ValidationException::withMessages([
                    'file' => 'Format INSERT INTO users tidak dikenali.',
                ]);
            }

            foreach ($this->valueRows($values) as $index => $rowValues) {
                if (count($columns) !== count($rowValues)) {
                    throw ValidationException::withMessages([
                        'file' => 'Jumlah kolom dan nilai tidak sama pada baris user ke-'.($index + 1).'.',
                    ]);
                }

                $legacy = array_combine($columns, $rowValues);
                $processedRows++;
                $row = $this->mapRow($legacy, $processedRows);
                $emailKey = $row['email'];

                if ($row['email'] !== null && isset($seenEmails[$emailKey])) {
                    throw ValidationException::withMessages([
                        'file' => 'Duplikat email '.$row['email'].'. Email user harus unik lintas db_code.',
                    ]);
                }

                if ($row['email'] !== null) {
                    $seenEmails[$emailKey] = true;
                }

                $rows[] = $row;
            }
        }

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => 'Tidak ditemukan data INSERT INTO users pada file SQL.',
            ]);
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    private function userColumnsFromCreate(string $statement): array
    {
        $start = strpos($statement, '(');
        $end = strrpos($statement, ')');

        if ($start === false || $end === false || $end <= $start) {
            return [];
        }

        $definition = substr($statement, $start + 1, $end - $start - 1);
        preg_match_all('/^\s*`([^`]+)`\s+/m', $definition, $matches);

        return array_values(array_filter(
            $matches[1] ?? [],
            fn (string $column): bool => ! in_array(
                mb_strtolower($column),
                ['primary', 'unique', 'key', 'index', 'constraint', 'foreign'],
                true,
            ),
        ));
    }

    /**
     * @return list<string>
     */
    private function parseColumns(string $columns): array
    {
        return array_map(
            fn (string $column): string => trim(trim($column), "` \t\n\r\0\x0B"),
            explode(',', $columns),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function duplicates(): array
    {
        $groups = User::query()
            ->select(['db_code', 'nip'])
            ->selectRaw('COUNT(*) as total')
            ->groupBy(['db_code', 'nip'])
            ->havingRaw('COUNT(*) > 1')
            ->orderBy('db_code')
            ->orderBy('nip')
            ->get();
        $duplicates = [];

        foreach ($groups as $group) {
            $users = User::query()
                ->where('db_code', $group->db_code)
                ->where('nip', $group->nip)
                ->orderBy('id')
                ->get(['id', 'db_code', 'nip', 'name', 'email']);
            $duplicates[] = [
                'key' => $group->db_code.'|'.$group->nip,
                'nip' => $group->nip,
                'db_code' => $group->db_code,
                'total' => (int) $group->total,
                'users' => $users->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ])->values()->all(),
            ];
        }

        return $duplicates;
    }

    /**
     * @param  array<string, mixed>  $legacy
     * @return array<string, mixed>
     */
    private function mapRow(array $legacy, int $rowNumber): array
    {
        $name = trim((string) ($legacy['name'] ?? ''));
        $password = (string) ($legacy['password'] ?? '');
        $nip = (int) ($legacy['nip'] ?? $legacy['id_karyawan'] ?? 0);

        if ($name === '' || $password === '' || $nip < 1) {
            throw ValidationException::withMessages([
                'file' => 'Data user ke-'.$rowNumber.' tidak memiliki nama, password, atau NIP yang valid.',
            ]);
        }

        $dbCode = $this->mapDbCode((string) ($legacy['db_code'] ?? ''));
        $email = trim((string) ($legacy['email'] ?? ''));
        $outsource = (int) ($legacy['outsource'] ?? 0);
        $now = now()->toDateTimeString();

        return [
            'name' => $name,
            'email' => $email === '' ? null : mb_strtolower($email),
            'email_verified_at' => $this->dateValue($legacy['email_verified_at'] ?? null, $now),
            'password' => Hash::isHashed($password) ? $password : Hash::make($password),
            'two_factor_secret' => $legacy['two_factor_secret'] ?? null,
            'two_factor_recovery_codes' => $legacy['two_factor_recovery_codes'] ?? null,
            'two_factor_confirmed_at' => $this->dateValue($legacy['two_factor_confirmed_at'] ?? null),
            'company_name' => filled($legacy['company_name'] ?? null) ? trim((string) $legacy['company_name']) : null,
            'db_code' => $dbCode,
            'nip' => $nip,
            'role' => max(1, min(8, (int) ($legacy['role'] ?? 3))),
            'language' => trim((string) ($legacy['language'] ?? 'Id')) ?: 'Id',
            'outsource' => in_array($outsource, [0, 1], true)
                ? $outsource
                : 0,
            'must_change_password' => false,
            'is_active' => true,
            'remember_token' => $legacy['remember_token'] ?? null,
            'created_at' => $this->dateValue($legacy['created_at'] ?? null, $now),
            'updated_at' => $this->dateValue($legacy['updated_at'] ?? null, $now),
        ];
    }

    private function mapDbCode(string $dbCode): string
    {
        $normalized = mb_strtolower(trim($dbCode));

        return match ($normalized) {
            'payroll' => 'factory',
            'salary' => 'office',
            '' => throw ValidationException::withMessages([
                'file' => 'Terdapat user tanpa db_code.',
            ]),
            default => $normalized,
        };
    }

    private function dateValue(mixed $value, ?string $fallback = null): ?string
    {
        if ($value === null || $value === '') {
            return $fallback;
        }

        try {
            return CarbonImmutable::parse((string) $value)->toDateTimeString();
        } catch (Throwable) {
            return $fallback;
        }
    }

    /**
     * @return list<string>
     */
    private function statements(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $quote = null;
        $lineComment = false;
        $blockComment = false;
        $length = strlen($sql);

        for ($index = 0; $index < $length; $index++) {
            $char = $sql[$index];
            $next = $index + 1 < $length ? $sql[$index + 1] : '';

            if ($lineComment) {
                if ($char === "\n") {
                    $lineComment = false;
                    $buffer .= $char;
                }

                continue;
            }

            if ($blockComment) {
                if ($char === '*' && $next === '/') {
                    $blockComment = false;
                    $index++;
                }

                continue;
            }

            if ($quote === null && $char === '-' && $next === '-') {
                $lineComment = true;
                $index++;

                continue;
            }

            if ($quote === null && $char === '/' && $next === '*') {
                $blockComment = true;
                $index++;

                continue;
            }

            if ($quote !== null) {
                $buffer .= $char;

                if ($char === '\\' && $next !== '') {
                    $buffer .= $next;
                    $index++;
                } elseif ($char === $quote) {
                    if ($next === $quote) {
                        $buffer .= $next;
                        $index++;
                    } else {
                        $quote = null;
                    }
                }

                continue;
            }

            if (in_array($char, ["'", '"', '`'], true)) {
                $quote = $char;
                $buffer .= $char;

                continue;
            }

            if ($char === ';') {
                if (trim($buffer) !== '') {
                    $statements[] = trim($buffer);
                }

                $buffer = '';

                continue;
            }

            $buffer .= $char;
        }

        if (trim($buffer) !== '') {
            $statements[] = trim($buffer);
        }

        return $statements;
    }

    /**
     * @return list<list<mixed>>
     */
    private function valueRows(string $values): array
    {
        $rows = [];
        $length = strlen($values);
        $index = 0;

        while ($index < $length) {
            while ($index < $length && (ctype_space($values[$index]) || $values[$index] === ',')) {
                $index++;
            }

            if ($index >= $length) {
                break;
            }

            if ($values[$index] !== '(') {
                throw ValidationException::withMessages([
                    'file' => 'Format VALUES pada file SQL tidak valid.',
                ]);
            }

            $index++;
            $depth = 1;
            $quote = null;
            $token = '';
            $row = [];

            while ($index < $length) {
                $char = $values[$index];
                $next = $index + 1 < $length ? $values[$index + 1] : '';

                if ($quote !== null) {
                    $token .= $char;

                    if ($char === '\\' && $next !== '') {
                        $token .= $next;
                        $index++;
                    } elseif ($char === $quote) {
                        if ($next === $quote) {
                            $token .= $next;
                            $index++;
                        } else {
                            $quote = null;
                        }
                    }

                    $index++;

                    continue;
                }

                if (in_array($char, ["'", '"'], true)) {
                    $quote = $char;
                    $token .= $char;
                    $index++;

                    continue;
                }

                if ($char === '(') {
                    $depth++;
                    $token .= $char;
                    $index++;

                    continue;
                }

                if ($char === ')') {
                    $depth--;

                    if ($depth === 0) {
                        $row[] = $this->value($token);
                        $index++;
                        break;
                    }

                    $token .= $char;
                    $index++;

                    continue;
                }

                if ($char === ',' && $depth === 1) {
                    $row[] = $this->value($token);
                    $token = '';
                    $index++;

                    continue;
                }

                $token .= $char;
                $index++;
            }

            if ($depth !== 0 || $quote !== null) {
                throw ValidationException::withMessages([
                    'file' => 'Terdapat baris VALUES yang tidak lengkap pada file SQL.',
                ]);
            }

            $rows[] = $row;
        }

        return $rows;
    }

    private function value(string $value): mixed
    {
        $value = trim($value);

        if (strcasecmp($value, 'NULL') === 0) {
            return null;
        }

        $value = preg_replace('/^_(?:utf8mb4|utf8|binary)/i', '', $value);

        if (strlen($value) >= 2 && (($value[0] === "'" && str_ends_with($value, "'")) || ($value[0] === '"' && str_ends_with($value, '"')))) {
            $quote = $value[0];
            $inner = substr($value, 1, -1);
            $inner = str_replace($quote.$quote, $quote, $inner);

            return str_replace(
                ['\\0', '\\n', '\\r', '\\Z', '\\\\', "\\'", '\\"'],
                ["\0", "\n", "\r", "\x1a", '\\', "'", '"'],
                $inner,
            );
        }

        if (is_numeric($value)) {
            return str_contains($value, '.') ? (float) $value : (int) $value;
        }

        return $value;
    }
}
