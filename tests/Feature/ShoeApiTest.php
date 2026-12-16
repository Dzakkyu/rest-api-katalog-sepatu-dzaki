<?php

use App\Models\Shoe;
use App\Models\User;
use Database\Seeders\ShoeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('authentication endpoints', function (): void {
    it('registers a user and returns a Sanctum token with status 201', function (): void {
        $response = $this->postJson('/api/register', [
            'name' => 'Dzaki Ainur Ridho',
            'email' => 'dzaki@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user.name', 'Dzaki Ainur Ridho')
            ->assertJsonPath('data.user.email', 'dzaki@example.test')
            ->assertJsonStructure(['data' => ['user' => ['id', 'name', 'email'], 'token']]);

        $this->assertDatabaseHas('users', ['email' => 'dzaki@example.test']);
    });

    it('returns 422 when registering an email that already exists', function (): void {
        User::factory()->create(['email' => 'existing@example.test']);

        $response = $this->postJson('/api/register', [
            'name' => 'Dzaki Ainur Ridho',
            'email' => 'existing@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertUnprocessable()->assertInvalid(['email']);
        expect(User::query()->where('email', 'existing@example.test')->count())->toBe(1);
    });

    it('logs in with valid credentials and returns status 200', function (): void {
        User::factory()->create([
            'email' => 'dzaki@example.test',
            'password' => 'Password123!',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'dzaki@example.test',
            'password' => 'Password123!',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.user.email', 'dzaki@example.test')
            ->assertJsonStructure(['data' => ['user' => ['id', 'name', 'email'], 'token']]);
    });

    it('returns 401 when logging in with an incorrect password', function (): void {
        User::factory()->create([
            'email' => 'dzaki@example.test',
            'password' => 'Password123!',
        ]);

        $this->postJson('/api/login', [
            'email' => 'dzaki@example.test',
            'password' => 'Incorrect123!',
        ])->assertUnauthorized()
            ->assertJsonPath('message', 'Email atau password salah.');
    });

    it('returns the authenticated profile with a valid token', function (): void {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.email', $user->email);
    });

    it('returns 401 when the profile token is invalid', function (): void {
        $this->withHeaders(['Authorization' => 'Bearer invalid-token'])
            ->getJson('/api/profile')
            ->assertUnauthorized();
    });

    it('returns 200 on logout and rejects the revoked token afterward', function (): void {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;
        $headers = ['Authorization' => 'Bearer '.$token];

        $this->withHeaders($headers)->postJson('/api/logout')->assertOk();

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'test',
        ]);

        $this->app['auth']->forgetGuards();

        $this->withHeaders($headers)->getJson('/api/profile')->assertUnauthorized();
    });
});

describe('shoe catalog endpoints', function (): void {
    it('returns all catalog records with status 200', function (): void {
        foreach ([
            ['Nike', 'Air Force 1', 42],
            ['Adidas', 'Ultraboost', 43],
            ['Converse', 'Chuck Taylor All Star', 41],
            ['New Balance', '574 Core', 42],
            ['Puma', 'Suede Classic', 40],
        ] as [$brand, $type, $size]) {
            Shoe::create(compact('brand', 'type', 'size'));
        }

        $this->getJson('/api/shoes')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonStructure(['data' => [['id', 'brand', 'type', 'size']]]);
    });

    it('returns the requested shoe detail with status 200', function (): void {
        $shoe = Shoe::create(['brand' => 'Nike', 'type' => 'Air Max', 'size' => 42]);

        $this->getJson('/api/shoes/'.$shoe->id)
            ->assertOk()
            ->assertJsonPath('data.id', $shoe->id)
            ->assertJsonPath('data.brand', 'Nike')
            ->assertJsonPath('data.type', 'Air Max')
            ->assertJsonPath('data.size', 42);
    });

    it('returns 401 when creating a shoe without a token', function (): void {
        $this->postJson('/api/shoes', [
            'brand' => 'Nike',
            'type' => 'Air Max',
            'size' => 42,
        ])->assertUnauthorized();

        $this->assertDatabaseCount('shoes', 0);
    });

    it('creates a shoe with a valid token and returns status 201', function (): void {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->postJson('/api/shoes', [
                'brand' => 'Nike',
                'type' => 'Air Max',
                'size' => 42,
            ])
            ->assertCreated()
            ->assertJsonPath('data.brand', 'Nike');

        $this->assertDatabaseHas('shoes', [
            'brand' => 'Nike',
            'type' => 'Air Max',
            'size' => 42,
        ]);
    });

    it('returns 422 and does not create a shoe when the input is invalid', function (): void {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->postJson('/api/shoes', [
                'brand' => '',
                'type' => [],
                'size' => 60,
            ])
            ->assertUnprocessable()
            ->assertInvalid(['brand', 'type', 'size']);

        $this->assertDatabaseCount('shoes', 0);
    });

    it('replaces all shoe attributes with PUT and returns status 200', function (): void {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;
        $shoe = Shoe::create(['brand' => 'Nike', 'type' => 'Air Max', 'size' => 42]);

        $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->putJson('/api/shoes/'.$shoe->id, [
                'brand' => 'Adidas',
                'type' => 'Ultraboost',
                'size' => 43,
            ])
            ->assertOk()
            ->assertJsonPath('data.brand', 'Adidas')
            ->assertJsonPath('data.type', 'Ultraboost')
            ->assertJsonPath('data.size', 43);

        $this->assertDatabaseHas('shoes', [
            'id' => $shoe->id,
            'brand' => 'Adidas',
            'type' => 'Ultraboost',
            'size' => 43,
        ]);
    });

    it('updates only supplied shoe attributes with PATCH and returns status 200', function (): void {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;
        $shoe = Shoe::create(['brand' => 'Nike', 'type' => 'Air Max', 'size' => 42]);

        $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->patchJson('/api/shoes/'.$shoe->id, ['size' => 44])
            ->assertOk()
            ->assertJsonPath('data.brand', 'Nike')
            ->assertJsonPath('data.type', 'Air Max')
            ->assertJsonPath('data.size', 44);

        $this->assertDatabaseHas('shoes', [
            'id' => $shoe->id,
            'brand' => 'Nike',
            'type' => 'Air Max',
            'size' => 44,
        ]);
    });

    it('returns 422 when PUT omits required shoe attributes', function (): void {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;
        $shoe = Shoe::create(['brand' => 'Nike', 'type' => 'Air Max', 'size' => 42]);

        $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->putJson('/api/shoes/'.$shoe->id, ['brand' => 'Adidas'])
            ->assertUnprocessable()
            ->assertInvalid(['type', 'size']);
    });

    it('returns 422 when PATCH contains no shoe attributes', function (): void {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;
        $shoe = Shoe::create(['brand' => 'Nike', 'type' => 'Air Max', 'size' => 42]);

        $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->patchJson('/api/shoes/'.$shoe->id, [])
            ->assertUnprocessable()
            ->assertInvalid(['brand', 'type', 'size']);

        $this->assertDatabaseHas('shoes', [
            'id' => $shoe->id,
            'brand' => 'Nike',
            'type' => 'Air Max',
            'size' => 42,
        ]);
    });

    it('seeds five example shoes without creating duplicates', function (): void {
        $this->seed(ShoeSeeder::class);
        $this->assertDatabaseCount('shoes', 5);

        $this->seed(ShoeSeeder::class);
        $this->assertDatabaseCount('shoes', 5);
    });

    it('returns 404 when a shoe ID does not exist', function (): void {
        $this->getJson('/api/shoes/999999')->assertNotFound();
    });

    it('deletes a shoe with a valid token and returns 204', function (): void {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;
        $shoe = Shoe::create(['brand' => 'Nike', 'type' => 'Air Max', 'size' => 42]);

        $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->deleteJson('/api/shoes/'.$shoe->id)
            ->assertNoContent();

        $this->assertDatabaseMissing('shoes', ['id' => $shoe->id]);
    });

    it('returns 404 when accessing a deleted shoe', function (): void {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;
        $shoe = Shoe::create(['brand' => 'Nike', 'type' => 'Air Max', 'size' => 42]);

        $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->deleteJson('/api/shoes/'.$shoe->id)
            ->assertNoContent();

        $this->getJson('/api/shoes/'.$shoe->id)->assertNotFound();
    });
});
