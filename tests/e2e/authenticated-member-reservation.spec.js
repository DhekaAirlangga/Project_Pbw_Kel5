const { test, expect } = require('@playwright/test');
const {
  cleanup,
  newCivitasIdentity,
  registerCivitas,
} = require('./fixture-journeys');

const baseURL = process.env.PARKIRKU_BASE_URL || 'http://127.0.0.1:8081';

test('Civitas registration, profile, reservation, cancellation, and missing-CSRF rejection', async ({ page }) => {
  const identity = newCivitasIdentity();
  try {
    await page.goto(`${baseURL}/auth/civitas`);
    await page.locator('#civitas_login_npm').fill(identity.npm);
    await page.locator('#civitas_login_pass').fill('wrong-before-registration');
    await page.locator('#pane-login button[type="submit"]').click();
    await expect(page.locator('[role="alert"]')).toContainText('NPM/NIP atau password salah');
    await expect(page).toHaveURL(/\/auth\/civitas$/);

    await registerCivitas(page, identity);
    await expect(page.locator('body')).toContainText(identity.npm);
    await expect(page.locator('body')).toContainText(identity.plate);

    await page.locator('[data-open-profile]').click();
    const updatedName = `${identity.name} Updated`;
    await page.locator('.profile-dialog input[name="profile_name"]').fill(updatedName);
    await page.locator('.profile-dialog button[type="submit"]').click();
    await expect(page).toHaveURL(/\/dashboard\/civitas#profile$/);
    await expect(page.locator('body')).toContainText(updatedName);
    await page.reload();
    await expect(page.locator('body')).toContainText(updatedName);

    const locationOption = page.locator('#parking-location-select option:not([disabled])[value]:not([value=""])').first();
    const locationId = await locationOption.getAttribute('value');
    expect(locationId).toBeTruthy();
    await page.locator('#parking-location-select').selectOption(locationId);
    await page.locator('form.parking-reservation-form button[type="submit"]').click();
    await expect(page.locator('body')).toContainText('Slot berhasil direservasi');
    const reservationIdInput = page.locator('form input[name="reservation_id"]').first();
    await expect(reservationIdInput).toHaveValue(/^\d+$/);
    const reservationId = await reservationIdInput.inputValue();

    await page.locator('form input[name="reservation_id"]').first()
      .locator('xpath=ancestor::form')
      .locator('button[type="submit"]')
      .click();
    await expect(page.locator('body')).toContainText('Reservasi dibatalkan');
    await expect(page.locator('#parking-history')).toContainText(identity.plate);
    await expect(page.locator('form.parking-reservation-form')).toBeVisible();
    await expect(page.locator('form input[name="reservation_id"]')).toHaveCount(0);

    const csrfResponsePromise = page.waitForNavigation();
    await page.locator('form.parking-reservation-form').evaluate((form, value) => {
      form.querySelector('select[name="location_id"]').value = value;
      form.querySelectorAll('input[type="hidden"]').forEach((input) => {
        if (input.name.toLowerCase().includes('csrf')) input.remove();
      });
      form.requestSubmit();
    }, locationId);
    await csrfResponsePromise;
    await expect(page.locator('[role="alert"]')).toContainText('The action you requested is not allowed.');

    await page.goto(`${baseURL}/dashboard/civitas`);
    await expect(page.locator('form.parking-reservation-form')).toBeVisible();
    await expect(page.locator('body')).not.toContainText('Reservasi aktif di');

    // Keep the variable for cleanup diagnostics if any assertion above fails.
    expect(reservationId).toMatch(/^\d+$/);
  } finally {
    cleanup('member', identity.npm);
  }
});
