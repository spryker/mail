<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\Mail\Business\Model\Mailer;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\MailSenderTransfer;
use Generated\Shared\Transfer\MailTransfer;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Spryker\Zed\Mail\Business\Model\Mail\Builder\MailBuilder;
use Spryker\Zed\Mail\Business\Model\Mail\Builder\MailBuilderInterface;
use Spryker\Zed\Mail\Business\Model\Mail\MailTypeCollectionGetInterface;
use Spryker\Zed\Mail\Business\Model\Mailer\MailHandler;
use Spryker\Zed\Mail\Business\Model\Provider\MailProviderCollectionGetInterface;
use Spryker\Zed\Mail\Dependency\Plugin\MailProviderPluginInterface;
use Spryker\Zed\Mail\MailConfig;
use Spryker\Zed\MailExtension\Dependency\Plugin\MailSendStrategyPluginInterface;
use Spryker\Zed\MailExtension\Dependency\Plugin\MailTypeBuilderPluginInterface;
use Spryker\Zed\Messenger\Business\MessengerFacadeInterface;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Mail
 * @group Business
 * @group Model
 * @group Mailer
 * @group MailHandlerTest
 * Add your own group annotations below this line
 */
class MailHandlerTest extends Unit
{
    /**
     * @var string
     */
    protected const MAIL_TYPE = 'test mail type';

    protected const string SENDER_EMAIL_DEFAULT = 'sender@example.com';

    protected const string SENDER_EMAIL_BUILT = 'builder@example.com';

    public function testHandleMailWithUnregisteredMailTypeLogsErrorAndSetsFailedMailResponse(): void
    {
        // Arrange
        $loggerMock = $this->getLoggerMock();
        $loggerMock->expects($this->once())
            ->method('error')
            ->with($this->stringContains(static::MAIL_TYPE));

        $mailHandler = $this->getMailHandlerWithMockedLogger(
            $loggerMock,
            $this->getMailTypeCollectionWithoutMailMock(),
            $this->getMailConfigMock(),
        );
        $mailTransfer = $this->getMailTransfer();

        // Act
        $mailHandler->handleMail($mailTransfer);

        // Assert
        $this->assertNotNull($mailTransfer->getMailResponse());
        $this->assertFalse($mailTransfer->getMailResponse()->getIsSuccess());
    }

    public function testHandleMailSendsExactlyOnceWithSingleMatchingBuilderPlugin(): void
    {
        // Arrange
        $mailTypeBuilderPluginMock = $this->getMailTypeBuilderPluginMock();
        $mailTypeBuilderPluginMock->expects($this->once())->method('build')->willReturnArgument(0);

        $mailHandler = new MailHandler(
            $this->getMailBuilderMock(),
            $this->getMailTypeCollectionMock(),
            $this->getMailProviderCollectionWithSingleSendExpectationMock(),
            [$mailTypeBuilderPluginMock],
            $this->getMailConfigMock(),
            $this->getMessengerFacadeMock(),
        );

        // Act
        $mailHandler->handleMail($this->getMailTransfer());
    }

    public function testHandleMailSendsOnePerBuilderPluginWhenTwoBuilderPluginsShareTheSameName(): void
    {
        // Arrange
        $firstMailTypeBuilderPluginMock = $this->getMailTypeBuilderPluginMock();
        $firstMailTypeBuilderPluginMock->expects($this->once())->method('build')->willReturnArgument(0);

        $secondMailTypeBuilderPluginMock = $this->getMailTypeBuilderPluginMock();
        $secondMailTypeBuilderPluginMock->expects($this->once())->method('build')->willReturnArgument(0);

        $mailProviderPluginMock = $this->getMockBuilder(MailProviderPluginInterface::class)->getMock();
        $mailProviderPluginMock->expects($this->exactly(2))->method('sendMail');
        $mailProviderCollectionMock = $this->getMailProviderCollectionMock();
        $mailProviderCollectionMock->method('getProviderForMailType')->willReturn([$mailProviderPluginMock]);

        $mailHandler = new MailHandler(
            $this->getMailBuilderMock(),
            $this->getMailTypeCollectionMock(),
            $mailProviderCollectionMock,
            [$firstMailTypeBuilderPluginMock, $secondMailTypeBuilderPluginMock],
            $this->getMailConfigMock(),
            $this->getMessengerFacadeMock(),
        );

        // Act
        $mailHandler->handleMail($this->getMailTransfer());
    }

