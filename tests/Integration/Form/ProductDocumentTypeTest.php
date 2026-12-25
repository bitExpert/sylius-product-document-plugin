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

namespace Tests\BitExpert\SyliusProductDocumentPlugin\Integration\Form;

use BitExpert\SyliusProductDocumentPlugin\Entity\ProductDocument;
use BitExpert\SyliusProductDocumentPlugin\Form\Type\ProductDocumentType;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormErrorIterator;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\UX\LiveComponent\Form\Type\LiveCollectionType;
use Tests\BitExpert\SyliusProductDocumentPlugin\Entity\Product;

final class ProductDocumentTypeTest extends KernelTestCase
{
    private const string HTML = '<!DOCTYPE html><html><body><script>alert(1)</script></body></html>';

    /** @return iterable<string, array{string, string, bool}> */
    public static function fileProvider(): iterable
    {
        yield 'pdf' => ['document.pdf', "%PDF-1.4\n%%EOF\n", true];
        yield 'png' => ['image.png', (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGNgYGD4DwABBAEAwS2OUAAAAABJRU5ErkJggg==', true), true];
        yield 'docx' => ['document.docx', self::createDocx(), true];
        yield 'svg' => ['image.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', false];
        yield 'html' => ['page.html', self::HTML, false];
        yield 'html renamed to pdf' => ['fake.pdf', self::HTML, false];
    }

    #[Test]
    #[DataProvider('fileProvider')]
    public function itOnlyAcceptsAllowedFileTypes(string $name, string $content, bool $expectedValid): void
    {
        $errors = $this->submitFile($name, $content);

        self::assertSame($expectedValid, 0 === \count($errors), (string) $errors);
    }

    #[Test]
    public function itRejectsFilesAboveTheMaximumSize(): void
    {
        $errors = $this->submitFile('large.pdf', "%PDF-1.4\n" . str_repeat('0', 10 * 1000 * 1000));

        self::assertCount(1, $errors);
        self::assertStringContainsString('too large', $errors[0]->getMessage());
    }

    #[Test]
    public function itSortsDocumentTypesByPosition(): void
    {
        /** @var FormFactoryInterface $formFactory */
        $formFactory = self::getContainer()->get('form.factory');

        $queryBuilder = $formFactory->create(ProductDocumentType::class)
            ->get('documentType')
            ->getConfig()
            ->getOption('query_builder');

        self::assertInstanceOf(QueryBuilder::class, $queryBuilder);
        self::assertStringEndsWith('ORDER BY o.position ASC, o.id ASC', $queryBuilder->getDQL());
    }

    #[Test]
    public function itRequiresAFileForANewDocument(): void
    {
        $errors = $this->submit([]);

        self::assertCount(1, $errors);
        self::assertSame('Please select a file', $errors[0]->getMessage());
    }

    #[Test]
    public function itKeepsTheFileOfAnExistingDocumentWhenNoneIsUploaded(): void
    {
        $document = new ProductDocument();
        $document->setPath('existing.pdf');

        self::assertCount(0, $this->submit([], $document));
    }

    #[Test]
    public function itReportsAMissingFileOnItsOwnRowAfterARowWasDeleted(): void
    {
        /** @var FormFactoryInterface $formFactory */
        $formFactory = self::getContainer()->get('form.factory');

        $form = $formFactory
            ->createBuilder(FormType::class, new Product(), [
                'data_class' => Product::class,
                'csrf_protection' => false,
                'validation_groups' => ['Default'],
            ])
            ->add('productDocuments', LiveCollectionType::class, [
                'entry_type' => ProductDocumentType::class,
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
            ])
            ->getForm();

        $path = (string) tempnam(sys_get_temp_dir(), 'bitexpert_document_');
        file_put_contents($path, "%PDF-1.4\n%%EOF\n");

        $form->submit(['productDocuments' => [
            1 => ['file' => new UploadedFile($path, 'document.pdf', null, null, true)],
            2 => [],
        ]]);
        unlink($path);

        $rows = $form->get('productDocuments');
        self::assertCount(0, $rows->get('1')->get('file')->getErrors());
        self::assertCount(1, $rows->get('2')->get('file')->getErrors());
        self::assertCount(1, $form->getErrors(true));
    }

    #[Test]
    public function itDoesNotRequireAFileWhenALiveComponentIsReRendered(): void
    {
        /** @var RequestStack $requestStack */
        $requestStack = self::getContainer()->get('request_stack');
        $requestStack->push(new Request(attributes: ['_live_component' => 'sylius_admin:product:form']));

        self::assertCount(0, $this->submit(['file' => 'C:\\fakepath\\document.pdf']));
    }

    private function submitFile(string $name, string $content): FormErrorIterator
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'bitexpert_document_');
        file_put_contents($path, $content);

        $errors = $this->submit(['file' => new UploadedFile($path, $name, null, null, true)]);
        unlink($path);

        return $errors;
    }

    /** @param array<string, mixed> $data */
    private function submit(array $data, ?ProductDocument $document = null): FormErrorIterator
    {
        /** @var FormFactoryInterface $formFactory */
        $formFactory = self::getContainer()->get('form.factory');

        // The Sylius product form, which embeds this type, validates in the "sylius" group only.
        $form = $formFactory->create(ProductDocumentType::class, $document, [
            'csrf_protection' => false,
            'validation_groups' => ['sylius'],
        ]);
        $form->submit($data);

        return $form->get('file')->getErrors();
    }

    /** Minimal OOXML package; the entry order matters for MIME type detection. */
    private static function createDocx(): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'bitexpert_docx_');
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"/>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"/>');
        $zip->close();

        $content = (string) file_get_contents($path);
        unlink($path);

        return $content;
    }
}
