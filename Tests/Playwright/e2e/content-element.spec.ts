import { test, expect, Page, FrameLocator } from '@playwright/test';

const BE_USER = 'admin';
const BE_PASSWORD = 'Passw0rd!';

async function login(page: Page): Promise<void> {
  await page.goto('/typo3/');
  await page.fill('input[name="username"]', BE_USER);
  await page.fill('input[type="password"]', BE_PASSWORD);
  await page.click('button[type="submit"]');
  await page.waitForSelector('.scaffold-content', { timeout: 30000 });
}

/**
* Opens the "new content element" wizard on the root page and returns the
* wizard web component locator. Playwright pierces the shadow DOM automatically,
* so the wizard contents are reachable through a normal locator.
*/
async function openContentWizard(page: Page): Promise<{ wizard: ReturnType<Page['locator']>; contentFrame: FrameLocator }> {
  // Open the Page module for the root page. A deep link without token renders the backend frame;
  // clicking the module menu right after login can open the module standalone instead.
  await page.goto('/typo3/module/web/layout?id=1');

  // The module content lives in the list_frame iframe
  const contentFrame = page.frameLocator('[name="list_frame"]');
  await contentFrame.locator('typo3-backend-new-content-element-wizard-button').first().click();

  // The wizard modal renders at the top document level
  const wizard = page.locator('typo3-backend-new-record-wizard');
  await expect(wizard).toBeVisible({ timeout: 30000 });

  // Switch to the "Form elements" tab which holds the formcycle element
  await wizard.getByRole('tab', { name: /Form elements/ }).click();

  return { wizard, contentFrame };
}

test.describe('Formcycle content element', () => {
  test.beforeEach(async ({ page }) => {
    await login(page);
  });

  test('is available in the new content element wizard', async ({ page }) => {
    const { wizard } = await openContentWizard(page);

    const formcycleButton = wizard.locator('button[data-identifier="forms_formcycle"]');
    await expect(formcycleButton).toBeVisible();
    await expect(formcycleButton).toContainText('Include a formcycle form');
  });

  test('renders the form selection element and loads forms from the server', async ({ page }) => {
    const { wizard, contentFrame } = await openContentWizard(page);

    // Create a new formcycle content element
    await wizard.locator('button[data-identifier="forms_formcycle"]').click();

    // Fill the header and open the Formcycle tab inside the element
    await contentFrame.locator('input[data-formengine-input-name*="[header]"]').fill('Playwright Form Element');
    await contentFrame.getByText('Formcycle', { exact: true }).first().click();

    // No configuration error must be shown
    await expect(contentFrame.getByText('Configuration error')).toHaveCount(0);

    // The available forms (loaded via AJAX from the formcycle server) must appear.
    await expect(contentFrame.locator('#xm-available-forms-wrapper')).toBeVisible();
  });

  test('reloads the available forms', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', (error) => errors.push(error.message));

    const { wizard, contentFrame } = await openContentWizard(page);
    await wizard.locator('button[data-identifier="forms_formcycle"]').click();
    await contentFrame.getByText('Formcycle', { exact: true }).first().click();
    await expect(contentFrame.locator('#xm-available-forms-wrapper')).toBeVisible();

    await contentFrame.locator('#xm-reload-available-forms').click();

    await expect(contentFrame.locator('#xm-available-forms-wrapper .card')).toHaveCount(3);
    await expect(contentFrame.locator('#xm-available-forms-wrapper')).toBeVisible();
    expect(errors).toEqual([]);
  });

  test('filters the available forms by title', async ({ page }) => {
    const { wizard, contentFrame } = await openContentWizard(page);
    await wizard.locator('button[data-identifier="forms_formcycle"]').click();
    await contentFrame.getByText('Formcycle', { exact: true }).first().click();
    const cards = contentFrame.locator('#xm-available-forms-wrapper .card');
    await expect(cards).toHaveCount(3);

    await contentFrame.locator('#xm-formcycle-filter').fill('news');
    await expect(cards.filter({ visible: true })).toHaveCount(1);
    await expect(cards.filter({ visible: true })).toContainText('Newsletter');

    await contentFrame.locator('#xm-formcycle-filter').fill('no such form');
    await expect(cards.filter({ visible: true })).toHaveCount(0);
    await expect(contentFrame.locator('#xm-formcycle-filter-empty')).toBeVisible();

    await contentFrame.locator('#xm-formcycle-filter').fill('');
    await expect(cards.filter({ visible: true })).toHaveCount(3);
  });
});
