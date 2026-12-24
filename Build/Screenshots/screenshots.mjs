// Takes the screenshots of TYPO3 Explained from a running TYPO3 backend.
//
// Usage: node screenshots.mjs [name ...]
// Without names, all screenshots are taken. A name is the path of the
// image below Documentation/Images/AutomaticScreenshots/, without ".png".

import { existsSync, readFileSync } from 'node:fs';
import { mkdir, rm, writeFile } from 'node:fs/promises';
import { dirname } from 'node:path';
import { chromium } from 'playwright';

const baseUrl = process.env.TYPO3_BASE_URL ?? 'http://localhost:8080';
const target = process.env.SCREENSHOT_TARGET ?? '../../Documentation/Images/AutomaticScreenshots';
const username = process.env.TYPO3_USERNAME ?? 'j.doe';
const password = process.env.TYPO3_PASSWORD ?? 'Screenshots-2026!';

const modal = 'typo3-backend-modal dialog[open]';
// Space around an element that is cut out, so its border stays visible
const margin = 20;

// Opens the modal of the card with the given title in an Admin Tools
// module, such as "Analyze Database Structure" in System > Maintenance
const openCard = async ({ page, frame }, title) => {
  await frame.locator('.card', { hasText: title }).first().getByRole('button').first().click();
  await page.locator(modal).waitFor();
  await page.waitForTimeout(1000);
};

// Expands a section of an accordion in the open modal
const expand = async ({ page }, title) => {
  await page.locator(modal).getByRole('button', { name: title }).first().click();
  await page.waitForTimeout(800);
};

// The marks drawn on a screenshot, the same in all manuals that take their
// screenshots automatically: an orange frame around an element, and a
// number in an orange circle at the lower right of an element, for a text
// that explains the numbered parts. "left" puts the circle at the lower
// left, where a neighbour follows closely on the right, and "below" centers
// it below the element, for a row of buttons, where a circle at a corner
// could belong to either neighbour. "before" puts it left of the element,
// for an element in an open menu, which covers everything else. "after"
// puts it right of the element, for a line of text with more text below
// it. "top" centers it inside the top of the element, for an area of the
// window whose lower corners lie outside the screenshot.
const outline = (locator, inside = false) => locator.evaluate((element, inner) => {
  element.style.outline = '3px solid #ff8700';
  element.style.outlineOffset = inner ? '-3px' : '3px';
}, inside);
const badge = (locator, number, side = 'right') => locator.evaluate((element, [text, where]) => {
  const box = element.getBoundingClientRect();
  const circle = element.ownerDocument.createElement('span');
  // The clip takes in every circle, see area()
  circle.className = 'screenshot-badge';
  circle.textContent = text;
  Object.assign(circle.style, {
    position: 'fixed',
    left: `${{ left: box.left - 14, below: box.left + box.width / 2 - 13, before: box.left - 34, after: box.right + 8, top: box.left + box.width / 2 - 13 }[where] ?? box.right - 12}px`,
    top: `${{ below: box.bottom + 4, before: box.top + box.height / 2 - 13, after: box.top + box.height / 2 - 13, top: box.top + 17 }[where] ?? box.bottom - 6}px`,
    width: '26px',
    height: '26px',
    borderRadius: '50%',
    background: '#ff8700',
    color: '#fff',
    font: 'bold 15px sans-serif',
    zIndex: '10000',
    display: 'flex',
    alignItems: 'center',
    justifyContent: 'center',
    boxShadow: '0 1px 3px rgba(0, 0, 0, 0.4)',
  });
  // A modal dialog lies above everything else on the page, so a circle on
  // one of its elements goes into the dialog, also from a shadow root in it
  let dialog = null;
  for (let node = element; node && !dialog; node = node.getRootNode().host) {
    dialog = node.closest('dialog[open]');
  }
  (dialog ?? element.ownerDocument.body).appendChild(circle);
}, [String(number), side]);

// Draws a frame around the docheader of a module. The wrapper has no box
// of its own, so the frame goes around its rows, and the frame is the
// element that gets the number.
const outlineDocHeader = (frame) => frame.locator('.module-docheader-wrapper').first().evaluate((wrapper) => {
  const boxes = [...wrapper.querySelectorAll('.module-docheader')].map((row) => row.getBoundingClientRect());
  const left = Math.min(...boxes.map((box) => box.left));
  const top = Math.min(...boxes.map((box) => box.top));
  const border = wrapper.ownerDocument.createElement('div');
  border.className = 'screenshot-docheader-frame';
  Object.assign(border.style, {
    position: 'fixed',
    left: `${left}px`,
    top: `${top}px`,
    width: `${Math.max(...boxes.map((box) => box.right)) - left}px`,
    height: `${Math.max(...boxes.map((box) => box.bottom)) - top}px`,
    outline: '3px solid #ff8700',
    outlineOffset: '-3px',
    pointerEvents: 'none',
    zIndex: '10000',
  });
  wrapper.ownerDocument.body.appendChild(border);
});

// The card of a site in Sites > Setup, by the title of its root page
const siteCard = (frame, title) => frame.locator(`.card:has(.card-title:text-is("${title}"))`);

// The form of a record that opens in a modal next to the module, such as
// the page properties
const editForm = (page) => page.locator(modal).frameLocator('iframe');

// Opens the form of a record in the module, "edit" for the record with the
// given uid, or "new" for a new record on the page with the given uid,
// with the given default values
const openForm = async ({ page, frame }, table, uid, command = 'edit', values = {}) => {
  const defaults = Object.entries(values)
    .map(([field, value]) => `&defVals[${table}][${field}]=${encodeURIComponent(value)}`).join('');
  await page.evaluate((query) => TYPO3.Backend.ContentContainer.setUrl(
    `${TYPO3.settings.FormEngine.moduleUrl}${query}`,
  ), `&edit[${table}][${uid}]=${command}${defaults}`);
  await frame.locator('h1').first().waitFor();
  await page.waitForTimeout(1500);
};

// The uid of the page that the module shows
const shownPage = (page) => new URL(page.frame({ name: 'list_frame' }).url()).searchParams.get('id');

// The field of a form with the tree of the categories, from its label to
// the number of chosen categories below the tree
const categoryField = (frame) => frame.getByRole('tree').first()
  .locator('xpath=ancestor::*[contains(@class, "form-group") or contains(@class, "form-section")][1]');

// A field of the site form, by its name
const siteField = (frame, name) => frame.locator(`[data-formengine-input-name$="[${name}]"]`).first();

// Fills in a field of a form and marks it as changed right away, as
// FormEngine otherwise marks it only once the focus leaves it
const fillIn = async (field, value) => {
  await field.fill(value);
  await field.dispatchEvent('change');
};

// Opens the form of a new site configuration for the page without one
const createSite = async ({ page, frame }) => {
  await frame.locator('a, button', { hasText: 'Add new site configuration' }).first().click();
  await frame.locator('h1', { hasText: 'Create new site' }).waitFor();
  // The set comes first, as choosing it renders the form anew, which
  // forgets which fields changed. A click on an available item moves it to
  // the selected ones, once the list has the focus.
  const selected = frame.locator('select[data-formengine-input-name$="[dependencies]"] option');
  while (await selected.count() === 0) {
    await frame.locator('option', { hasText: '[typo3/fluid-styled-content]' }).last().click();
    await page.waitForTimeout(500);
  }
  // Marks the set field as changed right away, like fillIn
  await frame.locator('select[data-formengine-input-name$="[dependencies]"]').dispatchEvent('change');
  await page.waitForTimeout(1500);
  await fillIn(siteField(frame, 'identifier'), 'my-other-site');
  await fillIn(siteField(frame, 'websiteTitle'), 'My other site');
  await fillIn(siteField(frame, 'base'), 'https://my-other-site.example.org/');
  // The border of a changed field fades to its new color
  await page.waitForTimeout(2000);
};

// Opens the form of the site configuration "camino"
const editSite = async ({ page, frame }) => {
  await siteCard(frame, 'Camino').getByTitle('Edit site configuration').click();
  await frame.locator('h1', { hasText: 'Site configuration' }).waitFor();
  await page.waitForTimeout(500);
};

// The innermost form group of a field, by the field name that debug mode
// shows next to the label
const fieldGroup = (frame, name) => frame.locator(`.form-group:has(code:text-is("[${name}]"))`).last();

// Opens a part of the module Administration > Users, such as "File mounts".
// The module opens the part that was open last.
const usersModulePart = (title) => async ({ page, frame }) => {
  await frame.locator('.module-docheader .dropdown-toggle', { hasText: 'Module Menu' }).first().click();
  await frame.locator('.dropdown-item', { hasText: title }).first().click();
  await frame.locator('h1', { hasText: title }).first().waitFor();
  await page.waitForTimeout(800);
  // The module also remembers the users to compare, and the filter of the
  // list of users
  const clearCompareList = frame.locator('a, button', { hasText: 'Clear compare list' });
  if (await clearCompareList.count() > 0) {
    await clearCompareList.first().click();
    await frame.locator('h1', { hasText: title }).first().waitFor();
    await page.waitForTimeout(800);
  }
  const userName = frame.locator('input[name*="[userName]"]');
  if (await userName.count() > 0 && await userName.first().inputValue() !== '') {
    await frame.locator('button[value="reset-filters"]').first().click();
    await frame.locator('h1', { hasText: title }).first().waitFor();
    await page.waitForTimeout(800);
  }
};

// Filters the list of backend users in Administration > Users, by the
// values of the selects "Type" and "Status"
const usersFilter = (values) => async (context) => {
  const { page, frame } = context;
  await usersModulePart('Backend users')(context);
  if (values.userType) {
    await frame.locator('#tx_Beuser_usertype').selectOption(values.userType);
  }
  if (values.status) {
    await frame.locator('#tx_Beuser_status').selectOption(values.status);
  }
  await frame.locator('button[value="filter"]').first().click();
  await frame.locator('h1', { hasText: 'Backend users' }).first().waitFor();
  await page.waitForTimeout(800);
};

// A field of User Settings, whose names start with the table, such as
// "be_users__password" or "user_settings__password2"
const settingsField = (frame, name) => frame.locator(`.form-group:has(code:text-matches("__${name}\\]$"))`).last();

// Opens the menu of the user in the toolbar
const openUserMenu = async ({ page }) => {
  await page.locator('.toolbar-item-avatar').first().click();
  await page.waitForTimeout(800);
};

// Opens User Settings from the menu of the user, which closes then
const openUserSettings = async (context) => {
  const { page, frame } = context;
  await openUserMenu(context);
  await page.locator('.dropdown-menu a, .dropdown-menu button', { hasText: 'User Settings' }).first().click();
  await frame.locator('h1', { hasText: 'User Settings' }).waitFor();
  await page.waitForTimeout(800);
};

// Sets the language of the backend in User Settings, saves it, and reloads
// the backend. Works in every language, as it uses no labels.
const setUserLanguage = async (page, language) => {
  // A fresh backend, as an open form would keep the module from changing
  await page.goto(`${baseUrl}/typo3/main`);
  await page.waitForLoadState('networkidle');
  await page.evaluate(() => TYPO3.ModuleMenu.App.showModule('user_setup'));
  const frame = page.frameLocator('iframe[name="list_frame"]');
  await settingsField(frame, 'lang').locator('select').selectOption(language);
  await frame.locator('button[name="data[save]"]').first().click();
  // Confirms the reload that the new language needs
  await page.locator(modal).locator('.btn-primary').click();
  await page.waitForLoadState('networkidle');
  await page.locator('#modulemenu').waitFor();
  await page.waitForTimeout(1500);
};

