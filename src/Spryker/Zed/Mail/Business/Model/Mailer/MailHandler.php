<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\Mail\Business\Model\Mailer;

use Generated\Shared\Transfer\MailResponseTransfer;
use Generated\Shared\Transfer\MailSenderTransfer;
use Generated\Shared\Transfer\MailTransfer;
use Generated\Shared\Transfer\MessageTransfer;
use Spryker\Shared\Log\LoggerTrait;
use Spryker\Zed\Mail\Business\Model\Mail\Builder\MailBuilderInterface;
use Spryker\Zed\Mail\Business\Model\Mail\MailTypeCollectionGetInterface;
use Spryker\Zed\Mail\Business\Model\Provider\MailProviderCollectionGetInterface;
use Spryker\Zed\Mail\MailConfig;
use Spryker\Zed\MailExtension\Dependency\Plugin\MailSendStrategyPluginInterface;
use Spryker\Zed\Messenger\Business\MessengerFacadeInterface;
use Throwable;

class MailHandler implements MailHandlerInterface
{
    use LoggerTrait;

    protected const string LOG_MESSAGE_MAIL_SEND_FAILED = 'Email sending failed. Error code: %s. Mail type: %s. Sender: %s. Recipients: %s. Exception: %s';

    protected const string GLOSSARY_KEY_MAIL_SEND_FAILED = 'mail.error.send_failed';

    protected const string LOG_MESSAGE_MAIL_TYPE_NOT_REGISTERED = 'Mail type "%s" is not registered. The mail was not sent.';

    /**
     * @var \Spryker\Zed\Mail\Business\Model\Mail\Builder\MailBuilderInterface
     */
    protected $mailBuilder;

    /**
     * @var \Spryker\Zed\Mail\Business\Model\Provider\MailProviderCollectionGetInterface
     */
    protected $mailProviderCollection;

    /**
     * @deprecated Use {@link \Spryker\Zed\Mail\Business\Model\Mailer\MailHandler::$mailTypeBuilderPlugins} instead.
     *
     * @var \Spryker\Zed\Mail\Business\Model\Mail\MailTypeCollectionGetInterface
     */
    protected $mailTypeCollection;

    /**
     * @var array<\Spryker\Zed\MailExtension\Dependency\Plugin\MailTypeBuilderPluginInterface>
     */
    protected $mailTypeBuilderPlugins = [];

    /**
     * @var \Spryker\Zed\Mail\MailConfig
     */
    protected $config;

    protected MessengerFacadeInterface $messengerFacade;

    /**
     * @var array<\Spryker\Zed\MailExtension\Dependency\Plugin\MailSendStrategyPluginInterface>
     */
    protected array $mailSendStrategyPlugins;

    /**
     * @param \Spryker\Zed\Mail\Business\Model\Mail\Builder\MailBuilderInterface $mailBuilder
     * @param \Spryker\Zed\Mail\Business\Model\Mail\MailTypeCollectionGetInterface $mailCollection
     * @param \Spryker\Zed\Mail\Business\Model\Provider\MailProviderCollectionGetInterface $mailProviderCollection
     * @param array<\Spryker\Zed\MailExtension\Dependency\Plugin\MailTypeBuilderPluginInterface> $mailTypeBuilderPlugins
     * @param \Spryker\Zed\Mail\MailConfig $config
     * @param array<\Spryker\Zed\MailExtension\Dependency\Plugin\MailSendStrategyPluginInterface> $mailSendStrategyPlugins
     */
    public function __construct(
        MailBuilderInterface $mailBuilder,
        MailTypeCollectionGetInterface $mailCollection,
        MailProviderCollectionGetInterface $mailProviderCollection,
        array $mailTypeBuilderPlugins,
        MailConfig $config,
        MessengerFacadeInterface $messengerFacade,
        array $mailSendStrategyPlugins = [],
    ) {
        $this->mailBuilder = $mailBuilder;
        $this->mailTypeCollection = $mailCollection;
        $this->mailProviderCollection = $mailProviderCollection;
        $this->mailTypeBuilderPlugins = $mailTypeBuilderPlugins;
        $this->config = $config;
        $this->messengerFacade = $messengerFacade;
        $this->mailSendStrategyPlugins = $mailSendStrategyPlugins;
    }

    /**
     * @param \Generated\Shared\Transfer\MailTransfer $mailTransfer
     *
     * @return void
     */
    public function handleMail(MailTransfer $mailTransfer)
    {
        $mailSendStrategyPlugin = $this->findMailSendStrategyPlugin($mailTransfer);
        if ($mailSendStrategyPlugin !== null) {
            $this->sendMailWithStrategyPlugin($mailTransfer, $mailSendStrategyPlugin);

            return;
        }

        $isMailTypeBuilderPluginExisted = false;

        foreach ($this->mailTypeBuilderPlugins as $mailTypeBuilderPlugin) {
            if ($mailTypeBuilderPlugin->getName() !== $this->getMailTypeNameFromTransfer($mailTransfer)) {
                continue;
            }

            $isMailTypeBuilderPluginExisted = true;
            $mailTransfer = $mailTypeBuilderPlugin->build($mailTransfer);
            $this->sendMail($mailTransfer);
        }

        if ($isMailTypeBuilderPluginExisted === false) {
            $this->handleByMailTypePlugin($mailTransfer);
        }
    }

    protected function setDefaultSender(MailTransfer $mailTransfer): MailTransfer
    {
        if ($mailTransfer->getSender() !== null) {
            return $mailTransfer;
        }

        return $mailTransfer->setSender($this->getDefaultMailSender());
    }

