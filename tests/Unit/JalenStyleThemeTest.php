<?php

namespace Tests\Unit;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;
use Jalen\FilamentTheme\FormLayout;
use Jalen\FilamentTheme\JalenStyleTheme;
use Tests\TestCase;

class JalenStyleThemeTest extends TestCase
{
    public function test_appearance_modes_are_mutually_exclusive(): void
    {
        $theme = new JalenStyleTheme;

        $theme->nativeAppearance(true);
        $this->assertTrue($theme->hasNativeAppearance());
        $this->assertFalse($theme->hasSoftCompactAppearance());

        $theme->softCompactAppearance(true);
        $this->assertTrue($theme->hasSoftCompactAppearance());
        $this->assertFalse($theme->hasNativeAppearance());

        $theme->nativeAppearance(true);
        $this->assertTrue($theme->hasNativeAppearance());
        $this->assertFalse($theme->hasSoftCompactAppearance());
    }

    public function test_apply_form_layout_wraps_column_and_tab_and_block(): void
    {
        $columnSchema = JalenStyleTheme::applyFormLayout(Schema::make(), FormLayout::Column, [
            TextInput::make('a'),
            TextInput::make('b'),
        ]);
        $columnComponents = $columnSchema->getComponents();
        $this->assertCount(1, $columnComponents);
        $this->assertInstanceOf(Grid::class, $columnComponents[0]);

        $tabSchema = JalenStyleTheme::applyFormLayout(Schema::make(), FormLayout::Tab, [
            Section::make('基础')->schema([TextInput::make('a')]),
            Section::make('扩展')->schema([TextInput::make('b')]),
        ]);
        $tabComponents = $tabSchema->getComponents();
        $this->assertCount(1, $tabComponents);
        $this->assertInstanceOf(Tabs::class, $tabComponents[0]);

        $blockSchema = JalenStyleTheme::applyFormLayout(Schema::make(), FormLayout::Block, [
            TextInput::make('a'),
        ]);
        $blockComponents = $blockSchema->getComponents();
        $this->assertCount(1, $blockComponents);
        $this->assertInstanceOf(Section::class, $blockComponents[0]);
    }

    public function test_stylesheet_tag_returns_empty_for_missing_file(): void
    {
        $this->assertSame('', JalenStyleTheme::stylesheetTag('css/filament/__non_existent__.css'));
    }
}
