<?php
declare(strict_types=1);

namespace Mindzer\SupplierProducts\Model;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Psr\Log\LoggerInterface;

class ProductProvider
{
    private const CACHE_KEY = 'mindzer_supplier_products_';
    private const LIFETIME = 900;
    private const FAILURE_LIFETIME = 60;

    public function __construct(
        private readonly Config $config,
        private readonly ApiClient $apiClient,
        private readonly CacheInterface $cache,
        private readonly Json $json,
        private readonly LoggerInterface $logger
    ) {
    }

    public function getData(): array
    {
        $empty = ['currency' => '', 'products' => []];

        if (!$this->config->isEnabled()) {
            return $empty;
        }

        $key = self::CACHE_KEY . hash('sha256', $this->config->getUrl());
        $cached = $this->cache->load($key);

        if ($cached) {
            $data = $this->json->unserialize($cached);
        } else {
            try {
                $data = $this->apiClient->fetchAll();
                $lifetime = self::LIFETIME;
            } catch (\Throwable $e) {
                $this->logger->error('Supplier API: ' . $e->getMessage());
                $data = $empty;
                $lifetime = self::FAILURE_LIFETIME;
            }
            $this->cache->save($this->json->serialize($data), $key, [], $lifetime);
        }

        foreach ($data['products'] as &$product) {
            $product['final_price'] = $this->getFinalPrice($product);
        }
        unset($product);

        return $data;
    }

    private function getFinalPrice(array $product): float
    {
        $price = (float) $product['price'];

        if (empty($product['special_price'])) {
            return $price;
        }

        $now = time();
        $from = $product['special_from'] ?? null;
        $to = $product['special_to'] ?? null;

        if (($from && $now < strtotime($from)) || ($to && $now > strtotime($to))) {
            return $price;
        }

        return (float) $product['special_price'];
    }
}