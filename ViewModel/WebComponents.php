<?php

declare(strict_types=1);
/*
 * (c) NETZKOLLEKTIV GmbH <kontakt@netzkollektiv.com>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Netzkollektiv\EasyCredit\ViewModel;

use Magento\Framework\View\Element\Block\ArgumentInterface;
use Netzkollektiv\EasyCredit\Service\PrerenderClient;

/**
 * Server-side rendering of the easyCredit web components and the URL of the component bundle.
 */
class WebComponents implements ArgumentInterface
{
    public const COMPONENTS_URL = 'https://ratenkauf.easycredit.de/api/resource/webcomponents/v3/easycredit-components/easycredit-components.esm.js';

    public const ENV_COMPONENTS_URL = 'EASYCREDIT_COMPONENTS_URL';

    private PrerenderClient $prerenderClient;

    private string $componentsUrl;

    public function __construct(
        PrerenderClient $prerenderClient,
        ?string $componentsUrl = null
    ) {
        $this->prerenderClient = $prerenderClient;

        if ($componentsUrl === null) {
            $env = getenv(self::ENV_COMPONENTS_URL);
            $componentsUrl = $env !== false ? $env : '';
        }
        $this->componentsUrl = $componentsUrl;
    }

    public function getComponentsUrl(): string
    {
        $url = trim($this->componentsUrl);

        return $url !== '' ? $url : self::COMPONENTS_URL;
    }

    /**
     * Returns the prerendered markup of an easyCredit web component tag.
     * Falls back to the original tag when the prerender service is not available.
     */
    public function render(string $fragment): string
    {
        $fragment = trim($fragment);
        if ($fragment === '') {
            return '';
        }

        return $this->prerenderClient->render($fragment);
    }

    /**
     * Adds attributes to the first opening tag of a component in already rendered markup.
     * Used for shop-specific attributes that must not be sent to the prerender service.
     */
    public function addAttributes(string $html, string $tagName, string $attributes): string
    {
        $result = preg_replace(
            '/<' . preg_quote($tagName, '/') . '(?=[\s>\/])/i',
            '<' . $tagName . ' ' . trim($attributes),
            $html,
            1
        );

        return \is_string($result) ? $result : $html;
    }
}