// Opens the form of a new backend group from Administration > Users
const createGroup = async (context) => {
  const { page, frame } = context;
  await usersModulePart('Backend user groups')(context);
  await frame.locator('.module-docheader a', { hasText: 'Create new backend user group' }).first().click();
  await frame.locator('h1', { hasText: 'Create new' }).waitFor();
  await fillIn(siteField(frame, 'title'), 'Simple Editor');
  await page.waitForTimeout(500);
};

// Opens a tab of the form in the module frame
const openTab = (title) => async ({ page, frame }) => {
  await frame.getByRole('tab', { name: title }).click();
  await page.waitForTimeout(500);
};

// Expands a group of a field with checkboxes, such as "Category" in the
// allowed fields, and checks the items that end in the given names
const checkItems = async ({ page, frame }, field, group, items) => {
  const groupElement = fieldGroup(frame, field);
  await groupElement.locator('.panel-heading, .panel-button, button', { hasText: group }).first().click();
  await page.waitForTimeout(500);
  for (const item of items) {
    await groupElement.locator('tr', { hasText: item }).locator('input[type="checkbox"]').first().check();
  }
};

// The row of a user or a group in Administration > Users, by its name in
// the first column with text, as the groups of a user follow in another
// column, and "Editor" is also part of "Advanced Editor"
const userRow = (frame, name) => frame.locator(
  `xpath=//tbody/tr[td[normalize-space()][1][normalize-space()="${name}"]]`,
).first();

// Opens the form of a user or a group from its row in Administration > Users
const editInUsersModule = (part, name) => async (context) => {
  const { page, frame } = context;
  await usersModulePart(part)(context);
  await userRow(frame, name).locator('.btn[title="Edit"]').first().click();
  await frame.locator('h1', { hasText: name }).waitFor();
  await page.waitForTimeout(800);
};

// Switches to a user with the button in Administration > Users, as an
// administrator does to see the backend as that user
const switchToUser = (name) => async (context) => {
  const { page } = context;
  await usersModulePart('Backend users')(context);
  await userRow(context.frame, name).locator('.btn[title="Switch to user"]').first().click();
  await page.waitForTimeout(1500);
  await confirmPassword(page);
  await page.locator('#modulemenu').waitFor();
  await page.waitForTimeout(1500);
};

// Selects a page in the tree next to the Content > Layout module and waits
// until the module shows it with all its icons
const showInLayout = async (page, frame, label) => {
  await selectTreeNode(page, label);
  await frame.locator('h1', { hasText: label }).waitFor();
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(1500);
};

// Opens the wizard of a new content element in the main column of Camino,
// as the hero column offers only the types of its own group
const openContentWizard = async (page, frame) => {
  await showInLayout(page, frame, 'Camino');
  await frame.locator('typo3-backend-new-content-element-wizard-button[url*="colPos=0"]').first().click();
  await page.locator(`${modal} .navigation-item`).first().waitFor();
};

// Shows the type of content element with the given title in the open
// wizard, which the search finds in any group
const showContentType = async (page, title) => {
  await page.locator(`${modal} input[name="search"]`).fill(title);
  await page.waitForTimeout(1000);
};

// The type of content element with the given title in the open wizard
const contentType = (page, title) => page.locator(`${modal} button.item`, { hasText: title }).first();

// Selects a page or a folder in the tree next to the module
const selectTreeNode = async (page, label) => {
  await page.getByRole('treeitem', { name: label }).first().click();
  await page.waitForTimeout(1500);
};

// Selects a page in the tree next to the module and opens its context menu
const openContextMenu = async (page, label) => {
  await selectTreeNode(page, label);
  await page.getByRole('treeitem', { name: label, exact: true }).first().click({ button: 'right' });
  await page.locator('.context-menu-item').first().waitFor();
  await page.waitForTimeout(800);
};

// An item of the context menu, by its label
const contextMenuItem = (page, label) => page.locator(`.context-menu-item[aria-label="${label}"]`).first();

// Opens a module of Import/Export from "More options..." in the context
// menu of a page
const openImportExport = (label, item) => async ({ page, frame }) => {
  await openContextMenu(page, label);
  await contextMenuItem(page, 'More options...').click();
  await page.waitForTimeout(500);
  await contextMenuItem(page, item).click();
  await frame.locator('h1', { hasText: item }).waitFor();
  await page.waitForTimeout(1000);
};

// Shows the records of all pages below the page in Import/Export
const exportAllLevels = async (context) => {
  const { page, frame } = context;
  await openImportExport('Camino', 'Export')(context);
  await frame.locator('select[name="tx_impexp[pagetree][levels]"]').selectOption({ label: 'Infinite' });
  await frame.getByRole('button', { name: 'Update' }).click();
  await frame.locator('h1', { hasText: 'Export' }).waitFor();
  await page.waitForTimeout(1000);
};

// Shows a configuration in the Configuration module and opens the nodes
// with the given keys, one below the other, or the nodes that match the
// search term
const configuration = (label, { open = [], search } = {}) => async ({ page, frame }) => {
  await frame.locator('.module-docheader .dropdown-toggle').first().click();
  await frame.locator('.dropdown-menu a', { hasText: label }).first().click();
  await frame.locator('h1', { hasText: label }).waitFor();
  let node = frame.locator('.treelist').first();
  for (const key of open) {
    const item = node.locator(':scope > li > .treelist-group > .treelist-label')
      .getByText(key, { exact: true }).locator('xpath=ancestor::li[1]');
    await item.locator('xpath=./typo3-backend-tree-node-toggle').click();
    node = item.locator('xpath=./div/ul');
    await node.waitFor();
  }
  // The search field ignores what is typed before its script is ready, so
  // the search repeats until the number of matches shows. A search in a
  // large tree such as the TCA takes several seconds.
  for (let i = 0; search && i < 3; i++) {
    await frame.locator('#searchValue').fill(search);
    const matches = frame.getByText(/^(one match|\d+ matches)$/);
    if (await matches.waitFor({ timeout: 20000 }).then(() => true, () => false)) {
      break;
    }
    await frame.locator('#searchValue').fill('');
  }
  await page.waitForTimeout(1500);
};

