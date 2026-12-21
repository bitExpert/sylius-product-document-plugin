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

namespace BitExpert\SyliusProductDocumentPlugin\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Exception\ConstraintDefinitionException;

final class Configuration implements ConfigurationInterface
{
    public const array DEFAULT_MIME_TYPES = [
        'application/pdf',
        'image/gif',
        'image/jpeg',
        'image/png',
        'image/webp',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    ];

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('bitexpert_sylius_product_document');

        $treeBuilder->getRootNode()
            ->addDefaultsIfNotSet()
            ->children()
                ->arrayNode('upload')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->arrayNode('mime_types')
                            ->info('MIME types allowed for product document uploads, detected from the file content.')
                            ->performNoDeepMerging()
                            ->requiresAtLeastOneElement()
                            ->scalarPrototype()->cannotBeEmpty()->end()
                            ->defaultValue(self::DEFAULT_MIME_TYPES)
                        ->end()
                        ->scalarNode('max_size')
                            ->info('Maximum file size in a format the File constraint accepts, e.g. "10M", "500k" or a number of bytes.')
                            ->cannotBeEmpty()
                            ->defaultValue('10M')
                            ->validate()
                                ->ifTrue(static fn (mixed $maxSize): bool => !self::isValidMaxSize($maxSize))
                                ->thenInvalid('Invalid max_size %s, expected e.g. "10M", "500k" or a number of bytes.')
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }

    /**
     * Lets the File constraint validate the size format, so an invalid value fails when the
     * container is compiled instead of when the product form is first built.
     */
    private static function isValidMaxSize(mixed $maxSize): bool
    {
        if (\is_int($maxSize)) {
            return $maxSize > 0;
        }

        if (!\is_string($maxSize)) {
            return false;
        }

        try {
            new File(maxSize: $maxSize);
        } catch (ConstraintDefinitionException) {
            return false;
        }

        return true;
    }
}
