<?php

namespace App\Gym;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class Gym
{
    public const STAFF = [
        'members' => 'Members', 'plans' => 'Membership plans', 'checkins' => 'Check-ins',
        'payments' => 'Payments', 'accounts' => 'Accounts', 'reports' => 'Reports', 'training' => 'Training',
    ];

    public const MEMBER = [
        'membership' => 'Membership and card', 'payment_history' => 'Payment history', 'visits' => 'Visit history',
        'progress' => 'Progress and statements', 'schedule' => 'Training schedule',
    ];

    public const ACCOUNT_TYPES = [
        'cash' => 'Cash', 'bank' => 'Bank', 'income' => 'Income', 'expense' => 'Expense', 'capital' => 'Capital',
    ];

    public const ENTRY_TYPES = [
        'income' => 'Income', 'expense' => 'Expense', 'contribution' => 'Capital contribution',
        'withdrawal' => 'Capital withdrawal', 'transfer' => 'Cash / bank transfer',
    ];

    public const PAYMENT_METHODS = ['Cash', 'Card', 'Bank transfer'];

    public static function settings(): object
    {
        return DB::table('settings')->find(1);
    }

    public static function today(): Carbon
    {
        return today(self::settings()->timezone);
    }

    public static function money(int $cents, string $currency): string
    {
        return $currency.' '.number_format($cents / 100, 2);
    }

    public static function allows(User $user, string $module): bool
    {
        return $user->role === 'admin' || in_array($module, $user->permissions() ?? [], true);
    }

    public static function active(Builder $query, string $day): Builder
    {
        return $query->where('starts_on', '<=', $day)->where('ends_on', '>=', $day);
    }

    public static function code(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';
        foreach (str_split(random_bytes(12)) as $byte) {
            $code .= $alphabet[ord($byte) & 31];
        }

        return $code;
    }

    public static function displayCode(string $code): string
    {
        return implode('-', str_split($code, 4));
    }

    public static function measurementRules(): array
    {
        return [
            'weight' => 'required|numeric|decimal:0,2|min:1|max:1000',
            'height' => 'nullable|numeric|decimal:0,2|min:20|max:300',
            'waist' => 'nullable|numeric|decimal:0,2|min:10|max:500',
            'notes' => 'nullable|string|max:500',
        ];
    }
}
