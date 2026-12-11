<?php

/**
 * TOBENTO
 *
 * @copyright   Tobias Strub, TOBENTO
 * @license     MIT License, see LICENSE file distributed with this source code.
 * @author      Tobias Strub
 * @link        https://www.tobento.ch
 */

declare(strict_types=1);

namespace Tobento\Service\User\Test;

use PHPUnit\Framework\TestCase;
use Tobento\Service\Support\Arrayable;
use Tobento\Service\User\Address;
use Tobento\Service\User\AddressesInterface;
use Tobento\Service\User\CurrentAddressesInterface;
use Tobento\Service\User\InMemoryAddresses;

class InMemoryAddressesTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $currentAddresses = new InMemoryAddresses();

        $this->assertInstanceOf(CurrentAddressesInterface::class, $currentAddresses);
        $this->assertInstanceOf(AddressesInterface::class, $currentAddresses);
        $this->assertInstanceOf(\IteratorAggregate::class, $currentAddresses);
        $this->assertInstanceOf(Arrayable::class, $currentAddresses);
    }

    public function testAddMethodKeepsAddressesInMemoryOnly()
    {
        $_SESSION = [];
        $currentAddresses = new InMemoryAddresses();
        $paymentAddress = new Address(key: 'checkout.payment');

        $currentAddresses->add($paymentAddress);

        $this->assertSame($paymentAddress, $currentAddresses->get(key: 'checkout.payment'));
        $this->assertSame([], new InMemoryAddresses()->all());
        $this->assertSame([], $_SESSION);
    }

    public function testGetMethodCreatesAndAddsMissingAddress()
    {
        $currentAddresses = new InMemoryAddresses();

        $shippingAddress = $currentAddresses->get(key: 'checkout.shipping');

        $this->assertSame('checkout.shipping', $shippingAddress->key());
        $this->assertTrue($currentAddresses->has(key: 'checkout.shipping'));
    }
}