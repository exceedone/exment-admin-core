<?php

use ExmentAdminCore\Admin\Form\Field;
use ExmentAdminCore\Admin\Form\Field\Checkbox;
use ExmentAdminCore\Admin\Form\Field\MultipleSelect;
use ExmentAdminCore\Admin\Form\Field\Select;

/**
 * Which options of a select, a multiple select and check boxes are chosen when a form is drawn. What is chosen there
 * is what a save without any change writes.
 */
class ChosenOptionTest extends TestCase
{
    /**
     * @param class-string<Select> $class
     * @param array<mixed> $options
     * @param mixed $value
     * @return array<string> the values of the options chosen in the drawn field
     */
    private function chosen(string $class, array $options, $value, bool $grouped = false): array
    {
        /** @var Select $field */
        $field = new $class('choice', ['Choice']);
        $grouped ? $field->groups([['label' => 'G1', 'options' => array_slice($options, 0, 1, true)], ['label' => 'G2', 'options' => array_slice($options, 1, null, true)]])
            : $field->options($options);

        $field->fill(['choice' => $value]);

        return $this->chosenIn($field);
    }

    /**
     * @return array<string>
     */
    private function chosenIn(Field $field): array
    {
        app('view')->share('errors', session('errors', new \Illuminate\Support\ViewErrorBag()));
        app('request')->setLaravelSession(app('session.store'));
        $html = (string) $field->render();
        preg_match_all('/<(?:option|input type="checkbox") [^>]*?value="([^"]*)"[^>]*?\b(?:selected|checked)\b[^>]*>/', $html, $matches);

        return $matches[1];
    }

    public function testAnEmptyValueIsNotTheOptionZero(): void
    {
        $options = ['0' => 'None', '1' => 'One'];

        foreach ([null, ''] as $empty) {
            $this->assertSame([], $this->chosen(Select::class, $options, $empty));
            $this->assertSame([], $this->chosen(Select::class, $options, $empty, true), 'in groups');
        }
        $this->assertSame([], $this->chosen(MultipleSelect::class, $options, [null]));
        $this->assertSame([], $this->chosen(MultipleSelect::class, $options, ['']));
        $this->assertSame([], $this->chosen(Checkbox::class, $options, [null]));

        // nor an option that is the number zero in another way of writing
        foreach ([null, ''] as $empty) {
            $this->assertSame([], $this->chosen(Select::class, ['00' => 'None', '0.0' => 'Zero'], $empty));
        }
    }

    /**
     * Zero in every form a value has it: only what is zero chooses an option that is zero, and the exact text goes first.
     */
    public function testWhatIsZeroChoosesZero(): void
    {
        foreach (['0' => ['0'], '00' => ['00'], '0.0' => ['0', '00']] as $value => $expected) {
            $this->assertSame($expected, Select::chosenOptions([['0' => 'a', '00' => 'b', '1' => 'c']], (string) $value));
        }
        foreach (['0', 0, false, '00', 0.0] as $zero) {
            $this->assertSame(['0'], Select::chosenOptions([['0' => 'a', '1' => 'c']], $zero), var_export($zero, true));
        }
        foreach ([null, '', ' ', 'a'] as $other) {
            $this->assertSame([], Select::chosenOptions([['0' => 'a', '1' => 'c']], $other), var_export($other, true));
            $this->assertSame([], Select::chosenOptions([['0' => 'a', '1' => 'c']], [$other], true), var_export($other, true));
        }
    }

    public function testTheOptionZeroIsChosenByItsValueAndByDefault(): void
    {
        $options = ['0' => 'None', '1' => 'One'];

        foreach (['0', 0, false] as $zero) {
            $this->assertSame(['0'], $this->chosen(Select::class, $options, $zero));
            $this->assertSame(['0'], $this->chosen(Select::class, $options, $zero, true), 'in groups');
        }
        $this->assertSame(['0'], $this->chosen(MultipleSelect::class, $options, ['0']));
        $this->assertSame(['0'], $this->chosen(Checkbox::class, $options, [0]));

        $this->assertSame(['0'], $this->chosenIn((new Select('choice', ['Choice']))->options($options)->default('0')));
        $this->assertSame(['0'], $this->chosenIn((new MultipleSelect('choice', ['Choice']))->options($options)->default(['0'])));
    }

    public function testOptionsThatAreTheSameNumberAreNotTakenForEachOther(): void
    {
        $options = ['01' => 'a', '1' => 'b', '1000' => 'c', '1e3' => 'd', '1.0' => 'e'];

        foreach (['01', '1', '1000', '1e3', '1.0'] as $value) {
            $this->assertSame([$value], $this->chosen(Select::class, $options, $value));
            $this->assertSame([$value], $this->chosen(Select::class, $options, $value, true), 'in groups');
            $this->assertSame([$value], $this->chosen(MultipleSelect::class, $options, [$value]));
            $this->assertSame([$value], $this->chosen(Checkbox::class, $options, [$value]));
        }
        $this->assertSame(['01', '1e3'], $this->chosen(MultipleSelect::class, $options, ['1e3', '01']));
    }

    public function testNumbersAndSwitchesChooseTheirOption(): void
    {
        $options = [1 => 'Yes', 0 => 'No', 12 => 'Twelve'];

        foreach ([[1, '1'], ['1', '1'], [true, '1'], [1.0, '1'], [false, '0'], [12, '12'], ['12', '12']] as [$value, $key]) {
            $this->assertSame([$key], $this->chosen(Select::class, $options, $value), var_export($value, true));
        }
        $this->assertSame(['1', '12'], $this->chosen(MultipleSelect::class, $options, [1, '12']));
    }

    /**
     * An import from a spreadsheet makes 1 of "01". The form still shows the option, or saving it would empty the value.
     */
    public function testANumberThatIsNoOptionChoosesTheOptionOfTheSameNumber(): void
    {
        $this->assertSame(['01'], $this->chosen(Select::class, ['01' => 'a', '02' => 'b'], '1'));
        $this->assertSame(['02'], $this->chosen(MultipleSelect::class, ['01' => 'a', '02' => 'b'], [2]));
        $this->assertSame([], $this->chosen(Select::class, ['00' => 'a', '01' => 'b'], ''));
        $this->assertSame([], $this->chosen(Select::class, ['00' => 'a', '01' => 'b'], 'x'));
    }

    public function testValuesThatAreNoTextChooseNothing(): void
    {
        $this->assertSame([], $this->chosen(Select::class, ['0' => 'None', '1' => 'One'], ['1']));
        $this->assertSame([], Select::chosenOptions([['0' => 'None', '1' => 'One']], [['1'], new stdClass()], true));
        $this->assertSame(['1'], Select::chosenOptions([['0' => 'None', '1' => 'One']], collect(['1']), true));
    }
}
