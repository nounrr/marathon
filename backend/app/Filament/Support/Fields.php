<?php

namespace App\Filament\Support;

use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/**
 * Champs réutilisés dans le panneau d'administration.
 */
class Fields
{
    public const LOCALE_LABELS = ['fr' => 'Français', 'ar' => 'Arabe', 'ary' => 'Darija', 'en' => 'Anglais', 'es' => 'Espagnol'];

    /**
     * Un champ par langue. Seul le français est obligatoire : il sert de repli.
     *
     * @return list<TextInput|Textarea|RichEditor>
     */
    public static function translated(string $field, string $label, string $kind = 'text', bool $required = true): array
    {
        $inputs = [];

        foreach (self::LOCALE_LABELS as $locale => $name) {
            $input = match ($kind) {
                'rich' => RichEditor::make("$field.$locale")->toolbarButtons(['bold', 'italic', 'link', 'bulletList', 'orderedList'])->columnSpanFull(),
                'textarea' => Textarea::make("$field.$locale")->rows(2),
                default => TextInput::make("$field.$locale")->maxLength(190),
            };
            $inputs[] = $input->label("$label — $name")->required($required && $locale === 'fr');
        }

        return $inputs;
    }

    /**
     * Montant saisi en dirhams, stocké en centimes.
     */
    public static function money(string $field, string $label): TextInput
    {
        return TextInput::make($field)->label($label)->numeric()->minValue(0)->suffix('MAD')
            ->formatStateUsing(fn ($state) => $state === null ? null : $state / 100)
            ->dehydrateStateUsing(fn ($state) => (int) round(((float) $state) * 100));
    }

    public static function formatMoney(?int $cents): string
    {
        return number_format(($cents ?? 0) / 100, 2, ',', ' ').' MAD';
    }
}
