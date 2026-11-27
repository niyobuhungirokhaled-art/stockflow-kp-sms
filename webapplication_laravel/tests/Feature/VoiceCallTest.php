<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Branch;
use App\Models\Room;
use App\Models\CheckIn;
use App\Models\Conversation;
use App\Models\VoiceCall;
use App\Models\User;
use App\Models\Message;
use App\Models\Plan;
use App\Models\RoomType;
use App\Models\Guest;
use App\Services\VoiceCallService;
use App\Services\LiveKitService;
use App\Jobs\VoiceCallTimeoutJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class VoiceCallTest extends TestCase
{
    use RefreshDatabase;

    protected VoiceCallService $voiceCallService;
    protected Conversation $conversation;
    protected User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        $this->voiceCallService = app(VoiceCallService::class);

        // Seed Plan
        $plan = Plan::create([
            'name' => 'StarterPlan',
            'description' => 'System Plan',
            'price' => 0,
            'max_dukas' => 10,
            'is_active' => true,
        ]);

        // Seed Business
        $business = Business::create([
            'name' => 'Royal Heights',
            'code' => 'BUS-12345',
            'phone' => '1234567890',
            'email' => 'hotel@royalheights.com',
            'status' => 'active',
            'plan_id' => $plan->id,
        ]);

        // Seed Branch
        $branch = Branch::create([
            'business_id' => $business->id,
            'name' => 'Main Wing',
            'code' => 'BR-54321',
            'type' => 'both',
            'is_main' => true,
            'status' => 'active',
        ]);

        // Seed User (Staff)
        $this->staff = User::create([
            'business_id' => $business->id,
            'branch_id' => $branch->id,
            'name' => 'Staff Alice',
            'email' => 'alice@royalheights.com',
            'password' => bcrypt('password'),
        ]);

        // Seed RoomType
        $roomType = RoomType::create([
            'business_id' => $business->id,
            'branch_id' => $branch->id,
            'name' => 'Executive Suite',
            'code' => 'RT-EXEC',
            'capacity' => 2,
            'base_price' => 120000,
            'status' => 'active',
        ]);

        // Seed Room
        $room = Room::create([
            'business_id' => $business->id,
            'branch_id' => $branch->id,
            'room_type_id' => $roomType->id,
            'room_number' => '101',
            'status' => 'available',
        ]);

        // Seed Guest
        $guest = Guest::create([
            'business_id' => $business->id,
            'branch_id' => $branch->id,
            'full_name' => 'Sarah Smith',
            'phone' => '1234567890',
        ]);

        // Seed CheckIn
        $checkIn = CheckIn::create([
            'business_id' => $business->id,
            'branch_id' => $branch->id,
            'room_id' => $room->id,
            'guest_id' => $guest->id,
            'check_in_time' => now(),
            'adults' => 1,
            'children' => 0,
            'room_rate' => 120000,
            'deposit_amount' => 0,
            'guest_session_id' => 'session_123',
            'status' => 'checked_in',
            'checked_in_by' => $this->staff->id,
        ]);

        // Seed Conversation
        $this->conversation = Conversation::create([
            'business_id' => $business->id,
            'branch_id' => $branch->id,
            'room_id' => $room->id,
            'check_in_id' => $checkIn->id,
            'type' => Conversation::TYPE_ROOM_SERVICE,
            'status' => Conversation::STATUS_ACTIVE,
        ]);
    }

    public function test_guest_can_initiate_voice_call_successfully()
    {
        Queue::fake();

        $call = $this->voiceCallService->startGuestCall($this->conversation, 'session_123', 'room_abc');

        $this->assertDatabaseHas('voice_calls', [
            'uuid' => $call->uuid,
            'status' => VoiceCall::STATUS_RINGING,
            'caller_type' => 'guest',
        ]);

        Queue::assertPushed(VoiceCallTimeoutJob::class);
    }

    public function test_staff_can_answer_ringing_call()
    {
        $call = $this->voiceCallService->startGuestCall($this->conversation, 'session_123', 'room_abc');
        
        $answeredCall = $this->voiceCallService->answerCall($call->uuid, $this->staff->id);

        $this->assertEquals(VoiceCall::STATUS_ACCEPTED, $answeredCall->status);
        $this->assertEquals($this->staff->id, $answeredCall->receiver_id);
    }

    public function test_cannot_answer_non_ringing_call()
    {
        $call = $this->voiceCallService->startGuestCall($this->conversation, 'session_123', 'room_abc');
        $this->voiceCallService->answerCall($call->uuid, $this->staff->id);

        $this->expectException(\Exception::class);
        $this->voiceCallService->answerCall($call->uuid, $this->staff->id);
    }

    public function test_guest_can_cancel_ringing_call()
    {
        $call = $this->voiceCallService->startGuestCall($this->conversation, 'session_123', 'room_abc');
        
        $cancelledCall = $this->voiceCallService->cancelCall($call->uuid, 'guest', null, 'session_123');

        $this->assertEquals(VoiceCall::STATUS_CANCELLED, $cancelledCall->status);
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $this->conversation->id,
            'message_type' => Message::TYPE_CALL,
            'message' => '📞 Call cancelled',
        ]);
    }

    public function test_staff_can_decline_ringing_call()
    {
        $call = $this->voiceCallService->startGuestCall($this->conversation, 'session_123', 'room_abc');
        
        $declinedCall = $this->voiceCallService->declineCall($call->uuid, 'staff', $this->staff->id);

        $this->assertEquals(VoiceCall::STATUS_DECLINED, $declinedCall->status);
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $this->conversation->id,
            'message_type' => Message::TYPE_CALL,
            'message' => '📞 Incoming call declined',
        ]);
    }

    public function test_timeout_job_marks_ringing_call_as_missed()
    {
        $call = $this->voiceCallService->startGuestCall($this->conversation, 'session_123', 'room_abc');

        $job = new VoiceCallTimeoutJob($call->uuid);
        $job->handle($this->voiceCallService);

        $this->assertDatabaseHas('voice_calls', [
            'uuid' => $call->uuid,
            'status' => VoiceCall::STATUS_MISSED,
        ]);

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $this->conversation->id,
            'message_type' => Message::TYPE_CALL,
            'message' => '📞 Missed voice call',
        ]);
    }

    public function test_call_duration_calculation_after_successful_end()
    {
        $call = $this->voiceCallService->startGuestCall($this->conversation, 'session_123', 'room_abc');
        $this->voiceCallService->answerCall($call->uuid, $this->staff->id);
        $this->voiceCallService->markConnecting($call->uuid);
        $this->voiceCallService->markConnected($call->uuid);

        // Simulate 45 seconds passage
        $connectedCall = VoiceCall::where('uuid', $call->uuid)->first();
        $connectedCall->connected_at = now()->subSeconds(45);
        $connectedCall->save();

        $endedCall = $this->voiceCallService->endCall($call->uuid, 'staff', $this->staff->id);

        $this->assertEquals(VoiceCall::STATUS_ENDED, $endedCall->status);
        $this->assertEquals(45, $endedCall->duration_seconds);
    }
}
