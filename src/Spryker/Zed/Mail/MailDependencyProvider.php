<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\Mail;

use Spryker\Shared\Kernel\ContainerInterface;
use Spryker\Zed\Glossary\Communication\Plugin\TwigTranslatorPlugin;
use Spryker\Zed\Kernel\AbstractBundleDependencyProvider;
use Spryker\Zed\Kernel\Communication\Plugin\Pimple;
use Spryker\Zed\Kernel\Container;
use Spryker\Zed\Mail\Business\Exception\SwiftMailerRemovedException;
use Spryker\Zed\Mail\Business\Model\Mail\MailTypeCollection;
use Spryker\Zed\Mail\Business\Model\Provider\MailProviderCollection;
use Spryker\Zed\Mail\Dependency\Facade\MailToGlossaryBridge;
use Spryker\Zed\Mail\Dependency\Facade\MailToLocaleFacadeBridge;
use Spryker\Zed\Mail\Dependency\Renderer\MailToRendererBridge;

/**
 * @method \Spryker\Zed\Mail\MailConfig getConfig()
 */
class MailDependencyProvider extends AbstractBundleDependencyProvider
{
    /**
     * @var string
     */
    public const MAIL_PROVIDER_COLLECTION = 'mail provider collection';

    /**
     * @deprecated Use {@link \Spryker\Zed\Mail\MailDependencyProvider::PLUGINS_MAIL_TYPE_BUILDER} instead.
     *
     * @var string
     */
    public const MAIL_TYPE_COLLECTION = 'mail collection';

    /**
     * @var string
     */
    public const FACADE_GLOSSARY = 'glossary facade';

    /**
     * @var string
     */
    public const FACADE_LOCALE = 'FACADE_LOCALE';

    /**
     * @var string
     */
    public const RENDERER = 'twig';

    /**
     * @deprecated Will be removed without replacement.
     *
     * @var string
     */
    public const MAILER = 'mailer';

    /**
     * @deprecated Will be removed without replacement.
     *
     * @var string
     */
    protected const SWIFT_MAILER = 'SWIFT_MAILER';

    /**
     * @uses \Spryker\Zed\Twig\Communication\Plugin\Application\TwigApplicationPlugin::SERVICE_TWIG
     *
     * @var string
     */
    public const SERVICE_TWIG = 'twig';

    /**
     * @var string
     */
    public const PLUGINS_MAIL_TYPE_BUILDER = 'PLUGINS_MAIL_TYPE_BUILDER';

    public const string PLUGINS_MAIL_SEND_STRATEGY = 'PLUGINS_MAIL_SEND_STRATEGY';

    public const string FACADE_MESSENGER = 'FACADE_MESSENGER';

    /**
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return \Spryker\Zed\Kernel\Container
     */
    public function provideBusinessLayerDependencies(Container $container)
    {
        $container = $this->addMailProviderCollection($container);
        $container = $this->addMailCollection($container);
        $container = $this->addGlossaryFacade($container);
        $container = $this->addRenderer($container);
        $container = $this->addSwiftMailer($container);
        $container = $this->addMailer($container);
        $container = $this->addLocaleFacade($container);
        $container = $this->addMailTypeBuilderPlugins($container);
        $container = $this->addMailSendStrategyPlugins($container);
        $container = $this->addMessengerFacade($container);

        return $container;
    }

    /**
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return \Spryker\Zed\Kernel\Container
     */
    protected function addMailProviderCollection(Container $container)
    {
        $container->set(static::MAIL_PROVIDER_COLLECTION, function () {
            $mailProviderCollection = $this->getMailProviderCollection();

            return $mailProviderCollection;
        });

        return $container;
    }

    /**
     * @return \Spryker\Zed\Mail\Business\Model\Provider\MailProviderCollectionAddInterface
     */
    protected function getMailProviderCollection()
    {
        return new MailProviderCollection();
    }

