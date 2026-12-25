# UPGRADE

## UPGRADE FROM 0.2.0 TO 0.3.0

No database migration is required: the database schema has not changed.

### Uploads are now restricted by default

Uploaded product documents are now validated by their content
([#60](https://github.com/bitExpert/sylius-product-document-plugin/pull/60)). By default, only the following files
up to 10 MB are accepted:

* PDF
* JPEG, PNG, GIF and WebP images
* Word, Excel and PowerPoint documents (DOCX, XLSX, PPTX)

Uploading any other file, e.g. a ZIP archive, an older Office format (DOC, XLS) or an SVG image, now fails with a
validation error. Documents that were uploaded before are not affected.

If you need other file types or larger files, configure them, e.g. in
`config/packages/bitexpert_sylius_product_document.yaml`:

```yaml
bitexpert_sylius_product_document:
    upload:
        # replaces the default list, so list every type you want to allow
        mime_types:
            - application/pdf
            - application/zip
        # bytes or a string like "500k" or "10M"
        max_size: 20M
```

Make sure PHP's `upload_max_filesize` and `post_max_size` allow at least `max_size`.

### Overridden templates

If you override any of the following templates, compare them with the new versions and update your overrides.

* `@BitExpertSyliusProductDocumentPlugin/Shop/Product/show/content/info/overview/accordion/documents.html.twig`
  now filters the documents by their visibility and sorts them by the position of their document type. It passes the
  result to its hook as `visible_documents`
  ([#63](https://github.com/bitExpert/sylius-product-document-plugin/pull/63),
  [#68](https://github.com/bitExpert/sylius-product-document-plugin/pull/68)).
* `@BitExpertSyliusProductDocumentPlugin/Shop/Product/show/content/info/overview/accordion/documents/content.html.twig`
  now renders `hookable_metadata.context.visible_documents` instead of reading `product.productDocuments` and
  checking the visibility itself.

### Removed classes, services and templates

The following were left over from Sylius 1.x and have not been used since Sylius 2.0. They have been removed
([#70](https://github.com/bitExpert/sylius-product-document-plugin/pull/70)). Remove any references to them from
your application:

* `BitExpert\SyliusProductDocumentPlugin\Menu\ProductFormMenuListener` and its service
  `bitexpert_product_document.menu.product_form`
* `@BitExpertSyliusProductDocumentPlugin/Admin/Product/Tab/_document.html.twig`
* `@BitExpertSyliusProductDocumentPlugin/Admin/Form/documentsTheme.html.twig`
* `@BitExpertSyliusProductDocumentPlugin/Admin/DocumentType/_form.html.twig`

### Custom document type repository

The document type grid in the admin now calls `createListQueryBuilder()` on the document type repository
([#53](https://github.com/bitExpert/sylius-product-document-plugin/pull/53)). If you configured your own
repository for `bitexpert_product_document.document_type`, extend
`BitExpert\SyliusProductDocumentPlugin\Repository\DocumentTypeRepository` or implement
`BitExpert\SyliusProductDocumentPlugin\Repository\DocumentTypeRepositoryInterface`. Otherwise, the document type
overview in the admin fails.

### Changed constructors

The following classes have new required constructor arguments. You only need to act if you define or decorate these
services yourself or create the classes manually:

* `BitExpert\SyliusProductDocumentPlugin\Form\Type\ProductDocumentType`: `$allowedMimeTypes`, `$maxSize`
  ([#60](https://github.com/bitExpert/sylius-product-document-plugin/pull/60)) and `$requestStack`
  ([#67](https://github.com/bitExpert/sylius-product-document-plugin/pull/67))
* `BitExpert\SyliusProductDocumentPlugin\Controller\ProductDocumentController`: `$channelContext`
  ([#71](https://github.com/bitExpert/sylius-product-document-plugin/pull/71))

### Changed behaviour

These changes need no action, but you may notice them after upgrading:

* The plugin's admin pages now use the configured admin path (`%sylius_admin.path_name%`) instead of a hardcoded
  `/admin` ([#51](https://github.com/bitExpert/sylius-product-document-plugin/pull/51)). If you changed the admin
  path, the plugin's admin URLs change accordingly.
* Documents in the shop are now sorted by the position of their document type
  ([#68](https://github.com/bitExpert/sylius-product-document-plugin/pull/68)). You can change the order in the
  document type overview in the admin.
* A new document row without a file now shows a validation error in the product form instead of being dropped
  silently ([#67](https://github.com/bitExpert/sylius-product-document-plugin/pull/67)). Existing documents can
  still be saved without uploading their file again.
* The shop download responds with 404 for documents of disabled products and of products that are not available in
  the current channel ([#71](https://github.com/bitExpert/sylius-product-document-plugin/pull/71)).
* Only PDF files and images (JPEG, PNG, GIF, WebP) are shown in the browser. All other files, e.g. SVG or HTML, are
  downloaded as attachments ([#59](https://github.com/bitExpert/sylius-product-document-plugin/pull/59)).
* A document type that is still assigned to products can no longer be deleted
  ([#69](https://github.com/bitExpert/sylius-product-document-plugin/pull/69)). Previously, deleting it also deleted
  all documents of that type from the products, including their files. Remove the documents from the products or
  assign them another document type first.
