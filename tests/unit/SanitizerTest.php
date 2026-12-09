<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../app/functions/functions.sanitizer.php';

final class SanitizerTest extends TestCase
{
    public function testCleanFilenameNormalizesUmlautsAndStripsUnsafeChars(): void
    {
        $this->assertSame('ueber_uns', clean_filename('Über uns'));
        $this->assertSame('cafe_123', clean_filename('Café 123'));
        $this->assertSame('a-b-c', clean_filename('a / b + c'));
        // Slashes become '-', dots are stripped, leaving '--evilphp'
        $this->assertSame('--evilphp', clean_filename("../../evil\0.php"));
        $this->assertSame('filetarphp', clean_filename('file.tar.php'));
    }

    public function testResolveWithinConfinesPathsToBaseDirectory(): void
    {
        $base = '/var/www/public/assets/images';

        $this->assertSame(
            '/var/www/public/assets/images/sub/photo.jpg',
            se_resolve_within($base, 'sub/photo.jpg')
        );
        $this->assertSame(
            '/var/www/public/assets/images/photo.jpg',
            se_resolve_within($base, 'sub/../photo.jpg')
        );
        $this->assertFalse(se_resolve_within($base, '../secret.txt'));
        $this->assertFalse(se_resolve_within($base, 'sub/../../etc/passwd'));
    }

    public function testCleanPermalinkAndCleanQueryCharacterization(): void
    {
        // Current behavior: dots are removed on save in se_clean_permalink()
        $this->assertSame('post-123html', se_clean_permalink('post-123.html'));
        // Dots are preserved in se_clean_query() so routes like ...-123.html work
        $this->assertSame('post-123.html', se_clean_query('post-123.html'));

        // Characterization: strtolower() (not mb_strtolower) leaves uppercase 'Ü' untouched,
        // so it becomes '&Uuml;' instead of 'ue' (compare clean_filename() which uses mb_strtolower)
        $this->assertSame('&Uuml;ber_uns/', se_clean_permalink('Über uns/'));
        $this->assertSame('&Uuml;ber_uns/', se_clean_query('Über uns/'));
        $this->assertSame('ueber_uns/', se_clean_permalink('über uns/'));
        $this->assertSame('ueber_uns/', se_clean_query('über uns/'));
        $this->assertSame('caf&eacute;/', se_clean_permalink('Café/'));
        $this->assertSame('caf&eacute;/', se_clean_query('Café/'));

        // Characterization: currently se_clean_permalink() keeps ',' '@' '%' (tracked in #438)
        $this->assertSame('a,b/', se_clean_permalink('a,b/'));
        $this->assertSame('ab/', se_clean_query('a,b/'));
        $this->assertSame('mail@home/', se_clean_permalink('mail@home/'));
        $this->assertSame('mailhome/', se_clean_query('mail@home/'));
    }

    public function testValidateTokenAcceptsMatchingSessionToken(): void
    {
        $_SESSION['token'] = 'abc123securetoken';
        se_validate_token('abc123securetoken');
        $this->addToAssertionCount(1);
        unset($_SESSION['token']);
    }
}
