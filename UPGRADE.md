# UPGRADE

## UPGRADE FROM 0.2.x

### Plugin migrations are now registered under their own namespace

The plugin migrations moved to the `BitExpert\SyliusProductDocumentPlugin\Migrations` namespace and are now registered
automatically. Previously they were never picked up by Doctrine, so the plugin tables were usually created by a
migration generated in your application via `doctrine:migrations:diff`.

If the plugin tables (`bitexpert_sylius_document_type`, `bitexpert_sylius_document_type_translation`,
`bitexpert_sylius_product_document`) already exist in your database, mark the plugin migrations as executed instead
of running them:

```bash
php bin/console doctrine:migrations:version 'BitExpert\SyliusProductDocumentPlugin\Migrations\Version20260626184550' --add
php bin/console doctrine:migrations:version 'BitExpert\SyliusProductDocumentPlugin\Migrations\Version20260628112557' --add
```

If you added a `doctrine_migrations.migrations_paths` entry for the plugin manually (e.g. with the
`BitExpertSyliusProductDocumentPlugin` namespace), remove it and remove the old versions from the version table:

```bash
php bin/console doctrine:migrations:version 'BitExpertSyliusProductDocumentPlugin\Version20260626184550' --delete
php bin/console doctrine:migrations:version 'BitExpertSyliusProductDocumentPlugin\Version20260628112557' --delete
```

Afterwards, `php bin/console doctrine:migrations:up-to-date` should report that there are no migrations to execute.
