# Sylius Product Document Plugin

[![Build Status](https://github.com/bitExpert/sylius-product-document-plugin/actions/workflows/build.yaml/badge.svg)](https://github.com/bitExpert/sylius-product-document-plugin/actions/workflows/build.yaml)
[![installs on Packagist](https://img.shields.io/packagist/dt/bitexpert/sylius-product-document-plugin)](https://packagist.org/packages/bitexpert/sylius-product-document-plugin/)
[![Mastodon Follow](https://img.shields.io/mastodon/follow/109408681246972700?domain=https://rheinneckar.social)](https://rheinneckar.social/@bitexpert)

The **Product Document** Plugin for *Sylius* allows you to attach documents (e.g. PDFs, images) to products and organize them by configurable document types.

### Create document types in the admin:

![Create document types in the admin](docs/assets/document_types.png)

### See which products are using the document type:

![See which products are using the document type](docs/assets/document_type_details.png)

### Attach documents to a product:

![Attach documents to a product](docs/assets/attach_documents.png)

### Download the Documents in the storefront:

![Download the Documents in the storefront:](docs/assets/download_documents.png)

## Features

* Manage document types with translatable names and sortable positions
* See at a glance which products use a document type on its detail page in the admin
* Attach multiple documents to a product, organized by document type
* Download documents in the storefront and in the admin
* Control document visibility: public for all visitors or restricted to logged-in customers

## Requirements

* PHP 8.4 or higher
* Sylius 2.0 or higher
* MySQL/MariaDB or PostgreSQL

## Installation

1. Install the plugin via Composer

```bash
composer config extra.symfony.allow-contrib true
composer require bitexpert/sylius-product-document-plugin
```

Symfony Flex then enables the plugin and creates its config and routing files.

<details>
<summary>Not using Symfony Flex or contrib recipes? Do this manually</summary>

1. Enable the plugin

```php
<?php
# config/bundles.php
return [
    // ...

    BitExpert\SyliusProductDocumentPlugin\BitExpertSyliusProductDocumentPlugin::class => ['all' => true],
];
```

2. Import config

```yaml
# config/packages/_sylius.yaml
imports:
    # ...

    - { resource: "@BitExpertSyliusProductDocumentPlugin/config/config.yaml" }
```

3. Import routing

```yaml
# config/routes/bitexpert_product_document.yaml
bitexpert_product_document_admin:
    resource: "@BitExpertSyliusProductDocumentPlugin/config/routes/admin.yaml"

bitexpert_product_document_shop:
    resource: "@BitExpertSyliusProductDocumentPlugin/config/routes/shop.yaml"
```

</details>

The following steps are always required, with or without Symfony Flex.

2. Configure the `Product` entity in `src/Entity/Product/Product.php`

Add the `BitExpert\SyliusProductDocumentPlugin\Model\HasProductDocumentsInterface` interface and the `BitExpert\SyliusProductDocumentPlugin\Entity\Trait\HasProductDocumentsTrait` trait to the entity.

```php
<?php

declare(strict_types=1);

namespace App\Entity\Product;

use Doctrine\ORM\Mapping as ORM;
use Sylius\Component\Core\Model\Product as BaseProduct;
use Sylius\Component\Product\Model\ProductTranslationInterface;
use Sylius\MolliePlugin\Entity\ProductInterface;
use Sylius\MolliePlugin\Entity\ProductTrait;
use BitExpert\SyliusProductDocumentPlugin\Entity\Trait\HasProductDocumentsTrait;
use BitExpert\SyliusProductDocumentPlugin\Model\HasProductDocumentsInterface;

#[ORM\Entity]
#[ORM\Table(name: 'sylius_product')]
class Product extends BaseProduct implements ProductInterface, HasProductDocumentsInterface
{
    use ProductTrait;
    use HasProductDocumentsTrait;

    public function __construct()
    {
        parent::__construct();
        $this->initializeProductDocumentsCollection();
    }

    protected function createTranslation(): ProductTranslationInterface
    {
        return new ProductTranslation();
    }
}
```

3. Update your database schema

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

## Configuration

Uploaded files are validated by their content. By default, PDF, common image formats (JPEG, PNG, GIF, WebP) and
Office documents (DOCX, XLSX, PPTX) up to 10 MB are allowed. You can change this in your application config, e.g.
in `config/packages/bitexpert_sylius_product_document.yaml`:

```yaml
bitexpert_sylius_product_document:
    upload:
        # replaces the default list
        mime_types:
            - application/pdf
            - image/png
            - image/jpeg
        # bytes or a string like "500k" or "10M"
        max_size: 5M
```

Make sure PHP's `upload_max_filesize` and `post_max_size` allow at least `max_size`.

## Tests

You can run the unit tests with the following command (requires dependency installation):

```bash
./vendor/bin/phpunit
```

## Contribution

Feel free to contribute to this module by reporting issues or creating pull requests for improvements.

To run the Test Application included in the repo, refer to the [Sylius Test Application](https://docs.sylius.com/plugins-development-guide/test-application) docs.
If you are using [DDEV](https://www.ddev.com) you can run the following commands to bootstrap the Test Application in Docker:

```bash
ddev start
```

```bash
ddev bootstrap
```

## Credits

This plugin was inspired by the [AsdoriaSyliusProductDocumentPlugin](https://github.com/asdoria/AsdoriaSyliusProductDocumentPlugin) by Asdoria and has been rebuilt from scratch for Sylius 2.

## License

The **Sylius Product Document** Plugin for *Sylius* is released under the MIT license.
