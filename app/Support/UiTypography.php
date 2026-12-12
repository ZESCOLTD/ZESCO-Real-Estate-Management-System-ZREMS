<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UiTypography
{
    public const MODES = ['sentence', 'title', 'lowercase', 'uppercase'];

    private const KEY = 'ui_label_case';

    private const MINOR_WORDS = ['a', 'an', 'the', 'and', 'as', 'at', 'but', 'by', 'for', 'from', 'in', 'nor', 'of', 'on', 'or', 'per', 'to', 'via', 'with'];

    private ?string $mode = null;

    public function mode(): string
    {
        return $this->mode ??= DB::table('app_settings')
            ->where('setting_key', self::KEY)
            ->soleValue('setting_value');
    }

    public function save(string $mode): void
    {
        DB::table('app_settings')->where('setting_key', self::KEY)->update(['setting_value' => $mode]);
        $this->mode = null;
    }

    public function label(string $sentenceCase): string
    {
        $label = __($sentenceCase);

        if (! preg_match('/^en(?:[-_]|$)/i', app()->getLocale())) {
            return $label;
        }

        return match ($this->mode()) {
            'lowercase' => Str::lower($label),
            'uppercase' => Str::upper($label),
            'title' => $this->titleCase($label),
            default => $label,
        };
    }

    private function titleCase(string $label): string
    {
        $pattern = "/[\p{L}\p{N}]+(?:['’][\p{L}\p{N}]+)*/u";
        $remaining = preg_match_all($pattern, $label);
        $first = true;

        return preg_replace_callback($pattern, function (array $match) use (&$remaining, &$first): string {
            $word = $match[0];
            $remaining--;
            $capitalize = $first || $remaining === 0 || ! in_array($word, self::MINOR_WORDS, true);
            $first = false;

            return $capitalize ? Str::ucfirst($word) : $word;
        }, $label);
    }
}
