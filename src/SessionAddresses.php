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

namespace Tobento\Service\User;

use Tobento\Service\Session\SessionInterface;

/**
 * The current addresses stored in the session: loaded on the first access (not on creation, as the session
 * may not be started yet), written on add() and delete() (write-through, no separate save).
 * get() of a missing key returns an empty address, not stored.
 */
class SessionAddresses extends Addresses implements CurrentAddressesInterface
{
    /**
     * @var bool True if the addresses are loaded from the session.
     */
    protected bool $loaded = false;

    /**
     * Create a new SessionAddresses.
     *
     * @param SessionInterface $session
     * @param string $key The session key.
     * @param null|AddressFactoryInterface $addressFactory
     */
    public function __construct(
        protected SessionInterface $session,
        protected string $key = 'current_addresses',
        null|AddressFactoryInterface $addressFactory = null,
    ) {
        parent::__construct($addressFactory);
    }

    /**
     * Returns true if the address with the key exists, optionally with the specified values.
     *
     * @param string $key
     * @param array<array-key, mixed> $with
     * @return bool
     */
    public function has(string $key = 'primary', array $with = []): bool
    {
        $this->load();
        return parent::has($key, $with);
    }

    /**
     * Returns the address by key, an empty address with the key if it does not exist, not stored.
     *
     * @param string $key The address key such as 'checkout.payment'.
     * @return AddressInterface
     */
    public function get(string $key = 'primary'): AddressInterface
    {
        $this->load();

        return $this->addresses[$key] ?? $this->create(['key' => $key]);
    }

    /**
     * Adds the addresses, replacing the ones with the same key, and writes them to the session.
     *
     * @param AddressInterface ...$addresses
     * @return static $this
     */
    public function add(AddressInterface ...$addresses): static
    {
        // nothing to add, e.g. the parent constructor, so the session is not overwritten:
        if (empty($addresses)) {
            return $this;
        }

        $this->load();
        parent::add(...$addresses);
        $this->write();
        return $this;
    }

    /**
     * Deletes the address with the key and writes the addresses to the session.
     *
     * @param string $key
     * @return static $this
     */
    public function delete(string $key): static
    {
        $this->load();
        parent::delete($key);
        $this->write();
        return $this;
    }

    /**
     * Returns all addresses.
     *
     * @return array<string, AddressInterface>
     */
    public function all(): array
    {
        $this->load();
        return parent::all();
    }

    /**
     * Returns a new instance with the filtered addresses.
     *
     * @param callable $callback
     * @return static
     */
    public function filter(callable $callback): static
    {
        $this->load();
        return parent::filter($callback);
    }

    /**
     * Loads the addresses from the session once, invalid entries are skipped.
     *
     * @return void
     */
    protected function load(): void
    {
        if ($this->loaded) {
            return;
        }

        $this->loaded = true;
        $stored = $this->session->get($this->key, []);

        if (!is_array($stored)) {
            return;
        }

        foreach ($stored as $address) {
            if (is_array($address) && is_string($address['key'] ?? null) && $address['key'] !== '') {
                parent::add($this->create($address));
            }
        }
    }

    /**
     * Writes the addresses to the session.
     *
     * @return void
     */
    protected function write(): void
    {
        $this->session->set($this->key, $this->toArray());
    }
}