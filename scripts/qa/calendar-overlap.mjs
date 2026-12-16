import { chromium } from '@playwright/test';
import ts from 'typescript';
import fs from 'node:fs';
import path from 'node:path';
import assert from 'node:assert/strict';
import {execFileSync} from 'node:child_process';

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
const php='C:/Users/it/AppData/Local/envkit/services/php/8.5.13/php.exe';
function stored(marker) {return JSON.parse(execFileSync(php,['scripts/qa/read-calendar.php',marker],{encoding:'utf8'}));}
try {
 const cad=await login('Credit Assessment Department',{timezoneId:'America/New_York'});
 await cad.page.goto(url+'/workflows/activities');
 await cad.page.getByRole('button',{name:/^day$/i}).click();await cad.page.getByTestId('calendar-today-btn').click();
 for(let n=0;n<11;n++)await cad.page.getByTestId('calendar-next-btn').click();
 const prior=JSON.parse(fs.readFileSync(path.join(evidence,'calendar-runtime.json'),'utf8'));
 const marker=prior.persisted.at(-1).location;
 await check('Rejected overlapping pointer resize restores original event and persisted values',async()=>{
  await cad.page.getByRole('button',{name:'Schedule',exact:true}).click(); const modal=cad.page.getByRole('dialog');
  await modal.locator('select').nth(0).selectOption({index:0}); await modal.locator('select').nth(1).selectOption(String(fixture.users['Credit Investigator'].id));
  await modal.locator('input[type=date]').fill('2026-12-27'); await modal.locator('input[type=time]').nth(0).fill('09:45');await modal.locator('input[type=time]').nth(1).fill('10:45');
  await modal.getByPlaceholder('Site address...').fill('Synthetic overlap '+Date.now());await modal.getByRole('button',{name:'Save Appointment'}).click();await modal.waitFor({state:'hidden'});await cad.page.waitForTimeout(800);
  const row=stored(marker)[0]; const content=cad.page.getByTestId('investigation-event-'+row.id);await content.scrollIntoViewIfNeeded();
  const wrapper=content.locator('xpath=ancestor::*[contains(concat(" ",normalize-space(@class)," ")," fc-Ci ")][1]');await wrapper.hover();
  const b=await wrapper.locator('.fc-vc').boundingBox();const before=await wrapper.boundingBox();assert(b&&before);
  await cad.page.mouse.move(b.x+b.width/2,b.y+b.height/2);await cad.page.mouse.down();await cad.page.mouse.move(b.x+b.width/2,b.y+b.height/2+before.height/3,{steps:20});await cad.page.mouse.up();
  await cad.page.getByTestId('calendar-error-banner').waitFor();await cad.page.waitForTimeout(800);
  const after=stored(marker)[0];assert.equal(after.id,row.id);assert.equal(after.end_time.slice(0,5),'09:40');assert.equal(after.scheduled_date,'2026-12-27');
  const restored=await wrapper.boundingBox();assert(restored&&Math.abs(restored.height-before.height)<3);result.persisted=after;
  await cad.page.screenshot({path:path.join(evidence,'calendar-overlap-restored.png')});
 });
} finally {fs.writeFileSync(path.join(evidence,'calendar-overlap.json'),JSON.stringify(result,null,2));await browser.close();console.log(JSON.stringify({checks:result.checks,failures:result.failures}));if(result.failures.length)process.exitCode=1;}