    public function testHandleMailSendsTheCallerMailThroughTheApplicableStrategyPluginWithoutTheBuilderPluginsAndTheProviders(): void
    {
        // Arrange
        $mailTypeBuilderPluginMock = $this->getMailTypeBuilderPluginMock();
        $mailTypeBuilderPluginMock->expects($this->never())->method('build');

        $mailSendStrategyPluginMock = $this->getMailSendStrategyPluginMock(true);
        $mailSendStrategyPluginMock->expects($this->once())->method('sendMail')->willReturnCallback(
            function (MailTransfer $mailTransfer): void {
                $this->assertNull($mailTransfer->getSubject());
            },
        );

        $mailProviderCollectionMock = $this->getMailProviderCollectionMock();
        $mailProviderCollectionMock->expects($this->never())->method('getProviderForMailType');

        $mailHandler = new MailHandler(
            $this->getMailBuilderMock(),
            $this->getMailTypeCollectionMock(),
            $mailProviderCollectionMock,
            [$mailTypeBuilderPluginMock],
            $this->getMailConfigMock(),
            $this->getMessengerFacadeMock(),
            [$mailSendStrategyPluginMock],
        );

        // Act
        $mailHandler->handleMail($this->getMailTransfer());
    }

    public function testHandleMailSendsThroughTheProvidersWhenNoStrategyPluginIsApplicable(): void
    {
        // Arrange
        $mailTypeBuilderPluginMock = $this->getMailTypeBuilderPluginMock();
        $mailTypeBuilderPluginMock->method('build')->willReturnArgument(0);

        $mailSendStrategyPluginMock = $this->getMailSendStrategyPluginMock(false);
        $mailSendStrategyPluginMock->expects($this->never())->method('sendMail');

        $mailHandler = new MailHandler(
            $this->getMailBuilderMock(),
            $this->getMailTypeCollectionMock(),
            $this->getMailProviderCollectionWithSingleSendExpectationMock(),
            [$mailTypeBuilderPluginMock],
            $this->getMailConfigMock(),
            $this->getMessengerFacadeMock(),
            [$mailSendStrategyPluginMock],
        );

        // Act
        $mailHandler->handleMail($this->getMailTransfer());
    }

    public function testHandleMailSendsAMailWithoutABuilderPluginThroughTheApplicableStrategyPluginWithoutADefaultSender(): void
    {
        // Arrange
        $mailSendStrategyPluginMock = $this->getMailSendStrategyPluginMock(true);
        $mailSendStrategyPluginMock->expects($this->once())->method('sendMail')->willReturnCallback(
            function (MailTransfer $mailTransfer): void {
                $this->assertNull($mailTransfer->getSender());
            },
        );

        $mailProviderCollectionMock = $this->getMailProviderCollectionMock();
        $mailProviderCollectionMock->expects($this->never())->method('getProviderForMailType');

        $mailHandler = new MailHandler(
            $this->getMailBuilderMock(),
            $this->getMailTypeCollectionWithoutMailMock(),
            $mailProviderCollectionMock,
            [],
            $this->getMailConfigMock(),
            $this->getMessengerFacadeMock(),
            [$mailSendStrategyPluginMock],
        );
        $mailTransfer = $this->getMailTransfer();

        // Act
        $mailHandler->handleMail($mailTransfer);

        // Assert
        $this->assertNull($mailTransfer->getMailResponse());
    }

