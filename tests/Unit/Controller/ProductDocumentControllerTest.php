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
use BitExpert\SyliusProductDocumentPlugin\Entity\ProductDocument;
use BitExpert\SyliusProductDocumentPlugin\Uploader\UploaderInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Resource\Repository\RepositoryInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;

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

    private function createController(string $path): ProductDocumentController
    {
        $document = new ProductDocument();
        $document->setPath($path);

        $repository = $this->createStub(RepositoryInterface::class);
        $repository->method('find')->willReturn($document);

        $uploader = $this->createStub(UploaderInterface::class);
        $uploader->method('getContent')->willReturn('content');

        return new ProductDocumentController($repository, $uploader, $this->createStub(Security::class));
    }
}
