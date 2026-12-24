<?php

namespace Tests\Feature\Http\Controllers;

use Qameta\Allure\Attribute\DisplayName;
use Qameta\Allure\Attribute\Feature;
use Tests\ControllerTestCase;

#[Feature('Комментарии')]
class UserCommentControllerTest extends ControllerTestCase
{
    #[DisplayName('Страница с комментариями пользователя доступна')]
    public function testUserCommentIndex(): void
    {
        $response = $this->get(route('users.comments.index', $this->user));

        $response->assertOk();
    }
}
