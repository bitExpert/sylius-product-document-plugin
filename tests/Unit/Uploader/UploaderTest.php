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

namespace Tests\BitExpert\SyliusProductDocumentPlugin\Unit\Uploader;

use BitExpert\SyliusProductDocumentPlugin\Entity\ProductDocument;
use BitExpert\SyliusProductDocumentPlugin\Uploader\Uploader;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem as SymfonyFilesystem;
use Symfony\Component\HttpFoundation\File\File;

final class UploaderTest extends TestCase
{
    private string $storageDir;

    private Filesystem $storage;

    protected function setUp(): void
    {
        $this->storageDir = sys_get_temp_dir() . '/' . uniqid('bitexpert_uploader_', true);
        $this->storage = new Filesystem(new LocalFilesystemAdapter($this->storageDir));
    }

    protected function tearDown(): void
    {
        (new SymfonyFilesystem())->remove($this->storageDir);
    }

    #[Test]
    public function itStoresTheFileWithItsDetectedExtension(): void
    {
        $document = $this->upload("%PDF-1.4\n%%EOF\n");

        self::assertMatchesRegularExpression('#^[0-9a-f]{2}/[0-9a-f]{2}/[0-9a-f]{28}\.pdf$#', (string) $document->getPath());
        self::assertSame("%PDF-1.4\n%%EOF\n", $this->storage->read((string) $document->getPath()));
    }

    #[Test]
    public function itStoresTheFileWithoutTrailingDotWhenNoExtensionIsDetected(): void
    {
        // An empty file is detected as "application/x-empty", which has no extension.
        $document = $this->upload('');

        self::assertMatchesRegularExpression('#^[0-9a-f]{2}/[0-9a-f]{2}/[0-9a-f]{28}$#', (string) $document->getPath());
    }

    private function upload(string $content): ProductDocument
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'bitexpert_upload_');
        file_put_contents($path, $content);

        $document = new ProductDocument();
        $document->setFile(new File($path));

        (new Uploader($this->storage))->upload($document);
        unlink($path);

        return $document;
    }
}
