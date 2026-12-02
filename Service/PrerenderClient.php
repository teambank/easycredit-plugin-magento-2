<?php

declare(strict_types=1);
/*
 * (c) NETZKOLLEKTIV GmbH <kontakt@netzkollektiv.com>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Netzkollektiv\EasyCredit\Service;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\HTTP\Client\CurlFactory;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Store\Model\ScopeInterface;
use Netzkollektiv\EasyCredit\Logger\Logger;

/**
 * Renders easyCredit web components through the external Node prerender service.
 *
 * The default base URL is https://ratenkauf.easycredit.de/api/resource/webcomponents/v3/prerender.
 * Set EASYCREDIT_PRERENDER_URL to override it. An empty URL leaves the original tags in place.
 */
class PrerenderClient
{
    public const DEFAULT_URL = 'https://ratenkauf.easycredit.de/api/resource/webcomponents/v3/prerender';

    public const ENV_URL = 'EASYCREDIT_PRERENDER_URL';

    public const CACHE_TAG = 'EASYCREDIT_PRERENDER';

    private const CACHE_TTL = 3600;

    /**
     * The service sends the body only when rendering has finished, so this is
     * both the connect deadline and the render deadline.
     */
    private const RENDER_TIMEOUT_SECONDS = 1.0;

    /**
     * Time one shop request may spend waiting on the prerender service.
     */
    private const REQUEST_BUDGET_SECONDS = 1.0;

    private const XML_PATH_DEBUG = 'payment/easycredit/credentials/debug_logging';

    private CurlFactory $curlFactory;

    private CacheInterface $cache;

    private Json $json;

    private Logger $logger;

    private ScopeConfigInterface $scopeConfig;

    private string $baseUrl;

    /**
     * One failed call ends prerendering for this shop request.
     */
    private bool $unavailable = false;

    private float $spentSeconds = 0.0;

    public function __construct(
        CurlFactory $curlFactory,
        CacheInterface $cache,
        Json $json,
        Logger $logger,
        ScopeConfigInterface $scopeConfig,
        ?string $baseUrl = null
    ) {
        $this->curlFactory = $curlFactory;
        $this->cache = $cache;
        $this->json = $json;
        $this->logger = $logger;
        $this->scopeConfig = $scopeConfig;

        if ($baseUrl === null) {
            $env = getenv(self::ENV_URL);
            $baseUrl = $env !== false ? $env : self::DEFAULT_URL;
        }
        $this->baseUrl = rtrim(trim($baseUrl), '/');
    }

    public function render(string $html): string
    {
        $fragment = trim($html);
        $remainingSeconds = self::REQUEST_BUDGET_SECONDS - $this->spentSeconds;
        if ($fragment === '' || $this->baseUrl === '' || $this->unavailable || $remainingSeconds <= 0) {
            return $html;
        }

        $cacheKey = $this->cacheKey($fragment);
        $cached = $this->cache->load($cacheKey);
        if (\is_string($cached) && $cached !== '') {
            return $cached;
        }

        $limitMs = (int) ceil(min(self::RENDER_TIMEOUT_SECONDS, $remainingSeconds) * 1000);
        $startedAt = microtime(true);

        try {
            /** @var Curl $client */
            $client = $this->curlFactory->create();
            $client->setOption(CURLOPT_CONNECTTIMEOUT_MS, $limitMs);
            $client->setOption(CURLOPT_TIMEOUT_MS, $limitMs);
            $client->setOption(CURLOPT_NOSIGNAL, 1);
            $client->addHeader('Content-Type', 'application/json');
            $client->addHeader('Accept', 'application/json');
            $client->post($this->baseUrl . '/render', (string) $this->json->serialize([
                'html' => $fragment,
                // Declarative shadow DOM keeps the component <style> in the HTML.
                // Scoped serialization drops those styles.
                'options' => [
                    'serializeShadowRoot' => 'declarative-shadow-dom',
                ],
            ]));
            $status = $client->getStatus();
            $data = $this->decode($client->getBody());
        } catch (\Throwable $exception) {
            $this->fail($exception->getMessage());

            return $html;
        } finally {
            $this->spentSeconds += microtime(true) - $startedAt;
        }

        $rendered = isset($data['html']) && \is_string($data['html']) && $data['html'] !== ''
            ? $data['html']
            : null;

        // 422 still carries the rendered markup. Component hooks can throw
        // during prerender without discarding the button HTML.
        if ($rendered === null || $status >= 500) {
            $message = isset($data['error']) && \is_string($data['error']) ? $data['error'] : 'no markup';
            $this->fail($message . ' (HTTP ' . $status . ')');

            return $html;
        }

        $this->cache->save($rendered, $cacheKey, [self::CACHE_TAG], self::CACHE_TTL);

        return $rendered;
    }

    /**
     * @return array<mixed>
     */
    private function decode(string $body): array
    {
        if ($body === '') {
            return [];
        }

        try {
            $data = $this->json->unserialize($body);
        } catch (\InvalidArgumentException $exception) {
            return [];
        }

        return \is_array($data) ? $data : [];
    }

    private function cacheKey(string $fragment): string
    {
        return 'easycredit_prerender_' . sha1($this->baseUrl . "\ndeclarative-shadow-dom\n" . $fragment);
    }

    private function fail(string $message): void
    {
        $this->unavailable = true;
        if (!$this->scopeConfig->isSetFlag(self::XML_PATH_DEBUG, ScopeInterface::SCOPE_STORE)) {
            return;
        }

        $this->logger->error('easyCredit prerender skipped: ' . $message);
    }
}
