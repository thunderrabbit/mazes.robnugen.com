<?php

declare(strict_types=1);

namespace Tests\Unit;

use Codeception\Test\Unit;
use Input\PasswordField;

class PasswordFieldTest extends Unit
{
    public function testPlainFieldIsReadAsTyped(): void
    {
        $this->assertSame('correct horse', PasswordField::read(['pass' => 'correct horse'], 'pass'));
    }

    public function testHexFieldIsDecoded(): void
    {
        $this->assertSame('hello', PasswordField::read(['pass_hex' => bin2hex('hello')], 'pass'));
    }

    public function testPasswordTheFirewallRefusesSurvivesBothShapes(): void
    {
        $password = 'abc$abc(x)abc';
        $this->assertSame($password, PasswordField::read(['pass' => $password], 'pass'));
        $this->assertSame($password, PasswordField::read(['pass_hex' => bin2hex($password)], 'pass'));
    }

    public function testMultiByteUtf8IsDecodedByteForByte(): void
    {
        $password = 'pässwörd日本語🔑';
        $this->assertSame($password, PasswordField::read(['pass_hex' => bin2hex($password)], 'pass'));
    }

    public function testUpperCaseHexIsAccepted(): void
    {
        $this->assertSame('hi', PasswordField::read(['pass_hex' => '6869'], 'pass'));
        $this->assertSame("\xAB", PasswordField::read(['pass_hex' => 'AB'], 'pass'));
    }

    public function testAPasswordOfZeroDecodes(): void
    {
        $this->assertSame('0', PasswordField::read(['pass_hex' => '30'], 'pass'));
    }

    public function testBadHexGivesNothing(): void
    {
        foreach (['', 'abc', 'zz', '68 69', '0x6869', '6869 '] as $bad) {
            $this->assertSame('', PasswordField::read(['pass_hex' => $bad], 'pass'), "hex: '$bad'");
        }
    }

    public function testBadHexNeverFallsBackToThePlainField(): void
    {
        $this->assertSame('', PasswordField::read(['pass_hex' => 'zz', 'pass' => 'typed'], 'pass'));
    }

    public function testHexFieldWinsOverPlainField(): void
    {
        $this->assertSame('hex', PasswordField::read(['pass_hex' => bin2hex('hex'), 'pass' => 'plain'], 'pass'));
    }

    public function testAPlainPasswordThatLooksLikeHexIsNotDecoded(): void
    {
        $this->assertSame('6869', PasswordField::read(['pass' => '6869'], 'pass'));
    }

    public function testArraysAndMissingFieldsGiveNothing(): void
    {
        $this->assertSame('', PasswordField::read(['pass' => ['x']], 'pass'));
        $this->assertSame('', PasswordField::read(['pass_hex' => ['6869']], 'pass'));
        $this->assertSame('', PasswordField::read([], 'pass'));
        $this->assertSame('', PasswordField::read('not an array', 'pass'));
    }

    public function testThePasswordParameterIsSensitive(): void
    {
        $parameter = new \ReflectionMethod(PasswordField::class, 'read')->getParameters()[0];
        $this->assertCount(1, $parameter->getAttributes(\SensitiveParameter::class));
    }
}
