const { execFileSync } = require('node:child_process');

function requiredEnv(name) {
  const value = process.env[name];
  if (!value) {
    throw new Error(`Missing isolated-fixture environment variable: ${name}`);
  }
  return value;
}

function newCivitasIdentity() {
  const suffix = `${Date.now().toString().slice(-10)}${Math.floor(Math.random() * 1_000_000).toString().padStart(6, '0')}`;
  const plateDigits = `${Math.floor(1000 + Math.random() * 9000)}`;
  return {
    npm: `T142${suffix}`,
    email: `t142-${suffix}@example.invalid`,
    name: `Fixture Validation ${suffix}`,
    password: requiredEnv('PARKIRKU_TEST_MEMBER_PASSWORD'),
    plate: `T ${plateDigits} UP`,
  };
}

function newMitraIdentity() {
  const suffix = `${Date.now().toString().slice(-10)}${Math.floor(Math.random() * 1_000_000).toString().padStart(6, '0')}`;
  return {
    email: `t142-mitra-${suffix}@example.invalid`,
    name: `Fixture Mitra ${suffix}`,
    pic: `PIC ${suffix}`,
    plate: `T ${Math.floor(1000 + Math.random() * 9000)} UP`,
    password: requiredEnv('PARKIRKU_TEST_MEMBER_PASSWORD'),
  };
}

async function registerCivitas(page, identity) {
  await page.goto(`${process.env.PARKIRKU_BASE_URL || 'http://127.0.0.1:8081'}/auth/civitas`);
  await page.locator('#btn-ke-daftar').click();
  await page.locator('#civitas_nama').fill(identity.name);
  await page.locator('#civitas_email').fill(identity.email);
  await page.locator('#civitas_npm').fill(identity.npm);
  await page.locator('#civitas_fakultas').selectOption({ label: 'Fakultas Teknik' });
  await page.locator('#civitas_jenjang').selectOption('S1');
  await page.locator('#civitas_program_studi').fill('Testing Parkir');
  await page.locator('#civitas_plat').fill(identity.plate);
  await page.locator('#civitas_tipe').selectOption('Mobil');
  await page.locator('#civitas_password').fill(identity.password);
  await page.locator('#pane-daftar button[type="submit"]').click();
  await page.waitForURL(/\/dashboard\/civitas$/);
}

async function loginFixtureFacultyAdmin(page) {
  await page.goto(`${process.env.PARKIRKU_BASE_URL || 'http://127.0.0.1:8081'}/auth/admin`);
  await page.locator('#admin_username').fill(requiredEnv('PARKIRKU_FIXTURE_FACULTY_A_USERNAME'));
  await page.locator('#admin_password').fill(requiredEnv('PARKIRKU_FIXTURE_ADMIN_PASSWORD'));
  await page.locator('button[type="submit"]').click();
  await page.waitForURL(/\/dashboard\/faculty-admin$/);
}

function cleanup(kind, ...args) {
  execFileSync('php', ['tests/_support/cleanupFixtureRows.php', kind, ...args], {
    env: process.env,
    stdio: 'pipe',
  });
}

module.exports = {
  cleanup,
  loginFixtureFacultyAdmin,
  newCivitasIdentity,
  newMitraIdentity,
  registerCivitas,
  requiredEnv,
};
