const { test, expect } = require('@playwright/test');
const {
  cleanup,
  newMitraIdentity,
} = require('./fixture-journeys');

const baseURL = process.env.PARKIRKU_BASE_URL || 'http://127.0.0.1:8081';

test('Mitra registers, updates profile, reserves, cancels, and sees reservation history', async ({ page }) => {
  const identity = newMitraIdentity();
  try {
    await page.goto(`${baseURL}/auth/mitra`);
    await page.locator('#btn-ke-daftar').click();
    await page.locator('#mitra_nama').fill(identity.name);
    await page.locator('#mitra_pic').fill(identity.pic);
    await page.locator('#mitra_email').fill(identity.email);
    await page.locator('#mitra_plat').fill(identity.plate);
    await page.locator('#mitra_tipe').selectOption('Motor');
    await page.locator('#mitra_paket').selectOption('6 Bulan');
    await page.locator('#mitra_password').fill(identity.password);
    await page.locator('#pane-daftar button[type="submit"]').click();
    await page.waitForURL(/\/dashboard\/mitra$/);
    await expect(page.locator('body')).toContainText(identity.name);
    await expect(page.locator('body')).toContainText(identity.plate);

    await page.locator('[data-open-profile]').click();
    const updatedName = `${identity.name} Updated`;
    await page.locator('.profile-dialog input[name="profile_name"]').fill(updatedName);
    await page.locator('.profile-dialog input[name="profile_pic"]').fill(`${identity.pic} Updated`);
    await page.locator('.profile-dialog button[type="submit"]').click();
    await expect(page).toHaveURL(/\/dashboard\/mitra#profile$/);
    await expect(page.locator('body')).toContainText(updatedName);
    await page.reload();
    await expect(page.locator('body')).toContainText(updatedName);

    const locationOption = page.locator('#parking-location-select option:not([disabled])[value]:not([value=""])').first();
    const locationId = await locationOption.getAttribute('value');
    expect(locationId).toBeTruthy();
    await page.locator('#parking-location-select').selectOption(locationId);
    await page.locator('form.parking-reservation-form button[type="submit"]').click();
    await expect(page.locator('body')).toContainText('Slot berhasil direservasi');
    await expect(page.locator('form input[name="reservation_id"]')).toHaveValue(/^\d+$/);
    await page.locator('form input[name="reservation_id"]')
      .locator('xpath=ancestor::form')
      .locator('button[type="submit"]')
      .click();
    await expect(page.locator('body')).toContainText('Reservasi dibatalkan');
    await expect(page.locator('#parking-history')).toContainText(identity.plate);
    await expect(page.locator('form input[name="reservation_id"]')).toHaveCount(0);
  } finally {
    cleanup('mitra', identity.email);
  }
});
