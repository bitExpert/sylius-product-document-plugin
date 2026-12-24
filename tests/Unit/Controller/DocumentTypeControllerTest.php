<?php

/*
 * This file is part of the Sylius Product Document package.
 *
 * (c) bitExpert AG
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
declare(strict_types=1);

namespace Tests\BitExpert\SyliusProductDocumentPlugin\Unit\Controller;

use BitExpert\SyliusProductDocumentPlugin\Controller\DocumentTypeController;
use BitExpert\SyliusProductDocumentPlugin\Entity\DocumentType;
use Doctrine\Persistence\ObjectManager;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sylius\Bundle\ResourceBundle\Controller\AuthorizationCheckerInterface;
use Sylius\Bundle\ResourceBundle\Controller\EventDispatcherInterface;
use Sylius\Bundle\ResourceBundle\Controller\FlashHelperInterface;
use Sylius\Bundle\ResourceBundle\Controller\NewResourceFactoryInterface;
use Sylius\Bundle\ResourceBundle\Controller\RedirectHandlerInterface;
use Sylius\Bundle\ResourceBundle\Controller\RequestConfiguration;
use Sylius\Bundle\ResourceBundle\Controller\RequestConfigurationFactoryInterface;
use Sylius\Bundle\ResourceBundle\Controller\ResourceDeleteHandlerInterface;
use Sylius\Bundle\ResourceBundle\Controller\ResourceFormFactoryInterface;
use Sylius\Bundle\ResourceBundle\Controller\ResourcesCollectionProviderInterface;
use Sylius\Bundle\ResourceBundle\Controller\ResourceUpdateHandlerInterface;
use Sylius\Bundle\ResourceBundle\Controller\SingleResourceProviderInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;
use Sylius\Resource\Factory\FactoryInterface;
use Sylius\Resource\Metadata\MetadataInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class DocumentTypeControllerTest extends TestCase
{
    #[Test]
    public function itUpdatesThePositionsOfAllDocumentTypes(): void
    {
        $first = new DocumentType();
        $second = new DocumentType();

        $manager = $this->createMock(ObjectManager::class);
        $manager->expects(self::once())->method('flush');

        $controller = $this->createController([1 => $first, 2 => $second], $manager);
        $response = $controller->updatePositionsAction($this->createRequest([
            ['id' => 1, 'position' => '3'],
            ['id' => 2, 'position' => 1],
        ]));

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame(3, $first->getPosition());
        self::assertSame(1, $second->getPosition());
    }

    #[Test]
    public function itRespondsWithNotFoundAndChangesNothingWhenADocumentTypeIsUnknown(): void
    {
        $first = new DocumentType();

        $manager = $this->createMock(ObjectManager::class);
        $manager->expects(self::never())->method('flush');

        $controller = $this->createController([1 => $first], $manager);

        try {
            $controller->updatePositionsAction($this->createRequest([
                ['id' => 1, 'position' => 5],
                ['id' => 999, 'position' => 2],
            ]));
            self::fail('Expected a NotFoundHttpException.');
        } catch (NotFoundHttpException $exception) {
            self::assertSame('Document type with id "999" not found.', $exception->getMessage());
        }

        self::assertSame(0, $first->getPosition());
    }

    /** @return iterable<string, array{int|string}> */
    public static function invalidPositionProvider(): iterable
    {
        yield 'negative integer' => [-1];
        yield 'negative string' => ['-2'];
        yield 'not numeric' => ['abc'];
    }

    #[Test]
    #[DataProvider('invalidPositionProvider')]
    public function itRejectsInvalidPositionsAndChangesNothing(int|string $position): void
    {
        $first = new DocumentType();
        $second = new DocumentType();

        $manager = $this->createMock(ObjectManager::class);
        $manager->expects(self::never())->method('flush');

        $controller = $this->createController([1 => $first, 2 => $second], $manager);

        try {
            $controller->updatePositionsAction($this->createRequest([
                ['id' => 1, 'position' => 5],
                ['id' => 2, 'position' => $position],
            ]));
            self::fail('Expected an HttpException.');
        } catch (HttpException $exception) {
            self::assertSame(Response::HTTP_NOT_ACCEPTABLE, $exception->getStatusCode());
            self::assertSame(sprintf('Position "%s" is invalid.', $position), $exception->getMessage());
        }

        self::assertSame(0, $first->getPosition());
        self::assertSame(0, $second->getPosition());
    }

    /** @param list<array{id: int, position: int|string}> $documentTypes */
    private function createRequest(array $documentTypes): Request
    {
        return Request::create(
            '/admin/document-types/update-positions',
            'PUT',
            content: json_encode(['documentTypes' => $documentTypes], \JSON_THROW_ON_ERROR),
        );
    }

    /** @param array<int, DocumentType> $documentTypes */
    private function createController(array $documentTypes, ObjectManager $manager): DocumentTypeController
    {
        $repository = $this->createStub(RepositoryInterface::class);
        $repository->method('find')->willReturnCallback(
            static fn (int $id): ?DocumentType => $documentTypes[$id] ?? null,
        );

        $configuration = $this->createStub(RequestConfiguration::class);
        $configuration->method('hasPermission')->willReturn(false);
        $configuration->method('isCsrfProtectionEnabled')->willReturn(false);

        $configurationFactory = $this->createStub(RequestConfigurationFactoryInterface::class);
        $configurationFactory->method('create')->willReturn($configuration);

        return new DocumentTypeController(
            $this->createStub(MetadataInterface::class),
            $configurationFactory,
            null,
            $repository,
            $this->createStub(FactoryInterface::class),
            $this->createStub(NewResourceFactoryInterface::class),
            $manager,
            $this->createStub(SingleResourceProviderInterface::class),
            $this->createStub(ResourcesCollectionProviderInterface::class),
            $this->createStub(ResourceFormFactoryInterface::class),
            $this->createStub(RedirectHandlerInterface::class),
            $this->createStub(FlashHelperInterface::class),
            $this->createStub(AuthorizationCheckerInterface::class),
            $this->createStub(EventDispatcherInterface::class),
            null,
            $this->createStub(ResourceUpdateHandlerInterface::class),
            $this->createStub(ResourceDeleteHandlerInterface::class),
        );
    }
}
