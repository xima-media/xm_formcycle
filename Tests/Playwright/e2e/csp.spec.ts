import { test, expect } from '@playwright/test';

// The DDEV demo enforces the frontend Content-Security-Policy (see .ddev/commands/web/init-typo3)

const formPages = ['/integrated', '/ajax-typo3', '/ajax-formcycle', '/iframe'];

test.describe('Formcycle Content-Security-Policy', () => {
  test.beforeEach(async ({ page }) => {
    await page.addInitScript(() => {
      (window as any).cspViolations = [];
      document.addEventListener('securitypolicyviolation', (event) => {
        (window as any).cspViolations.push(`${event.violatedDirective} ${event.blockedURI}`);
      });
    });
  });

  for (const path of formPages) {
    test(`${path} renders the form without violations`, async ({ page }) => {
      const response = await page.goto(path);
      expect(response?.headers()['content-security-policy']).toBeTruthy();

      const form = path === '/iframe'
        ? page.frameLocator('iframe.xm-formcycle-iframe').locator('form.xfc-mock-form')
        : page.locator('.ce-formcycle form.xfc-mock-form');
      await expect(form).toBeVisible();
      await expect(form).toHaveAttribute('data-script-executed', '1');

      expect(await page.evaluate(() => (window as any).cspViolations)).toEqual([]);
    });
  }

  test('iFrame mode keeps the nonce-based policy', async ({ page }) => {
    const policy = (await page.goto('/iframe'))?.headers()['content-security-policy'] ?? '';

    expect(policy).toMatch(/frame-src [^;]*\/formcycle-mock\//);
    expect(policy).not.toMatch(/script-src [^;]*'unsafe-inline'/);
    expect(policy).toMatch(/script-src [^;]*'nonce-/);
  });

  test('pages without a form keep the site policy', async ({ page }) => {
    const policy = (await page.goto('/'))?.headers()['content-security-policy'] ?? '';

    expect(policy).toBeTruthy();
    expect(policy).not.toContain('formcycle-mock');
    expect(policy).not.toMatch(/script-src [^;]*'unsafe-inline'/);
  });
});
