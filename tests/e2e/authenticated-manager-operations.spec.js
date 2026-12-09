const { test, expect } = require('@playwright/test');
const crypto = require('node:crypto');
const {
  cleanup,
  requiredEnv,
} = require('./fixture-journeys');

const baseURL = process.env.PARKIRKU_BASE_URL || 'http://127.0.0.1:8081';

test('Manager creates a location and scoped Faculty Admin and rejects missing CSRF', async ({ page }) => {
  const suffix = crypto.randomBytes(5).toString('hex');
  const locationName = `T14.2 Validation ${suffix}`;
  const adminUsername = `t142-${suffix}`;
  const missingCsrfLocation = `T14.2 No-CSRF ${suffix}`;
  try {
    await page.goto(`${baseURL}/auth/admin`);
    await page.locator('#admin_username').fill(requiredEnv('PARKIRKU_FIXTURE_MANAGER_USERNAME'));
    await page.locator('#admin_password').fill(requiredEnv('PARKIRKU_FIXTURE_ADMIN_PASSWORD'));
    await page.locator('button[type="submit"]').click();
    await page.waitForURL(/\/dashboard\/manager$/);
    await expect(page.locator('h1')).toContainText('Dashboard Manager Parkir');

    const locationForm = page.locator('form')
      .filter({ has: page.locator('input[name="form_type"][value="create_location"]') });
    await locationForm.locator('#new-location').fill(locationName);
    await locationForm.locator('#new-cars').fill('5');
    await locationForm.locator('#new-motorcycles').fill('10');
    await locationForm.getByRole('button', { name: 'Tambah Lokasi' }).click();
    await expect(page.locator('body')).toContainText('Lokasi parkir baru berhasil ditambahkan');
    await expect(page.locator('body')).toContainText(locationName);

    await page.locator('#admin-name').fill(`Fixture Admin ${suffix}`);
    await page.locator('#admin-username').fill(adminUsername);
    await page.locator('#admin-password').fill(requiredEnv('PARKIRKU_TEST_ADMIN_PASSWORD'));
    const locationOption = page.locator('#admin-location option').filter({ hasText: locationName }).first();
    const locationId = await locationOption.getAttribute('value');
    expect(locationId).toBeTruthy();
    await page.locator('#admin-location').selectOption(locationId);
    await page.getByRole('button', { name: 'Buat Akun Admin' }).click();
    await expect(page.locator('body')).toContainText('Akun Admin Parkir Fakultas berhasil dibuat');
    await expect(page.locator('body')).toContainText(adminUsername);

    await page.goto(`${baseURL}/reports?role=manager&location_id=${locationId}&status=completed`);
    await expect(page.locator('body')).toContainText(locationName);
    await expect(page.locator('#location_id')).toHaveValue(locationId);
    await expect(page.locator('#status')).toHaveValue('completed');
    await expect(page.locator('#status option:checked')).toContainText('Selesai');

    await page.goto(`${baseURL}/dashboard/manager`);
    const noCsrfForm = page.locator('form')
      .filter({ has: page.locator('input[name="form_type"][value="create_location"]') });
    await noCsrfForm.locator('#new-location').fill(missingCsrfLocation);
    await noCsrfForm.locator('#new-cars').fill('1');
    await noCsrfForm.locator('#new-motorcycles').fill('1');
    const csrfResponsePromise = page.waitForNavigation();
    await noCsrfForm.evaluate((form) => {
      form.querySelectorAll('input[type="hidden"]').forEach((input) => {
        if (input.name.toLowerCase().includes('csrf') && input.name !== 'csrf_token') input.remove();
      });
      form.requestSubmit();
    });
    await csrfResponsePromise;
    await expect(page.locator('[role="alert"]')).toContainText('The action you requested is not allowed.');

    await page.goto(`${baseURL}/dashboard/manager`);
    await expect(page.locator('body')).not.toContainText(missingCsrfLocation);
  } finally {
    cleanup('manager', adminUsername, locationName, missingCsrfLocation);
  }
});
