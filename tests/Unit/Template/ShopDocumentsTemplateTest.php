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

namespace Tests\BitExpert\SyliusProductDocumentPlugin\Unit\Template;

use BitExpert\SyliusProductDocumentPlugin\Entity\DocumentType;
use BitExpert\SyliusProductDocumentPlugin\Entity\ProductDocument;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sylius\TwigExtra\Twig\Extension\SortByExtension;
use Sylius\TwigHooks\Bag\DataBag;
use Sylius\TwigHooks\Bag\ScalarDataBag;
use Sylius\TwigHooks\Hook\Metadata\HookMetadata;
use Sylius\TwigHooks\Hook\Normalizer\Name\NameNormalizerInterface;
use Sylius\TwigHooks\Hook\Normalizer\Prefix\PrefixNormalizerInterface;
use Sylius\TwigHooks\Hook\Renderer\HookRendererInterface;
use Sylius\TwigHooks\Hookable\Metadata\HookableMetadata;
use Sylius\TwigHooks\Twig\HooksExtension;
use Sylius\TwigHooks\Twig\Runtime\HooksRuntime;
use Tests\BitExpert\SyliusProductDocumentPlugin\Entity\Product;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\RuntimeLoader\FactoryRuntimeLoader;

final class ShopDocumentsTemplateTest extends TestCase
{
    #[Test]
    public function itSortsDocumentsByDocumentTypePosition(): void
    {
        $product = new Product();

        foreach ([10, 2, 1, 0] as $position) {
            $product->addProductDocument($this->createDocument($position));
        }

        self::assertSame([0, 1, 2, 10], array_map(
            static fn (ProductDocument $document): ?int => $document->getDocumentType()?->getPosition(),
            $this->renderVisibleDocuments($product),
        ));
    }

    #[Test]
    public function itKeepsTheOrderOfDocumentsWithTheSamePosition(): void
    {
        $first = $this->createDocument(1);
        $second = $this->createDocument(0);
        $third = $this->createDocument(1);

        $product = new Product();
        $product->addProductDocument($first);
        $product->addProductDocument($second);
        $product->addProductDocument($third);

        self::assertSame([$second, $first, $third], $this->renderVisibleDocuments($product));
    }

    private function createDocument(int $position): ProductDocument
    {
        $documentType = new DocumentType();
        $documentType->setPosition($position);

        $document = new ProductDocument();
        $document->setDocumentType($documentType);

        return $document;
    }

    /**
     * Renders the template and returns the documents it passes to the "documents" hook.
     *
     * @return list<ProductDocument>
     */
    private function renderVisibleDocuments(Product $product): array
    {
        /** @var \ArrayObject<int, ProductDocument> $visibleDocuments */
        $visibleDocuments = new \ArrayObject();

        $hookRenderer = $this->createStub(HookRendererInterface::class);
        $hookRenderer->method('render')->willReturnCallback(
            static function (array $hookNames, array $hookContext) use ($visibleDocuments): string {
                self::assertIsArray($hookContext['visible_documents']);

                foreach ($hookContext['visible_documents'] as $document) {
                    self::assertInstanceOf(ProductDocument::class, $document);
                    $visibleDocuments->append($document);
                }

                return '';
            },
        );
        $nameNormalizer = $this->createStub(NameNormalizerInterface::class);
        $nameNormalizer->method('normalize')->willReturnArgument(0);
        $hooksRuntime = new HooksRuntime(
            $hookRenderer,
            $nameNormalizer,
            $this->createStub(PrefixNormalizerInterface::class),
            false,
        );

        $twig = new Environment(new FilesystemLoader(\dirname(__DIR__, 3) . '/templates'), ['strict_variables' => true]);
        $twig->addExtension(new HooksExtension());
        $twig->addExtension(new SortByExtension());
        $twig->addRuntimeLoader(new FactoryRuntimeLoader([
            HooksRuntime::class => static fn (): HooksRuntime => $hooksRuntime,
        ]));

        $context = new DataBag(['product' => $product]);
        $twig->render('Shop/Product/show/content/info/overview/accordion/documents.html.twig', [
            'app' => ['user' => null],
            'hookable_metadata' => new HookableMetadata(new HookMetadata('accordion', $context), $context, new ScalarDataBag()),
        ]);

        return array_values($visibleDocuments->getArrayCopy());
    }
}
