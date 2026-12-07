<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Doctrine\DBAL\Connection;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

final class PublicSiteSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private Connection $connection,
        private string $russianViewSchema,
        private string $englishSourceSchema
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['selectReadModel', 18]];
    }

    public function selectReadModel(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if (!in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            throw new MethodNotAllowedHttpException(['GET', 'HEAD']);
        }

        if (preg_match('~^/(?:admin|epigraphy/(?:login|logout))(?:/|$)~', rawurldecode($request->getPathInfo()))) {
            throw new NotFoundHttpException();
        }

        $schema = $request->getLocale() === 'en' ? $this->englishSourceSchema : $this->russianViewSchema;
        $identifier = $this->connection->getDatabasePlatform()->quoteSingleIdentifier($schema);
        $this->connection->executeStatement('SET SESSION TRANSACTION READ ONLY');
        $this->connection->executeStatement('USE '.$identifier);
    }
}
