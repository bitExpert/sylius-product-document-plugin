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

namespace BitExpert\SyliusProductDocumentPlugin\Controller;

use BitExpert\SyliusProductDocumentPlugin\Entity\DocumentVisibility;
use BitExpert\SyliusProductDocumentPlugin\Entity\ProductDocument;
use BitExpert\SyliusProductDocumentPlugin\Uploader\UploaderInterface;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Resource\Repository\RepositoryInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Mime\MimeTypes;

final readonly class ProductDocumentController
{
    private const array INLINE_MIME_TYPES = [
        'application/pdf',
        'image/gif',
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    public function __construct(
        #[Autowire(service: 'bitexpert_product_document.repository.product_document')]
        private RepositoryInterface $productDocumentRepository,
        #[Autowire(service: 'bitexpert_product_document.uploader')]
        private UploaderInterface $uploader,
        private Security $security,
        private ChannelContextInterface $channelContext,
    ) {
    }

    public function downloadAction(Request $request, int $id): Response
    {
        /** @var ProductDocument|null $document */
        $document = $this->productDocumentRepository->find($id);

        if (null === $document) {
            throw new NotFoundHttpException('Document not found.');
        }

        $product = $document->getProduct();
        if (null === $product ||
            !$product->isEnabled() ||
            !$product->hasChannel($this->channelContext->getChannel())
        ) {
            throw new NotFoundHttpException('Document not found.');
        }

        if (DocumentVisibility::LOGGED_IN === $document->getDocumentVisibility() &&
            null === $this->security->getUser()
        ) {
            throw new NotFoundHttpException('Document not found.');
        }

        return $this->buildResponse($request, $document);
    }

    public function adminDownloadAction(Request $request, int $id): Response
    {
        /** @var ProductDocument|null $document */
        $document = $this->productDocumentRepository->find($id);

        if (null === $document) {
            throw new NotFoundHttpException('Document not found.');
        }

        return $this->buildResponse($request, $document);
    }

    private function buildResponse(Request $request, ProductDocument $document): Response
    {
        $path = $document->getPath() ?? throw new NotFoundHttpException('Document has no path.');
        $info = pathinfo($path);
        $extension = strtolower($info['extension'] ?? '');
        $basename = $info['basename'] ?: 'document';
        $mimeType = MimeTypes::getDefault()->getMimeTypes($extension)[0] ?? 'application/octet-stream';

        // Only render known-safe types in the browser; everything else (e.g. SVG or HTML) is
        // forced to download, so it cannot execute scripts in the shop's origin.
        $disposition = $request->query->has('download') || !in_array($mimeType, self::INLINE_MIME_TYPES, true)
            ? HeaderUtils::DISPOSITION_ATTACHMENT
            : HeaderUtils::DISPOSITION_INLINE;

        return new Response(
            $this->uploader->getContent($document),
            Response::HTTP_OK,
            [
                'Content-Type' => $mimeType,
                'Content-Disposition' => HeaderUtils::makeDisposition($disposition, $basename),
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }
}
