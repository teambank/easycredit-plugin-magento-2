<?php

declare(strict_types=1);
/*
 * (c) NETZKOLLEKTIV GmbH <kontakt@netzkollektiv.com>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Netzkollektiv\EasyCredit\ViewModel;

use Magento\Catalog\Helper\Data as CatalogHelper;
use Magento\Catalog\Pricing\Price\FinalPrice;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Final price of the current product, as the price box shows it (data-price-type="finalPrice").
 */
class ProductPrice implements ArgumentInterface
{
    private CatalogHelper $catalogHelper;

    public function __construct(
        CatalogHelper $catalogHelper
    ) {
        $this->catalogHelper = $catalogHelper;
    }

    public function getFinalPrice(): ?float
    {
        $product = $this->catalogHelper->getProduct();
        if (!$product) {
            return null;
        }

        $amount = (float) $product->getPriceInfo()
            ->getPrice(FinalPrice::PRICE_CODE)
            ->getAmount()
            ->getValue();

        return $amount > 0 ? $amount : null;
    }
}
