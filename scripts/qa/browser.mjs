import { chromium } from '@playwright/test';
import ts from 'typescript';
import fs from 'node:fs';
import path from 'node:path';
import assert from 'node:assert/strict';

const runtime = process.argv[2];
const evidence = process.argv[3];
if (!runtime || !evidence) throw new Error('Provide dedicated QA runtime and evidence directories.');
const fixture = JSON.parse(fs.readFileSync(path.join(runtime, 'fixtures.json'), 'utf8'));
const password = fs.readFileSync(path.join(runtime, 'fixture-password.txt'), 'utf8').trim();
const url = 'http://127.0.0.1:18362';
const browser = await chromium.launch({ headless: true });
let currentPage;
const result = { records: { leads: fixture.leads, opportunity: fixture.opportunity }, checks: [], failures: [], frames: [] };
async function check(name, action) {
    try { await action(); result.checks.push(name); }
    catch (error) { result.failures.push({ name, error: error.message.slice(0, 500) }); if (currentPage) await currentPage.screenshot({path:path.join(evidence, 'failure-'+result.failures.length+'.png')}).catch(()=>{}); }
}
function moduleScript(file) {
    return ts.transpileModule(fs.readFileSync(file, 'utf8').replace(/^import .*;\s*$/mg, '').replace(/\bexport /g, ''), { compilerOptions: { target: ts.ScriptTarget.ES2022, module: ts.ModuleKind.None } }).outputText;
}
async function login(role, options = {}) {
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, ...options });
    const page = await context.newPage(); currentPage=page;
    page.on('pageerror', error => result.failures.push({name:'Browser JS error',error:error.message.slice(0,250)}));
    page.on('websocket', socket => socket.on('framereceived', frame => {
        try {
            const message = JSON.parse(String(frame.payload));
            if (String(message.event).includes('WorkflowSynchronized')) {
                const data = typeof message.data === 'string' ? JSON.parse(message.data) : message.data;
                result.frames.push({ role, event: message.event, uuid: data.instance_uuid, stage: data.stage_code, type: data.event_type });
            }
        } catch { /* Non-JSON transport frames are not evidence or credentials. */ }
    }));
    const response = await page.goto(url + '/login');
    assert.equal(response.status(), 200, 'QA login response');
    await page.locator('input[name=email]').fill(fixture.users[role].email);
    await page.locator('input[name=password]').fill(password);
    await page.locator('button[type=submit]').click();
    await page.waitForURL(current => !current.pathname.includes('login'), { timeout: 15000 });
    return { context, page };
}
try {
    await check('DOCX formatting sanitizer blocks executable schemes, attributes and external resources', async () => {
        const page = await browser.newPage();
        await page.setContent('<div id="preview"></div>');
        await page.addScriptTag({ path: 'node_modules/dompurify/dist/purify.min.js' });
        await page.addScriptTag({ content: moduleScript('resources/js/lib/preview-security.ts') });
        const clean = await page.evaluate(() => sanitizeDocumentHtml('<strong>Safe formatting</strong><a href="javascript:void(0)" onclick="void(0)">Link</a><img src="https://example.invalid/pixel"><iframe src="https://example.invalid/"></iframe><style>@import url(https://example.invalid/)</style>'));
        assert(clean.includes('<strong>Safe formatting</strong>'));
        assert(!/javascript:|onclick|src=|href=|iframe|style|https:/i.test(clean));
        await page.evaluate(clean => document.querySelector('#preview').innerHTML = clean, clean);
        await page.screenshot({ path: path.join(evidence, 'sanitized-document.png') });
        await page.close();
    });
    for (const timezoneId of ['Asia/Manila', 'UTC', 'America/New_York']) {
        await check('Manila mutation values independent of browser timezone: ' + timezoneId, async () => {
            const context = await browser.newContext({ timezoneId });
            const page = await context.newPage(); await page.setContent('<p>Timezone fixture</p>');
            await page.addScriptTag({ content: moduleScript('resources/js/lib/manila-time.ts') });
            const values = await page.evaluate(() => [manilaDate(new Date('2026-12-31T16:00:00Z')), manilaTime(new Date('2026-12-31T16:00:00Z'))]);
            assert.deepEqual(values, ['2027-01-01', '00:00']); await context.close();
        });
    }
    if (!process.env.QA_CALENDAR_ONLY) {
    const cro = await login('Client Relations Officer');
    const observer = await login('Client Relations Officer');
    const outsider = await login('Human Resources');
    await cro.page.goto(url + '/crm/leads'); await observer.page.goto(url + '/crm/leads');
    await outsider.page.goto(url + '/opportunities?stage=awaiting_insurance');
    for (const [width, height] of [[1920,1080],[1440,900],[1280,800],[1024,768],[768,1024],[390,844]]) {
        await check(`Lead pointer overlay and Escape at ${width}x${height}`, async () => {
            await cro.page.setViewportSize({ width, height });
            const card = cro.page.getByTestId('kanban-card-' + fixture.leads.qualified);
            await card.scrollIntoViewIfNeeded();
            const box = await card.boundingBox(); assert(box);
            await cro.page.mouse.move(box.x+box.width/2, box.y+Math.min(30,box.height/2)); await cro.page.mouse.down();
            await cro.page.mouse.move(box.x+box.width/2+25, box.y+50, { steps: 6 });
            await cro.page.getByTestId('kanban-drag-overlay').waitFor({ state: 'visible', timeout: 3000 });
            await cro.page.screenshot({ path: path.join(evidence, `lead-drag-${width}-${height}.png`) });
            await cro.page.keyboard.press('Escape'); await cro.page.mouse.up();
            await cro.page.getByTestId('kanban-drag-overlay').waitFor({ state: 'hidden' });
        });
    }
    await check('Lead pointer drop enters collection with zero evidence and persists after reload', async () => {
        await cro.page.setViewportSize({ width: 1440, height: 900 });
        await cro.page.getByTestId('kanban-board-scroll').evaluate(el => el.scrollLeft = 650);
        const source = await cro.page.getByTestId('kanban-card-' + fixture.leads.qualified).boundingBox();
        const target = await cro.page.getByTestId('kanban-col-requirements_collected').boundingBox(); assert(source && target);
        await cro.page.mouse.move(source.x+source.width/2, source.y+25); await cro.page.mouse.down();
        await cro.page.mouse.move(source.x+source.width/2+15, source.y+30, { steps: 3 });
        await cro.page.mouse.move(target.x+target.width/2, target.y+150, { steps: 20 });
        await cro.page.screenshot({ path: path.join(evidence, 'lead-cross-column.png') }); await cro.page.mouse.up();
        await cro.page.getByTestId('kanban-col-requirements_collected').getByTestId('kanban-card-' + fixture.leads.qualified).waitFor({ timeout: 10000 });
        await cro.page.reload();
        await cro.page.getByTestId('kanban-col-requirements_collected').getByTestId('kanban-card-' + fixture.leads.qualified).waitFor();
    });
    await check('Two independent sessions receive real Reverb frame and matching Lead UI update; HR receives no Lead frame', async () => {
        await observer.page.getByTestId('kanban-col-requirements_collected').getByTestId('kanban-card-' + fixture.leads.qualified).waitFor({ timeout: 15000 });
        assert(result.frames.some(frame => frame.role === 'Client Relations Officer' && frame.type === 'lead.stage_updated'));
        assert(!result.frames.some(frame => frame.role === 'Human Resources' && frame.type === 'lead.stage_updated'));
    });

    await check('Keyboard sensor activation and Escape preserve card navigation', async () => {
        const card = cro.page.getByTestId('kanban-card-' + fixture.leads.qualified);
        await cro.page.waitForTimeout(500);
        await card.scrollIntoViewIfNeeded(); await card.focus(); await cro.page.keyboard.press('Space');
        await cro.page.getByTestId('kanban-drag-overlay').waitFor({ state: 'visible', timeout: 3000 });
        await cro.page.waitForTimeout(100); await cro.page.keyboard.press('Escape'); await cro.page.getByTestId('kanban-drag-overlay').waitFor({ state: 'hidden' });
        assert(cro.page.url().endsWith('/crm/leads'));
    });
    await check('Rejected pointer transition restores collection column and exposes meaningful error', async () => {
        await cro.page.getByTestId('kanban-board-scroll').evaluate(el => el.scrollLeft = 1000);
        const card = cro.page.getByTestId('kanban-card-' + fixture.leads.qualified); await card.scrollIntoViewIfNeeded();
        const source=await card.boundingBox(), target=await cro.page.getByTestId('kanban-col-complete').boundingBox(); assert(source && target);
        await cro.page.mouse.move(source.x+source.width/2, source.y+25); await cro.page.mouse.down();
        await cro.page.mouse.move(source.x+source.width/2+15, source.y+30, {steps:3});
        await cro.page.mouse.move(target.x+target.width/2,target.y+150,{steps:20}); await cro.page.mouse.up();
        await cro.page.getByTestId('kanban-transition-error').waitFor();
        await cro.page.getByTestId('kanban-col-requirements_collected').getByTestId('kanban-card-'+fixture.leads.qualified).waitFor();
    });
    await check('Touch pointer activation and cancellation', async () => {
        const card=cro.page.getByTestId('kanban-card-'+fixture.leads.qualified); await card.scrollIntoViewIfNeeded(); const b=await card.boundingBox(); assert(b);
        const cdp=await cro.context.newCDPSession(cro.page); await cdp.send('Emulation.setTouchEmulationEnabled',{enabled:true});
        await cdp.send('Input.dispatchTouchEvent',{type:'touchStart',touchPoints:[{x:b.x+b.width/2,y:b.y+25}]});
        await cdp.send('Input.dispatchTouchEvent',{type:'touchMove',touchPoints:[{x:b.x+b.width/2+30,y:b.y+40}]});
        await cro.page.getByTestId('kanban-drag-overlay').waitFor({state:'visible',timeout:3000});
        await cro.page.screenshot({path:path.join(evidence,'lead-touch-drag.png')});
        await cro.page.keyboard.press('Escape'); await cdp.send('Input.dispatchTouchEvent',{type:'touchEnd',touchPoints:[]});
        await cdp.send('Emulation.setTouchEmulationEnabled',{enabled:false}); await cdp.detach();
    });
    await check('Horizontal edge auto-scroll during an actual pointer drag', async () => {
        await cro.page.setViewportSize({width:390,height:844});
        const card=cro.page.getByTestId('kanban-card-'+fixture.leads.qualified); await card.scrollIntoViewIfNeeded(); const b=await card.boundingBox(); assert(b);
        const before=await cro.page.getByTestId('kanban-board-scroll').evaluate(el=>el.scrollLeft);
        await cro.page.mouse.move(b.x+b.width/2,b.y+25); await cro.page.mouse.down(); await cro.page.mouse.move(380,b.y+40,{steps:20});
        await cro.page.waitForTimeout(700);
        const after=await cro.page.getByTestId('kanban-board-scroll').evaluate(el=>el.scrollLeft);
        await cro.page.screenshot({path:path.join(evidence,'lead-edge-autoscroll.png')});
        await cro.page.keyboard.press('Escape'); await cro.page.mouse.up(); assert(after>before,'Board must scroll toward hidden columns');
        await cro.page.setViewportSize({width:1440,height:900});
    });
    }
    const cad = await login('Credit Assessment Department');
    await cad.page.goto(url + '/opportunities');
    if (!process.env.QA_CALENDAR_ONLY) await check('Opportunity pointer drop and persisted stage', async () => {
        await cad.page.getByTestId('kanban-board-scroll').evaluate(el => el.scrollLeft = 300);
        await cad.page.getByTestId('kanban-card-' + fixture.opportunity).scrollIntoViewIfNeeded();
        const source = await cad.page.getByTestId('kanban-card-' + fixture.opportunity).boundingBox();
        const target = await cad.page.getByTestId('kanban-col-ongoing').boundingBox(); assert(source && target);
        await cad.page.mouse.move(source.x+source.width/2, source.y+25); await cad.page.mouse.down();
        await cad.page.mouse.move(source.x+source.width/2+20, source.y+30, { steps: 3 });
        await cad.page.mouse.move(target.x+target.width/2, target.y+150, { steps: 20 });
        await cad.page.screenshot({ path: path.join(evidence, 'opportunity-cross-column.png') }); await cad.page.mouse.up();
        await cad.page.getByTestId('kanban-col-ongoing').getByTestId('kanban-card-' + fixture.opportunity).waitFor();
        await cad.page.reload();
        await cad.page.getByTestId('kanban-col-ongoing').getByTestId('kanban-card-' + fixture.opportunity).waitFor();
    });

    if (!process.env.QA_CALENDAR_ONLY) for (const [width,height] of [[1920,1080],[1440,900],[1280,800],[1024,768],[768,1024],[390,844]]) {
        await check(`Opportunity pointer overlay and Escape at ${width}x${height}`, async () => {
            await cad.page.setViewportSize({width,height});
            const card=cad.page.getByTestId('kanban-card-'+fixture.opportunity); await card.scrollIntoViewIfNeeded();
            const b=await card.boundingBox(); assert(b);
            await cad.page.mouse.move(b.x+b.width/2,b.y+25); await cad.page.mouse.down(); await cad.page.mouse.move(b.x+b.width/2+25,b.y+45,{steps:5});
            await cad.page.getByTestId('kanban-drag-overlay').waitFor({state:'visible',timeout:3000});
            await cad.page.screenshot({path:path.join(evidence,`opportunity-drag-${width}-${height}.png`)});
            await cad.page.keyboard.press('Escape'); await cad.page.mouse.up();
            await cad.page.getByTestId('kanban-drag-overlay').waitFor({state:'hidden'});
        });
    }
    await cad.page.setViewportSize({width:1440,height:900});
    await check('Visual calendar month and actual week/day time grids in light and dark mode', async () => {
        await cad.page.goto(url + '/workflows/activities');
        await cad.page.getByRole('heading', { name: 'Investigation Calendar', exact: true }).waitFor();
        await cad.page.screenshot({path:path.join(evidence,'calendar-inspect.png')});
        result.calendarClasses=await cad.page.locator('[class*=fc-]').evaluateAll(els=>[...new Set(els.flatMap(el=>el.className.split(' ')))].slice(0,60));
        await cad.page.getByRole('button', {name:/^month$/i}).click();
        await cad.page.waitForFunction(()=>document.querySelectorAll('.finex-fc [data-date]').length>=28);
        await cad.page.screenshot({ path: path.join(evidence, 'calendar-month-light.png') });
        await cad.page.getByRole('button', { name: /^week$/i }).click();
        await cad.page.waitForFunction(() => /7\s*(am|:00)/i.test(document.querySelector('.finex-fc')?.textContent || ''));
        await cad.page.screenshot({ path: path.join(evidence, 'calendar-week.png') });
        await cad.page.getByRole('button', { name: /^day$/i }).click(); await cad.page.waitForFunction(() => /7\s*(am|:00)/i.test(document.querySelector('.finex-fc')?.textContent || ''));
        await cad.page.evaluate(() => document.documentElement.classList.add('dark'));
        await cad.page.screenshot({ path: path.join(evidence, 'calendar-day-dark.png') });
    });
} catch (error) { result.failures.push({ name: 'Runtime setup or login', error: error.message.slice(0,500) }); }
finally {
    fs.writeFileSync(path.join(evidence, 'browser.json'), JSON.stringify(result, null, 2));
    await browser.close();
    console.log(JSON.stringify({ passed: result.checks.length, failures: result.failures }, null, 2));
    if (result.failures.length) process.exitCode = 1;
}
