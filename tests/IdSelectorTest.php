<?php

use ExmentAdminCore\Admin\Admin;
use ExmentAdminCore\Admin\Form\Field\Map;
use ExmentAdminCore\Admin\Grid\Filter\Between;
use ExmentAdminCore\Admin\Grid\Filter\Where;

/**
 * The scripts find their elements by id with [id="..."], not "#id": a filter given a closure gets
 * an md5 id, which can start with a digit, and document.querySelectorAll('#47cb...') throws
 * ("is not a valid selector"). The date picker of the filter then did not open.
 */
class IdSelectorTest extends TestCase
{
    private const DIGIT_ID = '47cbbfc5d0b3b8c2f6a2f4b5e1c7d9a0';

    protected function setUp(): void
    {
        parent::setUp();
        Admin::$script = [];
    }

    private function scripts(): string
    {
        return implode("\n", Admin::$script);
    }

    public function testTheSelectorIsAnAttributeSelector(): void
    {
        $this->assertSame('[id="' . self::DIGIT_ID . '"]', admin_id_selector(self::DIGIT_ID));
        $this->assertSame('[id="created_at_start"]', admin_id_selector('created_at_start'));
        $this->assertSame('[id="9"]', admin_id_selector(9));
    }

    public function testTheQuoteAndTheBackslashAreEscaped(): void
    {
        $this->assertSame('[id="a\\"b"]', admin_id_selector('a"b'));
        $this->assertSame('[id="a\\\\b"]', admin_id_selector('a\\b'));
        $this->assertSame('[id="a\\a b"]', admin_id_selector("a\nb"));
    }

    public function testTheBetweenFilterOfAnIdStartingWithADigit(): void
    {
        (new Between(self::DIGIT_ID))->datetime();
        $script = $this->scripts();

        $this->assertStringContainsString('document.querySelectorAll("[id=\\"' . self::DIGIT_ID . '_start\\"]")', $script);
        $this->assertStringContainsString('document.querySelectorAll("[id=\\"' . self::DIGIT_ID . '_end\\"]")', $script);
        $this->assertStringNotContainsString('"#' . self::DIGIT_ID, $script);
    }

    /**
     * date, time, day, month and year are all the datetime presenter.
     */
    public function testTheDatePresentersOfAClosureFilter(): void
    {
        foreach (['datetime', 'date', 'time', 'day', 'month', 'year'] as $method) {
            Admin::$script = [];
            $filter = new Where(function ($query) {
                $query->where('created_at', $this->input);
            }, 'Date');
            $id = $filter->getId();
            $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $id, 'a closure filter gets an md5 id');

            $filter->{$method}()->variables();
            $script = $this->scripts();

            $this->assertStringContainsString('document.querySelectorAll("[id=\\"' . $id . '\\"]")', $script, $method);
            $this->assertStringNotContainsString('"#' . $id, $script, $method);
        }
    }

    public function testTheMapField(): void
    {
        config(['admin.map_provider' => 'openstreetmaps']);
        $map = new Map('1lat', ['1lng', 'Map']);
        $script = $map->getScript();
        $script = is_array($script) ? implode("\n", $script) : $script;

        $this->assertStringContainsString('document.querySelector("[id=\\"1lat\\"]")', $script);
        $this->assertStringContainsString('document.querySelector("[id=\\"1lng\\"]")', $script);
        $this->assertStringNotContainsString("'#1lat'", $script);
    }
}
