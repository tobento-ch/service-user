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

/**
 * The addresses of the current user, kept across requests,
 * e.g. the shipping and payment address of the checkout. The keys are set by the caller, e.g. 'checkout.payment',
 * who deletes its own keys when done.
 * Not the address book of the account ($user->addresses()).
 * Addresses are immutable: a changed address is saved by adding it again (replaced by its key).
 */
interface CurrentAddressesInterface extends AddressesInterface {}