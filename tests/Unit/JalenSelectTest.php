<?php

namespace Tests\Unit;

use Filament\Forms\Components\Select;
use Filament\Tables\Filters\SelectFilter;
use Jalen\FilamentTheme\Forms\Components\JalenSelect;
use Tests\TestCase;

class JalenSelectTest extends TestCase
{
    public function test_short_static_options_are_not_searchable(): void
    {
        $select = Select::make('status')->options([
            'draft' => '草稿',
            'published' => '已发布',
        ]);

        $this->assertInstanceOf(JalenSelect::class, $select);
        $this->assertFalse($select->isSearchable());
        $this->assertFalse($select->isNative());
        $this->assertSame(JalenSelect::PAGE_SIZE, $select->getOptionsLimit());
        $this->assertContains('getPagedSearchResultsForJs', $select->getExposedMethodNames());
    }

    public function test_explicit_searchable_does_not_override_short_enum(): void
    {
        $select = Select::make('kind')
            ->options([
                'article' => '文章',
                'review' => '评测',
            ])
            ->searchable();

        $this->assertFalse($select->isSearchable());
    }

    public function test_long_static_options_are_searchable_and_paged(): void
    {
        $options = [];
        for ($i = 1; $i <= 25; $i++) {
            $options['tag-'.$i] = '标签 '.$i;
        }

        $select = Select::make('tags')->options($options);

        $this->assertTrue($select->isSearchable());

        $page1 = $select->getPagedSearchResultsForJs('', 1);
        $this->assertSame(1, $page1['page']);
        $this->assertSame(25, $page1['total']);
        $this->assertSame(2, $page1['lastPage']);
        $this->assertCount(20, $page1['options']);

        $page2 = $select->getPagedSearchResultsForJs('', 2);
        $this->assertCount(5, $page2['options']);

        $search = $select->getPagedSearchResultsForJs('标签 2', 1);
        $this->assertGreaterThan(0, $search['total']);
        $this->assertNotSame([], $search['options']);
    }

    public function test_page_size_boundary_stays_plain_until_exceeded(): void
    {
        $exact = [];
        $over = [];
        for ($i = 1; $i <= JalenSelect::PAGE_SIZE; $i++) {
            $exact['n-'.$i] = '项 '.$i;
            $over['n-'.$i] = '项 '.$i;
        }
        $over['n-'.(JalenSelect::PAGE_SIZE + 1)] = '项 '.(JalenSelect::PAGE_SIZE + 1);

        $this->assertFalse(Select::make('exact')->options($exact)->isSearchable());
        $this->assertTrue(Select::make('over')->options($over)->isSearchable());
    }

    public function test_grouped_short_options_count_leaves(): void
    {
        $select = Select::make('grouped')->options([
            'A' => ['a1' => '一', 'a2' => '二'],
            'B' => ['b1' => '三'],
        ]);

        $this->assertFalse($select->isSearchable());
    }

    public function test_select_filter_short_options_are_not_searchable(): void
    {
        $filter = SelectFilter::make('status')
            ->options([
                'draft' => '草稿',
                'published' => '已发布',
            ])
            ->native(false);

        $field = $filter->getFormField();

        $this->assertInstanceOf(JalenSelect::class, $field);
        $this->assertFalse($field->isSearchable());
    }

    public function test_select_filter_long_options_stay_searchable(): void
    {
        $options = [];
        for ($i = 1; $i <= 25; $i++) {
            $options['mod-'.$i] = '模块 '.$i;
        }

        $filter = SelectFilter::make('module')->options($options)->native(false);
        $field = $filter->getFormField();

        $this->assertTrue($field->isSearchable());
    }
}
