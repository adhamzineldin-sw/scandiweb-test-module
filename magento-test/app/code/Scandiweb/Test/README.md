# Scandiweb_Test Module

This module demonstrates how to create a simple product using a data patch in Magento 2.

## Overview

The `Scandiweb_Test` module includes:
- Module registration and configuration
- A data patch that creates a simple product
- Automatic category assignment (Men, Women, or default fallback)

## Files Structure

```
app/code/Scandiweb/Test/
├── registration.php                    # Module registration
├── etc/
│   └── module.xml                     # Module configuration
├── Setup/
│   └── Patch/
│       └── Data/
│           └── CreateSimpleProduct.php # Data patch for product creation
└── README.md                          # This file
```

## Features

### Data Patch: CreateSimpleProduct

This data patch (`Setup/Patch/Data/CreateSimpleProduct.php`) creates:

- **Product SKU**: `scandiweb-simple-product-001`
- **Product Name**: "Scandiweb Test Simple Product"
- **Product Type**: Simple
- **Price**: $99.99
- **Status**: Enabled
- **Visibility**: Catalog and Search
- **Stock**: 100 units in stock
- **Category Assignment**: Automatically assigns to Men, Women, or default category

### Key Features:

1. **Duplicate Prevention**: Checks if product already exists before creation
2. **Smart Category Assignment**: Searches for "Men" category first, then "Women", then falls back to default category (ID 2)
3. **Error Handling**: Comprehensive logging and exception handling
4. **Magento Best Practices**: Uses proper dependency injection and interfaces

## Installation

1. **Enable the module**:
   ```bash
   php bin/magento module:enable Scandiweb_Test
   ```

2. **Run setup upgrade**:
   ```bash
   php bin/magento setup:upgrade
   ```

3. **Clear cache**:
   ```bash
   php bin/magento cache:flush
   ```

## Data Patches vs Schema Patches

### Data Patches
- Used for **data manipulation** (creating products, categories, CMS pages, etc.)
- Implement `DataPatchInterface`
- Located in `Setup/Patch/Data/`
- Run during `setup:upgrade`
- Example: This module's `CreateSimpleProduct.php`

### Schema Patches
- Used for **database structure changes** (creating tables, adding columns, indexes, etc.)
- Implement `SchemaPatchInterface`  
- Located in `Setup/Patch/Schema/`
- Run during `setup:upgrade`
- Example: Creating custom tables, modifying existing table structure

### Key Differences:
- **Data patches** modify content, **schema patches** modify structure
- Both are version-controlled and run only once
- Both support dependencies via `getDependencies()`
- Both are more flexible than the old InstallData/UpgradeData approach

## Verification

After installation, you can verify the product was created by:

1. **Admin Panel**: Go to Catalog > Products and search for "Scandiweb Test Simple Product"
2. **CLI**: 
   ```bash
   php bin/magento catalog:product:list | grep scandiweb-simple-product-001
   ```
3. **Database**: Check the `catalog_product_entity` table for the SKU

## Troubleshooting

- **Redis Connection Issues**: If you encounter Redis connection errors, check your `app/etc/env.php` configuration
- **Module Not Found**: Ensure the module is properly registered by checking `app/etc/config.php`
- **Product Creation Fails**: Check `var/log/system.log` for detailed error messages

## Development Notes

This module demonstrates Magento 2 best practices:
- Proper namespace and directory structure
- Dependency injection
- Interface usage
- Error handling and logging
- Idempotent operations (safe to run multiple times)

## Author

Created as part of Scandiweb technical assessment.
