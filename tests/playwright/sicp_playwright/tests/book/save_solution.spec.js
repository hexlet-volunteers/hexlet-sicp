import { test, expect } from '@playwright/test';
import { user } from '../stand';

test('saving new solution', async ({ page }) => {
  // Открываем страницу упражнения
  await page.goto('/exercises/7');

  // Login
  await page.getByRole('link', { name: 'Вход' }).click();
  await page.getByRole('textbox', { name: 'Электронная почта' }).click();
  await page.getByRole('textbox', { name: 'Электронная почта' }).fill(user.email);
  await page.getByRole('textbox', { name: 'Пароль' }).click();
  await page.getByRole('textbox', { name: 'Пароль' }).fill(user.password);
  await page.getByRole('button', { name: 'Отправить' }).click();

  // Вводим решение в соответствующее поле
  await page.locator('.cm-content > div:nth-child(2)').click();
  await page.getByText('#| BEGIN (Введите свое решение) |##| END |#').fill('#| BEGIN (Введите свое решение) |#\nmy playwright solution\n#| END |#');
  await page.getByRole('button', { name: 'Сохранить' }).click();

  // Ищем подтверждение сохранения и ссылку на решение, адрес проверяем регуляркой
  await expect(page.getByText('Решение сохранено.')).toBeVisible({ timeout: 10000 });
  await expect(page.getByRole('link', { name: 'Открыть решение' })).toHaveAttribute('href', /\/solutions\/\d+$/);

  // Сделать скрин результата
  await page.screenshot({ path: './screenshots/new_solution.png', fullPage: true });
});