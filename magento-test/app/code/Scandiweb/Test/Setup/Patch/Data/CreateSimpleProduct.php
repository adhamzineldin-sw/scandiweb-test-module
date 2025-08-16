<?php
/**
 * Copyright © Scandiweb, Inc. All rights reserved.
 */

namespace Scandiweb\Test\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Catalog\Api\Data\ProductInterfaceFactory;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Api\CategoryLinkManagementInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Type;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Magento\Framework\App\State;
use Magento\Framework\App\Area;
use Psr\Log\LoggerInterface;

/**
 * Class CreateSimpleProduct
 * Data patch to create a simple product and assign it to a category
 */
class CreateSimpleProduct implements DataPatchInterface
{
    /**
     * @var ModuleDataSetupInterface
     */
    private $moduleDataSetup;

    /**
     * @var ProductInterfaceFactory
     */
    private $productFactory;

    /**
     * @var ProductRepositoryInterface
     */
    private $productRepository;

    /**
     * @var CategoryLinkManagementInterface
     */
    private $categoryLinkManagement;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var CategoryCollectionFactory
     */
    private $categoryCollectionFactory;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @var State
     */
    private $appState;

    /**
     * CreateSimpleProduct constructor.
     * 
     * @param ModuleDataSetupInterface $moduleDataSetup
     * @param ProductInterfaceFactory $productFactory
     * @param ProductRepositoryInterface $productRepository
     * @param CategoryLinkManagementInterface $categoryLinkManagement
     * @param StoreManagerInterface $storeManager
     * @param CategoryCollectionFactory $categoryCollectionFactory
     * @param LoggerInterface $logger
     * @param State $appState
     */
    public function __construct(
        ModuleDataSetupInterface $moduleDataSetup,
        ProductInterfaceFactory $productFactory,
        ProductRepositoryInterface $productRepository,
        CategoryLinkManagementInterface $categoryLinkManagement,
        StoreManagerInterface $storeManager,
        CategoryCollectionFactory $categoryCollectionFactory,
        LoggerInterface $logger,
        State $appState
    ) {
        $this->moduleDataSetup = $moduleDataSetup;
        $this->productFactory = $productFactory;
        $this->productRepository = $productRepository;
        $this->categoryLinkManagement = $categoryLinkManagement;
        $this->storeManager = $storeManager;
        $this->categoryCollectionFactory = $categoryCollectionFactory;
        $this->logger = $logger;
        $this->appState = $appState;
    }

    /**
     * Apply data patch
     * 
     * @return void
     */
    public function apply()
    {
        $this->moduleDataSetup->startSetup();

        try {
            // Set area code to avoid "Area code is not set" error
            try {
                $this->appState->setAreaCode(Area::AREA_ADMINHTML);
            } catch (\Magento\Framework\Exception\LocalizedException $e) {
                // Area code is already set, continue
            }
            // Check if product already exists
            $productSku = 'scandiweb-simple-product-001';
            
            try {
                $existingProduct = $this->productRepository->get($productSku);
                $this->logger->info('Product with SKU ' . $productSku . ' already exists. Skipping creation.');
                $this->moduleDataSetup->endSetup();
                return;
            } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
                // Product doesn't exist, continue with creation
            }

            // Create a new simple product
            $product = $this->productFactory->create();
            $product->setSku($productSku);
            $product->setName('Scandiweb Test Simple Product');
            $product->setTypeId(Type::TYPE_SIMPLE);
            $product->setPrice(99.99);
            $product->setAttributeSetId(4); // Default attribute set ID
            $product->setStatus(Status::STATUS_ENABLED);
            $product->setVisibility(Visibility::VISIBILITY_BOTH);
            $product->setWeight(1.0);
            $product->setWebsiteIds([$this->storeManager->getDefaultStoreView()->getWebsiteId()]);
            
            // Set stock data
            $product->setStockData([
                'use_config_manage_stock' => 1,
                'qty' => 100,
                'is_in_stock' => 1,
                'manage_stock' => 1
            ]);

            // Save the product
            $savedProduct = $this->productRepository->save($product);
            $this->logger->info('Created product with SKU: ' . $savedProduct->getSku());

            // Find and assign to Men category (or fallback to default category)
            $categoryId = $this->findCategoryByName('Men');
            if (!$categoryId) {
                $categoryId = $this->findCategoryByName('Women');
            }
            if (!$categoryId) {
                // Fallback to Default Category (usually ID 2)
                $categoryId = 2;
            }

            // Assign the product to the category
            $this->categoryLinkManagement->assignProductToCategories(
                $savedProduct->getSku(),
                [$categoryId]
            );

            $this->logger->info('Assigned product to category ID: ' . $categoryId);

        } catch (\Exception $e) {
            $this->logger->error('Error creating product: ' . $e->getMessage());
            throw $e;
        }

        $this->moduleDataSetup->endSetup();
    }

    /**
     * Find category ID by name
     * 
     * @param string $categoryName
     * @return int|null
     */
    private function findCategoryByName($categoryName)
    {
        try {
            $categoryCollection = $this->categoryCollectionFactory->create();
            $categoryCollection->addAttributeToFilter('name', $categoryName);
            $categoryCollection->addAttributeToFilter('is_active', 1);
            $categoryCollection->setPageSize(1);
            
            $category = $categoryCollection->getFirstItem();
            
            if ($category && $category->getId()) {
                return (int)$category->getId();
            }
        } catch (\Exception $e) {
            $this->logger->error('Error finding category: ' . $e->getMessage());
        }
        
        return null;
    }

    /**
     * Get array of patches that have to be executed prior to this
     * 
     * @return string[]
     */
    public static function getDependencies()
    {
        return [];
    }

    /**
     * Get aliases (previous names) for the patch
     * 
     * @return string[]
     */
    public function getAliases()
    {
        return [];
    }
}
