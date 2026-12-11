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
use Tobento\Service\Session\Session;
use Tobento\Service\Session\SessionInterface;
use Tobento\Service\Support\Arrayable;
use Tobento\Service\User\Address;
use Tobento\Service\User\AddressesInterface;
use Tobento\Service\User\AddressFactory;
use Tobento\Service\User\AddressFactoryInterface;
use Tobento\Service\User\AddressInterface;
use Tobento\Service\User\CurrentAddressesInterface;
use Tobento\Service\User\SessionAddresses;

class SessionAddressesTest extends TestCase
{
    protected function setUp(): void
    {
        // the session is not started, it works on $_SESSION, kept between the tests:
        $_SESSION = [];
    }

    protected function createSession(string $name = 'sess'): SessionInterface
    {
        return new Session(
            name: $name,
            maxlifetime: 1800,
            cookiePath: '/',
            cookieDomain: '',
            cookieSamesite: 'Strict',
            secure: true,
            httpOnly: true,
            saveHandler: null,
        );
    }

    public function testThatImplementsInterfaces()
    {
        $currentAddresses = new SessionAddresses(session: $this->createSession());

        $this->assertInstanceOf(CurrentAddressesInterface::class, $currentAddresses);
        $this->assertInstanceOf(AddressesInterface::class, $currentAddresses);
        $this->assertInstanceOf(\IteratorAggregate::class, $currentAddresses);
        $this->assertInstanceOf(Arrayable::class, $currentAddresses);
    }

    public function testDefaultValues()
    {
        $session = $this->createSession();
        $currentAddresses = new SessionAddresses(session: $session);
        $currentAddresses->add(new Address(key: 'checkout.payment'));

        $this->assertTrue($session->has('current_addresses'));
        $this->assertInstanceOf(AddressFactoryInterface::class, $currentAddresses->addressFactory());
    }

    public function testConstructorWithAllParameters()
    {
        $session = $this->createSession();
        $addressFactory = new AddressFactory();

        $currentAddresses = new SessionAddresses(
            session: $session,
            key: 'visitor_addresses',
            addressFactory: $addressFactory,
        );
        $currentAddresses->add(new Address(key: 'checkout.payment'));

        $this->assertTrue($session->has('visitor_addresses'));
        $this->assertFalse($session->has('current_addresses'));
        $this->assertSame($addressFactory, $currentAddresses->addressFactory());
    }

    public function testHasMethodReturnsTrueIfStoredInSession()
    {
        $session = $this->createSession();
        new SessionAddresses(session: $session)->add(new Address(key: 'checkout.payment'));

        $currentAddresses = new SessionAddresses(session: $session);

        $this->assertTrue($currentAddresses->has(key: 'checkout.payment'));
    }

    public function testHasMethodReturnsFalseIfMissing()
    {
        $session = $this->createSession();
        new SessionAddresses(session: $session)->add(new Address(key: 'checkout.payment'));

        $currentAddresses = new SessionAddresses(session: $session);

        $this->assertFalse($currentAddresses->has(key: 'checkout.shipping'));

        // the key as a whole, not a prefix of another:
        $this->assertFalse($currentAddresses->has(key: 'checkout'));
    }

    public function testHasMethodWithParametersChecksValues()
    {
        $session = $this->createSession();
        new SessionAddresses(session: $session)->add(new Address(key: 'checkout.payment', firstname: 'Anna'));

        $currentAddresses = new SessionAddresses(session: $session);

        $this->assertTrue($currentAddresses->has(key: 'checkout.payment', with: ['firstname']));
        $this->assertFalse($currentAddresses->has(key: 'checkout.payment', with: ['firstname', 'lastname']));
    }

    public function testGetMethodReturnsAddressStoredInSession()
    {
        $session = $this->createSession();
        new SessionAddresses(session: $session)->add(new Address(key: 'checkout.payment', email: 'info@example.com'));

        $paymentAddress = new SessionAddresses(session: $session)->get(key: 'checkout.payment');

        $this->assertInstanceOf(AddressInterface::class, $paymentAddress);
        $this->assertSame('checkout.payment', $paymentAddress->key());
        $this->assertSame('info@example.com', $paymentAddress->email());
    }

    public function testGetMethodReturnsEmptyAddressNotStoredIfMissing()
    {
        $session = $this->createSession();
        $currentAddresses = new SessionAddresses(session: $session);

        $shippingAddress = $currentAddresses->get(key: 'checkout.shipping');

        $this->assertInstanceOf(AddressInterface::class, $shippingAddress);
        $this->assertSame('checkout.shipping', $shippingAddress->key());
        $this->assertSame('', $shippingAddress->email());

        // reading does not change the addresses:
        $this->assertFalse($currentAddresses->has(key: 'checkout.shipping'));
        $this->assertSame([], $currentAddresses->all());
        $this->assertFalse($session->has('current_addresses'));
    }

    public function testAddMethodWritesToSession()
    {
        $session = $this->createSession();
        $currentAddresses = new SessionAddresses(session: $session);

        $this->assertSame($currentAddresses, $currentAddresses->add(new Address(key: 'checkout.payment', email: 'info@example.com')));

        $stored = $session->get('current_addresses');
        $this->assertCount(1, $stored);
        $this->assertSame('checkout.payment', $stored[0]['key']);
        $this->assertSame('info@example.com', $stored[0]['email']);
    }

    public function testAddMethodReplacesAddressWithSameKey()
    {
        $session = $this->createSession();
        $currentAddresses = new SessionAddresses(session: $session);
        $paymentAddress = new Address(key: 'checkout.payment', postcode: '8001');

        $currentAddresses->add($paymentAddress);
        $currentAddresses->add($paymentAddress->withPostcode('8000'));

        $this->assertCount(1, $session->get('current_addresses'));
        $this->assertSame('8000', new SessionAddresses(session: $session)->get(key: 'checkout.payment')->postcode());
    }

