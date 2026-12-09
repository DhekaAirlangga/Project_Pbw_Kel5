const { test, expect } = require('@playwright/test');

const baseURL = process.env.PARKIRKU_BASE_URL || 'http://127.0.0.1:8080';

function fixture(name) {
  const value = process.env[name];
  if (!value) {
    throw new Error(`Missing isolated-fixture environment variable: ${name}`);
  }
  return value;
}

async function loginMember(page, role) {
  await page.goto(`${baseURL}/auth/${role}`);
  if (role === 'civitas') {
    await page.locator('#civitas_login_npm').fill(fixture('PARKIRKU_FIXTURE_CIVITAS_ID'));
    await page.locator('#civitas_login_pass').fill(fixture('PARKIRKU_FIXTURE_MEMBER_PASSWORD'));
  } else {
    await page.locator('#mitra_login_id').fill(fixture('PARKIRKU_FIXTURE_MITRA_ID'));
    await page.locator('#mitra_login_pass').fill(fixture('PARKIRKU_FIXTURE_MEMBER_PASSWORD'));
  }
  await page.locator('button[type="submit"]:visible').first().click();
  await expect(page).toHaveURL(new RegExp(`/dashboard/${role}$`));
}

async function loginAdmin(page, role) {
  const isManager = role === 'manager';
  await page.goto(`${baseURL}/auth/admin`);
  await page.locator('#admin_username').fill(fixture(
    isManager ? 'PARKIRKU_FIXTURE_MANAGER_USERNAME' : 'PARKIRKU_FIXTURE_FACULTY_A_USERNAME',
  ));
  await page.locator('#admin_password').fill(fixture('PARKIRKU_FIXTURE_ADMIN_PASSWORD'));
  await page.locator('button[type="submit"]').click();
  await expect(page).toHaveURL(new RegExp(`/dashboard/${isManager ? 'manager' : 'faculty-admin'}$`));
}

test('four authenticated role contexts survive separate tabs, refresh, and role-only logout', async ({ browser }) => {
  const context = await browser.newContext();
  const civitasTab = await context.newPage();
  const mitraTab = await context.newPage();
  const facultyTab = await context.newPage();
  const managerTab = await context.newPage();

  await loginMember(civitasTab, 'civitas');
  await expect(civitasTab.locator('body')).toContainText(fixture('PARKIRKU_FIXTURE_CIVITAS_ID'));
  await loginMember(mitraTab, 'mitra');
  await expect(mitraTab.locator('body')).toContainText(fixture('PARKIRKU_FIXTURE_MITRA_ID'));
  await loginAdmin(facultyTab, 'faculty_admin');
  await expect(facultyTab.locator('h1')).toContainText('Admin Parkir');
  await loginAdmin(managerTab, 'manager');
  await expect(managerTab.locator('h1')).toContainText('Dashboard Manager Parkir');

  for (const [page, url, expectedText] of [
    [civitasTab, '/dashboard/civitas', fixture('PARKIRKU_FIXTURE_CIVITAS_ID')],
    [mitraTab, '/dashboard/mitra', fixture('PARKIRKU_FIXTURE_MITRA_ID')],
    [facultyTab, '/dashboard/faculty-admin', 'Admin Parkir'],
    [managerTab, '/dashboard/manager', 'Dashboard Manager Parkir'],
  ]) {
    await page.goto(`${baseURL}${url}`);
    await expect(page.locator('body')).toContainText(expectedText);
  }

  await mitraTab.goto(`${baseURL}/auth/logout?role=mitra`);
  await expect(mitraTab).toHaveURL(/beranda=1/);
  await mitraTab.goto(`${baseURL}/dashboard/mitra`);
  await expect(mitraTab).toHaveURL(/\/dashboard\/mitra$/);

  await mitraTab.getByRole('button', { name: 'Keluar' }).click();
  await expect(mitraTab).toHaveURL(/beranda=1/);
  await mitraTab.goto(`${baseURL}/dashboard/mitra`);
  await expect(mitraTab).toHaveURL(/auth\/mitra$/);

  await civitasTab.goto(`${baseURL}/dashboard/civitas`);
  await expect(civitasTab.locator('body')).toContainText(fixture('PARKIRKU_FIXTURE_CIVITAS_ID'));
  await facultyTab.goto(`${baseURL}/dashboard/faculty-admin`);
  await expect(facultyTab.locator('h1')).toContainText('Admin Parkir');
  await managerTab.goto(`${baseURL}/dashboard/manager`);
  await expect(managerTab.locator('h1')).toContainText('Dashboard Manager Parkir');

  await context.close();
});
