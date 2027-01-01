<?php

declare(strict_types=1);

namespace Notifier\Tests\Unit;

use InvalidArgumentException;
use Notifier\Template\TemplateRenderer;
use PHPUnit\Framework\TestCase;

final class TemplateRendererTest extends TestCase
{
    public function test_renders_placeholders(): void
    {
        $renderer = new TemplateRenderer();

        $result = $renderer->render(
            'Payment {{amount}} {{currency}} received',
            ['amount' => '1499.99', 'currency' => 'RUB'],
        );

        self::assertSame('Payment 1499.99 RUB received', $result);
    }

    public function test_missing_variable_throws(): void
    {
        $renderer = new TemplateRenderer();

        $this->expectException(InvalidArgumentException::class);

        $renderer->render('Hello {{name}}', []);
    }

    public function test_whitespace_inside_braces_is_fine(): void
    {
        $renderer = new TemplateRenderer();

        self::assertSame('hi bob', $renderer->render('hi {{ name }}', ['name' => 'bob']));
    }
}
