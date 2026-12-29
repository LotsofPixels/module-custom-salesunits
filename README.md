# Tinx_SalesUnits

Sell a product per piece, box, pallet, etc. The product page gets a **Unit** dropdown; the price is the product
price times the multiplier of the chosen unit.

Target: Magento Open Source / Adobe Commerce 2.4.4 - 2.4.8, PHP 8.1+, Luma-based and Hyvä themes, Magento Inventory (MSI) enabled.

## Install

Copy `app/code/Tinx/SalesUnits` into the Magento root, then:

    bin/magento module:enable Tinx_SalesUnits
    bin/magento setup:upgrade
    bin/magento setup:di:compile
    bin/magento setup:static-content:deploy
    bin/magento cache:flush

## Set up

- **Stores > Configuration > Catalog > Sales Units**: on/off and the default base unit label ("Piece").
- **Product > Sales Units**: optional base unit label, and a table of extra units (code, label, multiplier).
  The base unit is always offered first. For configurable products, set the units on the parent.
- REST / CSV: attribute `sales_units`, for example `[{"code":"box","label":"Box","multiplier":10}]`.
- Custom add-to-cart calls: post `sales_unit=<code>`. Leave it empty for the base unit.

## Hyvä

Works without a compatibility module, on the regular and the CSP theme, with Alpine.js 3. The module extends the
`initPrice<ID>` component of the theme and does not override `price.phtml`. The styling uses classes the default theme
already contains, so no Tailwind build is needed.

## Order API

`GET /V1/orders` and `GET /V1/orders/:id` return these `extension_attributes` for every order item:

| Field | Example (2 boxes of 10) |
|---|---|
| `base_unit_of_measure` | Piece |
| `base_qty_ordered` | 20 |
| `sales_unit_of_measure` | Box |
| `sales_unit_multiplier` | 10 |

Without a chosen unit, the sales unit equals the base unit and the multiplier is 1. The base unit label is saved with
new orders; older orders use the current product or configuration value.

## How it behaves

| Topic | Behaviour |
|---|---|
| Price | Final price (special price, catalog rules, custom options) x multiplier |
| Tier prices | Counted in base units: 1 box of 10 gets the "buy 10" price |
| Cart | Qty is in sales units; different units are separate lines |
| Weight | Multiplied, so shipping rates are right |
| Stock | Checked, reserved, shipped, cancelled and refunded in base units: 2 boxes of 10 = 20 |
| Min/max qty, qty increments | Checked in base units when adding to the cart |
| Existing carts and orders | Keep the multiplier they were added with |

A unit with a decimal multiplier (2.5) needs "Qty Uses Decimals" on the product.

## Not covered

- Bundle, grouped and downloadable products.
- Choosing a unit in admin "Create New Order" (uses the base unit; reorders keep the unit).
- GraphQL add to cart.
- Fixed Product Tax is charged per item, not multiplied.
- Asynchronous order placement.
- With several inventory sources, the source selection screen shows quantities in sales units next to source stock in
  base units. The stock deduction itself is correct.
- Configurable products that also use Qty Increments: core runs a second increments check in sales units.
