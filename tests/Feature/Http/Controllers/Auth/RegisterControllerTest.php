<?php

namespace Tests\Feature\Http\Controllers\Auth;

use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Qameta\Allure\Attribute\DisplayName;
use Tests\TestCase;
use App\Models\User;

class RegisterControllerTest extends TestCase
{
    #[DisplayName('Нельзя зарегистрироваться с кириллическим email')]
    public function testRegisterWithCyrillicEmail(): void
    {
        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $name = $this->faker->name;
        $password = $this->faker->password(8);
        $email = 'тест@тест.рф';

        $this->post(route('register'), [
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
        ]);

        $this->assertDatabaseMissing('users', [
            'email' => $email,
            'name'  => $name,
        ]);
    }

    #[DisplayName('Нельзя зарегистрироваться с email без доменной зоны')]
    public function testRegisterWithMissingDomain(): void
    {
        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $name = $this->faker->name;
        $password = $this->faker->password(8);
        $email = 'test@mail';

        $this->post(route('register'), [
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
        ]);

        $this->assertDatabaseMissing('users', [
            'email' => $email,
            'name'  => $name,
        ]);
    }

    #[DisplayName('Пользователь может зарегистрироваться')]
    public function testRegisterWithValidEmail(): void
    {
        $name = $this->faker->name;
        $email = $this->faker->safeEmail();
        $password = $this->faker->password(8);

        $response = $this->post(route('register'), [
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
        ]);

        $response->assertRedirect(route('my.show'));

        $this->assertDatabaseHas('users', [
            'email' => $email,
            'name'  => $name,
        ]);

        $user = User::where('email', $email)->first();
        $this->assertTrue(Hash::check($password, $user->password));
    }

    #[DisplayName('Страница регистрации открывается')]
    public function testRegistrationPageIsAvailable(): void
    {
        $this->get(route('register'))->assertOk();
    }

    /**
     * @param array<string, string> $overrides
     */
    #[DisplayName('Регистрация проходит с непривычными, но допустимыми данными')]
    #[DataProvider('dataAcceptedForms')]
    public function testRegisterAcceptsForm(array $overrides, string $expectedEmail): void
    {
        $response = $this->register($overrides);

        $response->assertRedirect(route('my.show'));
        $response->assertSessionHasNoErrors();

        $user = User::where('email', $expectedEmail)->firstOrFail();
        $this->assertAuthenticatedAs($user);
    }

    public static function dataAcceptedForms(): array
    {
        return [
            'email with plus' => [['email' => 'ma+il@mail.ru'], 'ma+il@mail.ru'],
            'email with spaces around' => [['email' => ' mail@mail.ru '], 'mail@mail.ru'],
            'shortest name and password' => [
                ['name' => 'N', 'password' => '123A*7x)', 'password_confirmation' => '123A*7x)'],
                'user@example.com',
            ],
        ];
    }

    #[DisplayName('Нельзя зарегистрироваться с некорректным email')]
    #[DataProvider('dataInvalidEmails')]
    public function testRegisterRejectsInvalidEmail(string $email): void
    {
        $this->assertRegistrationFails(['email' => $email], 'email', __('validation.email', ['attribute' => 'email']));
    }

    public static function dataInvalidEmails(): array
    {
        return [
            'no local part' => ['@mail.ru'],
            'no domain' => ['mail@'],
            'double at sign' => ['ma@il@mail.ru'],
            'leading dot' => ['.mail@mail.ru'],
            'trailing dot in local part' => ['mail.@mail.ru'],
            'double dot in local part' => ['ma..il@mail.ru'],
            'double dot in domain' => ['mail@ma..il.ru'],
            'forbidden characters' => ['ma()il@mail.ru'],
            'too long parts' => [str_repeat('a', 100) . '@' . str_repeat('b', 100) . '.ru'],
            'space inside' => ['ma il@mail.ru'],
        ];
    }

    #[DisplayName('Нельзя зарегистрироваться без email')]
    public function testRegisterRejectsEmptyEmail(): void
    {
        $this->assertRegistrationFails(['email' => ''], 'email', __('validation.required', ['attribute' => 'email']));
    }

    #[DisplayName('Нельзя зарегистрироваться с уже занятым email')]
    public function testRegisterRejectsTakenEmail(): void
    {
        User::factory()->create(['email' => 'user@example.com']);

        $response = $this->register(['email' => 'user@example.com']);

        $response->assertSessionHasErrors(['email' => __('validation.unique', ['attribute' => 'email'])]);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    #[DisplayName('Нельзя зарегистрироваться с паролем короче 8 символов')]
    public function testRegisterRejectsShortPassword(): void
    {
        $this->assertRegistrationFails(
            ['password' => 'abc9e!x', 'password_confirmation' => 'abc9e!x'],
            'password',
            __('validation.min.string', ['attribute' => 'password', 'min' => 8])
        );
    }

    #[DisplayName('Нельзя зарегистрироваться, если пароли не совпадают')]
    public function testRegisterRejectsMismatchedPasswordConfirmation(): void
    {
        $this->assertRegistrationFails(
            ['password_confirmation' => 'another-password'],
            'password',
            __('validation.confirmed', ['attribute' => 'password'])
        );
    }

    #[DisplayName('Нельзя зарегистрироваться с именем длиннее 255 символов')]
    public function testRegisterRejectsTooLongName(): void
    {
        $this->assertRegistrationFails(
            ['name' => str_repeat('a', 256)],
            'name',
            __('validation.max.string', ['attribute' => 'name', 'max' => 255])
        );
    }

    /**
     * @param array<string, string> $overrides
     */
    private function assertRegistrationFails(array $overrides, string $field, string $message): void
    {
        $response = $this->register($overrides);

        $response->assertSessionHasErrors([$field => $message]);
        $this->assertGuest();
        $this->assertDatabaseEmpty('users');
    }

    /**
     * @param array<string, string> $overrides
     */
    private function register(array $overrides): TestResponse
    {
        return $this->withExceptionHandling()->post(route('register'), [
            'name' => 'Ivan',
            'email' => 'user@example.com',
            'password' => 'correct-password',
            'password_confirmation' => 'correct-password',
            ...$overrides,
        ]);
    }
}
