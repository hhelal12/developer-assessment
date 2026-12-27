<?php
declare(strict_types=1);

namespace Mindzer\SupplierProducts\Model;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\HTTP\Client\CurlFactory;
use Magento\Framework\Serialize\Serializer\Json;

class ApiClient
{
    private const TIMEOUT = 5;
    private const MAX_PAGES = 50;

    public function __construct(
        private readonly Config $config,
        private readonly CurlFactory $curlFactory,
        private readonly Json $json
    ) {
    }

    public function fetchAll(): array
    {
        $products = [];
        $page = 1;

        do {
            $data = $this->fetchPage($page);
            $products = array_merge($products, $data['products']);
            $totalPages = (int) ($data['meta']['total_pages'] ?? 1);
            $page++;
        } while ($page <= min($totalPages, self::MAX_PAGES));

        return [
            'currency' => (string) ($data['currency'] ?? ''),
            'products' => $products,
        ];
    }

    private function fetchPage(int $page): array
    {
        $curl = $this->curlFactory->create();
        $curl->setTimeout(self::TIMEOUT);
        $curl->addHeader('Token', $this->config->getToken());
        $curl->addHeader('Private-Key', $this->config->getPrivateKey());
        $curl->get($this->config->getUrl() . '?page=' . $page);

        if ($curl->getStatus() !== 200) {
            throw new LocalizedException(__('Supplier API returned status %1', $curl->getStatus()));
        }

        $data = $this->json->unserialize($curl->getBody());

        if (!isset($data['products']) || !is_array($data['products'])) {
            throw new LocalizedException(__('Unexpected supplier API response'));
        }

        return $data;
    }
}