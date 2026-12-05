# Mobile Store theme

Classic WordPress theme scaffold for the Persian WooCommerce store.

## Enable with Docker Compose

The Compose file mounts this directory at `wp-content/themes/mobile-store`. Start or recreate the services, then activate **Mobile Store** in WordPress Admin under **Appearance → Themes**. Install and activate WooCommerce separately; the theme declares its compatibility and uses WooCommerce's product search and cart routes when the plugin is active.

The theme uses WordPress's RTL document direction and CSS logical properties. The initial palette and typography are scaffolding and can be aligned with the approved visual direction in the next design phase.

## Add demo products

After installing and activating WooCommerce, run the CLI-only seeder from the project root:

```sh
docker compose exec -T wordpress php /var/www/html/wp-content/themes/mobile-store/tools/seed-demo-products.php
```

It creates or updates nine clearly labeled draft products and this category tree: mobile phones, mobile parts, laptops, tablets, and mobile accessories with charger, case, headphones/earphones, and other-accessory subcategories. It imports the local sample photos into the media library. Add `--publish` only for a local preview. These demo products have no prices and their descriptions say to replace the sample data before selling. The script is idempotent and updates its own sample products instead of duplicating them.
