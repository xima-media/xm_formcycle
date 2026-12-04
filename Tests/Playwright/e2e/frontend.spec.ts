import { test, expect } from '@playwright/test';

// Pages and content elements come from Tests/Acceptance/Fixtures, forms from the mock server in Tests/Fixtures/FormcycleMock

const NOT_FOUND_MESSAGE = 'The requested form could not be found.';

test.describe('Formcycle frontend output', () => {
  test('integrated mode renders the form into the page', async ({ page }) => {
    await page.goto('/integrated');

    const element = page.locator('.ce-formcycle');
    await expect(element.locator('form.xfc-mock-form[data-form-id="101"]')).toBeVisible();
    await expect(element).toContainText('Contact');
    await expect(element).not.toContainText(NOT_FOUND_MESSAGE);
  });

  test('integrated mode shows a message for a missing form', async ({ page }) => {
    await page.goto('/missing-form');

    await expect(page.locator('.ce-formcycle')).toContainText(NOT_FOUND_MESSAGE);
  });

  test('AJAX (TYPO3) mode loads the form through the TYPO3 page type', async ({ page }) => {
    await page.goto('/ajax-typo3');

    const container = page.locator('#xm-formcycle-ajax-2');
    await expect(container).toHaveAttribute('data-ajax-url', /type=1464705954&formId=101/);
    await expect(container.locator('form.xfc-mock-form[data-form-id="101"]')).toBeVisible();
    await expect(page.locator('.ce-formcycle')).not.toContainText(NOT_FOUND_MESSAGE);
  });

  test('AJAX (formcycle) mode loads the form from the formcycle server', async ({ page }) => {
    await page.goto('/ajax-formcycle');

    const container = page.locator('#xm-formcycle-ajax-3');
    await expect(container).toHaveAttribute('data-ajax-url', /\/formcycle-mock\/form\/provide\/101\?.*xfc-rp-form-only=1/);
    await expect(container.locator('form.xfc-mock-form[data-form-id="101"]')).toBeVisible();
    await expect(page.locator('.ce-formcycle')).not.toContainText(NOT_FOUND_MESSAGE);
  });

  test('iFrame mode embeds the form from the formcycle server', async ({ page }) => {
    await page.goto('/iframe');

    const iframe = page.locator('iframe.xm-formcycle-iframe');
    await expect(iframe).toHaveAttribute('src', /\/formcycle-mock\/form\/provide\/101\?/);
    await expect(page.frameLocator('iframe.xm-formcycle-iframe').locator('form.xfc-mock-form[data-form-id="101"]')).toBeVisible();
    await expect(page.locator('.ce-formcycle')).not.toContainText(NOT_FOUND_MESSAGE);
  });

  test('iFrame mode only accepts height messages of the form iframe', async ({ page }) => {
    await page.goto('/iframe');

    const iframe = page.locator('iframe.xm-formcycle-iframe');
    await expect(iframe).toHaveCSS('height', '321px');

    await page.evaluate(() => window.postMessage({ url: document.querySelector('iframe.xm-formcycle-iframe')?.getAttribute('src'), height: 999 }, '*'));
    await page.waitForTimeout(200);
    await expect(iframe).toHaveCSS('height', '321px');
  });
});
