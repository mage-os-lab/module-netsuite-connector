<?php declare(strict_types=1);

namespace MageOS\NetSuiteConnector\Test\Integration\Core\Model\Process\Import;

use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Helper\Bootstrap;
use MageOS\NetSuiteConnector\Invoice\Model\Process\Import\Cashsale;
use MageOS\NetSuiteConnector\Order\Model\Process\Import\Order;
use MageOS\NetSuiteConnector\Shipment\Model\Process\Import\Shipment;
use NetSuite\Classes\CashSale as NetSuiteCashSale;
use NetSuite\Classes\ItemFulfillment;
use NetSuite\Classes\Record;
use NetSuite\Classes\SalesOrder;

/**
 * Orders, invoices and shipments that existed before the connector was installed have a NetSuite id but no import
 * date. NetSuite updates for them must count as not imported yet.
 *
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
class MissingImportDateTest extends \PHPUnit\Framework\TestCase
{
    private const NETSUITE_ID = 24769243;

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testAnOrderWithoutAnImportDateIsNotImportedYet(): void
    {
        $this->assertImportStateFollowsTheImportDate('sales_order', Order::class, new SalesOrder());
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/invoice.php
     */
    public function testAnInvoiceWithoutAnImportDateIsNotImportedYet(): void
    {
        $this->assertImportStateFollowsTheImportDate('sales_invoice', Cashsale::class, new NetSuiteCashSale());
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/shipment.php
     */
    public function testAShipmentWithoutAnImportDateIsNotImportedYet(): void
    {
        $this->assertImportStateFollowsTheImportDate('sales_shipment', Shipment::class, new ItemFulfillment());
    }

    /**
     * Assert that a missing import date means "not imported" and that a newer import date still means "imported"
     *
     * @param string $table
     * @param string $processorClass
     * @param Record $record
     * @return void
     */
    private function assertImportStateFollowsTheImportDate(string $table, string $processorClass, Record $record): void
    {
        $record->internalId = self::NETSUITE_ID;
        $record->lastModifiedDate = '2026-10-13T19:00:00.000-07:00';

        $this->linkToNetSuite($table, null);
        $this->assertFalse($this->createProcessor($processorClass)->isAlreadyImported($record));

        $this->linkToNetSuite($table, '2026-12-01 00:00:00');
        $this->assertTrue($this->createProcessor($processorClass)->isAlreadyImported($record));
    }

    /**
     * Create the import processor without the entities that an earlier processor cached
     *
     * @param string $processorClass
     * @return Order|Cashsale|Shipment
     */
    private function createProcessor(string $processorClass)
    {
        $objectManager = Bootstrap::getObjectManager();

        return match ($processorClass) {
            Order::class => $objectManager->create(Order::class, [
                'orderRegistry' => $objectManager->create(\MageOS\NetSuiteConnector\Order\Model\OrderRegistry::class),
            ]),
            Cashsale::class => $objectManager->create(Cashsale::class, [
                'invoiceRegistry' => $objectManager->create(
                    \MageOS\NetSuiteConnector\Invoice\Model\InvoiceRegistry::class
                ),
            ]),
            Shipment::class => $objectManager->create(Shipment::class, [
                'shipmentRegistry' => $objectManager->create(
                    \MageOS\NetSuiteConnector\Shipment\Model\ShipmentRegistry::class
                ),
            ]),
        };
    }

    /**
     * Write the NetSuite fields to the newest row of the table
     *
     * @param string $table
     * @param string|null $importDate
     * @return void
     */
    private function linkToNetSuite(string $table, ?string $importDate): void
    {
        $resource = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        $connection = $resource->getConnection();
        $tableName = $resource->getTableName($table);
        $entityId = (int)$connection->fetchOne($connection->select()->from($tableName, ['MAX(entity_id)']));

        $connection->update(
            $tableName,
            ['netsuite_internal_id' => self::NETSUITE_ID, 'netsuite_last_import_date' => $importDate],
            ['entity_id = ?' => $entityId]
        );
    }
}
