<?php

namespace Tests\Feature;

use App\Support\OrderNotifier;
use Illuminate\Http\Client\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class HomeContactModalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'services.order_notifications.emails' => ['admin@example.test'],
            'services.telegram.token' => 'test-token',
            'services.telegram.chat_ids' => ['12345'],
        ]);
        DB::purge('sqlite');
        (require database_path('migrations/2026_12_11_000001_create_contact_messages_table.php'))->up();
    }

    public function test_hero_has_accessible_modal_buttons_and_contact_form(): void
    {
        $this->view('includes.headmenu', ['errors' => new ViewErrorBag()])
            ->assertSee('data-bs-target="#aboutModal"', false)
            ->assertSee('data-bs-target="#contactModal"', false)
            ->assertSee('aria-label="About Us"', false)
            ->assertSee('aria-label="Contact Us"', false)
            ->assertSee('action="'.route('contact_us').'"', false)
            ->assertSee('name="g-recaptcha-response"', false)
            ->assertSee('name="contact_modal" value="1"', false);
    }

    public function test_invalid_modal_submission_returns_with_errors_and_input(): void
    {
        $this->from('/en')->post(route('contact_us'), [
            'contact_modal' => '1', 'name' => 'Guest', 'email' => 'invalid',
        ])->assertRedirect('/en')
            ->assertSessionHasErrorsIn('contact', ['email', 'subject', 'message', 'g-recaptcha-response'])
            ->assertSessionHasInput('name', 'Guest');
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_contact_modal_reopens_with_validation_errors(): void
    {
        $errors = new ViewErrorBag();
        $errors->put('contact', new MessageBag(['email' => ['Invalid email.']]));

        $this->view('includes.headmenu', ['errors' => $errors])
            ->assertSee('Invalid email.')
            ->assertSee("bootstrap.Modal.getOrCreateInstance(document.getElementById('contactModal')).show()", false);
    }

    public function test_valid_modal_submission_returns_with_success_message(): void
    {
        config(['services.recaptcha.secret_key' => 'test-secret']);
        Http::fake([
            'www.google.com/recaptcha/api/siteverify' => Http::response(['success' => true]),
            'api.telegram.org/*' => Http::response(['ok' => true]),
        ]);
        Mail::shouldReceive('raw')->once()->withArgs(function ($body, $callback) {
            $message = new Message(new Email());
            $callback($message);
            $email = $message->getSymfonyMessage();

            return str_contains($body, 'Hello <guest> & friends')
                && $email->getSubject() === 'New Contact Message'
                && $email->getTo()[0]->getAddress() === 'admin@example.test';
        });

        $this->from('/en')->post(route('contact_us'), [
            'contact_modal' => '1', 'name' => 'Guest', 'email' => 'guest@example.test',
            'subject' => 'Question', 'message' => 'Hello <guest> & friends', 'g-recaptcha-response' => 'token',
        ])->assertRedirect('/en')->assertSessionHas('contact_status', 'We have received your message. Thank you!');

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'Guest', 'email' => 'guest@example.test', 'subject' => 'Question',
            'message' => 'Hello <guest> & friends',
        ]);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://www.google.com/recaptcha/api/siteverify'
            && $request['secret'] === 'test-secret' && $request['response'] === 'token');
        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.telegram.org/bottest-token/sendMessage'
            && $request['chat_id'] === '12345'
            && str_contains($request['text'], 'Hello <guest> & friends')
            && !array_key_exists('parse_mode', $request->data()));
    }

    public function test_failed_recaptcha_does_not_send_email(): void
    {
        config(['services.recaptcha.secret_key' => 'test-secret']);
        Http::fake(['www.google.com/recaptcha/api/siteverify' => Http::response([
            'success' => false, 'error-codes' => ['timeout-or-duplicate'],
        ])]);
        Mail::shouldReceive('raw')->never();

        $this->from('/en')->post(route('contact_us'), [
            'contact_modal' => '1', 'name' => 'Guest', 'email' => 'guest@example.test',
            'subject' => 'Question', 'message' => 'Hello', 'g-recaptcha-response' => 'expired-token',
        ])->assertRedirect('/en')
            ->assertSessionHasErrorsIn('contact', ['g-recaptcha-response' => 'Security verification failed. Please try again.']);
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_invalid_recaptcha_secret_is_reported(): void
    {
        config(['services.recaptcha.secret_key' => 'test-secret']);
        Http::fake(['www.google.com/recaptcha/api/siteverify' => Http::response([
            'success' => false, 'error-codes' => ['invalid-input-secret'],
        ])]);
        Mail::shouldReceive('raw')->never();
        $this->withoutExceptionHandling();
        $this->expectExceptionMessage('The reCAPTCHA verification is incorrectly configured.');

        $this->post(route('contact_us'), [
            'contact_modal' => '1', 'name' => 'Guest', 'email' => 'guest@example.test',
            'subject' => 'Question', 'message' => 'Hello', 'g-recaptcha-response' => 'token',
        ]);
    }

    public function test_contact_message_is_saved_when_both_notifications_fail(): void
    {
        config(['services.recaptcha.secret_key' => 'test-secret']);
        Http::fake([
            'www.google.com/recaptcha/api/siteverify' => Http::response(['success' => true]),
            'api.telegram.org/*' => Http::response(['ok' => false], 503),
        ]);
        Mail::shouldReceive('raw')->once()->andThrow(new \RuntimeException('Mail unavailable'));
        Log::shouldReceive('error')->twice();

        $this->from('/en')->post(route('contact_us'), [
            'contact_modal' => '1', 'name' => 'Guest', 'email' => 'guest@example.test',
            'subject' => 'Question', 'message' => 'Hello', 'g-recaptcha-response' => 'token',
        ])->assertRedirect('/en')->assertSessionHas('contact_status', 'We have received your message. Thank you!');

        $this->assertDatabaseHas('contact_messages', ['email' => 'guest@example.test', 'message' => 'Hello']);
    }

    public function test_existing_booking_notifications_keep_their_telegram_format(): void
    {
        config(['services.order_notifications.emails' => []]);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);

        OrderNotifier::send('New Order', 'New tour order', ['Name' => 'Guest']);

        Http::assertSent(fn (Request $request) => $request['parse_mode'] === 'HTML'
            && str_contains($request['text'], 'New tour order'));
    }
}
