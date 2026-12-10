<?php

use ExmentAdminCore\Admin\Form\Field\Checkbox;
use ExmentAdminCore\Admin\Form\Field\Radio;

/**
 * 2.0 (B3): the check boxes and radio buttons are native, iCheck is not loaded or set up.
 */
class NativeCheckboxesTest extends TestCase
{
    public function testTheFieldsLoadNoICheck(): void
    {
        foreach ([Checkbox::class, Radio::class] as $class) {
            $this->assertSame([], (new ReflectionProperty($class, 'css'))->getValue(), $class);
            $this->assertSame([], (new ReflectionProperty($class, 'js'))->getValue(), $class);
        }
    }

    public function testNoScriptSetsUpICheck(): void
    {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__) . '/src', FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $code = (string) file_get_contents($file->getPathname());
            foreach (['.iCheck(', '$.fn.iCheck', "'ifChanged'", "'ifClicked'", "'ifChecked'", 'plugins/iCheck/'] as $needle) {
                $this->assertStringNotContainsString($needle, $code, $file->getPathname() . ': ' . $needle);
            }
        }
    }

    public function testTheGridSelectsWithTheChangeEvent(): void
    {
        foreach ([
            \ExmentAdminCore\Admin\Grid\Displayers\RowSelector::class,
            \ExmentAdminCore\Admin\Grid\Tools\BatchActions::class,
            \ExmentAdminCore\Admin\Widgets\Grid\Displayers\RowSelector::class,
            \ExmentAdminCore\Admin\Widgets\Grid\Tools\BatchActions::class,
        ] as $class) {
            $code = (string) file_get_contents((string) (new ReflectionClass($class))->getFileName());
            $this->assertStringContainsString(".on('change', function", $code, $class);
        }
    }

    /**
     * The script of a field, set before the view is drawn (the view needs a form and a request).
     *
     * @param \ExmentAdminCore\Admin\Form\Field $field
     */
    private function scriptOf($field): string
    {
        try {
            $field->render();
        } catch (\Throwable $e) {
            // the view, not the script
        }
        $script = $field->getScript();
        return is_array($script) ? implode(PHP_EOL, $script) : (string) $script;
    }

    /**
     * Checkbox extends MultipleSelect: with its script emptied, Select::render() set up select2
     * on the check boxes, which hid them behind empty select2 boxes.
     */
    public function testCheckBoxesAreNotSelect2(): void
    {
        foreach ([
            new Checkbox('permissions', ['Permissions']),
            (new Checkbox('targets', ['Targets']))->canCheckAll(),
            (new Checkbox('escaped', ['Escaped']))->escapeMarkup(true),
        ] as $field) {
            $field->options(['a' => 'A', 'b' => 'B']);
            $this->assertStringNotContainsString('select2', $this->scriptOf($field));
        }

        $select = (new \ExmentAdminCore\Admin\Form\Field\MultipleSelect('tags', ['Tags']))->options(['a' => 'A']);
        $this->assertStringContainsString('select2', $this->scriptOf($select));
    }
}