// Each screenshot opens a module from the module menu and shows the
// backend in a viewport of the given size:
//
//   card       scrolls the card with that title to the top of an Admin
//              Tools module
//   prepare    runs after the module has loaded, for example to open a
//              modal
//   keepFocus  keeps the focus where prepare left it, for a list of
//              suggestions that closes with the focus
//   mark       draws frames and numbers with outline() and badge(), after
//              the focus is gone
//   rect       cuts out a fixed area of the window, {x, y, width, height}
//   clip       cuts out an element, with a margin, instead of the viewport,
//              or the area from one element of the module to another,
//              given as clip(frame, page)
//   margin     the space around a clip, instead of the default
//   scrollTo   scrolls an element of the module to the given top
//   url        opens a page instead of a module
//   stay       goes on in the window as the screenshot before left it,
//              for the steps of the installer
//   fresh      takes the screenshot in a session of its own, which has not
//              confirmed the password for the Admin Tools yet
//   loggedOut  takes the screenshot in a window without a backend session
//   after      runs after the screenshot, to undo a change that the
//              backend keeps for the user, such as a collapsed menu
//   stage      "install" takes the screenshot before the other ones, in
//              the installer of an instance that run.sh did not set up yet,
//              "naming" takes the screenshot after the other ones, once
//              run.sh added the users and groups of the naming conventions,
//              "upgrade" after those, once run.sh added the data of the
//              upgrade wizards that have not run yet, "last" after those,
//              once run.sh added the records of create-last-records.php
const screenshots = {
  // The steps of the installer, one after the other in the same window
  'QuickInstall/Step1SystemEnvironment': {
    url: `${baseUrl}/typo3/install.php`,
    width: 800,
    height: 900,
    stage: 'install',
    prepare: ({ page }) => page.locator('.t3js-installer-environmentFolders-execute:visible').first().waitFor(),
    clip: '.typo3-install-content',
  },
  'QuickInstall/Step2DatabaseConnection': {
    stay: true,
    width: 800,
    height: 900,
    stage: 'install',
    prepare: async ({ page }) => {
      await page.locator('.t3js-installer-environmentFolders-execute:visible').first().click();
      await page.locator('#t3js-connect-database-driver').waitFor();
      // The credentials of a database in DDEV
      const field = (name) => `#t3-install-step-mysqliManualConfiguration-${name}`;
      await page.selectOption('#t3js-connect-database-driver', 'mysqliManualConfiguration');
      await page.fill(field('username'), 'db');
      await page.fill(field('password'), 'db');
      await page.fill(field('host'), 'db');
      await page.fill(field('port'), '3306');
    },
    clip: '.typo3-install-content',
  },
  'QuickInstall/Step4AdminUserSitename': {
    stay: true,
    width: 800,
    height: 1100,
    stage: 'install',
    prepare: async ({ page }) => {
      // The instance has no MySQL server, so the installation goes on with
      // SQLite
      await page.selectOption('#t3js-connect-database-driver', 'sqliteManualConfiguration');
      await page.click('.t3js-installer-databaseConnect-execute');
      await page.locator('h2', { hasText: 'Create administrative user' }).waitFor();
      const field = (name) => page.locator(`.t3js-installer-content [name="install[values][${name}]"]`);
      await field('username').fill(username);
      await field('password').fill(password);
      await field('email').fill('j.doe@example.org');
      await field('sitename').fill('TYPO3 Explained');
    },
    clip: '.typo3-install-content',
  },
  'QuickInstall/Step5LastStep': {
    stay: true,
    width: 800,
    height: 1100,
    stage: 'install',
    prepare: async ({ page }) => {
      await page.click('.t3js-installer-databaseData-execute');
      await page.locator('h2', { hasText: 'Installation complete' }).waitFor();
    },
    clip: '.typo3-install-content',
  },
  'ErrorHandling/exception-header-copy-path': {
    url: `${baseUrl}/typo3/`,
    width: 1440,
    height: 900,
    loggedOut: true,
    stage: 'last',
    // The site of the page "Broken site" depends on a set that does not
    // exist, which the exception page shows, see additional.php
    prepare: async ({ page }) => {
      await page.setExtraHTTPHeaders({ 'X-Screenshot-Display-Errors': '1' });
      await page.goto(`${baseUrl}/broken/`);
      await page.locator('.stacktrace-action-button').first().waitFor();
      await page.waitForTimeout(500);
    },
    mark: async ({ page }) => {
      for (const button of await page.locator('.stacktrace-action-button').all()) {
        await outline(button);
      }
      await outline(page.locator('.copy-button').first());
    },
    rect: { x: 0, y: 0, width: 1440, height: 570 },
  },
  'Events/AdminPanelEvents': {
    url: `${baseUrl}/camino/`,
    width: 1000,
    height: 700,
    stage: 'last',
    prepare: async ({ page }) => {
      const panel = page.locator('[data-typo3-role="typo3-adminPanel"]');
      // The panel starts collapsed to a button
      await panel.locator('[data-typo3-role="typo3-adminPanel-trigger"]').click();
      await page.waitForTimeout(500);
      await panel.locator('[data-typo3-role="typo3-adminPanel-module-trigger"]', { hasText: 'Debug' }).click();
      await panel.locator('[data-typo3-tab-target="debug_events"]').click();
      await page.waitForTimeout(800);
    },
    // Without the bar below, which shows the load time of the page
    rect: { x: 0, y: 120, width: 1000, height: 540 },
  },
  'Authentication/MfaActivate': {
    module: 'dashboard',
    width: 1000,
    height: 730,
    prepare: async (context) => {
      await openUserSettings(context);
      await openTab('Account security')(context);
      await openUserMenu(context);
    },
    keepFocus: true,
    mark: ({ frame }) => outline(settingsField(frame, 'mfaProviders')),
  },
  'Authentication/MfaQrCode': {
    module: 'dashboard',
    // Wide enough for the QR code next to the steps
    width: 1500,
    height: 1000,
    prepare: async (context) => {
      const { page, frame } = context;
      await openUserSettings(context);
      await openTab('Account security')(context);
      await frame.locator('a, button', { hasText: 'Setup multi-factor authentication' }).first().click();
      // The configuration of the providers asks for the password first
      await page.locator(modal).locator('input[type="password"]').waitFor();
      await confirmPassword(page);
      await frame.locator('.card', { hasText: 'Time-based one-time password' })
        .locator('a, button', { hasText: 'Setup' }).first().click();
      await frame.locator('h1', { hasText: 'Set up' }).waitFor();
      await page.waitForTimeout(1000);
    },
    clip: (frame) => [frame.locator('h1'), frame.locator('.callout').last()],
  },
  'Authentication/MfaSelectProvider': {
    url: `${baseUrl}/typo3/`,
    width: 1000,
    height: 700,
    loggedOut: true,
    stage: 'last',
    prepare: (context) => loginAs(context.page, 'm.doe'),
    clip: (frame, page) => [page.locator('.card-login').first()],
  },
  'Authentication/MfaEnterCode': {
    url: `${baseUrl}/typo3/`,
    width: 1000,
    height: 700,
    loggedOut: true,
    stage: 'last',
    prepare: (context) => loginAs(context.page, 't.doe'),
    clip: (frame, page) => [page.locator('.card-login').first()],
  },
  'AdminTools/AdminToolsSettings': {
    module: 'system_settings',
    width: 1000,
    height: 460,
  },
  'AdminTools/AnalyzeDatabase': {
    module: 'system_maintenance',
    width: 1000,
    height: 370,
    card: 'Analyze Database Structure',
  },
  'AdminTools/MaintenanceRemoveTemporaryAssets': {
    module: 'system_maintenance',
    width: 1000,
    height: 370,
    card: 'Remove Temporary Assets',
  },
  'AdminTools/EditorAdminPrivileges': {
    module: 'system_maintenance',
    width: 1000,
    height: 440,
  },
  'AdminTools/UpgradeTools': {
    module: 'system_upgrade',
    width: 1000,
    height: 795,
  },
  'AdminTools/ExtensionScannerOpen': {
    module: 'system_upgrade',
    width: 1000,
    height: 420,
    card: 'Scan Extension Files',
  },
  'AdminTools/FeatureToggles': {
    module: 'system_settings',
    width: 1000,
    height: 370,
    card: 'Feature Toggles',
  },
  'AdminTools/AllConfiguration': {
    module: 'system_settings',
    width: 1000,
    height: 370,
    card: 'Configure Installation-Wide Options',
  },
  'AdminTools/InstallationWideOptions': {
    module: 'system_settings',
    width: 1000,
    height: 590,
    prepare: async (context) => {
      await openCard(context, 'Configure Installation-Wide Options');
      await expand(context, 'Image Processing');
    },
  },
  'AdminTools/ConfigureEntryPoint': {
    module: 'system_settings',
    width: 1000,
    height: 540,
    prepare: async (context) => {
      await openCard(context, 'Configure Installation-Wide Options');
      await context.page.locator(modal).getByRole('searchbox').fill('entry');
      await context.page.waitForTimeout(800);
    },
  },
  'AdminTools/PasswordHashingSettings': {
    module: 'system_settings',
    width: 1000,
    height: 640,
    prepare: async (context) => {
      await openCard(context, 'Configuration Presets');
      await expand(context, 'Password hashing settings');
      await context.page.locator(modal).getByRole('button', { name: 'Debug settings' })
        .evaluate((button) => button.scrollIntoView({ block: 'start' }));
    },
  },
  'AdminTools/ChangeInstallToolPassword': {
    module: 'system_settings',
    width: 1000,
    height: 370,
    card: 'Change Install Tool Password',
  },
  'AdminTools/DirectoryStatus': {
    module: 'system_environment',
    width: 1000,
    height: 540,
    prepare: async (context) => {
      await openCard(context, 'Directory Status');
    },
    mark: ({ page }) => outline(
      page.locator(modal).locator('button:has-text("Try to fix file and folder permissions")'),
    ),
  },
  'AdminTools/SudoMode': {
    module: 'system_maintenance',
    width: 1000,
    height: 540,
    fresh: true,
    prepare: async ({ page }) => {
      await page.locator(modal).locator('input[type="password"]').fill(password);
    },
    clip: modal,
  },
  'AdminTools/EnableInstallTool': {
    url: `${baseUrl}/typo3/install.php`,
    width: 1000,
    height: 700,
    clip: '.typo3-install-content',
  },
  'DebugSettings/ConfigurationPresets': {
    module: 'system_settings',
    // Wide enough for the cards to stand side by side
    width: 1500,
    height: 1000,
    mark: ({ frame }) => outline(frame.locator('.card', { hasText: 'Configuration Presets' }).first()),
    clip: (frame) => [frame.locator('h1'), frame.locator('.card').nth(5)],
  },
  'DebugSettings/DebugSettings': {
    module: 'system_settings',
    width: 1000,
    height: 800,
    prepare: async (context) => {
      await openCard(context, 'Configuration Presets');
      await expand(context, 'Debug settings');
      await context.page.locator(modal).getByRole('button', { name: 'Debug settings' })
        .evaluate((button) => button.scrollIntoView({ block: 'start' }));
    },
  },
  'InstallTool/InstallToolPassword': {
    url: `${baseUrl}/typo3/install.php`,
    width: 1000,
    height: 900,
    loggedOut: true,
    // The file enables the Install Tool only while the page loads, so the
    // other screenshots keep showing it locked
    prepare: async ({ page }) => {
      const file = '../../var/transient/ENABLE_INSTALL_TOOL';
      await mkdir(dirname(file), { recursive: true });
      await writeFile(file, '');
      await page.reload();
      await page.waitForLoadState('networkidle');
      await rm(file);
    },
    clip: '.typo3-install-content',
  },
  'Upgrade/UpgradeAnalysis': {
    module: 'system_upgrade',
    width: 1000,
    height: 820,
    prepare: async (context) => {
      await openCard(context, 'View Upgrade Documentation');
      // Each version loads its changelog on its own
      await context.page.locator(`${modal} .t3js-panel-loading`).first()
        .waitFor({ state: 'detached', timeout: 120000 });
      await context.page.waitForFunction(
        (selector) => document.querySelectorAll(selector).length === 0,
        `${modal} .t3js-panel-loading`,
        { timeout: 120000 },
      );
      // The search shows changes of every kind, which the first version
      // lists one kind after the other
      await context.page.locator(modal).getByRole('searchbox').pressSequentially('ExtensionUtility');
      await context.page.waitForTimeout(1500);
    },
  },
  'Upgrade/UpgradeWizard': {
    module: 'system_upgrade',
    width: 1000,
    height: 630,
    stage: 'upgrade',
    prepare: async (context) => {
      await openCard(context, 'Upgrade Wizard');
      // The progress bar says "Loading upgrade wizards..." until the list
      // has loaded
      await context.page.waitForFunction(
        (selector) => [...document.querySelectorAll(selector)]
          .some((bar) => /upgrade wizards executed/.test(bar.label)),
        `${modal} typo3-backend-progress-bar`,
        { timeout: 60000 },
      );
      await context.page.waitForTimeout(800);
    },
  },
  'SiteHandling/SiteConfigurationOverview': {
    module: 'site_configuration',
    width: 1000,
    height: 700,
    // Notes about the sites stand above the list
    scrollTo: (frame) => [frame.locator('h2', { hasText: 'Sites' }), 180],
    clip: (frame) => [
      frame.locator('h2', { hasText: 'Sites' }),
      siteCard(frame, 'Camino').locator('.card-footer'),
    ],
    margin: 12,
  },
  'SiteHandling/SiteHandlingCreateNewSite-1': {
    module: 'site_configuration',
    width: 1000,
    height: 700,
    scrollTo: (frame) => [siteCard(frame, 'My site'), 180],
    clip: (frame) => [siteCard(frame, 'My site'), siteCard(frame, 'My site').locator('.card-footer')],
    margin: 8,
  },
  'SiteHandling/SiteHandlingNoSite': {
    module: 'site_configuration',
    width: 1000,
    height: 400,
    scrollTo: (frame) => [frame.locator('h2', { hasText: 'Pages without a site configuration' }), 190],
  },
  'SiteHandling/SiteHandlingCreateNewSite-2': {
    module: 'site_configuration',
    width: 1000,
    height: 900,
    prepare: createSite,
    scrollTo: (frame) => [frame.locator('h1'), 180],
  },
  'SiteHandling/SiteHandlingCreateNewSite-3': {
    module: 'site_configuration',
    width: 1000,
    height: 700,
    prepare: async (context) => {
      await createSite(context);
      await context.frame.getByRole('tab', { name: 'Languages' }).click();
      // The default language opens with the form, its header is enough here
      await context.frame.locator('[role="tabpanel"]:visible .panel-heading').first().click();
      await context.page.waitForTimeout(500);
    },
    clip: (frame) => [
      frame.locator('h1'),
      frame.locator('[role="tabpanel"]:visible .panel').first(),
    ],
    margin: 6,
  },
  'SiteHandling/SiteHandlingBaseVariants-1': {
    module: 'site_configuration',
    width: 1000,
    height: 1000,
    prepare: async (context) => {
      const { page, frame } = context;
      await editSite(context);
      await frame.getByTitle('Create new').first().click();
      await siteField(frame, 'condition').waitFor();
      await fillIn(
        frame.locator('[data-formengine-input-name*="[site_base_variant]"][data-formengine-input-name$="[base]"]'),
        'https://staging.example.org/',
      );
      await fillIn(siteField(frame, 'condition'), 'applicationContext == "Development"');
      await page.waitForTimeout(1000);
    },
    scrollTo: (frame) => [frame.locator('h1'), 180],
  },
  'SiteHandling/SiteHandlingErrorHandling-1': {
    module: 'site_configuration',
    width: 1000,
    height: 900,
    prepare: async (context) => {
      const { page, frame } = context;
      await editSite(context);
      await frame.getByRole('tab', { name: 'Error Handling' }).click();
      await frame.locator('[role="tabpanel"]:visible .panel-heading').first().click();
      // The panel opens with an animation
      await page.waitForTimeout(2000);
    },
    clip: (frame) => [
      frame.locator('h1'),
      frame.locator('[role="tabpanel"]:visible .panel').first(),
    ],
    margin: 12,
  },
  'UserManagement/Module/ModuleBackendUsers': {
    module: 'backend_user_management',
    width: 1200,
    height: 560,
    prepare: usersModulePart('Backend users'),
    mark: async ({ page, frame }) => {
      await outline(page.locator('#modulemenu a[data-modulemenu-identifier="backend_user_management"]'));
      await outline(frame.locator('.module-docheader .dropdown-toggle', { hasText: 'Module Menu' }).first());
    },
  },
  'UserManagement/Module/BackendUserGroupsModule': {
    module: 'backend_user_management',
    width: 1000,
    height: 536,
    prepare: usersModulePart('Backend user groups'),
  },
  'UserManagement/Module/FileMounts': {
    module: 'backend_user_management',
    width: 1200,
    height: 472,
    prepare: usersModulePart('File mounts'),
  },
  'UserManagement/Module/BackendUserActions': {
    module: 'backend_user_management',
    width: 1200,
    height: 700,
    prepare: async (context) => {
      const { page, frame } = context;
      await usersModulePart('Backend users')(context);
      await frame.locator('input[name*="[userName]"]').first().fill('e.doe');
      await frame.getByRole('button', { name: 'Filter' }).click();
      await frame.locator('h1').first().waitFor();
      await page.waitForTimeout(1000);
    },
    mark: async ({ frame }) => {
      const buttons = frame.locator('tr', { hasText: 'e.doe' }).locator('.col-control .btn');
      const count = await buttons.count();
      for (let index = 0; index < count; index++) {
        await badge(buttons.nth(index), index + 1, 'below');
      }
    },
    // Down to the number of users, which the numbers would cut otherwise
    clip: (frame) => [frame.locator('table thead').first(), frame.getByText('1 User', { exact: true })],
    margin: 6,
  },
  'UserManagement/Groups/TabGeneral': {
    module: 'backend_user_management',
    width: 1000,
    height: 700,
    prepare: createGroup,
    clip: (frame) => [frame.locator('h1'), fieldGroup(frame, 'subgroup')],
  },
  'UserManagement/Groups/TabModule': {
    module: 'backend_user_management',
    width: 1000,
    height: 900,
    prepare: async (context) => {
      await createGroup(context);
      await openTab('Module Permissions')(context);
      for (const module of ['[dashboard]', '[web_layout]', '[records]']) {
        await context.frame.locator('tr', { hasText: module }).locator('input[type="checkbox"]').first().check();
      }
    },
    clip: (frame) => [frame.locator('h1'), frame.locator('tr', { hasText: '[page_preview]' })],
  },
  'UserManagement/Groups/TabMounts': {
    module: 'backend_user_management',
    width: 1000,
    height: 700,
    prepare: async (context) => {
      await createGroup(context);
      await openTab('Mounts')(context);
      await fieldGroup(context.frame, 'db_mountpoints').locator('input[type="search"]').first()
        .pressSequentially('Camino', { delay: 100 });
      await context.frame.locator('typo3-backend-formengine-suggest-result-item')
        .first().waitFor({ timeout: 10000 });
      await context.page.waitForTimeout(800);
    },
    keepFocus: true,
    clip: (frame) => [frame.locator('h1'), fieldGroup(frame, 'db_mountpoints')],
  },
  'UserManagement/Groups/TablePermission': {
    module: 'backend_user_management',
    width: 1300,
    height: 900,
    prepare: async (context) => {
      await createGroup(context);
      await openTab('Record Permissions')(context);
      for (const table of ['[pages]', '[tt_content]']) {
        await context.frame.locator('tr', { hasText: table }).locator('label', { hasText: 'Read & Write' })
          .first().click();
      }
    },
    scrollTo: (frame) => [fieldGroup(frame, 'tables_select, tables_modify'), 180],
    clip: (frame) => [
      fieldGroup(frame, 'tables_select, tables_modify').locator('.form-label').first(),
      frame.locator('tr', { hasText: '[pages]' }),
    ],
    margin: 10,
  },
  'UserManagement/Groups/AllowedFields': {
    module: 'backend_user_management',
    width: 1000,
    height: 900,
    prepare: async (context) => {
      await createGroup(context);
      await openTab('Record Permissions')(context);
      await checkItems(context, 'non_exclude_fields', 'Category', [
        '[sys_category:hidden]',
        '[sys_category:endtime]',
        '[sys_category:sys_language_uid]',
        '[sys_category:starttime]',
      ]);
    },
    scrollTo: (frame) => [fieldGroup(frame, 'non_exclude_fields'), 180],
    clip: (frame) => [
      fieldGroup(frame, 'non_exclude_fields').locator('.form-label').first(),
      fieldGroup(frame, 'non_exclude_fields').locator('tr', { hasText: '[sys_category:starttime]' }),
    ],
    margin: 10,
  },
  'UserManagement/Groups/AllowFieldValues': {
    module: 'backend_user_management',
    width: 1000,
    height: 900,
    prepare: async (context) => {
      await createGroup(context);
      await openTab('Record Permissions')(context);
      await checkItems(context, 'explicit_allowdeny', 'Page Content: Type', [
        '[tt_content:CType:header]',
        '[tt_content:CType:text]',
        '[tt_content:CType:textpic]',
      ]);
    },
    scrollTo: (frame) => [fieldGroup(frame, 'explicit_allowdeny'), 180],
    clip: (frame) => [
      fieldGroup(frame, 'explicit_allowdeny').locator('.form-label').first(),
      fieldGroup(frame, 'explicit_allowdeny').locator('tr', { hasText: '[tt_content:CType:textpic]' }),
    ],
    margin: 10,
  },
  'UserManagement/Groups/FileMounts': {
    module: 'backend_user_management',
    width: 1000,
    height: 900,
    prepare: async (context) => {
      await createGroup(context);
      await openTab('Mounts')(context);
      const selected = fieldGroup(context.frame, 'file_mountpoints').locator('select').first().locator('option');
      while (await selected.count() === 0) {
        await fieldGroup(context.frame, 'file_mountpoints').locator('option', { hasText: 'Camino [' }).last().click();
        await context.page.waitForTimeout(500);
      }
    },
    scrollTo: (frame) => [fieldGroup(frame, 'file_mountpoints'), 180],
    clip: (frame) => [fieldGroup(frame, 'file_mountpoints'), fieldGroup(frame, 'file_permissions')],
  },
  'UserManagement/Groups/LimitLanguages': {
    module: 'backend_user_management',
    width: 1000,
    height: 900,
    prepare: async (context) => {
      await createGroup(context);
      await openTab('Record Permissions')(context);
    },
    scrollTo: (frame) => [fieldGroup(frame, 'allowed_languages'), 180],
    clip: (frame) => [fieldGroup(frame, 'allowed_languages')],
    margin: 10,
  },
  'UserManagement/Users/TabGeneral': {
    module: 'backend_user_management',
    width: 1100,
    height: 700,
    prepare: async (context) => {
      const { page, frame } = context;
      await usersModulePart('Backend users')(context);
      await frame.locator('tr', { hasText: 'e.doe' }).getByTitle('Edit').first().click();
      await frame.locator('h1', { hasText: 'e.doe' }).waitFor();
      await page.waitForTimeout(800);
    },
    clip: (frame) => [frame.locator('h1'), fieldGroup(frame, 'usergroup')],
  },
  'UserManagement/Users/UserSettingsLanguage': {
    module: 'dashboard',
    width: 1200,
    height: 810,
    prepare: async ({ page, frame }) => {
      const userMenu = page.locator('.toolbar-item-avatar').first();
      await userMenu.click();
      await page.locator('.dropdown-menu a, .dropdown-menu button', { hasText: 'User Settings' }).first().click();
      await frame.locator('h1', { hasText: 'User Settings' }).waitFor();
      await page.waitForTimeout(800);
      await userMenu.click();
      await page.waitForTimeout(800);
    },
    // The open menu of the user would close with the focus
    keepFocus: true,
    mark: async ({ page, frame }) => {
      // The open menu covers a circle on it
      await badge(page.locator('.dropdown-menu a, .dropdown-menu button', { hasText: 'User Settings' }).first(), 1, 'before');
      await badge(frame.locator('select[name$="[be_users__lang]"]').first(), 2);
    },
  },
  'Security/ChangePassword': {
    module: 'dashboard',
    width: 1000,
    height: 504,
    prepare: async (context) => {
      await openUserSettings(context);
      await openTab('Account security')(context);
      await fillIn(settingsField(context.frame, 'password').locator('input').first(), 'Screenshots-2027!');
      await fillIn(settingsField(context.frame, 'password2').locator('input').first(), 'Screenshots-2027!');
      await openUserMenu(context);
    },
    keepFocus: true,
  },
  'Security/NotifyOnLogin': {
    module: 'dashboard',
    width: 1000,
    height: 620,
    prepare: async (context) => {
      await openUserSettings(context);
      // User Settings opens the tab that was open last
      await openTab('Personal Data')(context);
      await openUserMenu(context);
    },
    keepFocus: true,
    mark: ({ frame }) => outline(settingsField(frame, 'emailMeAtLogin')),
    rect: { x: 244, y: 0, width: 756, height: 600 },
  },
  'Security/BeUserExpiryDate': {
    module: 'backend_user_management',
    width: 1200,
    height: 700,
    prepare: async (context) => {
      await editInUsersModule('Backend users', 'a.doe')(context);
      await openTab('Access')(context);
      await fillIn(fieldGroup(context.frame, 'endtime').locator('input:visible').first(), '2027-04-01 00:00');
      // Closes the calendar that opened with the field
      await context.page.keyboard.press('Escape');
      await context.page.waitForTimeout(500);
    },
    clip: (frame) => [frame.locator('h1'), fieldGroup(frame, 'endtime')],
  },
  'ImportExport/ContextMenuMore': {
    module: 'records',
    width: 1200,
    height: 700,
    prepare: ({ page }) => openContextMenu(page, 'Camino'),
    keepFocus: true,
    mark: ({ page }) => outline(contextMenuItem(page, 'More options...'), true),
  },
  'ImportExport/ContextMenuExport': {
    module: 'records',
    width: 1200,
    height: 700,
    prepare: async ({ page }) => {
      await openContextMenu(page, 'Camino');
      await contextMenuItem(page, 'More options...').click();
      await page.waitForTimeout(800);
    },
    keepFocus: true,
    mark: ({ page }) => outline(contextMenuItem(page, 'Export'), true),
  },
  'ImportExport/ExportDialog': {
    module: 'records',
    width: 1200,
    height: 1800,
    prepare: openImportExport('Camino', 'Export'),
    mark: async ({ frame }) => {
      await outline(frame.locator('#pagetreeTables'));
      await outline(frame.locator('#externalStaticTables'));
    },
    clip: (frame) => [frame.locator('h1'), frame.locator('#externalStaticTables')],
  },
  'ImportExport/ExportDialogInfiniteLevels': {
    module: 'records',
    width: 1200,
    height: 800,
    prepare: exportAllLevels,
    mark: ({ frame }) => outline(frame.locator('select[name="tx_impexp[pagetree][levels]"]')),
  },
  'ImportExport/CheckExport': {
    module: 'records',
    width: 1400,
    height: 800,
    prepare: exportAllLevels,
    // Below the buttons of the module, which stay at the top
    scrollTo: (frame) => [frame.locator('h3', { hasText: 'Inside pagetree' }).first(), 190],
    mark: ({ frame }) => outline(frame.locator('tr', { hasText: 'LOST RELATION' }).first(), true),
  },
  'ImportExport/DownloadExport': {
    module: 'records',
    width: 1200,
    height: 1600,
    prepare: async (context) => {
      await exportAllLevels(context);
      await openTab('File & Preset')(context);
      await fillIn(context.frame.locator('#impexp-filename'), 'camino');
    },
    mark: async ({ frame }) => {
      await outline(frame.locator('button[name="tx_impexp[download_export]"]'));
      await outline(frame.locator('button[name="tx_impexp[save_export]"]'));
    },
    clip: (frame) => [frame.locator('h1'), frame.locator('button[name="tx_impexp[save_export]"]')],
  },
  'ImportExport/UploadImport': {
    module: 'records',
    width: 1200,
    height: 600,
    prepare: async (context) => {
      await openImportExport('My other site', 'Import')(context);
      await openTab('Upload')(context);
    },
    clip: (frame) => [frame.locator('h1'), frame.locator('#import-upload')],
  },
  'ImportExport/ImportPreview': {
    module: 'records',
    width: 1400,
    height: 900,
    prepare: async (context) => {
      const { page, frame } = context;
      await openImportExport('My other site', 'Import')(context);
      // The file that run.sh exported from the page "Camino"
      const file = frame.locator('select[name="tx_impexp[file]"]');
      await file.selectOption(await file.locator('option', { hasText: 'camino' }).first().getAttribute('value'));
      await frame.getByRole('button', { name: 'Preview' }).click();
      await frame.locator('.t3js-impexp-preview').first().waitFor();
      await page.waitForTimeout(1000);
    },
    scrollTo: (frame) => [frame.locator('h4', { hasText: 'Action' }).first(), 175],
  },
  'BackendUsers/CreateAdministrator': {
    module: 'system_maintenance',
    width: 1000,
    height: 360,
    card: 'Create Administrative User',
  },
  'BackendUsers/CreateAdministratorForm': {
    module: 'system_maintenance',
    width: 1000,
    height: 715,
    card: 'Create Administrative User',
    prepare: async (context) => {
      await openCard(context, 'Create Administrative User');
      const dialog = context.page.locator(modal);
      await dialog.locator('input[type="text"]').first().fill('x.doe');
      await dialog.locator('input[type="password"]').first().fill('Secret');
    },
  },
  'UserManagement/Administrator': {
    module: 'backend_user_management',
    width: 1000,
    height: 600,
    prepare: usersModulePart('Backend users'),
  },
  'UserManagement/BackendUserCreate': {
    module: 'backend_user_management',
    width: 1000,
    height: 334,
    prepare: usersModulePart('Backend users'),
    mark: async ({ frame }) => {
      const createEditor = frame.locator('.module-docheader a', { hasText: 'Create editor' }).first();
      const createAdmin = frame.locator('.module-docheader a', { hasText: 'Create admin' }).first();
      await outline(createEditor.locator('xpath=..'));
      await badge(createEditor, 1);
      await badge(createAdmin, 2);
    },
  },
  'UserManagement/SimulateEditor': {
    module: 'backend_user_management',
    width: 1200,
    height: 700,
    prepare: usersModulePart('Backend users'),
    mark: ({ frame }) => outline(userRow(frame, 'e.doe').locator('.btn[title="Switch to user"]').first()),
    clip: (frame) => [userRow(frame, 'e.doe')],
    margin: 8,
  },
  'UserManagement/AccessControl/SimulateUserButton': {
    module: 'backend_user_management',
    width: 1400,
    height: 560,
    prepare: usersModulePart('Backend users'),
    mark: ({ frame }) => outline(userRow(frame, 'a.doe').locator('.btn[title="Switch to user"]').first()),
  },
  'UserManagement/AccessControl/CompareUsers': {
    module: 'backend_user_management',
    width: 1400,
    height: 840,
    prepare: async (context) => {
      const { page, frame } = context;
      await usersModulePart('Backend users')(context);
      for (const name of ['a.doe', 'e.doe']) {
        await userRow(frame, name).locator('.btn[title="Add to compare list"]').first().click();
        await frame.locator('h1').first().waitFor();
        await page.waitForTimeout(1000);
      }
      await frame.locator('a.t3js-acceptance-compare').first().click();
      await frame.locator('h1', { hasText: 'Compare backend users' }).waitFor();
      await page.waitForTimeout(1000);
    },
  },
  'UserManagement/AccessControl/BackendGroup': {
    module: 'backend_user_management',
    width: 1000,
    height: 634,
    prepare: async (context) => {
      await editInUsersModule('Backend user groups', 'Advanced Editor')(context);
      await openTab('General')(context);
    },
  },
  'UserManagement/AccessControl/DbMounts': {
    module: 'backend_user_management',
    width: 1000,
    height: 600,
    prepare: async (context) => {
      await editInUsersModule('Backend user groups', 'Editor')(context);
      await openTab('Mounts')(context);
    },
  },
  'UserManagement/AccessControl/BackendUserAdmin': {
    module: 'backend_user_management',
    width: 1000,
    height: 608,
    prepare: async (context) => {
      await editInUsersModule('Backend users', 'j.doe')(context);
      await openTab('General')(context);
    },
  },
  'UserManagement/AccessControl/BackendUser': {
    module: 'backend_user_management',
    width: 1000,
    height: 642,
    prepare: async (context) => {
      await editInUsersModule('Backend users', 'e.doe')(context);
      // The form opens the tab that was open last
      await openTab('General')(context);
    },
  },
  'UserManagement/AccessControl/MountFromGroups': {
    module: 'backend_user_management',
    width: 1000,
    height: 738,
    prepare: async (context) => {
      await editInUsersModule('Backend users', 'e.doe')(context);
      await openTab('Mounts')(context);
    },
    scrollTo: (frame) => [frame.getByRole('tablist').first(), 180],
    mark: ({ frame }) => outline(fieldGroup(frame, 'options')),
  },
  'UserManagement/AccessControl/AssignFilemount': {
    module: 'backend_user_management',
    width: 1000,
    height: 796,
    prepare: async (context) => {
      await editInUsersModule('Backend users', 'e.doe')(context);
      await openTab('Mounts')(context);
      await fieldGroup(context.frame, 'file_permissions').locator('.panel-heading, button', { hasText: 'Directory' })
        .first().click();
      await context.page.waitForTimeout(800);
    },
    scrollTo: (frame) => [fieldGroup(frame, 'options'), 180],
  },
  'UserManagement/AccessControl/CreateFilemount': {
    module: 'backend_user_management',
    width: 1000,
    height: 558,
    prepare: async (context) => {
      const { page, frame } = context;
      await usersModulePart('File mounts')(context);
      await frame.locator('.module-docheader a', { hasText: 'Create new file mount' }).first().click();
      await frame.locator('h1', { hasText: 'Create new' }).waitFor();
      await fillIn(siteField(frame, 'title'), 'Camino - read only');
      // The entry point is chosen in the folder selector
      await fieldGroup(frame, 'identifier').locator('button, a').last().click();
      const selector = page.frameLocator('typo3-backend-modal dialog[open] iframe');
      await selector.locator('.node[title="camino"]').click();
      await selector.getByRole('button', { name: 'Link to /camino' }).click();
      await page.locator('typo3-backend-modal dialog[open]').waitFor({ state: 'detached' });
      await fieldGroup(frame, 'read_only').locator('input[type="checkbox"]').first().check();
      await page.waitForTimeout(1000);
    },
  },
  'UserManagement/AccessControl/BackendUserList': {
    module: 'records',
    width: 1400,
    height: 600,
    prepare: async ({ page, frame }) => {
      await selectTreeNode(page, 'TYPO3 Explained');
      await frame.locator('h1, .recordlist').first().waitFor();
      await page.waitForTimeout(1000);
    },
    // The groups and the users follow the root pages
    scrollTo: (frame) => [frame.locator('.recordlist', { hasText: 'Backend usergroup' }).first(), 180],
  },
  'UserManagement/PermissionsModule': {
    module: 'permissions_pages',
    width: 1400,
    height: 950,
    prepare: async ({ page, frame }) => {
      await selectTreeNode(page, 'Camino');
      await page.keyboard.press('ArrowRight');
      await frame.locator('h1', { hasText: 'Permissions' }).waitFor();
      await page.waitForTimeout(1000);
    },
  },
  'UserManagement/PermissionsModuleChangeGroup': {
    module: 'permissions_pages',
    width: 1200,
    height: 700,
    prepare: async ({ page, frame }) => {
      await selectTreeNode(page, 'Camino');
      await frame.locator('h1', { hasText: 'Permissions' }).waitFor();
      await frame.getByTitle('Change permissions').first().click();
      await frame.locator('h1', { hasText: 'Permissions' }).waitFor();
      await page.waitForTimeout(1000);
      await frame.locator('select').nth(1).focus();
    },
    keepFocus: true,
    clip: (frame) => [frame.locator('h1'), frame.locator('table').first()],
  },
  'UserManagement/SystemMaintainer': {
    module: 'system_maintenance',
    width: 1000,
    height: 506,
  },
  'UserManagement/SwitchUserMode': {
    module: 'backend_user_management',
    fresh: true,
    width: 1000,
    height: 355,
    prepare: async (context) => {
      await confirmPassword(context.page);
      await switchToUser('e.doe')(context);
      await context.page.locator('.toolbar-item-avatar').first().click();
      await context.page.waitForTimeout(800);
    },
    keepFocus: true,
    mark: ({ page }) => outline(page.locator('typo3-backend-switch-user[mode="exit"]').first()),
  },
  'UserManagement/AccessControl/SimulatedUser': {
    module: 'backend_user_management',
    fresh: true,
    width: 1000,
    height: 369,
    prepare: async (context) => {
      await confirmPassword(context.page);
      await switchToUser('e.doe')(context);
      await context.page.locator('.toolbar-item-avatar').first().click();
      await context.page.waitForTimeout(800);
    },
    keepFocus: true,
    mark: ({ page }) => outline(page.locator('typo3-backend-switch-user[mode="exit"]').first()),
  },
  'UserManagement/AccessControl/AccessUserPageTree': {
    module: 'backend_user_management',
    fresh: true,
    width: 1000,
    height: 700,
    prepare: async (context) => {
      const { page } = context;
      await confirmPassword(page);
      await switchToUser('e.doe')(context);
      await page.locator('#modulemenu a[data-modulemenu-identifier="web_layout"]').click();
      await page.waitForTimeout(1500);
      // Opens the entry point of the editor, and selects a page in it
      await selectTreeNode(page, 'Camino');
      await page.keyboard.press('ArrowRight');
      await page.waitForTimeout(1000);
      await selectTreeNode(page, 'Camino Route Comparison');
      // The icons of the pages that the tree shows after it opened the
      // entry point stay empty in TYPO3 v14, so the backend loads once
      // more with the tree as it is now
      await page.reload();
      await page.waitForLoadState('networkidle');
      await page.getByRole('treeitem', { name: 'Packing List' }).first().waitFor();
      await selectTreeNode(page, 'Camino Route Comparison');
      // The icons of the pages load after the tree
      await page.waitForTimeout(1500);
    },
    rect: { x: 0, y: 0, width: 540, height: 337 },
  },
  'PermissionsManagement/PermissionsManagementDoNotSetPermissionsOnUserRecord': {
    module: 'backend_user_management',
    width: 1000,
    height: 900,
    prepare: async (context) => {
      await editInUsersModule('Backend users', 'e.doe')(context);
      await openTab('Module Permissions')(context);
    },
    clip: (frame) => [frame.locator('h1'), frame.locator('tr', { hasText: '[page_preview]' })],
  },
  'PermissionsManagement/PermissionsManagementTCAFieldDescription': {
    module: 'backend_user_management',
    width: 1000,
    height: 700,
    prepare: async (context) => {
      await editInUsersModule('Backend user groups', 'Editor')(context);
      await openTab('Notes')(context);
    },
    clip: (frame) => [frame.locator('h1'), fieldGroup(frame, 'description')],
  },
  'PermissionsManagement/PermissionsManagementBadUserNaming': {
    stage: 'naming',
    module: 'backend_user_management',
    width: 1200,
    height: 800,
    prepare: usersFilter({ status: '2' }),
    clip: (frame) => [frame.locator('.table-fit').first()],
    margin: 0,
  },
  'PermissionsManagement/PermissionsManagementGoodUserNaming': {
    stage: 'naming',
    module: 'backend_user_management',
    width: 1200,
    height: 800,
    prepare: usersFilter({ status: '1', userType: '2' }),
    clip: (frame) => [frame.locator('.table-fit').first()],
    margin: 0,
  },
  'PermissionsManagement/PermissionsManagementPrefixedGroupName': {
    stage: 'naming',
    module: 'backend_user_management',
    width: 1000,
    height: 800,
    prepare: async (context) => {
      await editInUsersModule('Backend users', 'alex.smith')(context);
      await openTab('General')(context);
    },
    clip: (frame) => [fieldGroup(frame, 'usergroup').locator('.form-multigroup-item').last()],
    // The list of the selected groups is close on the left
    margin: 6,
  },
  'UserManagement/AccessControl/AccessUserFileTree': {
    module: 'backend_user_management',
    fresh: true,
    width: 1000,
    height: 700,
    prepare: async (context) => {
      const { page } = context;
      await confirmPassword(page);
      await switchToUser('e.doe')(context);
      await page.locator('#modulemenu a[data-modulemenu-identifier="media_management"]').click();
      await page.waitForTimeout(2000);
      // Selecting the mount opens it
      await page.getByRole('treeitem', { name: 'Camino' }).first().click();
      await page.waitForTimeout(1500);
    },
    rect: { x: 0, y: 0, width: 540, height: 362 },
  },
  'Backend/Typo3Version': {
    module: 'media_management',
    width: 1000,
    height: 700,
    prepare: async ({ page }) => {
      await selectTreeNode(page, 'Camino');
    },
    mark: ({ page }) => outline(page.locator('.topbar-site').first()),
    rect: { x: 0, y: 0, width: 1000, height: 200 },
  },
  'Backend/DocHeaderComponent': {
    module: 'media_management',
    width: 1240,
    height: 700,
    prepare: async ({ page }) => {
      await selectTreeNode(page, 'Camino');
    },
    mark: ({ frame }) => outlineDocHeader(frame),
    rect: { x: 0, y: 0, width: 1240, height: 180 },
  },
  // The settings of the site, whose docheader has the close, save, and
  // reload buttons of the ComponentFactory
  'Backend/PreconfiguredButtons': {
    module: 'site_configuration',
    width: 1240,
    height: 700,
    prepare: async ({ page, frame }) => {
      await siteCard(frame, 'Camino').getByTitle('Edit site settings').click();
      await frame.locator('.module-docheader .btn[title="Save"]').first().waitFor();
      await page.waitForTimeout(1000);
    },
    mark: async ({ frame }) => {
      const buttons = ['.btn[title="Close"]', '.btn[title="Save"]', '.btn[title="Reload"]'];
      for (const [index, selector] of buttons.entries()) {
        const button = frame.locator(`.module-docheader ${selector}`).first();
        await outline(button);
        await badge(button, index + 1, 'below');
      }
    },
    rect: { x: 0, y: 0, width: 1240, height: 200 },
  },
  'Backend/FileModuleDropDownButton': {
    module: 'media_management',
    width: 1000,
    height: 515,
    prepare: async ({ page, frame }) => {
      await selectTreeNode(page, 'Camino');
      await frame.locator('.module-docheader .dropdown-toggle', { hasText: 'View' }).first().click();
      await page.waitForTimeout(800);
    },
    keepFocus: true,
  },
  'Backend/SystemConfigurationGlobals': {
    module: 'system_config',
    width: 1000,
    height: 555,
    prepare: async ({ page, frame }) => {
      await frame.locator('.module-docheader .dropdown-toggle').first().click();
      await page.waitForTimeout(800);
    },
    keepFocus: true,
  },
  'Backend/BackendModulesConfiguration': {
    module: 'system_config',
    width: 1040,
    height: 590,
    // The search opens the module in the tree
    prepare: configuration('Backend Modules', { search: 'web_layout' }),
  },
  'BackendModules/BackendModulesAreas': {
    module: 'web_layout',
    width: 1400,
    height: 500,
    prepare: async ({ page, frame }) => {
      await showInLayout(page, frame, 'Camino');
    },
    mark: async ({ page, frame }) => {
      const parts = [
        page.locator('.scaffold-header'),
        page.locator('.scaffold-sidebar'),
        page.locator('[id^="navigationComponent"]'),
      ];
      for (const [index, part] of parts.entries()) {
        await outline(part.first(), true);
        await badge(part.first(), index + 1, 'top');
      }
      await outlineDocHeader(frame);
      await badge(frame.locator('.screenshot-docheader-frame'), 4, 'top');
      const content = frame.locator('.module-body').first();
      await outline(content, true);
      await badge(content, 5, 'top');
      const trigger = frame.locator('.t3-page-ce-header [data-contextmenu-trigger]').first();
      await outline(trigger);
      await badge(trigger, 6);
      const toggles = [
        page.locator('typo3-backend-sidebar-toggle'),
        page.locator('typo3-backend-content-navigation-toggle[action="collapse"]'),
      ];
      for (const [index, toggle] of toggles.entries()) {
        await outline(toggle.first());
        await badge(toggle.first(), index + 7);
      }
    },
  },
  'Backend/NewContentElementWizardAnnotated': {
    module: 'web_layout',
    width: 1000,
    height: 700,
    prepare: async ({ page, frame }) => {
      await openContentWizard(page, frame);
      await page.locator(`${modal} .navigation-item:not(.navigation-item-featured)`).first().click();
      await page.waitForTimeout(1000);
    },
    // The numbers of the list below the screenshot: title, description,
    // group, and icon
    mark: async ({ page }) => {
      const wizard = page.locator(modal);
      const item = wizard.locator('button.item').first();
      // The texts take the width of the item, so the circles go next to
      // the words, which an inline element measures
      const texts = [item.locator('.item-body-label'), item.locator('.item-body-description')];
      for (const [index, text] of texts.entries()) {
        await text.evaluate((element) => {
          element.innerHTML = `<span class="screenshot-text">${element.innerHTML}</span>`;
        });
        await badge(text.locator('.screenshot-text'), index + 1, 'after');
      }
      // The group and the icon lie close together, a frame shows which
      // number belongs to which
      const group = wizard.locator('.navigation-item:not(.navigation-item-featured)').first();
      const icon = item.locator('.item-icon typo3-backend-icon');
      // The list of the groups cuts off what sticks out of it
      await outline(group, true);
      await badge(group, 3);
      await outline(icon);
      await badge(icon, 4, 'left');
    },
    clip: (frame, page) => [
      page.locator(`${modal} .modal-header`),
      page.locator(`${modal} .navigation-item`).last(),
      page.locator(`${modal} button.item`).last(),
    ],
  },
  'Backend/content_element_example': {
    module: 'web_layout',
    width: 1000,
    height: 700,
    prepare: async ({ page, frame }) => {
      await openContentWizard(page, frame);
      await showContentType(page, 'Text & Images');
    },
    clip: (frame, page) => [contentType(page, 'Text & Images')],
    margin: 8,
  },
  'Backend/plugin_example': {
    module: 'web_layout',
    width: 1000,
    height: 700,
    prepare: async ({ page, frame }) => {
      await openContentWizard(page, frame);
      await showContentType(page, 'Login Form');
    },
    clip: (frame, page) => [contentType(page, 'Login Form')],
    margin: 8,
  },
  'Frontend/ContentElements/NewContentElementOutput': {
    url: `${baseUrl}/camino/basic-content`,
    width: 700,
    height: 1200,
    loggedOut: true,
    stage: 'last',
    margin: 10,
    clip: (frame, page) => [
      page.locator('h2', { hasText: 'Data available' }),
      // The dump of the variables shows the text as well
      page.locator('h2:text-is("Output") + div'),
    ],
  },
  'Frontend/ContentElements/ContentElementWithDataProcessorOutput': {
    url: `${baseUrl}/camino/table-from-csv`,
    width: 700,
    height: 1400,
    loggedOut: true,
    stage: 'last',
    // The template of the example takes the table styles of Bootstrap,
    // which Camino does not load
    prepare: ({ page }) => page.addStyleTag({ content: `
      table.table { border-collapse: collapse; width: 100%; }
      table.table th, table.table td {
        padding: 0.5rem; border-bottom: 1px solid #dee2e6; text-align: start;
      }
    ` }),
    margin: 10,
    clip: (frame, page) => [
      page.locator('h2', { hasText: 'Data in variable' }),
      page.locator('table.table').last(),
    ],
  },
  'BackendModules/BackendModuleCollapsed': {
    module: 'web_layout',
    width: 1000,
    height: 500,
    prepare: async ({ page, frame }) => {
      await showInLayout(page, frame, 'Camino');
      await page.locator('typo3-backend-sidebar-toggle').click();
      await page.locator('typo3-backend-content-navigation-toggle[action="collapse"]').first().click();
      await page.waitForTimeout(1000);
    },
    mark: async ({ page, frame }) => {
      const toggles = [
        page.locator('typo3-backend-sidebar-toggle'),
        frame.locator('typo3-backend-content-navigation-toggle[action="expand"]'),
      ];
      for (const [index, toggle] of toggles.entries()) {
        await outline(toggle.first());
        await badge(toggle.first(), index + 1);
      }
    },
    // The backend keeps both areas collapsed for the user
    after: async ({ page, frame }) => {
      await page.locator('typo3-backend-sidebar-toggle').click();
      await frame.locator('typo3-backend-content-navigation-toggle[action="expand"]').first().click();
      await page.waitForTimeout(1000);
    },
    rect: { x: 0, y: 0, width: 1000, height: 230 },
  },
  'BackendModules/BackendModulesContextualMenu': {
    module: 'web_layout',
    width: 1400,
    height: 432,
    prepare: async ({ page, frame }) => {
      await showInLayout(page, frame, 'Camino');
      await page.getByRole('treeitem', { name: 'Camino', exact: true }).first().click({ button: 'right' });
      await page.locator('.context-menu-item').first().waitFor();
      await page.waitForTimeout(800);
    },
    keepFocus: true,
    // The pointer rests on an item, as when choosing it
    mark: ({ page }) => page.locator('.context-menu-item', { hasText: 'Edit Site Settings' }).first().hover(),
  },
  'Backend/PageProperties': {
    module: 'web_layout',
    width: 1000,
    height: 292,
    prepare: async ({ page }) => {
      await selectTreeNode(page, 'Camino');
      await page.getByRole('treeitem', { name: 'Camino', exact: true }).first().click({ button: 'right' });
      await page.locator('.context-menu-item').first().waitFor();
      await page.waitForTimeout(800);
    },
    keepFocus: true,
    mark: async ({ page, frame }) => {
      await outline(page.locator('.context-menu-item[aria-label="Edit"]').first(), true);
      await outline(frame.getByRole('button', { name: 'Edit page properties' })
        .or(frame.getByRole('link', { name: 'Edit page properties' })).first());
    },
  },
  'BackendLayouts/PagePropertiesAppearance': {
    module: 'web_layout',
    width: 1000,
    height: 800,
    prepare: async ({ page, frame }) => {
      await showInLayout(page, frame, 'Camino');
      await frame.getByRole('button', { name: 'Edit page properties' })
        .or(frame.getByRole('link', { name: 'Edit page properties' })).first().click();
      const form = editForm(page);
      await form.getByRole('tab', { name: 'Appearance' }).click();
      await form.locator('[data-formengine-input-name$="[backend_layout_next_level]"]').first().waitFor();
      // The click can scroll the row of tabs, which then starts at a
      // different tab in every run
      await form.getByRole('tablist').first().evaluate((list) => {
        for (let element = list; element; element = element.parentElement) {
          element.scrollLeft = 0;
        }
      });
      await page.waitForTimeout(1000);
    },
    clip: (frame, page) => [
      // The header of the form, with its title and buttons
      editForm(page).locator('.t3js-contextual-close').first(),
      editForm(page).getByRole('tablist').first(),
      ...['backend_layout', 'backend_layout_next_level'].map((name) => editForm(page)
        .locator(`.form-group:has([data-formengine-input-name$="[${name}]"])`).first()),
    ],
  },
  'BackendLayouts/PageTreeLayoutOverview': {
    module: 'content_status',
    width: 1700,
    height: 560,
    prepare: async ({ page, frame }) => {
      await selectTreeNode(page, 'Camino');
      await frame.locator('.card', { hasText: 'Pagetree Overview' }).getByText('Open module').first().click();
      // Each choice reloads the module
      for (const [label, option] of [['Depth', '2 levels'], ['Type', 'Layouts']]) {
        await frame.getByLabel(label).selectOption({ label: option });
        await page.waitForLoadState('networkidle');
        await frame.getByLabel(label).locator('option:checked', { hasText: option }).waitFor({ state: 'attached' });
      }
      await page.waitForTimeout(1500);
    },
  },
  'Categories/Editing': {
    module: 'records',
    width: 1200,
    height: 900,
    prepare: async ({ page, frame }) => {
      await selectTreeNode(page, 'TYPO3 Explained');
      await frame.locator('.module-docheader a, .module-docheader button', { hasText: /new record/i }).first().click();
      await frame.locator('h1', { hasText: 'New record' }).waitFor();
      await frame.getByRole('link', { name: 'Category', exact: true }).first().click();
      await frame.locator('[data-formengine-input-name$="[title]"]').first().waitFor();
      await fillIn(frame.locator('[data-formengine-input-name$="[title]"]').first(), 'Asturias');
      await frame.getByRole('treeitem', { name: 'Spain' }).first().click();
      await page.waitForTimeout(1000);
    },
    clip: (frame) => [
      frame.locator('h1').first(),
      categoryField(frame),
    ],
  },
  'Categories/AddingWithApi': {
    module: 'media_management',
    width: 1200,
    height: 900,
    prepare: async ({ page, frame }) => {
      await selectTreeNode(page, 'camino');
      // The metadata of the image, which belongs to two categories
      const uid = await frame.locator('[data-filelist-name="camino-frances.webp"]').first()
        .getAttribute('data-filelist-meta-uid');
      await openForm({ page, frame }, 'sys_file_metadata', uid);
      await frame.getByRole('tab', { name: 'Categories' }).click();
      await frame.getByRole('treeitem', { name: 'Spain' }).first().waitFor();
      await page.waitForTimeout(1000);
    },
    clip: (frame) => [frame.locator('h1').first(), categoryField(frame)],
  },

  'PageTypes/Overview': {
    module: 'records',
    width: 1000,
    height: 620,
    prepare: async ({ page, frame }) => {
      await selectTreeNode(page, 'Camino');
      await frame.locator('h1', { hasText: 'Camino' }).first().waitFor();
      await openForm({ page, frame }, 'pages', shownPage(page));
    },
    mark: async ({ page, frame }) => {
      const types = page.locator('.tree-toolbar__submenu-items').first();
      await outline(types);
      await badge(types, 1);
      await outline(fieldGroup(frame, 'doktype'));
      await badge(fieldGroup(frame, 'doktype'), 2);
    },
  },
  'Fal/FolderCollection': {
    module: 'records',
    width: 1400,
    height: 900,
    // A new collection of the files in a folder, on a page without the
    // Camino theme, which allows every type of content
    prepare: async ({ page, frame }) => {
      await selectTreeNode(page, 'My site');
      await openForm({ page, frame }, 'sys_file_collection', shownPage(page), 'new', {
        type: 'folder',
        folder_identifier: '1:/camino/',
      });
      await fillIn(fieldGroup(frame, 'title').locator('input').first(), 'Route maps');
    },
    mark: ({ frame }) => outline(fieldGroup(frame, 'type')),
    clip: (frame) => [frame.locator('h1').first(), fieldGroup(frame, 'recursive')],
  },
  'Fal/FileDownloadWithCollection': {
    module: 'records',
    width: 1400,
    height: 1200,
    prepare: async ({ page, frame }) => {
      await selectTreeNode(page, 'My site');
      await openForm({ page, frame }, 'tt_content', shownPage(page), 'new', { CType: 'uploads' });
    },
    clip: (frame) => [frame.locator('.form-section:has(code:text-is("[file_collections]"))').first()],
  },

  'CodeEditor/CodeEditor': {
    module: 'records',
    width: 1400,
    height: 1000,
    prepare: async ({ page, frame }) => {
      await selectTreeNode(page, 'My site');
      await openForm({ page, frame }, 'tt_content', shownPage(page), 'new', { CType: 'html' });
      await frame.locator('.cm-content').first().click();
      // Inserted at once, so the editor does not close the tags itself
      await page.keyboard.insertText([
        '<div class="map-container">',
        '  <iframe',
        '    src="https://example.org/map/santiago"',
        '    width="100%"',
        '    height="400"',
        '    style="border:0;"',
        '    loading="lazy">',
        '  </iframe>',
        '</div>',
        '',
      ].join('\n'));
      await page.waitForTimeout(800);
    },
    clip: (frame) => [fieldGroup(frame, 'CType'), fieldGroup(frame, 'bodytext')],
  },
  'ContentSecurityPolicy/BackendModule': {
    module: 'content_security_policy',
    width: 1000,
    height: 610,
  },
  'Rte/RteBackend': {
    module: 'web_layout',
    width: 1400,
    height: 700,
    prepare: async ({ page, frame }) => {
      await showInLayout(page, frame, 'Camino');
      const uid = await frame.locator('.t3-page-ce', { hasText: 'What Is the Camino de Compostela?' }).first()
        .evaluate((element) => element.dataset.uid ?? element.id.match(/\d+$/)[0]);
      await openForm({ page, frame }, 'tt_content', uid);
      await frame.locator('.ck-editor__editable').first().waitFor();
      await page.waitForTimeout(1000);
    },
    // Below the docheader, which stays at the top
    scrollTo: (frame) => [fieldGroup(frame, 'bodytext'), 200],
    clip: (frame) => [fieldGroup(frame, 'bodytext')],
  },
  'Backend/ComposerMode': {
    module: 'extensionmanager',
    width: 1000,
    height: 470,
    prepare: async ({ page }) => {
      await page.locator('[title="System Information"]').first().click();
      await page.waitForTimeout(1500);
    },
    keepFocus: true,
    mark: ({ page }) => outline(page.locator('td[data-type="value"]', { hasText: 'Composer mode' }).first(), true),
  },
  'Backend/NewRecordComponent': {
    module: 'records',
    width: 1040,
    height: 650,
    prepare: async ({ page, frame }) => {
      await selectTreeNode(page, 'Camino');
      await frame.locator('.module-docheader a, .module-docheader button', { hasText: /new record/i }).first().click();
      await frame.locator('h1', { hasText: 'New record' }).waitFor();
      // Shows the types of a record
      await frame.locator('[aria-expanded]', { hasText: 'File collection' }).first().click();
      await page.waitForTimeout(800);
    },
  },
  'Authentication/InstalledAuthServices': {
    module: 'system_config',
    width: 1000,
    height: 590,
    // The search shows the priority of every authentication service
    prepare: configuration('T3_SERVICES (Registered Services)', { search: 'priority' }),
  },
  'ContentSecurityPolicy/CspBackendConfiguration': {
    module: 'system_config',
    width: 1000,
    height: 610,
    prepare: configuration('Content Security Policy Mutations', { open: ['backend', 'enforce'] }),
  },
  'Database/MiddlewareConfigurationModule': {
    module: 'system_config',
    width: 1000,
    height: 560,
    prepare: configuration('Doctrine DBAL Driver Middlewares', {
      open: ['Connections', 'Default', 'typo3/core/custom-platform-driver-middleware'],
    }),
  },
  'Events/ConfigurationEventListeners': {
    module: 'system_config',
    width: 1000,
    height: 560,
    prepare: configuration('Event Listeners (PSR-14)'),
  },
  'ExtendingTca/VerifyingTca': {
    module: 'system_config',
    width: 1000,
    height: 640,
    // A field that the Camino theme adds to the pages table
    prepare: configuration('TCA (Table Configuration Array)', { search: 'tx_themecamino_logo' }),
    scrollTo: (frame) => [frame.locator('.treelist-label:visible', { hasText: 'tx_themecamino_logo' }).first(), 420],
  },
  'RequestHandling/ConfigurationMiddleware': {
    module: 'system_config',
    width: 1000,
    height: 565,
    prepare: configuration('HTTP Middlewares (PSR-15)', { open: ['frontend'] }),
  },

  // Spanish is active from run.sh, Arabic is added by the screenshots of
  // the language packs, in this order
  'AdminTools/ManageLanguagePacks': {
    module: 'system_maintenance',
    width: 1000,
    height: 726,
    prepare: async (context) => {
      await openCard(context, 'Manage Language Packs');
    },
  },
  'Modules/ManageLanguage': {
    module: 'system_maintenance',
    width: 1000,
    height: 395,
    card: 'Manage Language Packs',
    mark: ({ frame }) => outline(frame.locator('.card', { hasText: 'Manage Language Packs' })
      .getByRole('button').first()),
  },
  'Modules/ManageLanguagePacksAddLanguage': {
    module: 'system_maintenance',
    width: 1000,
    height: 520,
    prepare: async (context) => {
      const { page } = context;
      await openCard(context, 'Manage Language Packs');
      await page.locator(modal).getByRole('button', { name: 'Add language' }).click();
      await page.waitForTimeout(800);
    },
    mark: ({ page }) => {
      const dialog = page.locator(modal);
      return Promise.all([
        outline(dialog.getByRole('button', { name: 'Add language' })),
        outline(dialog.locator('tr', { hasText: 'Arabic' }).getByRole('button').first()),
      ]);
    },
  },
  'Modules/ManageLanguagePacksAddLanguageAddSuccess': {
    module: 'system_maintenance',
    width: 1000,
    height: 692,
    prepare: async (context) => {
      const { page } = context;
      await openCard(context, 'Manage Language Packs');
      const dialog = page.locator(modal);
      await dialog.getByRole('button', { name: 'Add language' }).click();
      await page.waitForTimeout(800);
      await dialog.locator('tr', { hasText: 'Arabic' }).getByRole('button').first().click();
      await dialog.getByText('These languages have been activated').waitFor();
      await page.waitForTimeout(800);
    },
  },
  // The language that run.sh adds from the example on the page
  'Internationalization/CustomLanguage': {
    module: 'dashboard',
    width: 1000,
    height: 692,
    prepare: async (context) => {
      await openUserSettings(context);
      await settingsField(context.frame, 'lang').locator('select').selectOption('gsw_CH');
      await context.page.waitForTimeout(500);
      // The menu that leads to User Settings
      await openUserMenu(context);
    },
    keepFocus: true,
    scrollTo: (frame) => [settingsField(frame, 'lang'), 300],
    mark: ({ frame }) => outline(settingsField(frame, 'lang')),
  },
  // The label that run.sh overrides in Spanish, for a user who works in
  // Spanish without the language pack, so only this label is Spanish
  'Internationalization/InternationalizationLabelOverride': {
    module: 'records',
    width: 1200,
    height: 900,
    prepare: async ({ page, frame }) => {
      await setUserLanguage(page, 'es');
      await openModule(page, 'records', false);
      await frame.locator('h1').first().waitFor();
      await selectTreeNode(page, 'My site');
      await openForm({ page, frame }, 'tt_content', shownPage(page), 'new', { CType: 'text' });
    },
    clip: (frame) => [fieldGroup(frame, 'header'), fieldGroup(frame, 'date')],
    after: ({ page }) => setUserLanguage(page, 'en'),
  },
  'ExtensionArchitecture/ExtensionConfigurationOptions': {
    module: 'system_settings',
    width: 1000,
    height: 700,
    prepare: async (context) => {
      await openCard(context, 'Extension Configuration');
      await expand(context, 'backend');
    },
  },
  'Backend/PluginOptions': {
    module: 'records',
    width: 1200,
    height: 553,
    // A new login form, on a page without the Camino theme, which allows
    // every type of content
    prepare: async (context) => {
      const { page, frame } = context;
      await selectTreeNode(page, 'My site');
      await openForm(context, 'tt_content', shownPage(page), 'new', { CType: 'felogin_login' });
      await openTab('Plugin')(context);
    },
    mark: ({ frame }) => outline(fieldGroup(frame, 'pi_flexform')),
  },
};