    public function getDefaultMailSender(): MailSenderTransfer
    {
        return (new MailSenderTransfer())
            ->setEmail($this->config->getSenderEmail())
            ->setName($this->config->getSenderName());
    }

    /**
     * @deprecated Will be removed in the next major. Exists for BC-reason only.
     *
     * @param \Generated\Shared\Transfer\MailTransfer $mailTransfer
     *
     * @return void
     */
    protected function handleByMailTypePlugin(MailTransfer $mailTransfer): void
    {
        if (!$this->mailTypeCollection->has($this->getMailTypeNameFromTransfer($mailTransfer))) {
            $this->handleNotRegisteredMailType($mailTransfer);

            return;
        }

        $mailTransfer = $this->buildMail($mailTransfer);
        $this->sendMail($mailTransfer);
    }

    protected function handleNotRegisteredMailType(MailTransfer $mailTransfer): void
    {
        $this->getLogger()->error(sprintf(static::LOG_MESSAGE_MAIL_TYPE_NOT_REGISTERED, $this->getMailTypeNameFromTransfer($mailTransfer)));

        $mailTransfer->setMailResponse(
            (new MailResponseTransfer())->setIsSuccess(false),
        );
    }

    /**
     * @param \Generated\Shared\Transfer\MailTransfer $mailTransfer
     *
     * @return \Generated\Shared\Transfer\MailTransfer
     */
    protected function buildMail(MailTransfer $mailTransfer)
    {
        $this->mailBuilder->setMailTransfer($mailTransfer);

        $mailType = $this->getMailByType($mailTransfer);
        $mailType->build($this->mailBuilder);

        return $this->mailBuilder->build();
    }

    /**
     * @param \Generated\Shared\Transfer\MailTransfer $mailTransfer
     *
     * @return \Spryker\Zed\Mail\Dependency\Plugin\MailTypePluginInterface
     */
    protected function getMailByType(MailTransfer $mailTransfer)
    {
        $mailTypeName = $this->getMailTypeNameFromTransfer($mailTransfer);

        $mailType = $this->mailTypeCollection->get($mailTypeName);

        return $mailType;
    }

    /**
     * @param \Generated\Shared\Transfer\MailTransfer $mailTransfer
     *
     * @return void
     */
    protected function sendMail(MailTransfer $mailTransfer)
    {
        $mailTransfer = $this->setDefaultSender($mailTransfer);
        $mailProviders = $this->getMailProviderByMailType($mailTransfer);

        foreach ($mailProviders as $provider) {
            try {
                $provider->sendMail($mailTransfer);
            } catch (Throwable $throwable) {
                $this->handleMailSendFailure($mailTransfer, $throwable);
            }
        }
    }

    protected function findMailSendStrategyPlugin(MailTransfer $mailTransfer): ?MailSendStrategyPluginInterface
    {
        foreach ($this->mailSendStrategyPlugins as $mailSendStrategyPlugin) {
            if ($mailSendStrategyPlugin->isApplicable($mailTransfer)) {
                return $mailSendStrategyPlugin;
            }
        }

        return null;
    }

    protected function sendMailWithStrategyPlugin(
        MailTransfer $mailTransfer,
        MailSendStrategyPluginInterface $mailSendStrategyPlugin
    ): void {
        try {
            $mailSendStrategyPlugin->sendMail($mailTransfer);
        } catch (Throwable $throwable) {
            $this->handleMailSendFailure($mailTransfer, $throwable);
        }
    }

    /**
     * @return array<string>
     */
    protected function getRecipientEmails(MailTransfer $mailTransfer): array
    {
        $recipientEmails = [];
        foreach ($mailTransfer->getRecipients() as $recipientTransfer) {
            $recipientEmails[] = $recipientTransfer->getEmail() ?? '';
        }

        return $recipientEmails;
    }

    protected function handleMailSendFailure(MailTransfer $mailTransfer, Throwable $throwable): void
    {
        $recipientEmails = $this->getRecipientEmails($mailTransfer);

        $this->getLogger()->error(sprintf(
            static::LOG_MESSAGE_MAIL_SEND_FAILED,
            $throwable->getCode(),
            $mailTransfer->getType() ?? '',
            $mailTransfer->getSender() ? $mailTransfer->getSender()->getEmail() ?? '' : '',
            implode(', ', $recipientEmails),
            $throwable->getMessage(),
        ));

        $mailTransfer->setMailResponse(
            (new MailResponseTransfer())->setIsSuccess(false),
        );

        if (!$this->isMessengerNotificationEnabled()) {
            return;
        }

        $this->messengerFacade->addErrorMessage(
            (new MessageTransfer())
                ->setValue(static::GLOSSARY_KEY_MAIL_SEND_FAILED)
                ->setParameters(['%errorCode%' => $throwable->getCode()]),
        );
    }

    protected function isMessengerNotificationEnabled(): bool
    {
        return PHP_SAPI !== 'cli';
    }

    /**
     * @param \Generated\Shared\Transfer\MailTransfer $mailTransfer
     *
     * @return array<\Spryker\Zed\MailExtension\Dependency\Plugin\MailProviderPluginInterface>
     */
    protected function getMailProviderByMailType(MailTransfer $mailTransfer)
    {
        $mailTypeName = $this->getMailTypeNameFromTransfer($mailTransfer);

        $mailProviders = $this->mailProviderCollection->getProviderForMailType($mailTypeName);

        return $mailProviders;
    }

    /**
     * @param \Generated\Shared\Transfer\MailTransfer $mailTransfer
     *
     * @return string
     */
    protected function getMailTypeNameFromTransfer(MailTransfer $mailTransfer)
    {
        $mailTypeName = (string)$mailTransfer->requireType()->getType();

        return $mailTypeName;
    }
}