    public function testHandleMailSetsTheDefaultSenderOnTheProviderPathWhenTheBuilderPluginSetNone(): void
    {
        // Arrange
        $mailTypeBuilderPluginMock = $this->getMailTypeBuilderPluginMock();
        $mailTypeBuilderPluginMock->method('build')->willReturnArgument(0);

        $mailHandler = new MailHandler(
            $this->getMailBuilderMock(),
            $this->getMailTypeCollectionMock(),
            $this->getMailProviderCollectionWithSingleSendExpectationMock(),
            [$mailTypeBuilderPluginMock],
            $this->getMailConfigMock(),
            $this->getMessengerFacadeMock(),
        );
        $mailTransfer = $this->getMailTransfer();

        // Act
        $mailHandler->handleMail($mailTransfer);

        // Assert
        $this->assertSame(static::SENDER_EMAIL_DEFAULT, $mailTransfer->getSenderOrFail()->getEmail());
    }

    public function testHandleMailKeepsTheSenderTheBuilderPluginSetOnTheProviderPath(): void
    {
        // Arrange
        $mailTypeBuilderPluginMock = $this->getMailTypeBuilderPluginMock();
        $mailTypeBuilderPluginMock->method('build')->willReturnCallback(
            static fn (MailTransfer $mailTransfer): MailTransfer => $mailTransfer->setSender((new MailSenderTransfer())->setEmail(static::SENDER_EMAIL_BUILT)),
        );

        $mailHandler = new MailHandler(
            $this->getMailBuilderMock(),
            $this->getMailTypeCollectionMock(),
            $this->getMailProviderCollectionWithSingleSendExpectationMock(),
            [$mailTypeBuilderPluginMock],
            $this->getMailConfigMock(),
            $this->getMessengerFacadeMock(),
        );
        $mailTransfer = $this->getMailTransfer();

        // Act
        $mailHandler->handleMail($mailTransfer);

        // Assert
        $this->assertSame(static::SENDER_EMAIL_BUILT, $mailTransfer->getSenderOrFail()->getEmail());
    }

