<?php

declare(strict_types=1);

namespace Xima\XmFormcycle\Tests\Unit\Dto;

use PHPUnit\Framework\TestCase;
use Xima\XmFormcycle\Dto\Form;

class FormTest extends TestCase
{
    public function testFromArrayAndToRecord(): void
    {
        $data = [
            'id' => 101,
            'form_id' => 1101,
            'client_name' => 'mock-client',
            'title' => 'Contact',
            'thumbnail' => 'data:image/gif;base64,R0lG',
            'url' => 'https://formcycle.example.org/form/provide/101/1',
            'change_date' => 1767225600000,
            'fc_date' => '01.01.2026',
            'online' => true,
        ];

        $form = Form::fromArray($data);

        self::assertSame(101, $form->id);
        self::assertSame(0, $form->group);
        self::assertSame(1101, $form->formId);
        self::assertSame([...$data, 'change_date' => '1767225600000', 'online' => 1], $form->toRecord());
    }

    public function testRecordOmitsMissingValues(): void
    {
        self::assertSame(['id' => 101, 'title' => 'Contact'], Form::fromArray(['id' => 101, 'title' => 'Contact'])->toRecord());
    }

    public function testFromArrayNeedsIdAndTitle(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionCode(1796470100);

        Form::fromArray(['title' => 'Contact']);
    }
}