    /**
     * @deprecated Use {@link \Spryker\Zed\Mail\MailDependencyProvider::addMailTypeBuilderPlugins()} instead.
     *
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return \Spryker\Zed\Kernel\Container
     */
    protected function addMailCollection(Container $container)
    {
        $container->set(static::MAIL_TYPE_COLLECTION, function () {
            $mailCollection = $this->getMailCollection();

            return $mailCollection;
        });

        return $container;
    }

    /**
     * @deprecated Use {@link \Spryker\Zed\Mail\MailDependencyProvider::getMailTypeBuilderPlugins()} instead.
     *
     * @return \Spryker\Zed\Mail\Business\Model\Mail\MailTypeCollectionAddInterface
     */
    protected function getMailCollection()
    {
        return new MailTypeCollection();
    }

    /**
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return \Spryker\Zed\Kernel\Container
     */
    protected function addGlossaryFacade(Container $container)
    {
        $container->set(static::FACADE_GLOSSARY, function (Container $container) {
            $mailToGlossaryBridge = new MailToGlossaryBridge($container->getLocator()->glossary()->facade());

            return $mailToGlossaryBridge;
        });

        return $container;
    }

    /**
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return \Spryker\Zed\Kernel\Container
     */
    protected function addRenderer(Container $container)
    {
        $container->set(static::RENDERER, function (ContainerInterface $container) {
            $twig = $container->getApplicationService(static::SERVICE_TWIG);
            if (!$twig->hasExtension(TwigTranslatorPlugin::class)) {
                $translator = new TwigTranslatorPlugin();
                $twig->addExtension($translator);
            }
            $rendererBridge = new MailToRendererBridge($twig);

            return $rendererBridge;
        });

        return $container;
    }

    /**
     * @deprecated Will be removed without replacement.
     *
     * @return \Twig\Environment
     */
    protected function getTwigEnvironment()
    {
        $pimplePlugin = new Pimple();
        $twig = $pimplePlugin->getApplication()['twig'];

        return $twig;
    }

    /**
     * @deprecated Will be removed without replacement.
     *
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return \Spryker\Zed\Kernel\Container
     */
    protected function addSwiftMailer(Container $container): Container
    {
        $container->set(static::SWIFT_MAILER, function () {
            throw SwiftMailerRemovedException::forMember(static::class . '::addSwiftMailer()');
        });

        return $container;
    }

    /**
     * @deprecated Will be removed without replacement.
     *
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return \Spryker\Zed\Kernel\Container
     */
    protected function addMailer(Container $container)
    {
        $container->set(static::MAILER, $container->factory(function (Container $container) {
            throw SwiftMailerRemovedException::forMember(static::class . '::addMailer()');
        }));

        return $container;
    }

    protected function addLocaleFacade(Container $container): Container
    {
        $container->set(static::FACADE_LOCALE, function (Container $container) {
            return new MailToLocaleFacadeBridge(
                $container->getLocator()->locale()->facade(),
            );
        });

        return $container;
    }

    protected function addMailTypeBuilderPlugins(Container $container): Container
    {
        $container->set(static::PLUGINS_MAIL_TYPE_BUILDER, function () {
            return $this->getMailTypeBuilderPlugins();
        });

        return $container;
    }

    protected function addMailSendStrategyPlugins(Container $container): Container
    {
        $container->set(static::PLUGINS_MAIL_SEND_STRATEGY, function () {
            return $this->getMailSendStrategyPlugins();
        });

        return $container;
    }

    /**
     * @api
     *
     * @return array<\Spryker\Zed\MailExtension\Dependency\Plugin\MailTypeBuilderPluginInterface>
     */
    protected function getMailTypeBuilderPlugins(): array
    {
        return [];
    }

    /**
     * @api
     *
     * @return array<\Spryker\Zed\MailExtension\Dependency\Plugin\MailSendStrategyPluginInterface>
     */
    protected function getMailSendStrategyPlugins(): array
    {
        return [];
    }

    protected function addMessengerFacade(Container $container): Container
    {
        $container->set(static::FACADE_MESSENGER, function (Container $container) {
            return $container->getLocator()->messenger()->facade();
        });

        return $container;
    }
}
