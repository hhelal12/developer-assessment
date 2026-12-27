# developer-assessment

Magento Open Source project with the Hyvä theme, completed for the developer assessment.

## Report

The full report is in the root of this repository: [Report.md](Report.md).

## What is included

| Part | Description |
|---|---|
| 1 | Magento setup with Docker, Hyvä and the `Mindzer/default` child theme |
| 2 | Fixes for the `Mindzer_GiftMessagePlus` module |
| 3 | Performance fix for slow category pages |
| 5 | `Mindzer_SupplierProducts`, which shows supplier API products on the product page |

## Supplier API settings

In the admin panel, go to **Stores > Configuration > Mindzer > Supplier Products**, enter the API URL, token and private key, enable the module, then flush the cache:

`bin/magento cache:flush`