// Logs in a user who stops at a screen of multi-factor authentication
const loginAs = async (page, name) => {
  await page.fill('#t3-username', name);
  await page.fill('#t3-password', password);
  await page.click('#t3-login-submit');
  // The screen of multi-factor authentication replaces the login form
  await page.locator('#t3-username').waitFor({ state: 'detached' });
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(800);
};

const login = async (page) => {
  await page.goto(`${baseUrl}/typo3/`);
  await page.fill('#t3-username', username);
  await page.fill('#t3-password', password);
  await page.click('#t3-login-submit');
  await page.waitForURL(/\/typo3\/(main|module)/);
};

// The Admin Tools modules ask for the password once per session
const confirmPassword = async (page) => {
  const dialog = page.locator(modal);
  const field = dialog.locator('input[type="password"]');
  if (await field.count() > 0) {
    await field.fill(password);
    await field.press('Enter');
    await dialog.waitFor({ state: 'detached' });
    await page.waitForTimeout(800);
  }
};

// Expands the group of the module and collapses the other groups, so the
// menu shows where the module is, then opens the module
const openModule = async (page, identifier, confirm) => {
  const link = page.locator(`#modulemenu a[data-modulemenu-identifier="${identifier}"]`);
  const groups = page.locator('#modulemenu button.modulemenu-action[aria-expanded]');
  for (const group of await groups.all()) {
    const contains = await group.evaluate(
      (button, id) => button.parentElement
        .querySelector(`a[data-modulemenu-identifier="${id}"]`) !== null,
      identifier,
    );
    if ((await group.getAttribute('aria-expanded') === 'true') !== contains) {
      await group.click();
    }
  }
  await page.waitForTimeout(400);
  await link.click();
  await page.waitForTimeout(800);
  if (confirm) {
    await confirmPassword(page);
  }
  // Scrolls the menu from its top, so the position does not depend on the
  // screenshot before
  await link.evaluate((element) => {
    for (let parent = element.parentElement; parent; parent = parent.parentElement) {
      if (parent.scrollHeight > parent.clientHeight) {
        parent.scrollTop = 0;
      }
    }
    element.scrollIntoView({ block: 'nearest' });
  });
};

