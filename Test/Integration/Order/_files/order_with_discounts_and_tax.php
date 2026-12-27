<?php
/**
 * Copyright © 2016 Magento. All rights reserved.
 * See COPYING.txt for license details.
 */

use Magento\Sales\Model\Order\Payment;

// @codingStandardsIgnoreFile

require 'default_rollback.php';
require 'product_simple_taxable.php';
/** @var \Magento\Catalog\Model\Product $product */

$addressData = include __DIR__ . '/address_data.php';

$objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

$billingAddress = $objectManager->create('Magento\Sales\Model\Order\Address', ['data' => $addressData]);
$billingAddress->setAddressType('billing');

$shippingAddress = clone $billingAddress;
$shippingAddress->setId(null)->setAddressType('shipping');

/** @var Payment $payment */
$payment = $objectManager->create(Payment::class);
$payment->setMethod('checkmo')
    ->setAdditionalInformation([
        'token_metadata' => [
            'token' => 'f34vjw',
            'customer_id' => 1
        ]
    ]);

/** @var \Magento\Sales\Model\Order\Item $orderItem */
$orderItem = $objectManager->create('Magento\Sales\Model\Order\Item');
$orderItem->setProductId($product->getId())->setQtyOrdered(2);
$orderItem->setBasePrice($product->getPrice());
$orderItem->setPrice($product->getPrice());
$orderItem->setRowTotal($product->getPrice());
$orderItem->setSku($product->getSku());
$orderItem->setWeight($product->getWeight());
$orderItem->setProductType('simple');
$orderItem->setTaxAmount(2.25);
$orderItem->setDiscountAmount(1.25);

/** @var \Magento\Sales\Model\Order\Item $orderItem2 */
$orderItem2 = $objectManager->create('Magento\Sales\Model\Order\Item');
$orderItem2->setProductId($product->getId())->setQtyOrdered(1);
$orderItem2->setBasePrice($product->getPrice());
$orderItem2->setPrice($product->getPrice());
$orderItem2->setRowTotal($product->getPrice());
$orderItem2->setSku($product->getSku());
$orderItem2->setWeight($product->getWeight());
$orderItem2->setProductType('simple');
$orderItem2->setTaxAmount(1.00);
$orderItem2->setDiscountAmount(0.50);

/** @var \Magento\Sales\Model\Order $order */
$order = $objectManager->create('Magento\Sales\Model\Order');
$order->setIncrementId(
    '100000001'
)->setState(
    \Magento\Sales\Model\Order::STATE_PROCESSING
)->setStatus(
    $order->getConfig()->getStateDefaultStatus(\Magento\Sales\Model\Order::STATE_PROCESSING)
)->setSubtotal(
    100
)->setGrandTotal(
    100
)->setBaseSubtotal(
    100
)->setBaseGrandTotal(
    100
)->setTaxAmount(
    2.50
)->setShippingTaxAmount(
    0.25
)->setDiscountAmount(
    1.50
)->setShippingDiscountAmount(
    1.00
)->setCustomerIsGuest(
    true
)->setCustomerEmail(
    'customer@null.com'
)->setCustomerId(
    1
)->setBillingAddress(
    $billingAddress
)->setShippingAddress(
    $shippingAddress
)->setStoreId(
    $objectManager->get('Magento\Store\Model\StoreManagerInterface')->getStore()->getId()
)->addItem(
    $orderItem
)->addItem(
    $orderItem2
)->setPayment(
    $payment
);
$order->save();

$order->setShippingMethod('flatrate_flatrate');
$order->setShippingDescription('Flat Rate - Fixed');

$order->save();
