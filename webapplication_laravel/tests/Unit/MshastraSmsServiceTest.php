<?php

namespace Tests\Unit;

use App\Services\MshastraSmsService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class MshastraSmsServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.mshastra' => [
            'api_url' => 'https://mshastra.test/sendsms_api_json.aspx',
            'profile_id' => 'test-profile',
            'password' => 'test-password',
            'sender_id' => 'STOCKFLOW',
        ]]);
        Http::preventStrayRequests();
    }

    public function test_it_sends_the_documented_json_payload_and_deduplicates_numbers(): void
    {
        $results = [
            ['msg_id' => '123', 'number' => '255712345678', 'response' => 'send success'],
            ['msg_id' => '124', 'number' => '254712345678', 'response' => 'send success'],
        ];
        Http::fake(['mshastra.test/*' => Http::response($results)]);

        $this->assertSame($results, MshastraSmsService::sendSms(
            ['0712345678', '+255 712 345 678', '+254712345678', 'invalid'], 'Order received.'
        ));

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request->hasHeader('Content-Type', 'application/json')
            && $request->data() === array_map(fn ($phone) => [
                'user' => 'test-profile',
                'pwd' => 'test-password',
                'number' => $phone,
                'msg' => 'Order received.',
                'sender' => 'STOCKFLOW',
                'language' => 'English',
            ], ['255712345678', '254712345678']));
    }

    public function test_unicode_is_sent_as_utf16_hexadecimal(): void
    {
        Http::fake(['*' => Http::response([
            ['msg_id' => '123', 'response' => 'send success'],
        ])]);

        $this->assertIsArray(MshastraSmsService::sendSms('0712345678', 'Héllo 😀'));
        Http::assertSent(fn ($request) => $request[0]['language'] === 'Unicode'
            && $request[0]['msg'] === '004800E9006C006C006F0020D83DDE00');
    }

    public function test_it_rejects_missing_configuration_and_empty_inputs_without_requests(): void
    {
        Http::fake();
        $this->assertFalse(MshastraSmsService::sendSms('not-a-phone', 'Hello'));
        $this->assertFalse(MshastraSmsService::sendSms('0712345678', '  '));
        config(['services.mshastra.password' => null]);
        $this->assertFalse(MshastraSmsService::sendSms('0712345678', 'Hello'));
        Http::assertNothingSent();
    }

    public function test_gateway_errors_and_malformed_responses_are_not_treated_as_success(): void
    {
        Http::fake(['*' => Http::sequence()
            ->push([['response' => 'Invalid password']], 200)
            ->push([['msg_id' => '123', 'response' => 'send success']], 500)
            ->push('invalid json', 200)
            ->push([], 200)
            ->push([['response' => 'send success']], 200)
            ->push(['response' => 'send success'], 200)
            ->push([
                ['msg_id' => '123', 'response' => 'send success'],
                ['response' => 'Insufficient balance'],
            ], 200)
        ]);

        for ($i = 0; $i < 6; $i++) {
            $this->assertFalse(MshastraSmsService::sendSms('0712345678', 'Hello'));
        }
        $this->assertFalse(MshastraSmsService::sendSms(['0712345678', '0712345679'], 'Hello'));
    }

    public function test_connection_failures_are_not_retried_or_logged_with_credentials(): void
    {
        Log::spy();
        Http::fake(function () {
            throw new ConnectionException('Sensitive test-password details');
        });

        $this->assertFalse(MshastraSmsService::sendSms('0712345678', 'Hello'));
        Log::shouldHaveReceived('error')->once()->with('Mshastra SMS request failed.', [
            'exception_type' => ConnectionException::class,
        ]);
    }

    public function test_phone_formatting_preserves_local_and_international_numbers(): void
    {
        foreach (['0712345678', '712345678', '+255 (712) 345-678', '00255712345678'] as $phone) {
            $this->assertSame('255712345678', MshastraSmsService::formatPhoneNumber($phone));
        }
        $this->assertSame('254712345678', MshastraSmsService::formatPhoneNumber('+254712345678'));
        foreach ([null, [], '', '123', 'phone0712345678', '1234567890123456'] as $phone) {
            $this->assertNull(MshastraSmsService::formatPhoneNumber($phone));
        }
    }

    public function test_known_gateway_rejections_provide_safe_actionable_reasons(): void
    {
        Http::fake(['*' => Http::sequence()
            ->push([['response' => 'IP address not allowed.']], 200)
            ->push('IP address not allowed.', 200)
            ->push([['response' => 'Invalid Password']], 200)
            ->push([['response' => 'No More Credits']], 200)
        ]);

        foreach (['public IP', 'public IP', 'MSHASTRA_PASSWORD', 'no SMS credits'] as $expected) {
            $reason = null;
            $this->assertFalse(MshastraSmsService::sendSms('0712345678', 'Hello', $reason));
            $this->assertStringContainsString($expected, $reason);
            $this->assertStringNotContainsString('test-password', $reason);
        }
    }

    public function test_unknown_gateway_text_is_not_exposed_as_a_failure_reason(): void
    {
        Http::fake(['*' => Http::response([['response' => 'Unknown error echoing test-password and message Hello']])]);
        $reason = 'stale error';
        $this->assertFalse(MshastraSmsService::sendSms('0712345678', 'Hello', $reason));
        $this->assertNull($reason);
    }

    public function test_live_str_response_success_format_is_accepted(): void
    {
        $result = [['msg_id' => '1946450425', 'number' => '255712345678',
            'str_response' => '1946450425,255712345678,Send Successful']];
        Http::fake(['*' => Http::response($result)]);
        $reason = null;
        $this->assertSame($result, MshastraSmsService::sendSms('0712345678', 'Hello', $reason));
        $this->assertNull($reason);
    }

    public function test_str_response_rejections_or_mismatched_receipts_are_not_success(): void
    {
        Http::fake(['*' => Http::sequence()
            ->push([['msg_id' => '123', 'number' => '255712345678', 'str_response' => '123,255712345678,Invalid Password']])
            ->push([['msg_id' => '123', 'number' => '255712345678', 'str_response' => '999,255712345678,Send Successful']])
            ->push([['msg_id' => '123', 'number' => '255799999999', 'str_response' => '123,255799999999,Send Successful']])
            ->push([['msg_id' => '123', 'number' => '255712345678', 'str_response' => 'Send Successful']])
        ]);
        $reason = null;
        $this->assertFalse(MshastraSmsService::sendSms('0712345678', 'Hello', $reason));
        $this->assertStringContainsString('MSHASTRA_PASSWORD', $reason);
        for ($i = 0; $i < 3; $i++) {
            $this->assertFalse(MshastraSmsService::sendSms('0712345678', 'Hello', $reason));
        }
    }

    public function test_batch_report_preserves_confirmed_acceptance_when_a_receipt_is_missing(): void
    {
        Http::fake(['*' => Http::response([
            ['msg_id' => '123', 'number' => '255712345678', 'str_response' => '123,255712345678,Send Successful'],
        ])]);
        $reason = null;
        $report = null;
        $this->assertFalse(MshastraSmsService::sendSms(['0712345678', '0712345679'], 'Hello', $reason, $report));
        $this->assertSame(['accepted' => 1, 'unconfirmed' => 1], $report);
        Http::assertSentCount(1);
    }
}
