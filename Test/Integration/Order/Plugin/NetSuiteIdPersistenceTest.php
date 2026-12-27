<?php declare(strict_types=1);

namespace MageOS\NetSuiteConnector\Test\Integration\Order\Plugin;

use Magento\Framework\App\ResourceConnection;
use Magento\Sales\Api\CreditmemoManagementInterface;
use Magento\Sales\Api\InvoiceRepositoryInterface;
use Magento\Sales\Api\OrderManagementInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Api\ShipmentRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\CreditmemoFactory;
use Magento\TestFramework\Helper\Bootstrap;

/**
 * Saving an order, invoice or shipment through its repository must keep the link to NetSuite, also when the save
 * comes from Magento core and not from the connector.
 *
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
class NetSuiteIdPersistenceTest extends \PHPUnit\Framework\TestCase
{
    private const NETSUITE_ID = '24769243';
    private const IMPORT_DATE = '2026-10-13 19:00:00';

    /**
     * @var \Magento\TestFramework\ObjectManager
     */
    private $objectManager;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testHoldUnholdAndCancelKeepTheNetSuiteId(): void
    {
        $orderId = $this->linkLastEntityToNetSuite('sales_order');
        $orderManagement = $this->objectManager->get(OrderManagementInterface::class);

        $orderManagement->hold($orderId);
        $this->assertLinkedToNetSuite('sales_order', $orderId);

        $orderManagement->unHold($orderId);
        $this->assertLinkedToNetSuite('sales_order', $orderId);

        $orderManagement->cancel($orderId);
        $this->assertLinkedToNetSuite('sales_order', $orderId);
    }

    /**
     * The admin loads the order without the repository before it creates a credit memo
     *
     * @magentoDataFixture Magento/Sales/_files/invoice.php
     */
    public function testRefundKeepsTheNetSuiteId(): void
    {
        $orderId = $this->linkLastEntityToNetSuite('sales_order');
        $order = $this->objectManager->create(Order::class)->load($orderId);
        $creditmemo = $this->objectManager->get(CreditmemoFactory::class)->createByOrder($order);

        $this->objectManager->get(CreditmemoManagementInterface::class)->refund($creditmemo, true);

        $this->assertLinkedToNetSuite('sales_order', $orderId);
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/invoice.php
     */
    public function testInvoiceSaveKeepsTheNetSuiteId(): void
    {
        $invoiceId = $this->linkLastEntityToNetSuite('sales_invoice');
        $invoiceRepository = $this->objectManager->get(InvoiceRepositoryInterface::class);

        $invoice = $invoiceRepository->get($invoiceId);
        $this->assertSame(self::NETSUITE_ID, $invoice->getExtensionAttributes()->getNetsuiteInternalId());
        $invoiceRepository->save($invoice->setEmailSent(1));

        $this->assertLinkedToNetSuite('sales_invoice', $invoiceId);
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/shipment.php
     */
    public function testShipmentSaveKeepsTheNetSuiteId(): void
    {
        $shipmentId = $this->linkLastEntityToNetSuite('sales_shipment');
        $shipmentRepository = $this->objectManager->get(ShipmentRepositoryInterface::class);

        $shipment = $shipmentRepository->get($shipmentId);
        $this->assertSame(self::NETSUITE_ID, $shipment->getExtensionAttributes()->getNetsuiteInternalId());
        $shipmentRepository->save($shipment->setEmailSent(1));

        $this->assertLinkedToNetSuite('sales_shipment', $shipmentId);
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testTheConnectorCanReplaceTheNetSuiteId(): void
    {
        $orderId = $this->linkLastEntityToNetSuite('sales_order');
        $orderRepository = $this->objectManager->get(OrderRepositoryInterface::class);

        $order = $orderRepository->get($orderId);
        $order->getExtensionAttributes()->setNetsuiteInternalId('555');
        $orderRepository->save($order);

        $this->assertSame('555', (string)$this->fetchRow('sales_order', $orderId)['netsuite_internal_id']);
    }

    /**
     * Write the NetSuite fields to the newest row of the table, outside of the repositories
     *
     * @param string $table
     * @return int
     */
    private function linkLastEntityToNetSuite(string $table): int
    {
        $resource = $this->objectManager->get(ResourceConnection::class);
        $connection = $resource->getConnection();
        $tableName = $resource->getTableName($table);
        $entityId = (int)$connection->fetchOne($connection->select()->from($tableName, ['MAX(entity_id)']));

        $connection->update(
            $tableName,
            ['netsuite_internal_id' => self::NETSUITE_ID, 'netsuite_last_import_date' => self::IMPORT_DATE],
            ['entity_id = ?' => $entityId]
        );

        return $entityId;
    }

    /**
     * Assert that the stored row still has its NetSuite fields
     *
     * @param string $table
     * @param int $entityId
     * @return void
     */
    private function assertLinkedToNetSuite(string $table, int $entityId): void
    {
        $row = $this->fetchRow($table, $entityId);
        $this->assertSame(self::NETSUITE_ID, (string)$row['netsuite_internal_id']);
        $this->assertSame(self::IMPORT_DATE, $row['netsuite_last_import_date']);
    }

    /**
     * Read the stored row
     *
     * @param string $table
     * @param int $entityId
     * @return array
     */
    private function fetchRow(string $table, int $entityId): array
    {
        $resource = $this->objectManager->get(ResourceConnection::class);
        $connection = $resource->getConnection();

        return $connection->fetchRow(
            $connection->select()->from($resource->getTableName($table))->where('entity_id = ?', $entityId)
        );
    }
}
