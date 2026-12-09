const { test, expect } = require('@playwright/test');
const {
  cleanup,
  loginFixtureFacultyAdmin,
  newCivitasIdentity,
  registerCivitas,
} = require('./fixture-journeys');

const baseURL = process.env.PARKIRKU_BASE_URL || 'http://127.0.0.1:8081';

test('Faculty Admin validates and completes a member reservation in the assigned location', async ({ page }) => {
  const identity = newCivitasIdentity();
  try {
    const facultyPage = await page.context().newPage();
    await loginFixtureFacultyAdmin(facultyPage);
    const locationName = (await facultyPage.locator('h1').innerText()).split(/\s*\u00b7\s*/).pop().trim();

    await registerCivitas(page, identity);
    const matchingLocation = page.locator('#parking-location-select option')
      .filter({ hasText: locationName })
      .first();
    const locationId = await matchingLocation.getAttribute('value');
    expect(locationId).toBeTruthy();
    await page.locator('#parking-location-select').selectOption(locationId);
    await page.locator('form.parking-reservation-form button[type="submit"]').click();
    await expect(page.locator('body')).toContainText('Slot berhasil direservasi');
    const reservationIdInput = page.locator('form input[name="reservation_id"]').first();
    await expect(reservationIdInput).toHaveValue(/^\d+$/);
    const reservationId = await reservationIdInput.inputValue();

    await facultyPage.reload();
    await expect(facultyPage.locator('body')).toContainText(identity.plate);
    await expect(facultyPage.locator('body')).toContainText(locationName);
    facultyPage.on('dialog', (dialog) => dialog.accept());
    const startForm = facultyPage.locator('form.reservation-validate-form').first();
    await expect(startForm.locator('input[name="reservation_id"]')).toHaveValue(reservationId);
    await startForm.locator('input[name="plate"]').fill(identity.plate);
    await startForm.locator('select[name="vehicle_type"]').selectOption('Mobil');
    await startForm.locator('button[type="submit"]').click();
    await expect(facultyPage.locator('body')).toContainText(/mulai parkir/i);
    await expect(facultyPage.locator('body')).toContainText('Parkir');

    await facultyPage.getByRole('button', { name: 'Selesaikan Parkir' }).click();
    await expect(facultyPage.locator('body')).toContainText('selesai parkir');

    await facultyPage.goto(`${baseURL}/reports?role=faculty_admin&status=completed`);
    await expect(facultyPage.locator('body')).toContainText(identity.plate);
    await expect(facultyPage.locator('body')).toContainText(locationName);
    await expect(page.locator('#parking-history')).toContainText(identity.plate);
  } finally {
    cleanup('member', identity.npm);
  }
});
