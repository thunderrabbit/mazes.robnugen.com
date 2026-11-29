<?php

declare(strict_types=1);

namespace Tests\Unit;

use Codeception\Test\Unit;

/**
 * The maze pages' one menu link leads a logged-out visitor here, so this is
 * where a new visitor has to be able to find the way to an account.
 */
class LoginTemplateTest extends Unit
{
    protected function _before(): void
    {
        $_SESSION = [\Security\CSRFProtectaroo::FIELD => 'token-for-template-tests'];
    }

    protected function _after(): void
    {
        unset($_SESSION);
    }

    private function loginPage(?bool $allow_registration): string
    {
        $page = new \View\Template(
            TestSettings::at(dirname(__DIR__, 2)),
            new \Security\CSRFProtectaroo(new \Mlaphp\Request()),
            admin_count: 0,
        );
        $page->setTemplate('login/index.tpl.php');
        $page->set('login_error', '');
        if ($allow_registration !== null) {
            $page->set('allow_registration', $allow_registration);
        }
        return $page->grabTheGoods();
    }

    public function testLoginPageOffersRegisterWhenOpen(): void
    {
        $html = $this->loginPage(true);

        $this->assertStringContainsString('<a href="/login/register.php">Register</a>', $html);
        $this->assertStringContainsString('name="pass"', $html);
    }

    public function testLoginPageHidesRegisterWhenClosed(): void
    {
        $this->assertStringNotContainsString('register.php', $this->loginPage(false));
    }

    public function testLoginPageHidesRegisterWhenNotTold(): void
    {
        $this->assertStringNotContainsString('register.php', $this->loginPage(null));
    }
}
