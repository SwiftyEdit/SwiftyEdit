<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../app/functions/functions.sanitizer.php';
require_once __DIR__ . '/../../app/functions/functions.fieldtypes.php';

final class FieldtypesTest extends TestCase
{
    public function testSeEscEscapesHtmlAndRejectsNonScalars(): void
    {
        $this->assertSame('', se_esc(null));
        $this->assertSame('', se_esc(['a']));
        $this->assertSame('', se_esc(new stdClass()));
        $this->assertSame('Tom &amp; &quot;Jerry&quot; &lt;b&gt;', se_esc('Tom & "Jerry" <b>'));
        $this->assertSame('42', se_esc(42));
    }

    public function testSeCleanTextSingleAndMultiline(): void
    {
        $this->assertSame('', se_clean_text(['not-scalar']));
        $this->assertSame('hello world', se_clean_text("  hello\t\nworld\x00  "));
        $this->assertSame("line1\nline2", se_clean_text("  line1\r\nline2\x07  ", true));
    }

    public function testSeFieldCleanScalarAndEnumTypes(): void
    {
        $issue = null;

        $this->assertNull(se_field_clean('text', null, null, $issue));
        $this->assertNull($issue);

        $this->assertSame('abc', se_field_clean('text', 'abcdef', 3, $issue));
        $this->assertSame('cut to 3 characters', $issue);

        $this->assertSame(12, se_field_clean('int', '12', null, $issue));
        $this->assertNull($issue);

        $this->assertSame(0, se_field_clean('int', 'abc', null, $issue));
        $this->assertSame('not a number', $issue);

        $this->assertSame(0, se_field_clean('timestamp', -5, null, $issue));
        $this->assertSame('negative timestamp', $issue);

        $this->assertSame(12.5, se_field_clean('float', '12.5', null, $issue));
        $this->assertSame(1, se_field_clean('bool', true, null, $issue));
        $this->assertSame(0, se_field_clean('bool', '', null, $issue));

        $this->assertSame('b', se_field_clean('enum:a,b,c', 'b', null, $issue));
        $this->assertNull($issue);
        $this->assertSame('a', se_field_clean('enum:a,b,c', 'z', null, $issue));
        $this->assertSame('not one of a,b,c', $issue);
    }

    public function testSeFieldCleanStructuredAndUrlTypes(): void
    {
        $issue = null;

        $this->assertSame('pages/about1.html', se_field_clean('slug', 'pages/about 1?.html', null, $issue));
        $this->assertSame('invalid slug value', $issue);

        $uuid = '550E8400-E29B-41D4-A716-446655440000';
        $this->assertSame(strtolower($uuid), se_field_clean('uuid', $uuid, null, $issue));
        $this->assertNull($issue);
        $this->assertSame('', se_field_clean('uuid', 'not-a-uuid', null, $issue));
        $this->assertSame('invalid uuid value', $issue);

        $this->assertSame('user@example.com', se_field_clean('email', ' user@example.com ', null, $issue));
        $this->assertSame('', se_field_clean('email', 'bad-email', null, $issue));

        $this->assertSame('https://swiftyedit.dev/en/', se_field_clean('url', 'https://swiftyedit.dev/en/', null, $issue));
        $this->assertNull($issue);
        $this->assertSame('/contact/', se_field_clean('url', '/contact/', null, $issue));
        $this->assertSame('', se_field_clean('url', "java\tscript:alert(1)", null, $issue));
        $this->assertSame('scheme not allowed', $issue);
        $this->assertSame('', se_field_clean('url', 'javascript:alert(1)', null, $issue));
        $this->assertSame('scheme not allowed', $issue);

        $this->assertSame('12,50', se_field_clean('price', '12.50', null, $issue));
        $this->assertNull($issue);
        $this->assertSame('1234,50', se_field_clean('price', '1.234,50', null, $issue));
        $this->assertSame('12,3456', se_field_clean('price', '12,34,56', null, $issue));
        $this->assertSame('', se_field_clean('price', ',50', null, $issue));
        $this->assertSame('invalid price value', $issue);

        $this->assertSame('{"title":"a\tb"}', se_field_clean('json_text', '{"title":"a\tb\u0007"}', null, $issue));
        $this->assertSame('', se_field_clean('json', '{bad', null, $issue));
        $this->assertSame('invalid JSON', $issue);
    }

    public function testSeFieldCleanThrowsOnUnknownType(): void
    {
        $this->expectException(LogicException::class);
        se_field_clean('unknown_type', 'x');
    }
}
