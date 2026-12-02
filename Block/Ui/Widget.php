<?php
/*
 * (c) NETZKOLLEKTIV GmbH <kontakt@netzkollektiv.com>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Netzkollektiv\EasyCredit\Block\Ui;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Store\Model\ScopeInterface;
use Netzkollektiv\EasyCredit\Helper\Payment as PaymentHelper;
use Netzkollektiv\EasyCredit\ViewModel\WebComponents;

class Widget extends Template
{
    /**
     * @var ScopeConfigInterface
     */
    protected $scopeConfig;

    /**
     * @var CheckoutSession
     */
    protected $checkoutSession;

    /**
     * @var PaymentHelper
     */
    protected $paymentHelper;

    /**
     * @var WebComponents
     */
    protected $webComponents;

    public function __construct(
        Context $context,
        CheckoutSession $checkoutSession,
        PaymentHelper $paymentHelper,
        WebComponents $webComponents,
        array $data = []
    ) {
        $this->checkoutSession = $checkoutSession;
        $this->scopeConfig = $context->getScopeConfig();
        $this->paymentHelper = $paymentHelper;
        $this->webComponents = $webComponents;

        parent::__construct($context, $data);
    }

    public function getApiKey()
    {
        return $this->scopeConfig->getValue(
            'payment/easycredit/credentials/api_key',
            ScopeInterface::SCOPE_STORE
        );
    }

    public function getStoreCode()
    {
        return $this->_storeManager->getStore()
            ->getCode();
    }

    public function getConfigValue($key)
    {
        return $this->scopeConfig->getValue(
            'payment/easycredit/' . $key,
            ScopeInterface::SCOPE_STORE
        );
    }

    public function getAmount(): ?float
    {
        $amount = $this->getData('amount');
        if ($amount !== null && $amount !== '') {
            return (float) $amount;
        }

        $totals = $this->checkoutSession->getQuote()
            ->getTotals();
        if (! isset($totals['grand_total'])) {
            return null;
        }

        return (float) $totals['grand_total']->getValue();
    }

    public function getPaymentHelper()
    {
        return $this->paymentHelper;
    }

    public function getWebComponents(): WebComponents
    {
        return $this->webComponents;
    }
}
