<?php
declare(strict_types=1);

namespace Mindzer\SupplierProducts\ViewModel;

use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Mindzer\SupplierProducts\Model\ProductProvider;

class SupplierProducts implements ArgumentInterface
{
    public function __construct(
        private readonly ProductProvider $productProvider,
        private readonly ResolverInterface $localeResolver
    ) {
    }

    public function getData(): array
    {
        return $this->productProvider->getData();
    }

    public function getLanguage(): string
    {
        return str_starts_with($this->localeResolver->getLocale(), 'ar') ? 'ar' : 'en';
    }
}