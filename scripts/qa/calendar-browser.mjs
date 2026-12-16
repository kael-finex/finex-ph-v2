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
for (const [i,timezoneId] of ['Asia/Manila','UTC','America/New_York'].entries()) {
 const cad=await login('Credit Assessment Department',{timezoneId});
 await cad.page.goto(url+'/workflows/activities');
 await cad.page.getByRole('button',{name:/^month$/i}).click();
 const marker='Synthetic timezone '+timezoneId+' '+Date.now();
 const date='2026-12-'+(18+i);
 await check('Actual calendar creation persists Manila wall time: '+timezoneId,async()=>{
   await cad.page.getByRole('button',{name:'Schedule',exact:true}).click();
   const modal=cad.page.getByRole('dialog');
   await modal.locator('select').nth(0).selectOption({index:0});
   await modal.locator('select').nth(1).selectOption(String(fixture.users['Credit Investigator'].id));
   await modal.locator('input[type=date]').fill(date);
   await modal.locator('input[type=time]').nth(0).fill('08:10');
   await modal.locator('input[type=time]').nth(1).fill('09:10');
   await modal.getByPlaceholder('Site address...').fill(marker);
   await modal.getByRole('button',{name:'Save Appointment'}).click();
   await modal.waitFor({state:'hidden'});
   const rows=stored(marker); assert.equal(rows.length,1); assert.equal(rows[0].scheduled_date,date); assert.equal(rows[0].start_time.slice(0,5),'08:10');
   result.persisted ??= []; result.persisted.push(rows[0]);
 });
 await check('Actual calendar date drag persists Manila wall time: '+timezoneId,async()=>{
   await cad.page.waitForTimeout(800); const row=stored(marker)[0]; assert(row);
   const card=cad.page.getByTestId('investigation-event-'+row.id); await card.scrollIntoViewIfNeeded();
   const b=await card.boundingBox(); const targetDate='2026-12-'+(25+i);
   const cell=cad.page.locator('.finex-fc [data-date="'+targetDate+'"]').last(); const t=await cell.boundingBox(); assert(b&&t);
   await cad.page.mouse.move(b.x+b.width/2,b.y+b.height/2); await cad.page.mouse.down();
   await cad.page.mouse.move(b.x+b.width/2+15,b.y+b.height/2+10,{steps:4});
   await cad.page.mouse.move(t.x+t.width/2,t.y+60,{steps:30}); await cad.page.mouse.up();
   await cad.page.waitForTimeout(1200);
   const moved=stored(marker)[0]; assert.equal(moved.scheduled_date,targetDate); assert.equal(moved.start_time.slice(0,5),'08:10'); assert.equal(moved.end_time.slice(0,5),'09:10');
   await cad.page.screenshot({path:path.join(evidence,'calendar-drag-'+i+'.png')});
 });
 await check('Actual calendar duration resize persists Manila values: '+timezoneId,async()=>{
   await cad.page.getByRole('button',{name:/^day$/i}).click();
   await cad.page.getByTestId('calendar-today-btn').click();
   for(let n=0;n<9+i;n++)await cad.page.getByTestId('calendar-next-btn').click();
   const row=stored(marker)[0];
   const content=cad.page.getByTestId('investigation-event-'+row.id); await content.scrollIntoViewIfNeeded();
   await cad.page.waitForTimeout(500);
   const wrapper=content.locator('xpath=ancestor::*[contains(concat(" ",normalize-space(@class)," ")," fc-Ci ")][1]');
   await wrapper.hover(); const end=wrapper.locator('.fc-vc'); result.resizeDom ??= []; result.resizeDom.push(await wrapper.evaluate(el=>({classes:el.className,html:el.innerHTML.slice(-1500)}))); const b=await end.boundingBox(); const whole=await wrapper.boundingBox(); assert(b&&whole);
   await cad.page.mouse.move(b.x+b.width/2,b.y+b.height/2); await cad.page.mouse.down();
   await cad.page.mouse.move(b.x+b.width/2,b.y+b.height/2+whole.height/2,{steps:20}); await cad.page.mouse.up();
   await cad.page.waitForTimeout(1500);
   const resized=stored(marker)[0]; assert.equal(resized.scheduled_date,'2026-12-'+(25+i)); assert.equal(resized.start_time.slice(0,5),'08:10');
   assert.equal(resized.end_time.slice(0,5),'09:40'); result.persisted.push(resized);
   await cad.page.screenshot({path:path.join(evidence,'calendar-resize-'+i+'.png')});
 });
 await cad.context.close();
}
} finally {fs.writeFileSync(path.join(evidence,'calendar-runtime.json'),JSON.stringify(result,null,2)); await browser.close();console.log(JSON.stringify(result,null,2)); if(result.failures.length) process.exitCode=1;}
