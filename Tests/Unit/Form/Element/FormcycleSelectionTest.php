<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Tests\Unit\Form\Element;

use PHPUnit\Framework\TestCase;
use Xima\XmFormcycle\Dto\Form;
use Xima\XmFormcycle\Form\Element\FormcycleSelection;

class FormcycleSelectionTest extends TestCase
{
    public function testGroupForms(): void
    {
        self::assertEmpty(FormcycleSelection::groupForms([]));

        $foo = new Form(id: 1, title: 'Foo', group: 'b');
        $bar = new Form(id: 2, title: 'Bar');
        $hossa = new Form(id: 3, title: 'Hossa', group: 'a');

        self::assertSame([
            'a' => [$hossa],
            'b' => [$foo],
            0 => [$bar],
        ], FormcycleSelection::groupForms([$foo, $bar, $hossa]));
    }
}
