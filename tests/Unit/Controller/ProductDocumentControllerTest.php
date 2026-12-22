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

use BitExpert\SyliusProductDocumentPlugin\Controller\ProductDocumentController;
use BitExpert\SyliusProductDocumentPlugin\Entity\DocumentVisibility;
use BitExpert\SyliusProductDocumentPlugin\Entity\ProductDocument;
use BitExpert\SyliusProductDocumentPlugin\Uploader\UploaderInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Model\Channel;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\Product;
use Sylius\Component\Resource\Repository\RepositoryInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Core\User\UserInterface;

final class ProductDocumentControllerTest extends TestCase
{
    /** @return iterable<string, array{string, string, string}> */
    public static function documentProvider(): iterable
    {
        yield 'pdf is shown inline' => ['ab/cd/ef.pdf', 'application/pdf', 'inline; filename=ef.pdf'];
        yield 'png is shown inline' => ['ab/cd/ef.png', 'image/png', 'inline; filename=ef.png'];
        yield 'jpg is shown inline' => ['ab/cd/ef.jpg', 'image/jpeg', 'inline; filename=ef.jpg'];
        yield 'upper case extension' => ['ab/cd/ef.PDF', 'application/pdf', 'inline; filename=ef.PDF'];
        yield 'docx is downloaded' => [
            'ab/cd/ef.docx',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'attachment; filename=ef.docx',
        ];
        yield 'svg is downloaded' => ['ab/cd/ef.svg', 'image/svg+xml', 'attachment; filename=ef.svg'];
        yield 'html is downloaded' => ['ab/cd/ef.html', 'text/html', 'attachment; filename=ef.html'];
        yield 'missing extension' => ['ab/cd/ef', 'application/octet-stream', 'attachment; filename=ef'];
        yield 'unknown extension' => ['ab/cd/ef.unknownext', 'application/octet-stream', 'attachment; filename=ef.unknownext'];
    }

    #[Test]
    #[DataProvider('documentProvider')]
    public function itSendsContentTypeAndDispositionMatchingTheFile(
        string $path,
        string $expectedContentType,
        string $expectedDisposition,
    ): void {
        $response = $this->createController($path)->adminDownloadAction(new Request(), 1);

        self::assertSame($expectedContentType, $response->headers->get('Content-Type'));
        self::assertSame($expectedDisposition, $response->headers->get('Content-Disposition'));
        self::assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        self::assertSame('content', $response->getContent());
    }

    #[Test]
    public function itForcesDownloadWhenRequested(): void
    {
        $response = $this->createController('ab/cd/ef.pdf')->adminDownloadAction(new Request(['download' => '1']), 1);

        self::assertSame('application/pdf', $response->headers->get('Content-Type'));
        self::assertSame('attachment; filename=ef.pdf', $response->headers->get('Content-Disposition'));
    }

    #[Test]
    public function itServesDocumentsOfEnabledProductsInTheCurrentChannelInTheShop(): void
    {
        $channel = new Channel();
        $document = $this->createDocument($this->createProduct(true, $channel));

        $response = $this->createControllerFor($document, $channel)->downloadAction(new Request(), 1);

        self::assertSame('content', $response->getContent());
    }

    #[Test]
    public function itDoesNotServeDocumentsOfDisabledProductsInTheShop(): void
    {
        $channel = new Channel();
        $document = $this->createDocument($this->createProduct(false, $channel));

        $this->expectException(NotFoundHttpException::class);

        $this->createControllerFor($document, $channel)->downloadAction(new Request(), 1);
    }

    #[Test]
    public function itDoesNotServeDocumentsOfProductsOutsideTheCurrentChannelInTheShop(): void
    {
        $document = $this->createDocument($this->createProduct(true, new Channel()));

        $this->expectException(NotFoundHttpException::class);

        $this->createControllerFor($document, new Channel())->downloadAction(new Request(), 1);
    }

    #[Test]
    public function itDoesNotServeDocumentsWithoutProductInTheShop(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->createControllerFor($this->createDocument(null), new Channel())->downloadAction(new Request(), 1);
    }

    #[Test]
    public function itDoesNotServeLoggedInDocumentsToGuestsInTheShop(): void
    {
        $channel = new Channel();
        $document = $this->createDocument($this->createProduct(true, $channel));
        $document->setDocumentVisibility(DocumentVisibility::LOGGED_IN);

        $this->expectException(NotFoundHttpException::class);

        $this->createControllerFor($document, $channel)->downloadAction(new Request(), 1);
    }

    #[Test]
    public function itServesLoggedInDocumentsToLoggedInUsersInTheShop(): void
    {
        $channel = new Channel();
        $document = $this->createDocument($this->createProduct(true, $channel));
        $document->setDocumentVisibility(DocumentVisibility::LOGGED_IN);

        $response = $this->createControllerFor($document, $channel, new InMemoryUser('shop@example.com', null))
            ->downloadAction(new Request(), 1);

        self::assertSame('content', $response->getContent());
    }

    #[Test]
    public function itServesDocumentsOfDisabledProductsInTheAdmin(): void
    {
        $document = $this->createDocument($this->createProduct(false, new Channel()));

        $response = $this->createControllerFor($document, new Channel())->adminDownloadAction(new Request(), 1);

        self::assertSame('content', $response->getContent());
    }

    private function createController(string $path): ProductDocumentController
    {
        $document = new ProductDocument();
        $document->setPath($path);

        return $this->createControllerFor($document, new Channel());
    }

    private function createControllerFor(
        ProductDocument $document,
        ChannelInterface $currentChannel,
        ?UserInterface $user = null,
    ): ProductDocumentController {
        $repository = $this->createStub(RepositoryInterface::class);
        $repository->method('find')->willReturn($document);

        $uploader = $this->createStub(UploaderInterface::class);
        $uploader->method('getContent')->willReturn('content');

        $security = $this->createStub(Security::class);
        $security->method('getUser')->willReturn($user);

        $channelContext = $this->createStub(ChannelContextInterface::class);
        $channelContext->method('getChannel')->willReturn($currentChannel);

        return new ProductDocumentController($repository, $uploader, $security, $channelContext);
    }

    private function createProduct(bool $enabled, ChannelInterface $channel): Product
    {
        $product = new Product();
        $product->setEnabled($enabled);
        $product->addChannel($channel);

        return $product;
    }

    private function createDocument(?Product $product): ProductDocument
    {
        $document = new ProductDocument();
        $document->setPath('ab/cd/ef.pdf');
        $document->setProduct($product);

        return $document;
    }
}
