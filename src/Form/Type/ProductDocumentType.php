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

namespace BitExpert\SyliusProductDocumentPlugin\Form\Type;

use BitExpert\SyliusProductDocumentPlugin\Entity\DocumentType;
use BitExpert\SyliusProductDocumentPlugin\Entity\DocumentVisibility;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Sylius\Bundle\ResourceBundle\Form\Type\AbstractResourceType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\File;

final class ProductDocumentType extends AbstractResourceType
{
    /**
     * @param list<string> $validationGroups
     * @param list<string> $allowedMimeTypes
     * @param positive-int|string $maxSize
     */
    public function __construct(
        string $dataClass,
        array $validationGroups,
        private readonly array $allowedMimeTypes,
        private readonly string|int $maxSize,
    ) {
        parent::__construct($dataClass, $validationGroups);
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('documentType', EntityType::class, [
                'label' => false,
                'class' => DocumentType::class,
                'choice_label' => 'name',
                'query_builder' => static fn (EntityRepository $repository): QueryBuilder => $repository
                    ->createQueryBuilder('o')
                    ->orderBy('o.position', 'ASC')
                    ->addOrderBy('o.id', 'ASC'),
            ])
            ->add('file', FileType::class, [
                'label' => false,
                'required' => false,
                'constraints' => [
                    new File(
                        maxSize: $this->maxSize,
                        mimeTypes: $this->allowedMimeTypes,
                        // The product form validates in the "sylius" group only.
                        groups: ['Default', 'sylius'],
                    ),
                ],
            ])
            ->add('documentVisibility', EnumType::class, [
                'class' => DocumentVisibility::class,
                'choices' => DocumentVisibility::getChoices(),
                'label' => false,
                'required' => true,
            ]);
    }

    public function getBlockPrefix(): string
    {
        return 'bitexpert_product_document';
    }
}
