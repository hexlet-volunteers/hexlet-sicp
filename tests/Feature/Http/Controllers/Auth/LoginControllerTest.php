<?php

namespace Tests\Feature\Http\Controllers\Auth;

use Tests\TestCase;
use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Qameta\Allure\Attribute\DisplayName;

class LoginControllerTest extends TestCase
{
    protected string $email = 'test@example.com';
    protected string $password = 'password';

    protected function setUp(): void
    {
        parent::setUp();

        User::factory()->create([
            'email' => $this->email,
            'password' => Hash::make($this->password),
        ]);
    }

    #[DisplayName('После входа пользователь попадает на страницу, которую хотел открыть')]
    public function testLoginAndRedirectToPreviousUrlWhenSessionHasPreviousUrl(): void
    {
        $previousUrl = '/ru/chapters/6';

        $response = $this
            ->withSession(['url.intended' => $previousUrl])
            ->post(route('login'), [
                'email' => $this->email,
                'password' => $this->password,
            ]);

        $this->assertAuthenticated();

        $response->assertRedirect($previousUrl);
    }

    #[DisplayName('После входа пользователь попадает на страницу своего обучения')]
    public function testLoginAndRedirectToProgressPageWhenNoPreviousUrlInSession(): void
    {
        $progressUrl = route('my.show');

        $response = $this
            ->withSession([])
            ->post(route('login'), [
                'email' => $this->email,
                'password' => $this->password,
            ]);

        $this->assertAuthenticated();

        $response->assertRedirect($progressUrl);
    }

    #[DisplayName('Dev-логин недоступен вне локального окружения')]
    public function testDevLoginIsNotAvailableOutsideLocal(): void
    {
        $this->withExceptionHandling();

        User::factory()->admin()->create();

        $response = $this->post(route('auth.dev-login'));

        $response->assertNotFound();
        $this->assertGuest();
    }

    #[DisplayName('Dev-логин в локальном окружении входит под администратором')]
    public function testDevLoginAuthenticatesAdminInLocal(): void
    {
        // Подмена окружения выключает и пропуск CSRF, завязанный на env=testing,
        // поэтому middleware отключается явно.
        $this->app['env'] = 'local';
        $this->withoutMiddleware(VerifyCsrfToken::class);

        $admin = User::factory()->admin()->create();

        $response = $this->from(route('home'))->post(route('auth.dev-login'));

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($admin);
    }

    #[DisplayName('Страница входа открывается')]
    public function testLoginPageIsAvailable(): void
    {
        $this->get(route('login'))->assertOk();
    }

    #[DisplayName('Нельзя войти с неверным email или паролем')]
    #[DataProvider('dataWrongCredentials')]
    public function testLoginRejectsWrongCredentials(string $email, string $password): void
    {
        $response = $this->withExceptionHandling()->post(route('login'), [
            'email' => $email,
            'password' => $password,
        ]);

        $response->assertSessionHasErrors(['email' => __('auth.failed')]);
        $this->assertGuest();
    }

    public static function dataWrongCredentials(): array
    {
        return [
            'wrong password' => ['test@example.com', 'wrong-password'],
            'unknown email' => ['unknown@example.com', 'password'],
        ];
    }

    #[DisplayName('После выхода пользователь остаётся на той же странице и видит сообщение')]
    public function testLogoutReturnsToPreviousPageWithFlash(): void
    {
        $user = User::where('email', $this->email)->firstOrFail();

        $response = $this->actingAs($user)
            ->from(route('pages.show', ['page' => 'about']))
            ->followingRedirects()
            ->post(route('logout'));

        $response->assertViewIs('pages.about.en');
        $response->assertSee(__('auth.logout'));
        $this->assertGuest();
    }
}
