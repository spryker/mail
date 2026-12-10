<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\Mail\Business\Facade;

use Codeception\Test\Unit;
use Spryker\Shared\Mail\MailConstants;
use SprykerTest\Zed\Mail\MailBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Mail
 * @group Business
 * @group Facade
 * @group Facade
 * @group GetDefaultMailSenderFacadeTest
 * Add your own group annotations below this line
 */
class GetDefaultMailSenderFacadeTest extends Unit
{
    protected const string SENDER_EMAIL = 'shop@example.com';

    protected const string SENDER_NAME = 'Example Shop';

    protected MailBusinessTester $tester;

    public function testGetDefaultMailSenderReturnsTheConfiguredSender(): void
    {
        // Arrange
        $this->tester->setConfig(MailConstants::SENDER_EMAIL, static::SENDER_EMAIL);
        $this->tester->setConfig(MailConstants::SENDER_NAME, static::SENDER_NAME);

        // Act
        $mailSenderTransfer = $this->tester->getFacade()->getDefaultMailSender();

        // Assert
        $this->assertSame(static::SENDER_EMAIL, $mailSenderTransfer->getEmail());
        $this->assertSame(static::SENDER_NAME, $mailSenderTransfer->getName());
    }
}
