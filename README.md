<div align="center">

# Live Product Configurator for WooCommerce

**Let customers design the product, see it change live, and buy exactly what they built.**

A React configurator with a live SVG preview, instant pricing, shareable designs and full cart, checkout and order integration. Every option is re-validated and re-priced on the server.

[**▶ Try the live demo**](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/zebicninoslav/live-product-configurator/main/playground/blueprint.json) · [Download](https://github.com/zebicninoslav/live-product-configurator/archive/refs/heads/main.zip) · [Author](https://zebicninoslav.github.io/)

![Configurator preview](docs/preview.png)

</div>

## What customers get

- **Live preview.** Every choice (colours, pattern, eyes, size, engraving) redraws the product instantly, with smooth transitions.
- **Instant price.** Base price plus options, updated as they click, with a clear breakdown.
- **Shareable designs.** The design lives in the URL: *Copy link* sends anyone the exact same configuration.
- **Surprise me, Reset and Download PNG.**
- **Keyboard and screen-reader friendly.** Every step is a labelled `radiogroup` with arrow-key navigation.

## What the store owner gets

- **Server-side validation and pricing.** The browser never decides the price: every add-to-cart is checked against the product's schema and priced again in `woocommerce_before_calculate_totals`.
- **The design follows the order.** Options are listed in the cart (classic and block), at checkout and on the order. The classic cart even shows the customer's own design as the thumbnail.
- **One checkbox to enable it** on any simple product. Steps, options and prices can be customised per product with JSON, or via the `lpc_config` filter.
- **Works without JavaScript.** A server-rendered preview and form are printed first, then the React app takes over.
- **Compatible** with classic and block themes, HPOS and Cart & Checkout blocks.

## How it's built

| Layer | Tech |
|---|---|
| UI | React (via `@wordpress/element`), hooks, `@wordpress/i18n` |
| Preview | SVG components, mirrored by a PHP renderer for cart & orders |
| Pricing & validation | PHP, `LPC_Config` schema shared by front end and server |
| Cart & orders | WooCommerce hooks: add-to-cart validation, cart item data, totals, order item meta |
| Build | esbuild script (`npm run build`), ~10 kB output, no runtime dependencies beyond WordPress |

```
live-product-configurator/
├── live-product-configurator.php
├── includes/
│   ├── class-lpc-config.php     # Schema, validation, pricing
│   ├── class-lpc-preview.php    # Server-side SVG
│   ├── class-lpc-frontend.php   # Mounts the app on product pages
│   ├── class-lpc-cart.php       # Cart, totals, order meta
│   └── class-lpc-admin.php      # Product settings
├── src/                         # React app (App, Preview, format)
├── build/                       # Compiled app (committed)
└── playground/                  # Live demo
```

## Custom steps (JSON)

```json
{
  "steps": [
    { "id": "body", "label": "Body colour", "type": "color",
      "options": [ { "id": "river", "label": "River", "value": "#1E4A3C", "price": 0 } ] },
    { "id": "size", "label": "Length", "type": "choice",
      "options": [ { "id": "12", "label": "12 cm", "price": 4, "scale": 0.93 } ] },
    { "id": "engraving", "label": "Engraving", "type": "text", "maxLength": 14, "price": 5 }
  ]
}
```

## Development

```bash
npm install
npm run start    # watch
npm run build
```

## Requirements

WordPress 6.5+ · WooCommerce 8.0+ · PHP 7.4+

## License

GPLv2 or later.

---

Made by [Ninoslav Zebic](https://zebicninoslav.github.io/), a WordPress developer from Serbia.
