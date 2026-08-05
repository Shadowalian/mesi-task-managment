<?php

namespace Tests\Unit\StateMachines;

use App\Enums\OrderStatus;
use App\Exceptions\InvalidStateTransition;
use App\StateMachines\OrderStateMachine;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OrderStateMachineTest extends TestCase
{
    private OrderStateMachine $machine;

    protected function setUp(): void
    {
        parent::setUp();

        $this->machine = new OrderStateMachine;
    }

    #[Test]
    public function it_allows_draft_to_quotation(): void
    {
        $this->assertTrue(
            $this->machine->canTransition(OrderStatus::Draft, OrderStatus::Quotation),
        );

        $this->machine->assertTransition(OrderStatus::Draft, OrderStatus::Quotation);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_allows_confirmed_to_waiting_design(): void
    {
        $this->assertTrue(
            $this->machine->canTransition(OrderStatus::Confirmed, OrderStatus::WaitingDesign),
        );

        $this->machine->assertTransition(OrderStatus::Confirmed, OrderStatus::WaitingDesign);

        $this->assertTrue(true);
    }

    #[Test]
    public function cancelled_is_terminal(): void
    {
        $this->assertTrue($this->machine->isTerminal(OrderStatus::Cancelled));

        $this->assertFalse(
            $this->machine->canTransition(OrderStatus::Cancelled, OrderStatus::Draft),
        );
    }

    #[Test]
    public function invalid_transition_throws_invalid_state_transition(): void
    {
        $this->expectException(InvalidStateTransition::class);
        $this->expectExceptionMessage('Invalid order state transition from [draft] to [confirmed].');

        $this->machine->assertTransition(OrderStatus::Draft, OrderStatus::Confirmed);
    }
}