// Scrolls an element of the module to the given top, by default to the
// top of the module below its sticky header. The mouse wheel scrolls
// whichever element holds the module.
const scrollTo = async (page, element, top = 126) => {
  await page.mouse.move(600, 300);
  for (let i = 0; i < 5; i++) {
    const box = await element.boundingBox();
    if (Math.abs(box.y - top) < 2) {
      break;
    }
    await page.mouse.wheel(0, box.y - top);
    await page.waitForTimeout(300);
  }
};

// The area of the elements, with a margin around them
const area = async (elements, space = margin) => {
  const boxes = await Promise.all(elements.map((element) => element.boundingBox()));
  const x = Math.max(Math.min(...boxes.map((box) => box.x)) - space, 0);
  const y = Math.max(Math.min(...boxes.map((box) => box.y)) - space, 0);
  return {
    x,
    y,
    width: Math.max(...boxes.map((box) => box.x + box.width)) + space - x,
    height: Math.max(...boxes.map((box) => box.y + box.height)) + space - y,
  };
};

const take = async (page, name, screenshot) => {
  await page.setViewportSize({ width: screenshot.width, height: screenshot.height });
  const frame = page.frameLocator('iframe[name="list_frame"]');
  if (screenshot.stay) {
    // The window stays as it is
  } else if (screenshot.url) {
    await page.goto(screenshot.url);
    await page.waitForLoadState('networkidle');
  } else {
    await page.goto(`${baseUrl}/typo3/main`);
    await page.waitForLoadState('networkidle');
    await openModule(page, screenshot.module, !screenshot.fresh);
    if (!screenshot.fresh) {
      // Admin Tools modules load their cards after the page, the other
      // modules come with their content
      const adminTools = ['system_maintenance', 'system_settings', 'system_upgrade', 'system_environment'];
      const ready = adminTools.includes(screenshot.module) ? '.card' : 'h1';
      await frame.locator(ready).first().waitFor();
      await page.waitForTimeout(500);
    }
  }
  if (screenshot.prepare) {
    await screenshot.prepare({ page, frame });
    await page.waitForTimeout(500);
  }
  if (screenshot.card) {
    await scrollTo(page, frame.locator('.card', { hasText: screenshot.card }).first());
  }
  if (screenshot.scrollTo) {
    const [element, top] = screenshot.scrollTo(frame);
    await scrollTo(page, element, top);
  }
  // A hovered or focused element would look selected, except for the
  // password field that is being filled in
  await page.mouse.move(0, 0);
  if (!screenshot.fresh && !screenshot.keepFocus) {
    await page.evaluate(() => document.activeElement?.blur());
  }
  if (screenshot.mark) {
    await screenshot.mark({ page, frame });
  }
  await page.waitForTimeout(300);
  const path = `${target}/${name}.png`;
  await mkdir(dirname(path), { recursive: true });
  let image;
  if (screenshot.rect) {
    image = await page.screenshot({ animations: 'disabled', clip: screenshot.rect });
  } else if (typeof screenshot.clip === 'function') {
    // Numbered circles can stick out of the elements
    const circles = [
      ...await page.locator('.screenshot-badge').all(),
      ...await frame.locator('.screenshot-badge').all(),
    ];
    image = await page.screenshot({
      animations: 'disabled',
      clip: await area([...screenshot.clip(frame, page), ...circles], screenshot.margin),
    });
  } else if (screenshot.clip) {
    image = await page.screenshot({
      animations: 'disabled',
      clip: await area([page.locator(screenshot.clip).first()]),
    });
  } else {
    image = await page.screenshot({ animations: 'disabled' });
  }
  if (existsSync(path) && await changedPixels(readFileSync(path), image) < unchangedPixels) {
    console.log(`${name}.png (unchanged)`);
    return;
  }
  await writeFile(path, image);
  console.log(`${name}.png`);
};

