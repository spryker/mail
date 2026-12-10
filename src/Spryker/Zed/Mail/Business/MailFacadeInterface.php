<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\Mail\Business;

use Generated\Shared\Transfer\MailSenderTransfer;
use Generated\Shared\Transfer\MailTransfer;

interface MailFacadeInterface
{
    /**
     * Specification:
     * - Prepares the mail before send
     * - Hands the mail as the caller passed it to the first applicable {@link \Spryker\Zed\MailExtension\Dependency\Plugin\MailSendStrategyPluginInterface}.
     * - Does not execute the mail type builder plugins and the mail provider plugins for a mail a strategy plugin sends.
     * - Builds the needed MailTransfer by given MailType specification when no strategy plugin is applicable.
     * - Executes {@link Spryker\Zed\MailExtension\Dependency\Plugin\MailTypeBuilderPluginInterface} plugin stack when no strategy plugin is applicable.
     *
     * @api
     *
     * @param \Generated\Shared\Transfer\MailTransfer $mailTransfer
     *
     * @return void
     */
    public function handleMail(MailTransfer $mailTransfer);

    /**
     * Specification:
     * - Sends the mail.
     *
     * @api
     *
     * @deprecated Use {@link \Spryker\Zed\SymfonyMailer\Business\SymfonyMailerFacadeInterface::send()} instead.
     *
     * @param \Generated\Shared\Transfer\MailTransfer $mailTransfer
     *
     * @return void
     */
    public function sendMail(MailTransfer $mailTransfer);

    /**
     * Specification:
     * - Returns the default sender of the application, read from `MailConstants::SENDER_EMAIL` and `MailConstants::SENDER_NAME`.
     * - {@link \Spryker\Zed\MailExtension\Dependency\Plugin\MailSendStrategyPluginInterface} plugins use it for a mail whose builder plugin or caller set no sender.
     *
     * @api
     */
    public function getDefaultMailSender(): MailSenderTransfer;
}
