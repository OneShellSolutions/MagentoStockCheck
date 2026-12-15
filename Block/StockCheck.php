<?php
declare(strict_types=1);

namespace OneShell\StockCheck\Block;

use Magento\Catalog\Helper\Data as CatalogHelper;
use Magento\Catalog\Model\Product;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use OneShell\StockCheck\Model\Config;

/**
 * "Check availability" button on the product page.
 *
 * Holds no signature or secret, so the page stays safe to full-page-cache;
 * the signed popup link is fetched fresh when the shopper clicks.
 */
class StockCheck extends Template
{
    public function __construct(
        Context $context,
        private readonly Config $config,
        private readonly CatalogHelper $catalogHelper,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getProduct(): ?Product
    {
        return $this->catalogHelper->getProduct();
    }

    public function getButtonLabel(): string
    {
        return $this->config->getButtonLabel();
    }

    public function getWidgetConfig(): array
    {
        $product = $this->getProduct();
        return [
            'linkUrl' => $this->getUrl('oneshellstock/link/index'),
            'productId' => $product ? (int) $product->getId() : 0,
            'apiOrigin' => $this->config->getApiOrigin(),
            'title' => $this->config->getButtonLabel(),
        ];
    }

    protected function _toHtml(): string
    {
        if (!$this->config->isEnabled() || !$this->getProduct() || !$this->getProduct()->getSku()) {
            return '';
        }
        return parent::_toHtml();
    }
}
