<?php

namespace Tests\Unit;

use App\Enums\OrderStatus;
use PHPUnit\Framework\TestCase;

class OrderStatusTest extends TestCase
{
    public function test_valid_transitions_from_new(): void
    {
        $status = OrderStatus::New;

        $this->assertTrue($status->canTransitionTo(OrderStatus::Confirmed->value));
        $this->assertTrue($status->canTransitionTo(OrderStatus::Cancelled->value));
        $this->assertFalse($status->canTransitionTo(OrderStatus::Processing->value));
        $this->assertFalse($status->canTransitionTo(OrderStatus::Shipped->value));
    }

    public function test_valid_transitions_from_confirmed(): void
    {
        $status = OrderStatus::Confirmed;

        $this->assertTrue($status->canTransitionTo(OrderStatus::Processing->value));
        $this->assertTrue($status->canTransitionTo(OrderStatus::Cancelled->value));
        $this->assertFalse($status->canTransitionTo(OrderStatus::New->value));
    }

    public function test_valid_transitions_from_processing(): void
    {
        $status = OrderStatus::Processing;

        $this->assertTrue($status->canTransitionTo(OrderStatus::Shipped->value));
        $this->assertFalse($status->canTransitionTo(OrderStatus::Cancelled->value));
    }

    public function test_valid_transitions_from_shipped(): void
    {
        $status = OrderStatus::Shipped;

        $this->assertTrue($status->canTransitionTo(OrderStatus::Completed->value));
        $this->assertFalse($status->canTransitionTo(OrderStatus::Cancelled->value));
    }

    public function test_terminal_statuses_have_no_transitions(): void
    {
        $this->assertTrue(OrderStatus::Completed->isTerminal());
        $this->assertTrue(OrderStatus::Cancelled->isTerminal());

        foreach (OrderStatus::cases() as $case) {
            if ($case->isTerminal()) {
                foreach (OrderStatus::cases() as $target) {
                    $this->assertFalse($case->canTransitionTo($target->value));
                }
            }
        }
    }

    public function test_is_valid_status(): void
    {
        $this->assertTrue(OrderStatus::isValid('new'));
        $this->assertTrue(OrderStatus::isValid('confirmed'));
        $this->assertFalse(OrderStatus::isValid('invalid'));
        $this->assertFalse(OrderStatus::isValid(''));
    }
}
