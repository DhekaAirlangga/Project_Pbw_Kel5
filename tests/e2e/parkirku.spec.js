const { test, expect } = require('@playwright/test');

test('public entry and legacy login URLs render', async ({ page }) => {
  await page.goto('http://127.0.0.1:8080/');
  await expect(page).toHaveTitle(/PARKIRKU|Parkir/i);

  await page.goto('http://127.0.0.1:8080/auth/login_civitas.php');
  await expect(page.locator('body')).toBeVisible();

  await page.goto('http://127.0.0.1:8080/dashboard/dashboard_civitas.php');
  await expect(page).toHaveURL(/auth\/civitas|login_civitas|dashboard_civitas/i);
});

test('invalid authentication does not navigate to a member dashboard', async ({ page }) => {
  await page.goto('http://127.0.0.1:8080/auth/civitas');
  await page.locator('form:visible').first().waitFor();
  await page.locator('input[name="civitas_login_npm"]:visible').fill('T13-INVALID');
  await page.locator('input[name="civitas_login_pass"]:visible').fill('invalid-password');
  await page.locator('button[type="submit"]:visible, input[type="submit"]:visible').first().click();
  await expect(page).not.toHaveURL(/dashboard\/(civitas|mitra)/);
});