    public function testAddMethodWithoutAddressesKeepsSession()
    {
        $session = $this->createSession();
        new SessionAddresses(session: $session)->add(new Address(key: 'checkout.payment'));

        // e.g. the add() of the parent constructor, with no addresses:
        new SessionAddresses(session: $session)->add();

        $this->assertCount(1, $session->get('current_addresses'));
    }

    public function testAddressMethodCreatesAndWritesToSession()
    {
        $session = $this->createSession();
        $currentAddresses = new SessionAddresses(session: $session);

        $paymentAddress = $currentAddresses->address(['key' => 'checkout.payment', 'city' => 'Zürich']);

        $this->assertInstanceOf(AddressInterface::class, $paymentAddress);
        $this->assertSame('Zürich', new SessionAddresses(session: $session)->get(key: 'checkout.payment')->city());
    }

    public function testDeleteMethodWritesToSession()
    {
        $session = $this->createSession();
        $currentAddresses = new SessionAddresses(session: $session);
        $currentAddresses->add(new Address(key: 'checkout.payment'));

        $this->assertSame($currentAddresses, $currentAddresses->delete(key: 'checkout.payment'));
        $this->assertFalse($currentAddresses->has(key: 'checkout.payment'));
        $this->assertSame([], $session->get('current_addresses'));
    }

    public function testDeleteMethodKeepsOtherKeys()
    {
        $session = $this->createSession();
        $currentAddresses = new SessionAddresses(session: $session);
        $currentAddresses->add(new Address(key: 'checkout.payment'), new Address(key: 'form.contact'));

        $currentAddresses->delete(key: 'checkout.payment');

        $currentAddresses = new SessionAddresses(session: $session);
        $this->assertFalse($currentAddresses->has(key: 'checkout.payment'));
        $this->assertTrue($currentAddresses->has(key: 'form.contact'));
    }

    public function testDeleteMethodIgnoresMissingKey()
    {
        $session = $this->createSession();
        $currentAddresses = new SessionAddresses(session: $session);
        $currentAddresses->add(new Address(key: 'form.contact'));

        $currentAddresses->delete(key: 'checkout.payment');

        $this->assertCount(1, $session->get('current_addresses'));
    }

    public function testAllMethodLoadsFromSession()
    {
        $session = $this->createSession();
        new SessionAddresses(session: $session)->add(new Address(key: 'checkout.payment'), new Address(key: 'checkout.shipping'));

        $addresses = new SessionAddresses(session: $session)->all();

        $this->assertSame(['checkout.payment', 'checkout.shipping'], array_keys($addresses));
        $this->assertInstanceOf(AddressInterface::class, $addresses['checkout.payment']);
    }

    public function testFilterMethodLoadsFromSession()
    {
        $session = $this->createSession();
        new SessionAddresses(session: $session)->add(new Address(key: 'checkout.payment'), new Address(key: 'form.contact'));

        $filtered = new SessionAddresses(session: $session)->filter(
            fn (AddressInterface $address): bool => str_starts_with($address->key(), 'checkout.')
        );

        $this->assertSame(['checkout.payment'], array_keys($filtered->all()));
    }

    public function testGroupMethodLoadsFromSession()
    {
        $session = $this->createSession();
        new SessionAddresses(session: $session)->add(
            new Address(key: 'checkout.payment', group: 'checkout'),
            new Address(key: 'form.contact', group: 'form'),
        );

        $grouped = new SessionAddresses(session: $session)->group(group: 'checkout');

        $this->assertSame(['checkout.payment'], array_keys($grouped->all()));
    }

    public function testGetIteratorMethodLoadsFromSession()
    {
        $session = $this->createSession();
        new SessionAddresses(session: $session)->add(new Address(key: 'checkout.payment'));

        $keys = [];

        foreach (new SessionAddresses(session: $session) as $key => $address) {
            $keys[] = $key;
        }

        $this->assertSame(['checkout.payment'], $keys);
    }

    public function testToArrayMethodLoadsFromSession()
    {
        $session = $this->createSession();
        new SessionAddresses(session: $session)->add(new Address(key: 'checkout.payment', email: 'info@example.com'));

        $addresses = new SessionAddresses(session: $session)->toArray();

        $this->assertCount(1, $addresses);
        $this->assertSame('info@example.com', $addresses[0]['email']);
    }

    public function testLoadsOnFirstAccessNotOnCreation()
    {
        $session = $this->createSession();
        $currentAddresses = new SessionAddresses(session: $session);

        // stored after the creation, e.g. as the session is started later:
        new SessionAddresses(session: $session)->add(new Address(key: 'checkout.payment'));

        $this->assertTrue($currentAddresses->has(key: 'checkout.payment'));
    }

    public function testLoadSkipsInvalidEntries()
    {
        $session = $this->createSession();
        $session->set('current_addresses', [
            'invalid',
            ['email' => 'without-key@example.com'],
            ['key' => '', 'email' => 'empty-key@example.com'],
            ['key' => 1, 'email' => 'int-key@example.com'],
            ['key' => 'checkout.payment', 'email' => 'info@example.com'],
        ]);

        $addresses = new SessionAddresses(session: $session)->all();

        $this->assertSame(['checkout.payment'], array_keys($addresses));
        $this->assertSame('info@example.com', $addresses['checkout.payment']->email());
    }

    public function testLoadIgnoresSessionValueNotAnArray()
    {
        $session = $this->createSession();
        $session->set('current_addresses', 'invalid');

        $this->assertSame([], new SessionAddresses(session: $session)->all());
    }
}