    public function testHandleMailLogsAnErrorAndSetsAFailedResponseWhenTheStrategyPluginThrows(): void
    {
        // Arrange
        $mailTypeBuilderPluginMock = $this->getMailTypeBuilderPluginMock();
        $mailTypeBuilderPluginMock->method('build')->willReturnArgument(0);

        $mailSendStrategyPluginMock = $this->getMailSendStrategyPluginMock(true);
        $mailSendStrategyPluginMock->method('sendMail')->willThrowException(new RuntimeException('SMTP is down'));

        $loggerMock = $this->getLoggerMock();
        $loggerMock->expects($this->once())->method('error')->with($this->stringContains('SMTP is down'));

        $mailHandler = $this->getMockBuilder(MailHandler::class)
            ->onlyMethods(['getLogger', 'isMessengerNotificationEnabled'])
            ->setConstructorArgs([
                $this->getMailBuilderMock(),
                $this->getMailTypeCollectionMock(),
                $this->getMailProviderCollectionMock(),
                [$mailTypeBuilderPluginMock],
                $this->getMailConfigMock(),
                $this->getMessengerFacadeMock(),
                [$mailSendStrategyPluginMock],
            ])
            ->getMock();
        $mailHandler->method('getLogger')->willReturn($loggerMock);
        $mailHandler->method('isMessengerNotificationEnabled')->willReturn(false);
        $mailTransfer = $this->getMailTransfer();

        // Act
        $mailHandler->handleMail($mailTransfer);

        // Assert
        $this->assertFalse($mailTransfer->getMailResponseOrFail()->getIsSuccess());
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\MailExtension\Dependency\Plugin\MailSendStrategyPluginInterface
     */
    protected function getMailSendStrategyPluginMock(bool $isApplicable): MailSendStrategyPluginInterface
    {
        $mailSendStrategyPluginMock = $this->getMockBuilder(MailSendStrategyPluginInterface::class)->getMock();
        $mailSendStrategyPluginMock->method('isApplicable')->willReturn($isApplicable);

        return $mailSendStrategyPluginMock;
    }

    protected function getMailHandlerWithMockedLogger(
        LoggerInterface $loggerMock,
        MailTypeCollectionGetInterface $mailTypeCollectionMock,
        MailConfig $mailConfigMock
    ): MailHandler {
        $mailHandlerMock = $this->getMockBuilder(MailHandler::class)
            ->onlyMethods(['getLogger'])
            ->setConstructorArgs([
                $this->getMailBuilderMock(),
                $mailTypeCollectionMock,
                $this->getMailProviderCollectionMock(),
                [],
                $mailConfigMock,
                $this->getMessengerFacadeMock(),
            ])
            ->getMock();

        $mailHandlerMock->method('getLogger')->willReturn($loggerMock);

        return $mailHandlerMock;
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject|\Psr\Log\LoggerInterface
     */
    protected function getLoggerMock(): LoggerInterface
    {
        return $this->getMockBuilder(LoggerInterface::class)->getMock();
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\MailExtension\Dependency\Plugin\MailTypeBuilderPluginInterface
     */
    protected function getMailTypeBuilderPluginMock(): MailTypeBuilderPluginInterface
    {
        $mailTypeBuilderPluginMock = $this->getMockBuilder(MailTypeBuilderPluginInterface::class)->getMock();
        $mailTypeBuilderPluginMock->method('getName')->willReturn(static::MAIL_TYPE);

        return $mailTypeBuilderPluginMock;
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\Mail\Business\Model\Mail\MailTypeCollectionGetInterface
     */
    protected function getMailTypeCollectionMock(): MailTypeCollectionGetInterface
    {
        return $this->getMockBuilder(MailTypeCollectionGetInterface::class)->getMock();
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\Mail\Business\Model\Mail\MailTypeCollectionGetInterface
     */
    protected function getMailTypeCollectionWithoutMailMock(): MailTypeCollectionGetInterface
    {
        $mailTypeCollectionMock = $this->getMailTypeCollectionMock();
        $mailTypeCollectionMock->method('has')->willReturn(false);

        return $mailTypeCollectionMock;
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\Mail\Business\Model\Provider\MailProviderCollectionGetInterface
     */
    protected function getMailProviderCollectionMock(): MailProviderCollectionGetInterface
    {
        return $this->getMockBuilder(MailProviderCollectionGetInterface::class)->getMock();
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\Mail\Business\Model\Provider\MailProviderCollectionGetInterface
     */
    protected function getMailProviderCollectionWithSingleSendExpectationMock(): MailProviderCollectionGetInterface
    {
        $mailProviderPluginMock = $this->getMockBuilder(MailProviderPluginInterface::class)->getMock();
        $mailProviderPluginMock->expects($this->once())->method('sendMail');

        $mailProviderCollectionMock = $this->getMailProviderCollectionMock();
        $mailProviderCollectionMock->expects($this->once())
            ->method('getProviderForMailType')
            ->willReturn([$mailProviderPluginMock]);

        return $mailProviderCollectionMock;
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\Mail\MailConfig
     */
    protected function getMailConfigMock(): MailConfig
    {
        $mailConfigMock = $this->getMockBuilder(MailConfig::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getSenderEmail', 'getSenderName'])
            ->getMock();

        $mailConfigMock->method('getSenderEmail')->willReturn(static::SENDER_EMAIL_DEFAULT);
        $mailConfigMock->method('getSenderName')->willReturn('Sender');

        return $mailConfigMock;
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\Mail\Business\Model\Mail\Builder\MailBuilderInterface
     */
    protected function getMailBuilderMock(): MailBuilderInterface
    {
        return $this->getMockBuilder(MailBuilder::class)->disableOriginalConstructor()->getMock();
    }

    protected function getMailTransfer(): MailTransfer
    {
        return (new MailTransfer())->setType(static::MAIL_TYPE);
    }

    protected function getMessengerFacadeMock(): MessengerFacadeInterface
    {
        return $this->getMockBuilder(MessengerFacadeInterface::class)->getMock();
    }
}