const browser = await chromium.launch();
const page = await browser.newPage();

// A new image differs from the old one in a few pixels even when nothing
// changed, such as at the edge of a rounded corner. Below this number of
// pixels, the old image stays, so a commit holds only real changes. The
// same check as in the other manuals that take their screenshots.
const unchangedPixels = 10;
let comparison;
const changedPixels = async (before, after) => {
  comparison ??= await browser.newPage();
  return comparison.evaluate(async ([old, current]) => {
    const load = (data) => new Promise((resolve) => {
      const image = new Image();
      image.onload = () => resolve(image);
      image.src = `data:image/png;base64,${data}`;
    });
    const images = [await load(old), await load(current)];
    const { width, height } = images[0];
    if (images[1].width !== width || images[1].height !== height) {
      return Infinity;
    }
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const context = canvas.getContext('2d');
    const [a, b] = images.map((image) => {
      context.drawImage(image, 0, 0);
      return context.getImageData(0, 0, width, height).data;
    });
    let count = 0;
    for (let i = 0; i < a.length; i += 4) {
      if (Math.abs(a[i] - b[i]) + Math.abs(a[i + 1] - b[i + 1]) + Math.abs(a[i + 2] - b[i + 2]) > 30) {
        count++;
      }
    }
    return count;
  }, [before.toString('base64'), after.toString('base64')]);
};
// run.sh calls the script once per stage, with --stage=install for the
// installer before the instance exists, without a stage for the main one,
// and with --stage=naming, --stage=upgrade, and --stage=last for the ones
// after it, and with the names of the screenshots to take, if any
const stage = process.argv.find((arg) => arg.startsWith('--stage='))?.slice(8) ?? '';
if (stage !== 'install') {
  await login(page);
}
const requested = process.argv.slice(2).filter((arg) => !arg.startsWith('--stage='));
for (const name of requested) {
  if (screenshots[name] === undefined) {
    throw new Error(`Unknown screenshot "${name}"`);
  }
}
const names = (requested.length > 0 ? requested : Object.keys(screenshots))
  .filter((name) => (screenshots[name].stage ?? '') === stage);
for (const name of names) {
  const screenshot = screenshots[name];
  const own = screenshot.fresh || screenshot.loggedOut;
  const window = own ? await (await browser.newContext()).newPage() : page;
  try {
    if (screenshot.fresh) {
      await login(window);
    }
    await take(window, name, screenshot);
    if (screenshot.after) {
      await screenshot.after({ page: window, frame: window.frameLocator('iframe[name="list_frame"]') });
    }
  } catch (error) {
    // The window at the moment of the error, in the ignored folder var/
    await window.screenshot({ path: '../../var/screenshot-failure.png' }).catch(() => {});
    console.log(`${name}: failed, see var/screenshot-failure.png`);
    throw error;
  } finally {
    if (own) {
      await window.context().close();
    }
  }
}
await browser.close();
