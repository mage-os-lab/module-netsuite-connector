<?php declare(strict_types=1);
/**
 * RocketWeb
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Open Software License (OSL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available through the world-wide-web at this URL:
 * http://opensource.org/licenses/osl-3.0.php
 *
 * @category  RocketWeb
 * @package   MageOS_NetSuiteConnector
 * @copyright Copyright (c) 2026 RocketWeb (http://rocketweb.com)
 * @license   http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 * @author    Rocket Web Inc.
 */

namespace MageOS\NetSuiteConnector\Test\Unit\Core\Fake;

/**
 * Stands in for the generated extension attributes of an order, invoice or shipment. The unit test bootstrap of
 * Magento generates empty extension classes, so the real methods exist only after setup:di:compile.
 */
class SalesExtensionAttributes
{
    /**
     * @var string|null
     */
    private ?string $netsuiteInternalId = null;

    /**
     * @var string|null
     */
    private ?string $netsuiteLastImportDate = null;

    /**
     * Get the NetSuite id
     *
     * @return string|null
     */
    public function getNetsuiteInternalId(): ?string
    {
        return $this->netsuiteInternalId;
    }

    /**
     * Set the NetSuite id
     *
     * @param string|null $netsuiteInternalId
     * @return $this
     */
    public function setNetsuiteInternalId(?string $netsuiteInternalId): self
    {
        $this->netsuiteInternalId = $netsuiteInternalId;
        return $this;
    }

    /**
     * Get the date of the last import from NetSuite
     *
     * @return string|null
     */
    public function getNetsuiteLastImportDate(): ?string
    {
        return $this->netsuiteLastImportDate;
    }

    /**
     * Set the date of the last import from NetSuite
     *
     * @param string|null $netsuiteLastImportDate
     * @return $this
     */
    public function setNetsuiteLastImportDate(?string $netsuiteLastImportDate): self
    {
        $this->netsuiteLastImportDate = $netsuiteLastImportDate;
        return $this;
    }
}
