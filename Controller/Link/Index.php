<?php
declare(strict_types=1);

namespace OneShell\StockCheck\Controller\Link;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;
use OneShell\StockCheck\Model\Config;
use OneShell\StockCheck\Model\Signer;

/**
 * GET /oneshellstock/link/index?product={id}
 * Returns {"url": "<signed OneShell popup URL>"} for a product that is enabled in this store.
 * Signs the SKU from the catalog (never a SKU sent by the browser). Never cached.
 */
class Index implements HttpGetActionInterface
{
    public function __construct(
        private readonly RequestInterface $request,
        private readonly JsonFactory $jsonFactory,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly StoreManagerInterface $storeManager,
        private readonly Config $config,
        private readonly Signer $signer
    ) {
    }

    public function execute(): Json
    {
        $result = $this->jsonFactory->create();
        $result->setHeader('Cache-Control', 'private, no-store, no-cache, must-revalidate, max-age=0', true);

        if (!$this->config->isEnabled()) {
            return $result->setHttpResponseCode(404)->setData(['error' => 'Stock check is not enabled.']);
        }

        $productId = (int) $this->request->getParam('product');
        if ($productId <= 0) {
            return $result->setHttpResponseCode(400)->setData(['error' => 'Missing product.']);
        }

        try {
            $storeId = (int) $this->storeManager->getStore()->getId();
            $product = $this->productRepository->getById($productId, false, $storeId);
        } catch (NoSuchEntityException) {
            return $result->setHttpResponseCode(404)->setData(['error' => 'Product not found.']);
        }

        $websiteId = (int) $this->storeManager->getStore()->getWebsiteId();
        if ((int) $product->getStatus() !== Status::STATUS_ENABLED
            || !in_array($websiteId, array_map('intval', (array) $product->getWebsiteIds()), true)
            || (string) $product->getSku() === '') {
            return $result->setHttpResponseCode(404)->setData(['error' => 'Product not found.']);
        }

        return $result->setData([
            'url' => $this->signer->popupUrl(
                $this->config->getApiUrl(),
                $this->config->getSecretKey(),
                $this->config->getAccountId(),
                (string) $product->getSku(),
                $this->config->getLinkTtlSeconds(),
                (string) $product->getName()
            ),
        ]);
    }
}
