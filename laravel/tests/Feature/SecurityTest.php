<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config([
            'app.key' => 'base64:'.base64_encode(str_repeat('x', 32)),
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array',
            'cache.default' => 'array',
        ]);

        Schema::create('users_app', function (Blueprint $table) {
            $table->increments('id_user');
            $table->integer('id_role');
            $table->string('fio');
            $table->string('email')->unique();
            $table->text('hash_password');
            $table->rememberToken();
        });

        Schema::create('user_request', function (Blueprint $table) {
            $table->increments('id_request');
            $table->integer('id_user');
            $table->integer('id_role');
            $table->string('type_request');
            $table->date('date_request');
            $table->boolean('status_review');
        });

        Schema::create('message', function (Blueprint $table) {
            $table->increments('id_message');
            $table->integer('id_user');
            $table->integer('id_role');
            $table->foreignId('id_request')->constrained('user_request', 'id_request');
            $table->date('date_sending');
            $table->string('content', 512);
        });
    }

    public function test_only_administrators_can_reach_admin_actions(): void
    {
        $this->get('/admin/services/create')->assertRedirect('/login');

        $this->actingAs($this->user(User::ROLE_CUSTOMER));
        $this->get('/admin/reports/services')->assertForbidden();
        $this->delete('/admin/reports/service/7')->assertForbidden();
        $this->put('/admin/users/7', ['id_role' => User::ROLE_ADMIN])->assertForbidden();

        $this->actingAs($this->user(User::ROLE_OPERATOR));
        $this->get('/admin/services/create')->assertForbidden();

        $this->actingAs($this->user(User::ROLE_ADMIN));
        $this->get('/admin/services/create')->assertOk();
    }

    public function test_login_limits_repeated_failures_and_allows_valid_credentials_after_expiry(): void
    {
        $user = $this->user(User::ROLE_CUSTOMER);
        $credentials = ['email' => $user->email, 'password' => 'incorrect-password'];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', $credentials)->assertSessionHasErrors('email');
            $this->assertGuest();
        }

        $credentials['password'] = 'correct-test-password';
        $this->post('/login', $credentials)->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post('/login', $credentials)->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        self::assertSame(0, RateLimiter::attempts($user->email.'|127.0.0.1'));
    }

    public function test_chat_is_private_and_records_only_the_authenticated_sender(): void
    {
        Log::spy();

        $owner = $this->user(User::ROLE_CUSTOMER);
        $otherCustomer = $this->user(User::ROLE_CUSTOMER);

        $this->actingAs($owner);
        $id = $this->postJson('/chat/create', ['message' => 'Первое сообщение'])
            ->assertOk()
            ->json('request_id');

        $this->actingAs($otherCustomer);
        $this->getJson("/chat/{$id}/messages")->assertNotFound();
        $this->postJson("/chat/{$id}/send", ['content' => 'Стороннее сообщение'])->assertNotFound();
        $this->getJson('/chat/requests')->assertForbidden();

        $operator = $this->user(User::ROLE_OPERATOR);
        $this->actingAs($operator);
        $this->getJson('/chat/requests')->assertOk()->assertJsonPath('data.0.id_request', $id);
        $this->postJson("/chat/{$id}/send", [
            'content' => 'Ответ поддержки',
            'id_user' => $otherCustomer->id_user,
        ], ['Authorization' => 'Bearer sensitive-test-value'])
            ->assertOk()
            ->assertJsonPath('id_user', $operator->id_user);

        $this->actingAs($owner);
        $this->getJson("/chat/{$id}/messages")->assertOk()->assertJsonCount(2)
            ->assertJsonPath('1.content', 'Ответ поддержки');
        Log::shouldNotHaveReceived('info');
    }

    public function test_customer_has_no_route_to_mark_an_invoice_paid(): void
    {
        $this->actingAs($this->user(User::ROLE_CUSTOMER));
        $this->post('/invoice/1/pay')->assertNotFound();
    }

    private function user(int $role): User
    {
        return User::create([
            'id_role' => $role,
            'fio' => 'Test user',
            'email' => fake()->unique()->safeEmail(),
            'hash_password' => Hash::make('correct-test-password'),
        ]);
    }
}
