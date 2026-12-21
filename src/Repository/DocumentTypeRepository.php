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

namespace BitExpert\SyliusProductDocumentPlugin\Repository;

use BitExpert\SyliusProductDocumentPlugin\Model\DocumentTypeInterface;
use Doctrine\ORM\QueryBuilder;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository;

/**
 * @template T of DocumentTypeInterface
 * @implements DocumentTypeRepositoryInterface<T>
 */
class DocumentTypeRepository extends EntityRepository implements DocumentTypeRepositoryInterface
{
    /**
     * Joins all translations (not only the current locale) so the admin grid can
     * filter and sort by name regardless of the admin user's locale. The join is
     * not selected, so the translations collection is still loaded in full and
     * the fallback locale keeps working.
     */
    public function createListQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder('o')
            ->leftJoin('o.translations', 'translation');
    }
}
