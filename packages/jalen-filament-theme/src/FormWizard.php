<?php

namespace Jalen\FilamentTheme;

use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;

/**
 * Jalen Style 分步表单（JL-FORM-WIZARD）：对齐 Dcat multipleSteps。
 *
 * @see https://learnku.com/docs/dcat-admin/2.x/step-by-step-form/8111
 * @see ComponentCatalog::FORM_WIZARD
 */
final class FormWizard
{
    public const CSS_CLASS = 'jalen-form-wizard';

    /**
     * @param  list<Step>  $steps
     */
    public static function make(array $steps): Wizard
    {
        return Wizard::make($steps)
            ->skippable(false)
            ->contained(false)
            ->extraAttributes([
                'class' => self::CSS_CLASS,
            ]);
    }

    /**
     * @param  array<int, mixed>  $schema
     */
    public static function step(string $label, array $schema, ?string $description = null): Step
    {
        $step = Step::make($label)->schema($schema);

        if ($description !== null && $description !== '') {
            $step->description($description);
        }

        return $step;
    }
}
